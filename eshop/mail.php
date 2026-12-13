<?php
use PHPMailer\PHPMailer\PHPMailer;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Writer;

function receipt($o){
    global $config;
    $html='<h2>'.t('done').' #'.$o['id'].'</h2>';
    foreach(lines($o['id']) as $l){
        $html.='<p>'.$l['qty'].' × '.t($l['sku']).' '.h($l['variant']).' · '.money($l['qty']*$l['cents']).'</p>';
    }
    $html.='<b>'.t('total').' · '.money($o['total']).'</b><p>'.t('pickup').' · Banská Bystrica · 29. 5. 2027</p>';
    if(!$o['paid']&&!$o['cancelled']){
        $html.='<p>'.t('pay').' '.date('d.m.Y',strtotime($o['due'])).'</p>';
        if($config['iban']) $html.='<p>'.h($config['beneficiary']).'<br>IBAN '.h($config['iban']).'<br>VS '.$o['id'].'</p>';
    }
    return $html;
}
function notifyBuyer($o,$token=null){
    global $config,$lang;
    if(smtpProblem()||!$config['seller']||(!$token&&(!$config['iban']||!$config['beneficiary'])))return false;
    $prev=$lang;
    try{
        $lang=$o['lang'];
        $m=mailer($o['email']);
        $m->Subject='GeoVíkend · '.t($token?'code':'done').' #'.$o['id'];
        $m->Body=receipt($o);
        if($token){
            $m->Body.='<h2>'.t('code').' · '.h($token).'</h2>';
            $writer=new Writer(new ImageRenderer(new RendererStyle(300),new SvgImageBackEnd()));
            $m->addStringAttachment($writer->writeString($token),'pickup.svg','base64','image/svg+xml');
        }else{
            $c=json_decode($o['customer'],true);
            $pdf=new Dompdf\Dompdf();
            $pdf->loadHtml('<meta charset="utf-8"><style>body{font-family:DejaVu Sans}</style><h1>Zálohová faktúra #'.$o['id'].'</h1><p>'.h($o['created']).'</p><p>'.nl2br(h($config['seller'])).'</p><p>'.h(implode(', ',[$c['name'],$c['street'],$c['zip'],$c['city'],$c['country']])).'</p>'.$m->Body,'UTF-8');
            $pdf->render();
            $m->addStringAttachment($pdf->output(),'proforma.pdf','base64','application/pdf');
        }
        if(!$token&&!empty($o['terms_snapshot'])){
            $m->addStringAttachment($o['terms_snapshot'],'podmienky.txt','base64','text/plain; charset=UTF-8');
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
