<?php
require __DIR__.'/init.php';
require __DIR__.'/mail.php';
require __DIR__.'/activity.php';
$role=$_SESSION['role']??'';
$orderFilters=[
    'all'=>'Všetky', 'unpaid'=>'Nezaplatené', 'overdue'=>'Po splatnosti',
    'paid'=>'Zaplatené', 'pending'=>'Nevydané', 'collected'=>'Vydané'
];
$filter=$_GET['filter']??'all';
if(!is_string($filter)||!isset($orderFilters[$filter]))$filter='all';
$msg='';
$pages=['overview'=>'Prehľad','orders'=>'Objednávky','cancellations'=>'Storná a odstúpenia','pickup'=>'Výdaj','activity'=>'Denník aktivít'];
$page=$_GET['page']??'overview';
if($role!=='admin')$page='pickup';
if(!is_string($page)||!isset($pages[$page]))$page='overview';
if($role==='admin')require_once __DIR__.'/reports.php';
if($post){
    $action=$_POST['action']??'';
    $id=(int)($_POST['id']??0);
    $token=null;
    try{
        if($action==='login'){
            foreach(['admin','volunteer'] as $r){
                if(password_verify($_POST['password'],$config[$r.'_hash'])){
                    session_regenerate_id(true);
                    $_SESSION['role']=$r;
                    logActivity('login');
                    $_SESSION['csrf']=bin2hex(random_bytes(32));
                    header('Location: admin.php');exit;
                }
            }
            sleep(1);
            throw new DomainException('Nesprávne heslo.');
        }
        if($action==='logout'){logActivity('logout');session_destroy();header('Location: admin.php');exit;}
        if(!$role||($role!=='admin'&&!in_array($action,['lookup','collect'],true)))exit;
        if($action==='remind'||$action==='bulk_remind'){
            $bulk=$action==='bulk_remind';
            $result=remindOrder($id,$bulk);
            logActivity($action,$id,match($result){
                'sent'=>'Odoslaná','failed'=>'Neodoslaná','skipped'=>'Preskočená'
            });
            if($bulk){
                header('Content-Type: application/json');
                echo json_encode($result);
                exit;
            }
            $msg="Objednávka #$id · ".match($result){
                'sent'=>'Pripomienka odoslaná.',
                'failed'=>'Pripomienka neodoslaná. Skontrolujte SMTP a platobné údaje.',
                'skipped'=>'Pripomienka preskočená. Skontrolujte stav objednávky a poslednú pripomienku.'
            };
        }elseif($action==='documents'||$action==='document'){
            require_once __DIR__.'/archive.php';
            if($action==='documents')downloadDocumentArchive();
            downloadDocument($id,(string)($_POST['kind']??''));
        }elseif($action==='backup'){
            require_once __DIR__.'/backup.php';
            logActivity('backup');
            downloadShopBackup($db);
        }elseif($action==='test_mail'){
            $page='overview';
            sendTestMail();
            logActivity('test_mail',null,'Odoslaný');
            $msg='SMTP server prijal testovaciu správu. Skontrolujte poštu na adrese '.$config['from'].'.';
        }elseif($action==='collection_list'){
            logActivity('export',null,'Výdajný zoznam');
            printCollectionList();
        }elseif($action==='export'){
            $format=$_POST['format']??'';
            if(!in_array($format,['csv','pdf'],true))throw new DomainException('Neplatný formát.');
            logActivity('export',null,strtoupper($format).(isset($_POST['include_cancelled'])?' vrátane zrušených':' bez zrušených'));
            exportOrders($format,isset($_POST['include_cancelled']));
        }elseif($action==='lookup'||$action==='collect'){
            $page='pickup';
            $code=strtoupper(trim((string)($_POST['code']??'')));
            if(!preg_match('/^[A-F0-9]{16}$/D',$code))throw new DomainException('Neplatný kód. Skúste ho načítať znova.');
            $hash=hash('sha256',$code);
            $match=query('SELECT * FROM orders WHERE token_hash=? AND paid IS NOT NULL AND cancelled IS NULL',[$hash])->fetch();
            if(!$match)throw new DomainException('Neplatný kód.');
            if($match['collected'])throw new DomainException('Už vydané '.$match['collected']);
            if($action==='lookup')logActivity('lookup',$match['id']);
            if($action==='collect'){
                $db->beginTransaction();
                if(!query('UPDATE orders SET collected=NOW() WHERE token_hash=? AND paid IS NOT NULL AND cancelled IS NULL AND collected IS NULL',[$hash])->rowCount())throw new DomainException('Nie je možné vydať.');
                logActivity('collect',$match['id']);
                $db->commit();
                $msg='Vydané. Objednávka #'.$match['id'];
                $_SESSION['pickup_success']=true;
                $_SESSION['restart_camera']=isset($_POST['camera']);
                unset($match);
            }
        }elseif(in_array($action,['resolve','receipt'],true)){
            $w=query('SELECT * FROM withdrawals WHERE id=?',[$id])->fetch();
            if(!$w)throw new DomainException('Oznámenie sa nenašlo.');
            if($action==='receipt'){
                $sent=sendWithdrawal($w);
                logActivity('receipt',$w['order_id'],"Oznámenie #$id · ".($sent?'Odoslané':'Neodoslané'));
                $msg=$sent?'Potvrdenie odoslané.':'E-mail neodoslaný.';
            }else{
                $db->beginTransaction();
                if(query('UPDATE withdrawals SET handled=NOW() WHERE id=? AND handled IS NULL',[$id])->rowCount())
                    logActivity('resolve',$w['order_id'],"Oznámenie #$id");
                $db->commit();
                $msg='Oznámenie vybavené. Objednávka ani platba sa nezmenili.';
            }
        }elseif($action==='product'){
            $_SESSION['inventory_open']=true;
            $db->beginTransaction();
            $products=catalog(true);
            if(snapshot($products)!==($_POST['snapshot']??'')){
                throw new DomainException('Medzitým sa zmenili údaje produktov. Skontrolujte nové hodnoty a skúste znova.');
            }
            foreach(inventory($products) as $sku=>$product){
                $row=$_POST['products'][$sku]??[];
                $price=str_replace(',','.',$row['price']??'');
                if(!preg_match('/^[0-9]{1,5}(\.\d{1,2})?$/D',$price)||$price<=0)
                    throw new DomainException(t($sku).' – neplatná cena.');
                $capacity=null;
                if(isset($product['capacity'])){
                    $capacity=filter_var($row['capacity']??null,FILTER_VALIDATE_INT);
                    $min=$product['ordered'];
                    if($capacity===false||$capacity<$min||$capacity>4294967295)
                        throw new DomainException(t($sku)." – kapacita musí pokryť aspoň $min objednaných kusov.");
                }
                $cents=(int)round($price*100);
                $active=(int)isset($row['active']);
                $changes=[];
                if($cents!=$product['cents'])$changes[]=money($product['cents']).' → '.money($cents);
                if($capacity!==$product['capacity'])$changes[]='Kapacita '.$product['capacity'].' → '.$capacity;
                if($active!=$product['active'])$changes[]=$active?'Predaj zapnutý':'Predaj vypnutý';
                if(!$changes)continue;
                query('UPDATE products SET cents=?,active=?,capacity=? WHERE sku=?',[$cents,$active,$capacity,$sku]);
                logActivity('product',null,t($sku).' · '.implode(' · ',$changes));
            }
            $db->commit();
            $msg='Zmeny boli uložené.';
        }else{
            $db->beginTransaction();
            catalog(true);
            $o=order($id,true);
            if(!$o||$o['cancelled']||$o['collected'])throw new DomainException('Neaktívna objednávka.');
            if($action==='cancel'){
                query('UPDATE orders SET cancelled=NOW() WHERE id=?',[$id]);
                logActivity('cancel',$id);
                $msg='Zrušené.';
            }elseif($action==='paid'||$action==='resend'){
                if($action==='paid'&&$o['paid'])throw new DomainException('Už zaplatené.');
                if($action==='paid'||$o['paid']){
                    $token=strtoupper(bin2hex(random_bytes(8)));
                    if($action==='paid')query('INSERT INTO payment_receipts(order_id) VALUES(?)',[$id]);
                    query('UPDATE orders SET paid=COALESCE(paid,NOW()),token_hash=?,mail_sent=0 WHERE id=?',[hash('sha256',$token),$id]);
                    logActivity($action==='paid'?'paid':'replace',$id);
                }
            }else throw new DomainException('Neplatná akcia.');
            $db->commit();
            if($action!=='cancel'){
                $sent=notifyBuyer(order($id),$token);
                query('UPDATE orders SET mail_sent=? WHERE id=?',[(int)$sent,$id]);
                logActivity($token?'pickup_mail':'resend',$id,$sent?'Odoslaný':'Neodoslaný');
                $msg=$sent?'Odoslané.':'E-mail neodoslaný.'.($token?' Kód na vyzdvihnutie: '.$token:'');
            }
        }
    }catch(DomainException $e){
        if($db->inTransaction())$db->rollBack();
        if($action==='test_mail')logActivity('test_mail',null,'Neodoslaný');
        $msg=$e->getMessage();
        unset($match);
    }
    if(!isset($match)){
        $_SESSION['msg']=$msg;
        $suffix=$page==='orders'&&$filter!=='all'?'&filter='.$filter:'';
        header('Location: admin.php?page='.$page.$suffix,true,303);exit;
    }
}
function snapshot($products){
    return hash('sha256',json_encode($products));
}
function itemsHtml($id){
    foreach(lines($id) as $l)echo '<p>'.$l['qty'].' × '.t($l['sku']).' '.h($l['variant']).' · '.money($l['cents']*$l['qty']).'</p>';
}
?>
<!doctype html><html lang=sk><meta charset=utf-8><meta name=viewport content="width=device-width, initial-scale=1">
<title>Stredoslovenský Geovíkend 2027 • <?=h($pages[$page])?></title><link rel=stylesheet href="shop.css?v=activity1"><?php if($role==='admin'&&$page!=='pickup'):?>
<link rel=stylesheet href="admin.css"><script defer src="admin.js"></script>
<?php endif?><main class=staff><h1>Správa obchodu</h1>
<?php
$success=!empty($_SESSION['pickup_success']);
$restart=$success&&!empty($_SESSION['restart_camera']);
unset($_SESSION['pickup_success'],$_SESSION['restart_camera']);
?>
<?php if(isset($_SESSION['msg'])):?><p role=alert class="<?=$page==='pickup'?($success?'pickup-ok':'pickup-error'):''?>"><?=h($_SESSION['msg'])?></p><?php unset($_SESSION['msg']);endif?>
<form method=post class=row><?php field();if(!$role):?>
<input type=password name=password placeholder=Heslo required><button name=action value=login>Prihlásiť</button></form></main></html>
<?php exit;endif?>
<?php if($role==='admin'):
$pending=query('SELECT COUNT(*) FROM withdrawals WHERE handled IS NULL')->fetchColumn();?>
<nav class=staffnav>
<?php foreach($pages as $key=>$label):?>
<a href="?page=<?=$key?>" <?=$key===$page?'aria-current="page"':''?>><?=$label?><?=$key==='cancellations'&&$pending?' ('.$pending.')':''?></a>
<?php endforeach?>
</nav>
<?php endif?>
<button name=action value=logout>Odhlásiť</button></form>
<?php if($page==='pickup'):?>
<section class=pickup>
<h2>Výdaj</h2>
<?php if(isset($match)):
$nick=json_decode($match['customer'],true)['nick']??'';?>
<p class=pickup-ok role=status>Zaplatené · pripravené na vydanie</p>
<h2>Objednávka #<?=$match['id']?><?=$nick!==''?' · '.h($nick):''?></h2>
<div class=pickup-items><?php itemsHtml($match['id']);?></div>
<form method=post action="?page=pickup"><?php field()?>
<input type=hidden name=code value="<?=h($code)?>">
<?php if(isset($_POST['camera'])):?><input type=hidden name=camera value=1><?php endif?>
<button name=action value=collect>Potvrdiť vydanie</button>
<a href="?page=pickup">Späť bez vydania</a>
</form>
<?php else:?>
<button id=scan type=button data-restart="<?=$restart?'1':'0'?>" hidden>Skenovať QR kód</button>
<dialog id=camera aria-label="Skenovanie QR kódu" aria-describedby="scanGuide">
<video id=preview muted playsinline aria-hidden=true></video>
<p id=scanGuide role=status aria-live=polite></p>
<div id=scanFrame aria-hidden=true></div>
<button type=button id=stop autofocus>Zrušiť</button>
</dialog>
<p id=scanStatus role=status aria-live=polite></p>
<form id=lookup method=post action="?page=pickup"><?php field()?>
<input type=hidden name=action value=lookup>
<label for=pickupCode>Ručné zadanie kódu</label>
<div class=row>
<input id=pickupCode name=code placeholder="Kód na vyzdvihnutie" required autocomplete=off autocapitalize=characters spellcheck=false>
<button>Overiť</button>
</div>
</form>
<script defer src="lib/jsQR.js"></script>
<script defer src="scanner.js?v=2"></script>
<?php endif?>
</section>
<?php elseif($page==='cancellations'):?>
<section><h2>Odstúpenia od zmluvy</h2>
<p>Overte totožnosť a rozsah odstúpenia. Zrušenie objednávky, vrátenie tovaru a platby riešte zvlášť.</p>
<?php $requests=query('SELECT * FROM withdrawals ORDER BY handled IS NULL DESC,id DESC');
if(!$requests->rowCount())echo '<p>Zatiaľ bez odstúpení.</p>';
foreach($requests as $w):?>
<details <?=$w['handled']?'':'open'?>>
<summary>#<?=$w['order_id']?> · <?=h($w['submitted'])?> · <?=$w['handled']?'Vybavené':'Na kontrolu'?> · <?=$w['sent']?'Potvrdené e-mailom':'E-mail neodoslaný'?></summary>
<p><?=nl2br(h(withdrawalReceipt($w)))?></p>
<form method=post class=row data-context="Odstúpenie #<?=$w['id']?> · Objednávka #<?=$w['order_id']?>" onsubmit="return confirm(event.submitter.dataset.message)"><?php field()?>
<input type=hidden name=id value="<?=$w['id']?>">
<button name=action value=receipt data-message="Zákazníkovi znova odošlete potvrdenie o prijatí odstúpenia.">Odoslať potvrdenie</button>
<?php if(!$w['handled']):?><button name=action value=resolve data-message="Oznámenie označíte ako vybavené. Objednávka a platba sa nezmenia.">Označiť ako vybavené</button><?php endif?>
</form></details>
<?php endforeach?></section>
<?php elseif($page==='activity'): activityPage();?>
<?php elseif($page==='overview'): salesOverview();?>
<section><details>
<summary>Záloha databázy</summary>
<p>Záloha obsahuje produkty, všetky objednávky vrátane zrušených, položky objednávok, odstúpenia od zmluvy, denník aktivít a PDF doklady. Neobsahuje konfiguráciu ani súbory obchodu.</p>
<p><strong>Súbor obsahuje osobné údaje.</strong> Uložte ho na bezpečné miesto. Obnovujte iba do prázdnej databázy.</p>
<form method=post><?php field()?>
<button name=action value=backup>Stiahnuť zálohu (.sql)</button>
</form>
</details></section>
<section><details>
<summary>Test odosielania e-mailov a PAY by square</summary>
<?php if(!statusBaseUrl()):?>
<p role=alert>Ak chcete do e-mailov pridávať odkazy na stav objednávky, nastavte v config.php položku shop_url na HTTPS adresu obchodu.</p>
<?php endif?>
<?php if($problem=smtpProblem()):?>
<p><?=h($problem)?></p>
<?php else:?>
<form method=post class=row><?php field()?>
<span>Odosielateľ aj príjemca: <?=h($config['from'])?></span>
<button name=action value=test_mail>Odoslať testovací e-mail</button>
</form>
<?php endif?>
<?php if(!empty($config['iban'])&&!paymentIban()):?>
<p role=alert>IBAN v config.php nemá platný formát alebo kontrolný súčet. Platobné pokyny sa neodošlú.</p>
<?php elseif(empty($config['beneficiary'])||empty($config['iban'])):?>
<p>Na odosielanie objednávok s platobnými údajmi doplňte v config.php príjemcu platby (beneficiary) a IBAN.</p>
<?php elseif($sample=paymentQr(['id'=>3,'total'=>100,'paid'=>null,'cancelled'=>null])):?>
<details><summary>Test PAY by square</summary>
<p>Ukážka bez objednávky. Skontrolujte údaje v bankovej aplikácii, platbu nepotvrdzujte.</p>
<p><?=h($config['beneficiary'])?> · <?=h(paymentIban())?> · 1,00 € · VS <?=variableSymbol(3)?></p>
<?=paymentImage('data:image/png;base64,'.base64_encode($sample))?>
</details>
<?php else:?>
<p role=alert>PAY by square nie je k dispozícii. Skontrolujte priečinok vendor, súbor pay-frame.rgb.gz a údaje príjemcu.</p>
<?php endif?>
</details></section>
<section><details id="inventory"  <?=!empty($_SESSION['inventory_open'])?'open':''?>>
<summary>Ceny a dostupnosť</summary>
<details class=hint><summary>Čo znamená kapacita?</summary>Kapacita zahŕňa aj objednané a vydané kusy. Pár odpočíta jeden kus z každej farby. Zrušením objednávky sa kusy uvoľnia.</details>
<?php
unset($_SESSION['inventory_open']);
$db->beginTransaction();
$products=catalog();
$rows=inventory($products);
$db->commit();
?>
<form method=post><?php field()?>
<input type=hidden name=snapshot value="<?=snapshot($products)?>">
<input type=hidden name=action value=product>
<div class=tablewrap><table>
<thead><tr><th>Produkt</th><th>Cena (€)</th><th>Kapacita</th><th>Objednané</th><th>Voľné</th><th>V predaji</th></tr></thead>
<tbody>
<?php foreach(['silver','copper','pair','swg','shirt'] as $sku):$r=$rows[$sku];?>
<tr><th scope=row><?=t($sku)?></th>
<td><label><input aria-label="<?=t($sku)?> – cena" type=number min=.01 max=99999.99 step=.01 name="products[<?=$sku?>][price]" required value="<?=number_format($r['cents']/100,2,'.','')?>"></label></td>
<td><?php if(isset($r['capacity'])):?><label><input aria-label="<?=t($sku)?> – kapacita" type=number name="products[<?=$sku?>][capacity]" min="<?=$r['ordered']?>" max=4294967295 value="<?=$r['capacity']?>" required></label><?php else:?><?=$sku==='pair'?'Zdieľaná':'∞'?><?php endif?></td>
<td><?=$r['ordered']?></td><td><?=$r['available']??'∞'?></td>
<td><label><input aria-label="<?=t($sku)?> – v predaji" type=checkbox name="products[<?=$sku?>][active]" <?=$r['active']?'checked':''?>></label></td>
</tr><?php endforeach?>
</tbody></table></div>
<div class=row><small hidden>Neuložené zmeny</small><button>Uložiť zmeny</button></div>
</form></details></section>
<script>
const inventory=document.querySelector('#inventory');
for(const form of inventory.querySelectorAll('form')){
    const update=()=>{
        let dirty=false;
        for(const input of form.querySelectorAll('input:not([type=hidden])')){
            const changed=input.type==='checkbox'?input.checked!==input.defaultChecked:
                input.value===''||input.valueAsNumber!==Number(input.defaultValue);
            input.closest('label').classList.toggle('changed',changed);
            dirty ||= changed;
        }
        form.querySelector('small').hidden=!dirty;
    };
    form.addEventListener('input',update);
    form.addEventListener('submit',()=>form.dataset.saving='1');
    window.addEventListener('pageshow',()=>{delete form.dataset.saving;update()});
}
window.addEventListener('beforeunload',event=>{
    if(inventory.querySelector('form:not([data-saving]) .changed')){
        event.preventDefault();
        event.returnValue=true;
    }
});
</script>
<?php endif?>
<?php if($role==='admin'&&in_array($page,['orders','cancellations'],true)):
$cancelled=$page==='cancellations';
$today=date('Y-m-d');?>
<div class=row>
<h2><?=$cancelled?'Zrušené objednávky':'Objednávky'?></h2>
<?php if(!$cancelled):?>
<details class=actions><summary>Exportovať</summary>
<form method=post><?php field()?>
<button type=button onclick="document.querySelector('#export').showModal()">Objednávky (CSV / PDF)</button>
<button name=action value=documents>Všetky doklady (ZIP)</button>
<button name=action value=collection_list>Výdajný zoznam na tlač</button>
</form></details>
<?php
$targets=query('SELECT id,email,due,total FROM orders WHERE paid IS NULL AND cancelled IS NULL
    AND collected IS NULL AND due < ? AND (reminder_sent IS NULL OR reminder_sent < ?) ORDER BY due,id',[$today,$today])->fetchAll();
?>
<button class=warn type=button onclick="document.getElementById('reminders').showModal()" <?=$targets?'':'disabled'?>>Pripomenúť po splatnosti (<?=count($targets)?>)</button>
<dialog id=reminders aria-labelledby=reminderTitle>
<h2 id=reminderTitle>Pripomienky platby</h2>
<p>Pred odoslaním skontrolujte platby v banke.</p><details class=hint open><summary>Kto dostane pripomienku?</summary>Zoznam zahŕňa všetky neuhradené objednávky po splatnosti bez ohľadu na filtre. Každej objednávke pošleme najviac jednu pripomienku denne.</details>
<ol style="max-height:35vh;overflow:auto;overflow-wrap:anywhere">
<?php foreach($targets as $target):?>
<li data-id="<?=$target['id']?>">#<?=$target['id']?> · <?=h($target['email'])?> · <?=money($target['total'])?> · splatnosť <?=$target['due']?> <b></b></li>
<?php endforeach?>
</ol>
<p role=status>Počas odosielania nechajte stránku otvorenú.</p>
<div class=row><?php field()?>
<button type=button id=closeReminders>Zavrieť</button>
<button type=button id=sendReminders>Odoslať pripomienky (<?=count($targets)?>)</button>
</div>
</dialog>
<script src="reminders.js" defer></script>
<dialog id=export aria-labelledby=exportTitle>
<h2 id=exportTitle>Export objednávok</h2>
<p>Export zahŕňa celý zoznam bez ohľadu na filter a vyhľadávanie.</p>
<form method=post>
<?php field()?>
<input type=hidden name=action value=export>
<fieldset><legend>Formát</legend>
<label><input type=radio name=format value=csv checked> CSV</label>
<label><input type=radio name=format value=pdf> PDF</label>
</fieldset>
<p><label><input type=checkbox name=include_cancelled> Zahrnúť aj zrušené objednávky</label></p>
<div class=row><button type=button onclick="this.closest('dialog').close()">Zavrieť</button>
<button>Exportovať</button></div>
</form>
</dialog>
<?php endif?></div>
<div class=order-tools>
<?php if(!$cancelled):?>
<div class=filters role=group aria-label="Filter objednávok">
<?php foreach($orderFilters as $key=>$label):?>
<button type=button data-filter="<?=$key?>" aria-pressed="<?=$filter===$key?'true':'false'?>"><?=$label?> <span></span></button>
<?php endforeach?>
</div>
<?php endif?>
<div class=row>
<input type=search id=orderSearch placeholder="Číslo, meno, GC nick, e-mail…" aria-label="Hľadať v objednávkach">
<span id=orderCount role=status></span>
<button type=button id=clearOrders hidden>Zrušiť filtre</button>
</div>
</div>
<?php

$archived=[];
foreach(query('SELECT order_id,kind FROM order_documents') as $doc)$archived[$doc['order_id']][$doc['kind']]=true;
$orders=query('SELECT * FROM orders WHERE cancelled IS '.($cancelled?'NOT NULL ORDER BY cancelled DESC,id DESC':'NULL ORDER BY id DESC'));
foreach($orders as $o):
$c=json_decode($o['customer'],true);
$overdue=!$cancelled&&!$o['paid']&&$o['due']<$today;
$states=['all',$o['paid']?'paid':'unpaid',$o['collected']?'collected':'pending'];
if($overdue)$states[]='overdue';
?>
<article data-states="<?=implode(' ',$states)?>"><section><div class=order-info>
<div class=card-title><h2>#<?=$o['id']?> · <?=h($c['nick']?:$c['name'])?></h2><strong><?=money($o['total'])?></strong></div>
<div class=badges>
<?php if($cancelled):?><span class=cancelled>Zrušené</span><?php endif?>
<?php if($o['paid']):?><span class=paid>Zaplatené</span>
<?php elseif($overdue):?><span class=overdue>Po splatnosti</span>
<?php else:?><span class=unpaid><?=$cancelled?'Nezaplatené':'Čaká na platbu'?></span><?php endif?>
<?php if(!$cancelled):?><span class="<?=$o['collected']?'collected':'pending'?>"><?=$o['collected']?'Vydané':'Nevydané'?></span>
<?php elseif($o['paid']):?><b>Preveriť vrátenie platby</b><?php endif?>
<?php if(!$o['mail_sent']):?><span class=overdue>E-mail neodoslaný</span><?php endif?>
</div>
<div class=meta><?=h($o['created'])?> · <?=h($o['email'])?><br>
<b>VS <?=variableSymbol($o['id'])?></b> · Splatnosť <?=date('d.m.Y',strtotime($o['due']))?></div>
<?php if($o['reminder_sent']):?><p>Posledná pripomienka · <?=h($o['reminder_sent'])?> · Celkom odoslaných: <?=$o['reminder_count']?></p><?php endif?>
<details><summary>Podrobnosti objednávky</summary>
GC<?=variableSymbol($o['id'])?> · <?=$o['mail_sent']?'E-mail odoslaný':'E-mail neodoslaný'?>
<?php foreach(['paid'=>'Zaplatené','collected'=>'Vydané','cancelled'=>'Zrušené'] as $key=>$label)if($o[$key])echo ' · '.$label.' '.h($o[$key]);?><br><?=h(implode(' · ',$c))?><?php itemsHtml($o['id']);?></details></div>
<div class=card-footer><form method=post class=documents>
<a href="<?=h(statusPath($o,$o['lang']))?>">Stav objednávky ↗</a>
<?php field()?>
<input type=hidden name=action value=document><input type=hidden name=id value="<?=$o['id']?>">
<?php foreach(['invoice'=>'Predfaktúra','receipt'=>'Pokladničný doklad'] as $kind=>$label):
if($kind==='receipt'&&!$o['paid'])continue;
$missing=empty($archived[$o['id']][$kind]);?>
<button name=kind value="<?=$kind?>" <?php if($missing):?>onclick="return confirm('Doklad v archíve chýba. Vytvoriť a uložiť PDF z údajov objednávky a aktuálnych nastavení? Môže sa líšiť od pôvodného dokladu.')"<?php endif?>>
<?=$label?><?=$missing?' · Vytvoriť PDF':''?></button>
<?php endforeach?>
</form>
<?php if(!$o['collected']&&!$o['cancelled']):?>
<form method=post class=operations data-context="#<?=$o['id']?> · <?=h($c['nick']?:$c['name'])?> · <?=money($o['total'])?>" onsubmit="return confirm(event.submitter.dataset.message)">
<?php field();?><input type=hidden name=id value="<?=$o['id']?>">
<?php if(!$o['paid']):?><button name=action value=paid data-message="Skontrolujte pripísanie platby s VS <?=variableSymbol($o['id'])?> v banke. Zákazníkovi odošlete pokladničný doklad a kód na vyzdvihnutie.">Označiť ako zaplatené</button><?php endif?>
<details class=actions><summary>Ďalšie</summary><div>
<?php if(!$o['paid']):?>
<button class=warn name=action value=remind data-message="Skontrolujte platbu v banke. Zákazníkovi odošlete pripomienku s platobnými údajmi a predfaktúrou." <?=$o['reminder_sent']>=$today?'disabled':''?>>Pripomenúť platbu</button>
<button name=action value=resend data-message="Zákazníkovi znova odošlete potvrdenie objednávky s predfaktúrou.">Znova odoslať e-mail</button>
<?php else:?>
<button class=warn name=action value=resend data-message="Pôvodný kód okamžite prestane platiť. Zákazníkovi odošlete nový kód a pokladničný doklad.">Nahradiť kód a odoslať</button>
<?php endif?>
<button class=danger name=action value=cancel data-message="Rezervované produkty sa vrátia do dostupných zásob. Zrušenie je nevratné.<?=$o['paid']?' Platba sa nevráti automaticky. Vrátenie vybavte osobitne.':''?>">Zrušiť objednávku</button>
<details class=hint><summary>Čo sa zmení?</summary><?=$o['paid']?'Nový kód zneplatní pôvodný. ':''?>Zrušenie uvoľní zásoby. Peniaze sa nevrátia automaticky.</details>
</div></details></form><?php endif?></div>
</section></article><?php endforeach?>
<script>
const search=document.getElementById('orderSearch');
const reset=document.getElementById('clearOrders');
const filters=[...document.querySelectorAll('[data-filter]')];
const normalize=value=>value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
const orders=[...document.querySelectorAll('article[data-states]')].map(card=>({
    card,states:card.dataset.states.split(' '),
    text:normalize(card.querySelector('.order-info').textContent)
}));
let selected=filters.find(button=>button.getAttribute('aria-pressed')==='true')?.dataset.filter??'all';
function showOrders(){
    const term=normalize(search.value.trim());
    const counts={};
    for(const {card,states,text} of orders){
        const matches=text.includes(term);
        if(matches)for(const state of states)counts[state]=(counts[state]??0)+1;
        card.hidden=!matches||!states.includes(selected);
    }
    for(const button of filters){
        button.setAttribute('aria-pressed',String(button.dataset.filter===selected));
        button.querySelector('span').textContent=counts[button.dataset.filter]??0;
    }
    const shown=counts[selected]??0;
    document.getElementById('orderCount').textContent=shown?'Zobrazené: '+shown+' z '+orders.length:'Žiadne objednávky.';
    reset.hidden=!term&&selected==='all';
}
function selectFilter(value){
    selected=value;
    const url=new URL(location.href);
    if(value==='all')url.searchParams.delete('filter');
    else url.searchParams.set('filter',value);
    history.replaceState(null,'',url);
    showOrders();
}
for(const button of filters)button.addEventListener('click',()=>selectFilter(button.dataset.filter));
search.addEventListener('input',showOrders);
reset.addEventListener('click',()=>{search.value='';selectFilter('all');search.focus()});
window.addEventListener('pageshow',showOrders);
showOrders();
</script>
<?php endif?></main></html>
