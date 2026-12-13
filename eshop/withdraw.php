<?php
require __DIR__.'/init.php';
require __DIR__.'/mail.php';
if(in_array($_GET['lang']??'',LANGS,true))$lang=$_GET['lang'];
$key=$_SESSION['withdraw_key']??=bin2hex(random_bytes(16));
if($post){
    $name=trim($_POST['name']??'');
    $email=trim($_POST['email']??'');
    $id=filter_var($_POST['order_id']??'',FILTER_VALIDATE_INT);
    $note=trim($_POST['note']??'');
    if(!hash_equals($key,$_POST['key']??'')||!$id||$id<1||$id>4294967295||
        !$name||strlen($name)>254||strlen($note)>2000||
        !filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254){
        $error=t('invalid');
    }else{
        $notice="Odstupujem od zmluvy k objednávke č. $id.".($note!==''?"\n".$note:'');
        query('INSERT INTO withdrawals(submission,order_id,name,email,notice,submitted) VALUES(?,?,?,?,?,?)',
            [$key,$id,$name,$email,$notice,date(DATE_ATOM)]);
        unset($_SESSION['withdraw_key']);
        $_SESSION['withdraw_receipt']=$key;
        $w=query('SELECT * FROM withdrawals WHERE submission=?',[$key])->fetch();
        // Keep unmatched notices for review without sending arbitrary mail to third parties.
        $buyer=order($id);
        if($buyer&&strcasecmp($buyer['email'],$email)===0)sendWithdrawal($w);
        header("Location: ?lang=$lang&done=1",true,303);exit;
    }
}
?>
<!doctype html><html lang="<?=$lang?>"><meta charset=utf-8><meta name=viewport content="width=device-width, initial-scale=1">
<title><?=t('start')?></title><link rel=stylesheet href=shop.css>
<?php shopHeader(isset($_GET['done'])?['done'=>1]:[])?>
<main>
<section>
<?php if(isset($_GET['done'],$_SESSION['withdraw_receipt'])):
$w=query('SELECT * FROM withdrawals WHERE submission=?',[$_SESSION['withdraw_receipt']])->fetch();?>
<h2><?=t('received')?></h2>
<p><?=nl2br(h(withdrawalReceipt($w)))?></p>
<?php if(!$w['sent']):?><p role=alert><?=t('failed')?> <?=h(publicEmail())?></p><?php endif?>
<button onclick="window.print()">PDF</button>
<?php else:?>
<h2><?=t('start')?></h2>
<p><?=t('refund')?></p>
<a href="legal.php?doc=withdrawal&amp;lang=<?=$lang?>"><?=t('withdrawal')?></a>
<?php if(isset($error)):?><p role=alert><?=h($error)?></p><?php endif?>
<form method=post action="?lang=<?=$lang?>"><?php field()?>
<input type=hidden name=key value="<?=$key?>">
<div class=fields>
<?php foreach(['name'=>'text','order_id'=>'number','email'=>'email','note'=>'text'] as $f=>$type):?>
<label><?=t($f==='order_id'?'done':$f)?><input name="<?=$f?>" type="<?=$type?>" value="<?=h($_POST[$f]??'')?>" <?=$f==='note'?'':'required'?>></label>
<?php endforeach?>
</div>
<button><?=t('confirm')?></button></form>
<?php endif?></section></main><?php shopFooter()?></html>
