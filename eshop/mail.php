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
    if(!$config['seller']||!$config['smtp_host']||!$config['iban']||!is_file(__DIR__.'/vendor/autoload.php'))return false;
    $prev=$lang;
    try{
        require_once __DIR__.'/vendor/autoload.php';
        $lang=$o['lang'];
        $m=new PHPMailer(true);
        $m->isSMTP();
        $m->Host=$config['smtp_host'];
        $m->Port=587;
        $m->SMTPAuth=true;
        $m->SMTPSecure=PHPMailer::ENCRYPTION_STARTTLS;
        $m->Username=$config['smtp_user'];
        $m->Password=$config['smtp_password'];
        $m->CharSet='UTF-8';
        $m->setFrom($config['from'],'GeoVíkend');
        $m->addAddress($o['email']);
        $m->isHTML();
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
        return $m->send();
    }catch(Throwable $e){error_log('Mail failed for order '.$o['id'].' '.get_class($e)); return false;}
    finally{$lang=$prev;}
}
