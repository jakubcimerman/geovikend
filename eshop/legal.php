<?php
require __DIR__.'/init.php';
if(in_array($_GET['lang']??'',LANGS,true))$lang=$_GET['lang'];
$doc=$_GET['doc']??'terms';
$docs=policies();
if(!is_string($doc)||!isset($docs[$doc])){http_response_code(404);exit;}
[$title,$body]=explode("\n\n",$docs[$doc],2);
?>
<!doctype html><html lang="<?=$lang?>"><meta charset=utf-8><meta name=viewport content="width=device-width, initial-scale=1">
<title><?=h($title)?></title><link rel=stylesheet href=shop.css>
<?php shopHeader(['doc'=>$doc])?>
<main class=legal><section>
<h1><?=h($title)?></h1>
<?php foreach(explode("\n\n",$body) as $p):?><p><?=nl2br(h($p))?></p><?php endforeach?>
<button onclick="window.print()"><?=t('print')?></button></section></main>
<?php shopFooter()?></html>
