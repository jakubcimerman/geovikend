<?php
require __DIR__.'/init.php';
if(in_array($_GET['lang']??'',LANGS,true))$lang=$_GET['lang'];
$doc=$_GET['doc']??'terms';
$docs=policies();
if(!isset($docs[$doc])){http_response_code(404);exit;}
[$title,$body]=explode("\n\n",$docs[$doc],2);
?>
<!doctype html><html lang=sk><meta charset=utf-8><meta name=viewport content="width=device-width, initial-scale=1">
<title><?=h($title)?></title><link rel=stylesheet href=shop.css>
<main><a href="./?lang=<?=$lang?>">← GeoVíkend</a><section><h2><?=h($title)?></h2>
<?php foreach(explode("\n\n",$body) as $p):?><p><?=nl2br(h($p))?></p><?php endforeach?>
<a href="withdraw.php?lang=<?=$lang?>">Odstúpiť od zmluvy tu</a>
<button onclick="window.print()">Vytlačiť / uložiť PDF</button></section></main></html>
