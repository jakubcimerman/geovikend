<?php
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Common\ErrorCorrectionLevel;
use PHPMailer\PHPMailer\PHPMailer;

function pickupPng(string $code,int $id,string $lang): string {
    // 720×1040 ticket followed by six 60px labels and a row of 36×60 glyphs.
    $art=gzdecode(file_get_contents(__DIR__.'/pickup.rgb.gz'));
    if(strlen($art)!==720*1460*3)throw new RuntimeException('Invalid pickup artwork');
    $matrix=Encoder::encode($code,ErrorCorrectionLevel::Q())->getMatrix();
    $size=$matrix->getWidth();
    $scale=intdiv(528,$size+8);
    $left=intdiv(720-$size*$scale,2);
    $top=$left+140;
    $label=array_search($lang,LANGS,true);
    $number='#'.$id;
    $pixels='';
    for($y=0;$y<1040;$y++){
        $line=substr($art,$y*2160,2160);
        if($y>=$top&&$y<$top+$size*$scale){
            if(($y-$top)%$scale===0){
                $row='';
                for($x=0;$x<$size;$x++)
                    $row.=str_repeat($matrix->get($x,intdiv($y-$top,$scale))?"\0":"\xff",3*$scale);
            }
            $line=substr_replace($line,$row,$left*3,strlen($row));
        }
        if($y>=826&&$y<886){
            $line=substr_replace($line,substr($art,(1040+$label*60+$y-826)*2160,1080),120,1080);
        }
        foreach([[$number,826,684-36*strlen($number)],[$code,915,42]] as [$text,$start,$pos]){
            if($y<$start||$y>=$start+60)continue;
            for($i=0;$i<strlen($text);$i++){
                if($start===915&&$i&&$i%4===0)$pos+=20;
                $offset=(1400+$y-$start)*2160+strpos('0123456789ABCDEF#',$text[$i])*108;
                $line=substr_replace($line,substr($art,$offset,108),$pos*3,108);
                $pos+=36;
            }
        }
        $pixels.="\0".$line;
    }
    return rgbPng(720,1040,$pixels);
}

$words+=[
'orderSubject'=>'Potvrdenie objednávky č. %s|Order confirmation #%s|Potvrzení objednávky č. %s|Bestellbestätigung Nr. %s|Potwierdzenie zamówienia nr %s|Rendelés visszaigazolása – #%s',
'paidSubject'=>'Potvrdenie platby za objednávku č. %s|Payment confirmed for order #%s|Potvrzení platby za objednávku č. %s|Zahlungsbestätigung für Bestellung Nr. %s|Potwierdzenie płatności za zamówienie nr %s|Fizetés visszaigazolása – #%s',
'dueSubject'=>'Pripomienka platby za objednávku č. %s|Payment reminder for order #%s|Připomenutí platby za objednávku č. %s|Zahlungserinnerung für Bestellung Nr. %s|Przypomnienie o płatności za zamówienie nr %s|Fizetési emlékeztető – #%s',
'orderTitle'=>'Ďakujeme za vašu objednávku!|Thank you for your order!|Děkujeme za vaši objednávku!|Vielen Dank für Ihre Bestellung!|Dziękujemy za zamówienie!|Köszönjük a rendelését!',
'orderIntro'=>'Ďakujeme za váš nákup a podporu Stredoslovenského Geovíkendu 2027!|Thank you for shopping with us and supporting Stredoslovenský Geovíkend 2027!|Děkujeme za nákup a podporu Stredoslovenského Geovíkendu 2027!|Danke für Ihren Einkauf und Ihre Unterstützung für den Stredoslovenský Geovíkend 2027!|Dziękujemy za zakup i wsparcie wydarzenia Stredoslovenský Geovíkend 2027!|Köszönjük, hogy vásárlásával támogatja a Stredoslovenský Geovíkend 2027 rendezvényt!',
'orderReceived'=>'Vašu objednávku sme prijali. Prosíme vás o úhradu bankovým prevodom podľa údajov uvedených nižšie. Predfaktúru nájdete v prílohe.|We have received your order. Please pay by bank transfer using the details below. Your pro forma invoice is attached.|Vaši objednávku jsme přijali. Prosíme o úhradu bankovním převodem podle údajů níže. Zálohovou fakturu najdete v příloze.|Wir haben Ihre Bestellung erhalten. Bitte überweisen Sie den Betrag mit den unten stehenden Angaben. Die Proformarechnung finden Sie im Anhang.|Otrzymaliśmy zamówienie. Prosimy o przelew zgodnie z poniższymi danymi. Faktura pro forma jest w załączniku.|Rendelését megkaptuk. Kérjük, utalja át az összeget az alábbi adatok alapján. A díjbekérőt mellékeltük.',
'mailDetails'=>'Platobné údaje|Payment details|Platební údaje|Zahlungsdaten|Dane do przelewu|Fizetési adatok',
'mailVS'=>'Variabilný symbol|Variable symbol|Variabilní symbol|Variables Symbol|Symbol zmienny|Változó azonosító',
'mailNext'=>'Čo bude nasledovať?|What happens next?|Co bude následovat?|Wie geht es weiter?|Co dalej?|Mi történik ezután?',
'mailVerify'=>'Po pripísaní a overení platby vám pošleme potvrdenie o úhrade a QR kód na vyzdvihnutie objednávky.|Once we verify your payment, we’ll email you a confirmation and a pickup QR code.|Po připsání a ověření platby vám pošleme potvrzení o úhradě a QR kód k vyzvednutí objednávky.|Nach Prüfung des Zahlungseingangs senden wir Ihnen eine Bestätigung und einen QR-Code zur Abholung.|Po zaksięgowaniu i sprawdzeniu wpłaty wyślemy potwierdzenie i kod QR do odbioru zamówienia.|A befizetés ellenőrzése után e-mailben elküldjük a visszaigazolást és az átvételhez szükséges QR-kódot.',
'mailManual'=>'Platby kontrolujeme ručne, preto môže potvrdenie chvíľu trvať.|We check transfers manually, so confirmation may take a little time.|Platby kontrolujeme ručně, proto může potvrzení chvíli trvat.|Wir prüfen Zahlungen manuell. Die Bestätigung kann daher etwas dauern.|Wpłaty sprawdzamy ręcznie, więc potwierdzenie może chwilę potrwać.|A befizetéseket kézzel ellenőrizzük, ezért a visszaigazolás eltarthat egy ideig.',
'mailWhere'=>'Objednávku si vyzdvihnete osobne na MEGA evente v Banskej Bystrici <b>29. mája 2027</b>.|Collect your order in person at the MEGA event in Banská Bystrica on <b>29 May 2027</b>.|Objednávku si vyzvednete osobně na MEGA eventu v Banské Bystrici <b>29. května 2027</b>.|Holen Sie Ihre Bestellung am <b>29. Mai 2027</b> persönlich beim MEGA-Event in Banská Bystrica ab.|Zamówienie odbierzesz osobiście na wydarzeniu MEGA w Bańskiej Bystrzycy <b>29 maja 2027 r.</b>|Rendelését személyesen veheti át a besztercebányai MEGA rendezvényen <b>2027. május 29-én</b>.',
'mailContact'=>'Ak ste si nič neobjednali, neplaťte. Ak máte otázky, napíšte nám na %s.|If you didn’t place this order, please don’t pay. For questions, email us at %s.|Pokud jste si nic neobjednali, neplaťte. S dotazy nám napište na %s.|Wenn Sie nichts bestellt haben, zahlen Sie bitte nicht. Bei Fragen schreiben Sie an %s.|Jeśli nie składasz tego zamówienia, nie płać. W razie pytań napisz na %s.|Ha nem Ön rendelt, ne fizessen. Kérdéseivel forduljon hozzánk e-mailben: %s.',
'mailSee'=>'Tešíme sa na vás!|See you there!|Těšíme se na vás!|Wir freuen uns auf Sie!|Do zobaczenia!|Várjuk szeretettel!',
'paidTitle'=>'Vaša platba bola prijatá!|We’ve received your payment!|Vaše platba byla přijata!|Ihre Zahlung ist eingegangen!|Otrzymaliśmy płatność!|Megérkezett a befizetése!',
'paidIntro'=>'Ďakujeme za úhradu objednávky č. %s. Prijali sme vašu platbu vo výške <b>%s</b>. Pokladničný doklad nájdete v prílohe.|Thank you for paying for order #%s. We received <b>%s</b>. Your receipt is attached.|Děkujeme za úhradu objednávky č. %s. Přijali jsme platbu ve výši <b>%s</b>. Doklad najdete v příloze.|Vielen Dank für die Zahlung für Bestellung Nr. %s. Wir haben <b>%s</b> erhalten. Der Beleg ist im Anhang.|Dziękujemy za opłacenie zamówienia nr %s. Otrzymaliśmy <b>%s</b>. Potwierdzenie wpłaty jest w załączniku.|Köszönjük a(z) %s. számú rendelés kifizetését. A beérkezett összeg <b>%s</b>. A bizonylatot mellékeltük.',
'mailPickup'=>'Vyzdvihnutie objednávky|Order pickup|Vyzvednutí objednávky|Bestellung abholen|Odbiór zamówienia|Rendelés átvétele',
'mailShow'=>'Pri prevzatí ukážte organizátorom QR kód alebo nadiktujte kód uvedený pod ním.|Show the organisers the QR code or read out the code below it.|Při převzetí ukažte organizátorům QR kód nebo nadiktujte kód uvedený pod ním.|Zeigen Sie bei der Abholung den QR-Code oder lesen Sie den Code darunter vor.|Przy odbiorze pokaż organizatorom kod QR lub podaj kod widoczny pod nim.|Átvételkor mutassa meg a szervezőknek a QR-kódot, vagy diktálja be az alatta látható kódot.',
'mailSave'=>'Uložte si lístok do telefónu alebo si ho vytlačte. <b>Kód nezdieľajte.</b> Umožňuje prevziať vašu objednávku.|Save the ticket to your phone or print it. <b>Keep the code private.</b> Anyone with it can collect your order.|Uložte si lístek do telefonu nebo si ho vytiskněte. <b>Kód nesdílejte.</b> Umožňuje převzít vaši objednávku.|Speichern Sie das Ticket auf Ihrem Handy oder drucken Sie es aus. <b>Geben Sie den Code nicht weiter.</b> Damit kann Ihre Bestellung abgeholt werden.|Zapisz bilet w telefonie lub go wydrukuj. <b>Nie udostępniaj kodu.</b> Pozwala on odebrać zamówienie.|Mentse a jegyet a telefonjára vagy nyomtassa ki. <b>Ne ossza meg a kódot.</b> A kód birtokában bárki átveheti rendelését.',
'paidBye'=>'Ďakujeme za podporu a tešíme sa na stretnutie v Banskej Bystrici!|Thank you for your support. See you in Banská Bystrica!|Děkujeme za podporu a těšíme se na setkání v Banské Bystrici!|Vielen Dank für Ihre Unterstützung. Bis bald in Banská Bystrica!|Dziękujemy za wsparcie i do zobaczenia w Bańskiej Bystrzycy!|Köszönjük a támogatást, találkozunk Besztercebányán!',
'dueIntro'=>'Platbu za objednávku č. %s zatiaľ neevidujeme. Ak ste už zaplatili, túto správu môžete ignorovať. Platby kontrolujeme ručne.|We haven’t recorded payment for order #%s yet. If you have already paid, please ignore this message. We check payments manually.|Platbu za objednávku č. %s zatím neevidujeme. Pokud jste už zaplatili, tuto zprávu můžete ignorovat. Platby kontrolujeme ručně.|Für Bestellung Nr. %s ist noch keine Zahlung verbucht. Falls Sie bereits bezahlt haben, ignorieren Sie bitte diese Nachricht. Wir prüfen Zahlungen manuell.|Nie odnotowaliśmy jeszcze wpłaty za zamówienie nr %s. Jeśli płatność została już dokonana, zignoruj tę wiadomość. Wpłaty sprawdzamy ręcznie.|A(z) %s. rendeléshez még nem rögzítettünk befizetést. Ha már fizetett, hagyja figyelmen kívül ezt az üzenetet. A befizetéseket kézzel ellenőrizzük.',
'duePay'=>'Ak ste ešte nezaplatili, prosíme vás o úhradu bankovým prevodom. Predfaktúru nájdete v prílohe.|If you haven’t paid yet, please pay by bank transfer. Your pro forma invoice is attached.|Pokud jste ještě nezaplatili, prosíme o úhradu bankovním převodem. Zálohovou fakturu najdete v příloze.|Falls Sie noch nicht bezahlt haben, überweisen Sie bitte den Betrag. Die Proformarechnung ist im Anhang.|Jeśli zamówienie nie zostało opłacone, prosimy o przelew. Faktura pro forma jest w załączniku.|Ha még nem fizetett, kérjük, utalja át az összeget. A díjbekérőt mellékeltük.',
'mailStatus'=>'Zobraziť stav objednávky|View order status|Zobrazit stav objednávky|Bestellstatus anzeigen|Sprawdź status zamówienia|Rendelés állapotának megtekintése',
'mailTeam'=>'Organizačný tím Stredoslovenského Geovíkendu 2027|Stredoslovenský Geovíkend 2027 organising team|Organizační tým Stredoslovenského Geovíkendu 2027|Organisationsteam Stredoslovenský Geovíkend 2027|Organizatorzy Stredoslovenskiego Geovíkendu 2027|A Stredoslovenský Geovíkend 2027 szervezői',
];

function composeOrderMail(PHPMailer $m,array $o,?string $token,bool $reminder): void {
    global $config,$lang;
    $id=$o['id'];
    $amount=money($o['total']);
    $contact=h(publicEmail());
    $subject=$token?'paidSubject':($reminder?'dueSubject':'orderSubject');
    $m->Subject='Stredoslovenský Geovíkend 2027 – '.sprintf(t($subject),$id);
    $header='';
    if(is_readable(__DIR__.'/mail-header.jpg')){
        $m->addEmbeddedImage(__DIR__.'/mail-header.jpg','event-header','mail-header.jpg','base64','image/jpeg');
        $header='<img src="cid:event-header" width="600" alt="Stredoslovenský Geovíkend 2027" style="display:block;width:100%;height:auto">';
    }
    $body='<h1 style="font-size:26px;line-height:1.2">'.t($token?'paidTitle':($reminder?'reminder':'orderTitle')).'</h1>';
    if($token){
        $body.=sprintf(t('paidIntro'),$id,$amount).'<h2>'.t('mailPickup').'</h2>'.t('mailWhere').'<p>'.t('mailShow').'</p>';
        $ticket=pickupPng($token,$id,$lang);
        $name='Stredoslovensky-Geovikend-'.$id.'.png';
        $m->addStringEmbeddedImage($ticket,'ticket',$name,'base64','image/png');
        $m->addStringAttachment($ticket,$name,'base64','image/png');
        $body.='<div style="text-align:center"><img src="cid:ticket" alt="'.t('code').'" width="302" style="max-width:100%;height:auto;border-radius:14px">'
            .'<p><b>'.t('code').'<br>'.h($token).'</b></p></div>'.t('mailSave');
    }elseif($reminder){
        $body.=sprintf(t('dueIntro'),$id).'<p>'.t('duePay').'</p>';
    }else{
        $body.=t('orderIntro').'<p>'.t('orderReceived').'</p>';
    }
    $body.='<h2>'.t('done').($lang==='sk'?' č. ':' #').$id.'</h2><table style="width:100%;border-collapse:collapse;font-size:15px">';
    $cell='style="padding:10px 0;border-bottom:1px solid #dedacc"';
    foreach(lines($id) as $line){
        $variant='';
        if($line['sku']==='shirt'&&$line['variant']){
            [$cut,$size]=explode('-',$line['variant'],2);
            $variant=' · '.t($cut).' '.h($size);
        }
        $body.='<tr><td '.$cell.'>'.$line['qty'].' × '.t($line['sku']).$variant.'</td><td align="right" '.$cell.'>'.money($line['qty']*$line['cents']).'</td></tr>';
    }
    $body.='<tr><td '.$cell.'><b>'.t('total').'</b></td><td align="right" '.$cell.'><b>'.$amount.'</b></td></tr></table>';
    if(!$token){
        $body.='<h2>'.t('mailDetails').'</h2><div style="padding:16px;background:#fff5e0;border-left:4px solid #f39945;border-radius:5px">';
        foreach([t('payee')=>$config['beneficiary'],'IBAN'=>trim(chunk_split(paymentIban(),4,' ')),t('paymentAmount')=>$amount,
            t('mailVS')=>variableSymbol($id),t('dueDate')=>date('j. n. Y',strtotime($o['due']))] as $label=>$value){
            $body.='<b>'.$label.':</b> '.h($value).'<br>';
        }
        $body.='</div>';
        if($png=paymentQr($o)){
            $m->addStringEmbeddedImage($png,'payment','PAY-by-square.png','base64','image/png');
            $body.='<div style="text-align:center">'.paymentImage('cid:payment').'</div>';
        }
        if(!$reminder)$body.='<h2>'.t('mailNext').'</h2>'.t('mailVerify').' '.t('mailManual').'<p>'.t('mailWhere').'</p>';
    }
    $url='';
    if($base=statusBaseUrl()){
        $url=$base.statusPath($o,$lang);
        $body.='<p><a style="display:inline-block;background:#123b30;color:white;padding:12px 20px;border-radius:10px;text-decoration:none;font-weight:bold" href="'.h($url).'">'.t('mailStatus').' →</a></p><small>'.t('statusPrivate').'</small>';
    }
    $body.='<p>'.($token?t('paidBye'):($reminder?t('mailVerify'):sprintf(t('mailContact'),$contact).'</p><p>'.t('mailSee'))).'</p>';
    $footer=t('mailTeam').'<br>'.$contact.'<br><br>'.nl2br(h($config['seller']));
    $body=str_replace('<h2>','<h2 style="font-size:18px;margin:24px 0 8px">',$body);
    $m->Body='<div style="background:#e8e7dd;padding:12px 0"><div style="max-width:600px;margin:auto;background:white;color:#123b30;font:16px/1.5 Arial,sans-serif">'
        .$header.'<div style="padding:10px 5% 25px">'.$body.'</div><div style="background:#123b30;color:#fff4d8;text-align:center;padding:22px;font-size:14px">'.$footer.'</div></div></div>';
    $plain=str_replace(['</a>','</td>'],[$url,'  '],$body.'<br>'.$footer);
    $plain=preg_replace('~<br\s*/?>|</?(?:h1|h2|p|div|tr|table)\b[^>]*>~i',"\n",$plain);
    $m->AltBody=trim(preg_replace("/\n{3,}/","\n\n",html_entity_decode(strip_tags($plain),ENT_QUOTES|ENT_HTML5,'UTF-8')));
}
