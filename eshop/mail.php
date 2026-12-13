<?php
use PHPMailer\PHPMailer\PHPMailer;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Writer;

require_once __DIR__.'/payment.php';

function receipt($o,$showQr=true,$statusPage=false){
    global $config;
    $html=$statusPage?'':'<h2>'.t('done').' #'.$o['id'].'</h2>';
    foreach(lines($o['id']) as $l){
        $html.='<p>'.$l['qty'].' × '.t($l['sku']).' '.h($l['variant']).' · '.money($l['qty']*$l['cents']).'</p>';
    }
    $html.='<b>'.t('total').' · '.money($o['total']) .'</b>';
    if(!$statusPage||(!$o['cancelled']&&!$o['collected']))$html.='<p>'.t('pickup').' · Banská Bystrica · 29. 5. 2027</p>';
    if(!$o['paid']&&!$o['cancelled']){
        $html.='<p>'.t($statusPage?'dueDate':'pay').' '.date('d.m.Y',strtotime($o['due'])).'</p>';
        if(paymentIban()&&trim($config['beneficiary']??'')){
            $html.='<p>'.h($config['beneficiary']).'<br>IBAN '.h(trim(chunk_split(paymentIban(),4,' '))).'<br>VS '.$o['id'].'</p>';
            if($showQr&&($png=paymentQr($o)))$html.=paymentImage('data:image/png;base64,'.base64_encode($png));
        }
    }
    return $html;
}
function attachProforma(PHPMailer $m,array $o): void {
    global $config;
    $c=json_decode($o['customer'],true);
    $address=implode(', ',[$c['name'],$c['street'],$c['zip'],$c['city'],$c['country']]);
    $pdf=new Dompdf\Dompdf();
    $pdf->setPaper('A4');
    $pdf->loadHtml('<meta charset="utf-8"><style>@page{margin:36pt}body{font:11pt DejaVu Sans;overflow-wrap:break-word}h1{font-size:18pt;margin:0 0 10pt}.seller{width:345pt;min-height:180pt}</style>'
        .'<div class="seller"><h1>Zálohová faktúra #'.$o['id'].'</h1>'.h($o['created']).'<p>'.nl2br(h($config['seller'])).'</p></div>'
        .'<p>'.h($address).'</p>'.$m->Body,'UTF-8');
    $pdf->render();
    if($png=paymentQr($o)){
        // Embed raw PNG in the first-page header without Dompdf's GD-dependent file loader.
        $pdf->getCanvas()->page_script(static function($page,$count,$canvas)use($png){
            if($page!==1)return;
            $width=144;
            $height=$width*600/512;
            $canvas->get_cpdf()->addPngFromBuf($png,'payment.png',$canvas->get_width()-36-$width,
                $canvas->get_height()-36-$height,$width,$height);
        });
        $m->addStringEmbeddedImage($png,'payment','PAY-by-square.png','base64','image/png');
        $m->Body.=paymentImage('cid:payment');
    }
    $m->addStringAttachment($pdf->output(),'proforma.pdf','base64','application/pdf');
}

function notifyBuyer($o,$token=null,$reminder=false){
    global $config,$lang;
    if(smtpProblem()||!$config['seller']||(!$token&&(!paymentIban()||!trim($config['beneficiary']??''))))return false;
    $prev=$lang;
    try{
        $lang=$o['lang'];
        $m=mailer($o['email']);
        $m->Subject='GeoVíkend · '.t($reminder?'reminder':($token?'code':'done')).' #'.$o['id'];
        $m->Body=receipt($o,false);
        if($token){
            $m->Body.='<h2>'.t('code').' · '.h($token).'</h2>';
            $writer=new Writer(new ImageRenderer(new RendererStyle(300),new SvgImageBackEnd()));
            $m->addStringAttachment($writer->writeString($token),'pickup.svg','base64','image/svg+xml');
        }else{
            attachProforma($m,$o);
        }
        if($reminder){
            $m->Body='<p>'.t('reminderText').'</p>'.str_replace('<p>'.t('pay').' ','<p>'.t('dueDate').' ',$m->Body);
            $current=order($o['id']);
            if(!$current||$current['paid']||$current['cancelled']||$current['collected'])return null;
        }elseif(!$token&&!empty($o['terms_snapshot'])){
            $m->addStringAttachment($o['terms_snapshot'],'podmienky.txt','base64','text/plain; charset=UTF-8');
        }
        if($base=statusBaseUrl()){
            $m->Body.='<p><a href="'.h($base.statusPath($o,$lang)).'">'.t('orderStatus').'</a><br>'.t('statusPrivate').'</p>';
        }
        return $m->send();
    }catch(Throwable $e){error_log('Mail failed for order '.$o['id'].' '.get_class($e)); return false;}
    finally{$lang=$prev;}
}

function smtpProblem(){
    global $config;
    if(!is_file(__DIR__.'/vendor/autoload.php'))return 'Chýba priečinok vendor s knižnicami.';
    if(!extension_loaded('openssl'))return 'Na serveri chýba rozšírenie OpenSSL.';
    if(empty($config['smtp_host'])||empty($config['smtp_user'])||!filter_var($config['from']??'',FILTER_VALIDATE_EMAIL))
        return 'Skontrolujte nastavenia smtp_host, smtp_user a from.';
    if(trim($config['smtp_password']??'')==='')return 'V config.php chýba heslo pre SMTP (smtp_password).';
    return '';
}

function sendTestMail(){
    global $config;
    if($problem=smtpProblem())throw new DomainException($problem);
    try{
        $m=mailer($config['from']);
        $m->Subject='GeoVíkend · Test odosielania '.date('d.m.Y H:i:s');
        $m->isHTML(false);
        $m->Body='Toto je skúšobná správa z obchodu GeoVíkend. Nebola vytvorená žiadna objednávka.';
        $m->send();
    }catch(Throwable $e){
        // Never put raw SMTP diagnostics or credentials into the admin page.
        $reason=str_contains(strtolower($e->getMessage()),'authenticat')
            ?'Overenie zlyhalo. Skontrolujte účet a heslo aplikácie.'
            :'Správu sa nepodarilo odoslať. Skontrolujte SMTP, pripojenie a nastavenia účtu.';
        throw new DomainException($reason);
    }
}

function mailer($email){
    global $config;
    require_once __DIR__.'/vendor/autoload.php';
    $m=new PHPMailer(true);
    $m->isSMTP();
    $m->Host=$config['smtp_host'];
    $m->Port=587;
    $m->Timeout=15;
    $m->SMTPAuth=true;
    $m->SMTPSecure=PHPMailer::ENCRYPTION_STARTTLS;
    $m->Username=$config['smtp_user'];
    $m->Password=$config['smtp_host']==='smtp.gmail.com'
        ?str_replace(' ','',trim($config['smtp_password'])):$config['smtp_password'];
    $m->CharSet='UTF-8';
    $m->setFrom($config['from'],'GeoVíkend');
    $m->addAddress($email);
    $m->isHTML();
    if(filter_var(publicEmail(),FILTER_VALIDATE_EMAIL)) $m->addReplyTo(publicEmail());
    return $m;
}
function withdrawalReceipt($w){
    return $w['notice']."\n".$w['name']."\n".$w['email']."\n".$w['submitted'];
}
function sendWithdrawal($w){
    global $config;
    if(smtpProblem())return false;
    try{
        $m=mailer($w['email']);
        $m->Subject='GeoVíkend · Odstúpenie od zmluvy #'.$w['order_id'];
        $m->isHTML(false);
        $m->Body="Potvrdenie o prijatí oznámenia\n\n".withdrawalReceipt($w);
        $sent=$m->send();
    }catch(Throwable $e){return false;}
    if($sent)query('UPDATE withdrawals SET sent=1 WHERE id=?',[$w['id']]);
    return $sent;
}

// Serialize reminder sends without holding order or inventory rows during SMTP.
function remindOrder(int $id,bool $bulk): string {
    $lock='geovikend.reminder.'.$id;
    if(query('SELECT GET_LOCK(?,0)',[$lock])->fetchColumn()!=1)return 'skipped';
    try{
        $o=order($id);
        $today=date('Y-m-d');
        if(!$o||$o['paid']||$o['cancelled']||$o['collected']
            ||($bulk&&$o['due']>=$today)||$o['reminder_sent']>=$today)return 'skipped';
        $sent=notifyBuyer($o,null,true);
        if(!$sent)return $sent===null?'skipped':'failed';
        query('UPDATE orders SET reminder_sent=?,reminder_count=reminder_count+1 WHERE id=?',[date('Y-m-d H:i:s'),$id]);
        return 'sent';
    }finally{
        query('SELECT RELEASE_LOCK(?)',[$lock]);
    }
}
