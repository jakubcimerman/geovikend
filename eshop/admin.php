<?php
require __DIR__.'/init.php';
require __DIR__.'/mail.php';
$role=$_SESSION['role']??'';
$msg='';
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
                    $_SESSION['csrf']=bin2hex(random_bytes(32));
                    header('Location: admin.php');exit;
                }
            }
            sleep(1);
            throw new DomainException('Nesprávne heslo.');
        }
        if($action==='logout'){session_destroy();header('Location: admin.php');exit;}
        if(!$role||($role!=='admin'&&!in_array($action,['lookup','collect'],true)))exit;
        if($action==='lookup'||$action==='collect'){
            $hash=hash('sha256',strtoupper(trim($_POST['code'])));
            $match=query('SELECT * FROM orders WHERE token_hash=? AND paid IS NOT NULL AND cancelled IS NULL',[$hash])->fetch();
            if(!$match)throw new DomainException('Neplatný kód.');
            if($match['collected'])throw new DomainException('Už vydané '.$match['collected']);
            if($action==='collect'){
                if(!query('UPDATE orders SET collected=NOW() WHERE token_hash=? AND paid IS NOT NULL AND cancelled IS NULL AND collected IS NULL',[$hash])->rowCount())throw new DomainException('Nie je možné vydať.');
                unset($match);
                $msg='Vydané.';
            }
        }elseif($action==='product'){
            $price=str_replace(',','.',$_POST['price']);
            if(!preg_match('/^[0-9]{1,5}(\.\d{1,2})?$/D',$price)||$price<=0)throw new DomainException('Neplatná cena.');
            $delta=filter_var($_POST['delta']??0,FILTER_VALIDATE_INT);
            if($delta===false||abs($delta)>10000)throw new DomainException('Neplatná zmena zásob.');
            query('UPDATE products SET cents=?,active=?,stock=CAST(stock AS SIGNED)+? WHERE sku=? AND (stock IS NULL OR CAST(stock AS SIGNED)+?>=0)',[(int)round($price*100),(int)isset($_POST['active']),$delta,$_POST['sku'],$delta]);
            $msg='Skontrolujte aktuálne hodnoty nižšie.';
        }else{
            $db->beginTransaction();
            catalog(true);
            $o=order($id,true);
            if(!$o||$o['cancelled']||$o['collected'])throw new DomainException('Neaktívna objednávka.');
            if($action==='cancel'){
                query('UPDATE orders SET cancelled=NOW() WHERE id=?',[$id]);
                foreach(demand(lines($id)) as $sku=>$qty)query('UPDATE products SET stock=stock+? WHERE sku=?',[$qty,$sku]);
                $msg='Zrušené.';
            }elseif($action==='paid'||$action==='resend'){
                if($action==='paid'&&$o['paid'])throw new DomainException('Už zaplatené.');
                if($action==='paid'||$o['paid']){
                    $token=strtoupper(bin2hex(random_bytes(8)));
                    query('UPDATE orders SET paid=COALESCE(paid,NOW()),token_hash=?,mail_sent=0 WHERE id=?',[hash('sha256',$token),$id]);
                }
            }else throw new DomainException('Neplatná akcia.');
            $db->commit();
            if($action!=='cancel'){
                $sent=notifyBuyer(order($id),$token);
                query('UPDATE orders SET mail_sent=? WHERE id=?',[(int)$sent,$id]);
                $msg=$sent?'Odoslané.':'E-mail neodoslaný.'.($token?' Kód na vyzdvihnutie: '.$token:'');
            }
        }
    }catch(DomainException $e){
        if($db->inTransaction())$db->rollBack();
        $msg=$e->getMessage();
        unset($match);
    }
    if(!isset($match)){
        $_SESSION['msg']=$msg;
        header('Location: admin.php',true,303);exit;
    }
}
function itemsHtml($id){
    foreach(lines($id) as $l)echo '<p>'.$l['qty'].' × '.t($l['sku']).' '.h($l['variant']).' · '.money($l['cents']*$l['qty']).'</p>';
}
?>
<!doctype html><html lang=sk><meta charset=utf-8><meta name=viewport content="width=device-width, initial-scale=1">
<title>GeoVíkend • Správa</title><link rel=stylesheet href=shop.css><main><h1>Správa obchodu</h1>
<?php if(isset($_SESSION['msg'])):?><p role=alert><?=h($_SESSION['msg'])?></p><?php unset($_SESSION['msg']);endif?>
<form method=post class=row><?php field();if(!$role):?>
<input type=password name=password placeholder=Heslo required><button name=action value=login>Prihlásiť</button></form></main></html>
<?php exit;endif?>
<button name=action value=logout>Odhlásiť</button></form>
<section><h2>Výdaj</h2><form method=post><?php field();?>
<input name=code placeholder="Kód na vyzdvihnutie" required value="<?=isset($match)?h($_POST['code']):''?>" <?=isset($match)?'readonly':''?>>
<?php if(isset($match)):?>
<h2>#<?=$match['id']?> · <?=h(json_decode($match['customer'],true)['nick'])?></h2>
<?php itemsHtml($match['id']);?><button name=action value=collect>Potvrdiť vydanie</button> <a href=admin.php>Späť</a>
<?php else:?><button name=action value=lookup>Overiť</button><?php endif?></form></section>
<?php if($role==='admin'):?>
<section><details><summary>Ceny a dostupnosť</summary>
<?php foreach(catalog() as $sku=>$r):?>
<form method=post class=row><?php field();?><input type=hidden name=sku value="<?=$sku?>">
<b><?=t($sku)?></b><label>€ <input type=number min=.01 step=.01 name=price required value="<?=$r['cents']/100?>"></label>
<?php if(isset($r['stock'])):?>Sklad <?=$r['stock']?> <label>Zmena ± <input type=number name=delta value=0 required></label><?php endif?>
<label><input type=checkbox name=active <?=$r['active']?'checked':''?>> V predaji</label>
<button name=action value=product>Uložiť</button></form><?php endforeach?></details></section>
<h2>Objednávky</h2>
<input type=search placeholder="Hľadať v objednávkach" oninput="document.querySelectorAll('article').forEach(a=>a.hidden=!a.textContent.toLowerCase().includes(this.value.toLowerCase()))">
<?php foreach(query('SELECT * FROM orders ORDER BY id DESC') as $o):
$c=json_decode($o['customer'],true);?>
<article><section>
<h2>#<?=$o['id']?> · <?=h($c['nick'])?> · <?=money($o['total'])?></h2>
<?=h($o['created'])?> · <?=h($o['email'])?>
<p><b><?=$o['paid']?'Zaplatené '.$o['paid']:($o['due']<date('Y-m-d')?'Po splatnosti':'Nezaplatené')?> · <?=$o['cancelled']?'Zrušené '.($o['paid']?'— preveriť vrátenie platby':''):($o['collected']?'Vydané '.$o['collected']:'Nevydané')?></b> · Splatnosť <?=$o['due']?> · <?=$o['mail_sent']?'E-mail odoslaný':'E-mail neodoslaný'?></p>
<details><summary>Podrobnosti</summary><?=h(implode(' · ',$c))?><?php itemsHtml($o['id']);?></details>
<?php if(!$o['collected']&&!$o['cancelled']):?>
<form method=post class=row onsubmit="return confirm('Potvrdiť akciu?')"><?php field();?><input type=hidden name=id value="<?=$o['id']?>">
<?php if(!$o['paid']):?><button name=action value=paid>Označiť ako zaplatené</button><?php endif?>
<button name=action value=resend><?=$o['paid']?'Nahradiť kód a odoslať':'Znova odoslať'?></button>
<button name=action value=cancel>Zrušiť objednávku</button></form><?php endif?>
</section></article><?php endforeach;endif?></main></html>
