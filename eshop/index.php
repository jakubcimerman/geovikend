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
        if($e instanceof StockShortage){
            $reason=$e->available?t('shortage'):t('gone');
            if($e->sku!=='swg' && $e->available>0 && $e->available<=5)$reason.=' '.remainingLabel($e->available).'.';
            $error=t($e->sku).' – '.$reason.' '.t('retry');
        }else $error=t($e->getMessage());
    }
}
$p=inventory(catalog());
$separate=$p['silver']['cents']+$p['copper']['cents'];
$today=new DateTimeImmutable();
$due=deadline($today);
function counter($code,$price,$label,$available=null){
    $n=max(0,(int)($_POST['q'][$code]??0));
    $attrs='';
    if($available!==null){
        $max=min(5,$available);
        $n=min($max,$n);
        // Each coin can occur in at most five singles and five pairs.
        $pool=min(10,$available);
        $attrs="max=$max data-sku='$code' data-pool='$pool' aria-describedby='limit-$code'";

        if($code!=='swg' && $available<=5)echo '<small class="quantity-limit"><b>'.h(remainingLabel($available)).'</b></small>';
    }
    echo "<div class=counter><button type=button data-step=-1>−</button><input aria-label='$label' type=number min=0 $attrs name='q[$code]' value='$n' data-price='$price'><button type=button data-step=1>+</button></div>";
    if($available!==null)echo "<small id='limit-$code' class=quantity-limit role=status hidden>".t('limit')."</small>";
}
?>
<!doctype html><html lang="<?=$lang?>"><meta charset=utf-8><meta name=viewport content="width=device-width, initial-scale=1">
<title>Stredoslovenský Geovíkend 2027 • <?=t('shop')?></title><link rel=stylesheet href="shop.css">
<?php shopHeader(isset($_GET['done'])?['done'=>1]:[])?>
<main><h1><?=t('shop')?></h1><p><?=t('pickup')?> · Banská Bystrica · 29. 5. 2027</p>
<?php if(isset($_GET['done'],$_SESSION['last'])&&($o=order($_SESSION['last']))):?>
<section><?=receipt($o)?>
<p><a href="<?=h(statusPath($o,$lang))?>"><b><?=t('orderStatus')?></b></a><br><?=t('statusPrivate')?></p>
<?php if(!$_SESSION['sent']):?><p role=alert>⚠ E-mail ✗ · <?=t('done')?> #<?=$o['id']?> ✓</p><?php endif?>
<a href="?lang=<?=$lang?>"><?=t('shop')?></a></section>
<?php elseif(!$config['open']||$due<$today->format('Y-m-d')): echo t('closed'); else:?>
<form id=checkout method=post action="?lang=<?=$lang?>">
<?php field();?><input type=hidden name=key value="<?=$key?>">
<?php if(isset($error)):?><p role=alert><?=h($error)?></p><?php endif?>
<div class=grid data-shared="<?=h(t('shared'))?>" data-limit="<?=h(t('limit'))?>">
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
<span class=title><?=t($s)?> ↗</span></button>
<?php if($s==='pair' && $separate>$r['cents']):?>
<small class=separate><?=t('separate')?> <s><?=money($separate)?></s></small>
<?php endif?>
<strong><?=money($r['cents'])?></strong>
<template class=product-description>
<?php if($info=trim(productInfo($s))):?><p><?=nl2br(h($info))?></p><?php endif?>
<?php if($s==='swg'):?>

<h3><?=t('swgDetails')?></h3>
<?php foreach(SWG_CONTENTS as $group=>$names):?>
<p><b><?=t($group)?></b><br><?=implode('<br>',array_map('h',$names))?></p>
<?php endforeach?>
<p><?=t('swgSingles')?></p>

<?php endif?>
</template>
<?php if($s==='shirt'):?>
<div class=picker hidden>
<label><?=t('cut')?><select id=cut>
<?php foreach(CUTS as $cut):?><option value="<?=$cut?>"><?=t($cut)?></option><?php endforeach?>
</select></label>
<label><?=t('size')?><select id=size>
<?php foreach(SIZES as $size):?><option <?=$size==='M'?'selected':''?>><?=$size?></option><?php endforeach?>
</select></label>
</div>
<?php foreach(CUTS as $cut):foreach(SIZES as $size):?>
<div data-variant="<?=$cut?>-<?=$size?>">
<span><?=t($cut)?> <?=$size?></span>
<?php counter("shirt-$cut-$size",$r['cents'],t($cut).' '.$size);?>
</div>
<?php endforeach;endforeach?>
<div id=chosen></div>
<?php else:?>
<?php if(!$r['available']):?><p class=sold><?=t('sold')?></p><?php endif?>
<?php if($r['available'])counter($s,$r['cents'],t($s),$s==='swg'?5:$r['available']);endif?>
</section><?php endforeach?></div>
<section><h2><?=t('billing')?></h2><div class=fields>
<?php foreach($fields as $f):?><label><?=t($f)?><?=$f==='nick'?' ('.t('optional').')':''?><input name="<?=$f?>" type="<?=$f==='email'?'email':'text'?>" value="<?=h($_POST[$f]??'')?>" <?=in_array($f,['note','nick'],true)?'':'required'?>></label><?php endforeach?>
</div><p><?=t('private')?></p>
<h2><?=t('review')?></h2><div id="summary" aria-live="polite"></div>
<p><?=t('methods')?> · 29. 5. 2027 · Banská Bystrica</p>
<p><?=t('how')?></p>
<p><?=t('pay')?> <b><?=date('d.m.Y',strtotime($due))?></b></p>
<div class=row><strong><?=t('total')?> · <output></output></strong><button><?=t('buy')?></button></div></section></form>
<?php endif?></main>
<?php shopFooter()?>
<dialog aria-labelledby="galleryTitle">
<h2 id="galleryTitle"></h2><div id="pictures"></div>
<form method=dialog><button><?=t('close')?></button></form></dialog>
<script src="shop.js?v=gallery2"></script></html>
