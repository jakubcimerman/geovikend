<?php
require __DIR__.'/init.php';
require __DIR__.'/mail.php';
if(in_array($_GET['lang']??'',LANGS,true)) $lang=$_GET['lang'];
$fields=['name','nick','email','street','city','zip','country','note'];
$key=$_SESSION['key']??=bin2hex(random_bytes(16));
if($post){
    try{
        if(!hash_equals($key,$_POST['key']??'')) throw new DomainException('invalid');
        foreach($fields as $f){
            $c[$f]=trim($_POST[$f]??'');
            if((!in_array($f,['note','nick'],true)&&$c[$f]==='')||strlen($c[$f])>254) throw new DomainException('invalid');
        }
        if(!filter_var($c['email'],FILTER_VALIDATE_EMAIL)) throw new DomainException('invalid');
        $id=reserve($_POST['q']??[],$c,$key,$_POST['price']??[]);
        unset($_SESSION['key']);
        $_SESSION['last']=$id;
        $_SESSION['sent']=notifyBuyer(order($id));
        if($_SESSION["sent"])query("UPDATE orders SET mail_sent=1 WHERE id=?",[$id]);
        header("Location: ?lang=$lang&done=1",true,303);exit;
    }catch(DomainException $e){
        if($db->inTransaction())$db->rollBack();
        $error=t($e->getMessage());
    }
}
$p=catalog();
$p['pair']['stock']=min($p['silver']['stock'],$p['copper']['stock']);
$today=new DateTimeImmutable();
$due=deadline($today);
function counter($code,$price,$label){
    $n=max(0,(int)($_POST['q'][$code]??0));
    echo "<div class=counter><button type=button data-step=-1>−</button><input aria-label='$label' type=number min=0 name='q[$code]' value='$n' data-price='$price'><button type=button data-step=1>+</button></div>";
}
?>
<!doctype html><html lang="<?=$lang?>"><meta charset=utf-8><meta name=viewport content="width=device-width, initial-scale=1">
<title>GeoVíkend • <?=t('shop')?></title><link rel=stylesheet href="shop.css">
<header><strong>GeoVíkend 2027</strong><nav><?php foreach(LANGS as $l):?><a href="?lang=<?=$l?>" class="<?=$lang===$l?'on':''?>"><?=strtoupper($l)?></a><?php endforeach?></nav></header>
<main><h1><?=t('shop')?></h1><p><?=t('pickup')?> · Banská Bystrica · 29. 5. 2027</p>
<section class=guide>
<h2><?=t('info')?></h2>
<p><?=t('methods')?></p>
<details><summary><?=t('pickup')?></summary><p><?=t('how')?></p></details>
<details><summary><?=t('cancel')?></summary><p><?=t('withdraw')?></p><p><?=t('refund')?></p></details>
<nav class=policies>
<?php foreach(['terms','privacy','complaints','withdrawal'] as $doc):?>
<a target="_blank" rel="noopener" href="legal.php?doc=<?=$doc?>"><?=t($doc)?> (SK)</a>
<?php endforeach?>
</nav>
<a class=withdraw href="withdraw.php?lang=<?=$lang?>"><?=t('start')?></a>
<p><b><?=t('seller')?></b><br><?=nl2br(h($config['seller']?:'[Doplniť údaje predávajúceho]'))?>
<?php if(filter_var(publicEmail(),FILTER_VALIDATE_EMAIL)):?><br><a href="mailto:<?=h(publicEmail())?>"><?=h(publicEmail())?></a><?php endif?></p>
</section>
<?php if(isset($_GET['done'],$_SESSION['last'])): $o=order($_SESSION['last']);?>
<section><?=receipt($o)?>
<?php if(!$_SESSION['sent']):?><p role=alert>⚠ E-mail ✗ · <?=t('done')?> #<?=$o['id']?> ✓</p><?php endif?>
<a href="?lang=<?=$lang?>"><?=t('shop')?></a></section>
<?php elseif(!$config['open']||$due<$today->format('Y-m-d')): echo t('closed'); else:?>
<form method=post action="?lang=<?=$lang?>">
<?php field();?><input type=hidden name=key value="<?=$key?>">
<?php if(isset($error)):?><p role=alert><?=h($error)?></p><?php endif?>
<div class=grid>
<?php foreach(['silver','copper','pair','swg','shirt'] as $s):
$r=$p[$s];if(!$r['active'])continue;?>
<section class="<?=$s?>">
<input type=hidden name="price[<?=$s?>]" value="<?=$r['cents']?>">
<?php
$photos=glob(__DIR__."/photos/$s/*.{jpg,jpeg,png,webp}",GLOB_BRACE)?:[];
natsort($photos);
$urls=array_values(array_map(fn($path)=>"photos/$s/".rawurlencode(basename($path)),$photos));
?>
<button type=button class=preview data-photos="<?=h(json_encode($urls))?>">
<?php if($urls):?><img src="<?=h($urls[0])?>" alt="">
<?php else:?><span class=art aria-hidden=true><?php if($s==='shirt'):?>★<?php else:?><i>GV</i><?php if($s==='pair'):?><i>GV</i><?php endif;endif?></span><?php endif?>
<span class=title><?=t($s)?> ↗</span></button><strong><?=money($r['cents'])?></strong>
<p><?=nl2br(h(trim(productInfo($s))?:'[Doplniť popis a výrobcu]'))?></p>
<?php if($s==='shirt'):foreach(CUTS as $cut):?>
<details><summary><?=t($cut)?></summary><?php foreach(SIZES as $size):?>
<div class=row><?=$size?><?php counter("shirt-$cut-$size",$r['cents'],t($cut).' '.$size);?></div>
<?php endforeach?></details><?php endforeach;else:?>
<?php if(!$r['stock']):?><p class=sold><?=t('sold')?></p><?php endif?>
<?php if($r['stock'])counter($s,$r['cents'],t($s));endif?>
</section><?php endforeach?></div>
<section><h2><?=t('billing')?></h2><div class=fields>
<?php foreach($fields as $f):?><label><?=t($f)?><?=$f==='nick'?' ('.t('optional').')':''?><input name="<?=$f?>" type="<?=$f==='email'?'email':'text'?>" value="<?=h($_POST[$f]??'')?>" <?=in_array($f,['note','nick'],true)?'':'required'?>></label><?php endforeach?>
</div><p><?=t('private')?></p>
<a href="legal.php?doc=privacy" target="_blank" rel="noopener"><?=t('privacy')?> (SK)</a>
<h2><?=t('review')?></h2><div id="summary" aria-live="polite"></div>
<p><?=t('methods')?> · 29. 5. 2027 · Banská Bystrica <?=h($config['pickup']??'')?></p>
<a href="legal.php?doc=terms" target="_blank" rel="noopener"><?=t('terms')?> (SK)</a>
<p><?=t('pay')?> <b><?=date('d.m.Y',strtotime($due))?></b></p>
<div class=row><strong><?=t('total')?> · <output></output></strong><button><?=t('buy')?></button></div></section></form>
<?php endif?></main>
<dialog aria-labelledby="galleryTitle">
<h2 id="galleryTitle"></h2><div id="pictures"></div>
<form method=dialog><button><?=t('close')?></button></form></dialog>
<script src="shop.js"></script></html>
