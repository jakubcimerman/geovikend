<?php
require __DIR__.'/init.php';
require __DIR__.'/mail.php';
header('X-Robots-Tag: noindex, nofollow');
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
$key=$_GET['key']??'';
$o=$id>0&&is_string($key)&&preg_match('/^[a-f0-9]{64}$/D',$key)?order($id):null;
$params=[];
if(!$o||!hash_equals(statusSignature($o),$key)){
    $o=null;
    http_response_code(404);
}else{
    $params=['id'=>$id,'key'=>$key];
    $lang=$o['lang'];
    [$state,$at,$hint]=match(true){
        !empty($o['cancelled'])=>['statusCancelled',$o['cancelled'],null],
        !empty($o['collected'])=>['statusCollected',$o['collected'],null],
        !empty($o['paid'])=>['statusPaid',$o['paid'],'statusPickup'],
        default=>[$o['due']<date('Y-m-d')?'statusOverdue':'statusWaiting',null,'statusManual']
    };
}
if(in_array($_GET['lang']??'',LANGS,true))$lang=$_GET['lang'];
?>
<!doctype html><html lang="<?=$lang?>"><meta charset=utf-8><meta name=viewport content="width=device-width, initial-scale=1">
<title>Stredoslovenský Geovíkend 2027 • <?=t('orderStatus')?></title><link rel=stylesheet href="shop.css?v=status1">
<?php shopHeader($params)?>
<main class=order-status>
<h1><?=t('orderStatus')?><?=$o?' #'.$id:''?></h1>
<?php if(!$o):?>
<section><?=t('statusInvalid')?></section>
<?php else:?>
<section class="<?=h($state)?>">
<h2><?=t($state)?></h2>
<?php if($at):?><time datetime="<?=date('c',strtotime($at))?>"><?=date('d.m.Y H:i',strtotime($at))?></time><?php endif?>
<?php if($hint):?><p><?=t($hint)?></p><?php endif?>
</section>
<section>
<h2><?=t('done')?> · <?=date('d.m.Y',strtotime($o['created']))?></h2>
<?=receipt($o,true,true)?>
</section>
<small><?=t('statusPrivate')?></small>
<?php endif?>
</main>
<?php shopFooter()?>
</html>
