<?php
function shopHeader($params=[]){
    global $lang;
?>
<header>
<a class=brand href="./?lang=<?=$lang?>"><strong>Stredoslovenský Geovíkend 2027</strong> · <?=t('shop')?></a>
<nav><?php foreach(LANGS as $l):?>
<a href="?<?=h(http_build_query(['lang'=>$l]+$params))?>" class="<?=$lang===$l?'on':''?>"><?=strtoupper($l)?></a>
<?php endforeach?></nav>
</header>
<?php }
function shopFooter(){
    global $config,$lang;
?>
<footer>
<div><b><?=t('seller')?></b>
<p><?=nl2br(h($config['seller']))?></p>
<?php if(filter_var(publicEmail(),FILTER_VALIDATE_EMAIL)):?><a href="mailto:<?=h(publicEmail())?>"><?=h(publicEmail())?></a><?php endif?>
</div>
<nav class=policies>
<?php foreach(['terms','privacy','complaints','withdrawal'] as $doc):?>
<a href="legal.php?doc=<?=$doc?>&amp;lang=<?=$lang?>"><?=t($doc)?></a>
<?php endforeach?>
<a class=withdraw href="withdraw.php?lang=<?=$lang?>"><?=t('start')?></a>
</nav>
</footer>
<?php }
