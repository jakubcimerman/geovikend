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
        }elseif(in_array($action,['resolve','receipt'],true)){
            $w=query('SELECT * FROM withdrawals WHERE id=?',[$id])->fetch();
            if(!$w)throw new DomainException('Oznámenie sa nenašlo.');
            if($action==='receipt'){
                $msg=sendWithdrawal($w)?'Potvrdenie odoslané.':'E-mail neodoslaný.';
            }else{
                query('UPDATE withdrawals SET handled=NOW() WHERE id=? AND handled IS NULL',[$id]);
                $msg='Oznámenie vybavené. Objednávka ani platba sa nezmenili.';
            }
        }elseif($action==='product'){
            $price=str_replace(',','.',$_POST['price']);
            if(!preg_match('/^[0-9]{1,5}(\.\d{1,2})?$/D',$price)||$price<=0)throw new DomainException('Neplatná cena.');
            $sku=$_POST['sku'];
            $db->beginTransaction();
            $product=catalog(true)[$sku]??null;
            $allocated=allocatedStock()[$sku]??0;
            if(!$product || snapshot($product,$allocated)!==($_POST['snapshot']??'')){
                throw new DomainException('Medzitým sa zmenila cena alebo sklad. Skontrolujte nové hodnoty a skúste znova.');
            }
            $remaining=null;
            if(isset($product['stock'])){
                $total=filter_var($_POST['total']??null,FILTER_VALIDATE_INT);
                if($total===false||$total<$allocated||$total>4294967295)
                    throw new DomainException("Celkový počet musí pokryť aspoň $allocated objednaných kusov.");
                $remaining=$total-$allocated;
            }
            query('UPDATE products SET cents=?,active=?,stock=? WHERE sku=?',
                [(int)round($price*100),(int)isset($_POST['active']),$remaining,$sku]);
            $db->commit();
            $msg='Zmeny boli uložené.';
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
function allocatedStock(){
    return demand(query('SELECT sku, SUM(qty) AS qty FROM items JOIN orders ON orders.id=items.order_id WHERE cancelled IS NULL GROUP BY sku')->fetchAll());
}
function snapshot($product,$allocated){
    return hash('sha256',json_encode([$product,$allocated]));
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
<section><h2>Odstúpenia od zmluvy</h2>
<p>Overte totožnosť a rozsah odstúpenia. Zrušenie objednávky, vrátenie tovaru a platby riešte zvlášť.</p>
<?php foreach(query('SELECT * FROM withdrawals ORDER BY handled IS NULL DESC,id DESC') as $w):?>
<details <?=$w['handled']?'':'open'?>>
<summary>#<?=$w['order_id']?> · <?=h($w['submitted'])?> · <?=$w['handled']?'Vybavené':'Na kontrolu'?> · <?=$w['sent']?'Potvrdené e-mailom':'E-mail neodoslaný'?></summary>
<p><?=nl2br(h(withdrawalReceipt($w)))?></p>
<form method=post class=row onsubmit="return confirm('Potvrdiť akciu?')"><?php field()?>
<input type=hidden name=id value="<?=$w['id']?>">
<button name=action value=receipt>Odoslať potvrdenie</button>
<?php if(!$w['handled']):?><button name=action value=resolve>Označiť ako vybavené</button><?php endif?>
</form></details>
<?php endforeach?></section>
<section><details id="inventory"><summary>Ceny a dostupnosť</summary>
<p>Celkový počet zahŕňa aj objednané a vydané kusy. Pár odpočíta jeden kus z každej farby.</p>
<?php
$db->beginTransaction();
$products=catalog();
$counts=allocatedStock();
$db->commit();
foreach($products as $sku=>$r): $allocated=$counts[$sku]??0;?>
<form method=post class=row><?php field();?><input type=hidden name=sku value="<?=$sku?>">
<input type=hidden name=snapshot value="<?=snapshot($r,$allocated)?>">
<b><?=t($sku)?></b><label>€ <input type=number min=.01 step=.01 name=price required value="<?=$r['cents']/100?>"></label>
<?php if(isset($r['stock'])):?><label>Celkový počet <input type=number name=total min="<?=$allocated?>" max=4294967295 value="<?=$r['stock']+$allocated?>" required></label>
<span>Objednané <?=$allocated?> · Sklad <?=$r['stock']?></span><?php endif?>
<label><input type=checkbox name=active <?=$r['active']?'checked':''?>> V predaji</label>
<small hidden>Neuložené zmeny</small><button name=action value=product>Uložiť</button></form><?php endforeach?></details></section>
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
