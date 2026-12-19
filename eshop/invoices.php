<?php


function documentAmount(int $cents): string {
    return number_format($cents/100,2,',',' ');
}

function slovakNumber(int $n): string {
    $units=['nula','jeden','dva','tri','štyri','päť','šesť','sedem','osem','deväť',
        'desať','jedenásť','dvanásť','trinásť','štrnásť','pätnásť','šestnásť','sedemnásť','osemnásť','devätnásť'];
    if($n<20)return $units[$n];
    if($n<100){
        $tens=['','','dvadsať','tridsať','štyridsať','päťdesiat','šesťdesiat','sedemdesiat','osemdesiat','deväťdesiat'];
        return $tens[intdiv($n,10)].($n%10?$units[$n%10]:'');
    }
    foreach([1000000,1000,100] as $scale){
        if($n<$scale)continue;
        $count=intdiv($n,$scale);
        $tail=$n%$scale?slovakNumber($n%$scale):'';
        if($scale===1000000)return trim(slovakNumber($count).($count===1?' milión ':($count<5?' milióny ':' miliónov ')).$tail);
        $prefix=$count===1?'':($count===2?'dve':slovakNumber($count));
        return $prefix.($scale===1000?'tisíc':'sto').$tail;
    }
    throw new InvalidArgumentException();
}

function documentItem(array $item): string {
    return match($item['sku']){
        'swg'=>'Stredoslovenský Geovíkend – SWG sada',
        'silver'=>'Geocoin Stredoslovenský Geovíkend – strieborný',
        'copper'=>'Geocoin Stredoslovenský Geovíkend – medený',
        'pair'=>'Geocoin Stredoslovenský Geovíkend – pár',
        'shirt'=>'Tričko Stredoslovenský Geovíkend – '.(str_starts_with($item['variant'],'W-')?'dámske ':'pánske ').substr($item['variant'],2)
    };
}

function documentBuyer(array $c,bool $nick): string {
    return h($c['name']).'<br>'.($nick&&!empty($c['nick'])?'nick: '.h($c['nick']).'<br>':'')
        .h($c['street']).'<br>'.h($c['zip'].' '.$c['city']).'<br>'.h($c['country']);
}

function orderDocumentHtml(array $o,string $invoice,?string $receipt): string {
    global $config;
    $buyer=json_decode($o['customer'],true,512,JSON_THROW_ON_ERROR);
    $seller=nl2br(h($config['seller']));
    $total=(int)$o['total'];
    $amount=documentAmount($total);
    $date=date('d.m.Y',strtotime($o['created']));
    // The prices include 23% VAT. Round the taxable base once for the whole order.
    $base=intdiv($total*100+61,123);
    ob_start();
    ?>
    <!doctype html><html lang="sk"><head><meta charset="utf-8">
    <style>
    @page{margin:38pt 37pt 35pt 75pt}
    body{font:8.5pt/1.18 "DejaVu Sans";margin:0;color:#000}
    table{width:100%;border-collapse:collapse;table-layout:fixed}
    td,th{vertical-align:top;padding:4pt 5pt;word-wrap:break-word;text-align:left}
    .box td{border:0.7pt solid black}
    .right,.items td,.items th,.tax td,.tax th{text-align:right}
    .items td:first-child,.items th:first-child{text-align:left}
    .items{font-size:7.3pt;border:0.7pt solid black}
    .items td,.items th{padding:1pt 3pt}
    .items th,.tax th{border-bottom:0.7pt solid black}
    .items tr,.summary{page-break-inside:avoid}
    .tax{font-size:8pt}
    .tax td,.tax th{padding:2pt}
    .large{font-size:10pt}
    .small{font-size:7.5pt}
    .total{border:1pt solid black}
    </style></head><body>
    <?php if($receipt):?>
    <table class="box large">
    <tr><td class="small"><b>Zaplatené komu</b><br><?=$seller?></td>
    <td rowspan="2"><b>Pokladničný doklad č.: <?=$receipt?></b><br><br>
    Dátum : <?=date('d.m.Y',strtotime($o['paid']))?><br>Dodací list č.: <?=$invoice?></td></tr>
    <tr><td>Prijaté od<br><?=documentBuyer($buyer,false)?></td></tr>
    <tr><td colspan="2">Účel platby : Úhrada faktúry <?=$invoice?></td></tr>
    </table>
    <div style="border:0.7pt solid black;padding:8pt 24pt 16pt 70pt">
    <table><tr><td style="width:24%"><b>Uhradené</b></td><td class="right"><?=$amount?> EUR</td></tr>
    <tr><td>Slovom</td><td class="right"><?=slovakNumber(intdiv($total,100))?>, <?=sprintf('%02d',$total%100)?> / 100 EUR</td></tr></table>
    <div style="margin:40pt 40pt 0 auto;width:125pt;border-top:1pt dotted black;text-align:center">podpis</div>
    </div>
    <?php else:?>
    <table class="box">
    <tr><td rowspan="2" style="width:45%" class="small"><b>Dodávateľ</b><br><?=$seller?><br><br>
    IBAN: <b><?=h(trim(chunk_split(paymentIban(),4,' ')))?></b><br>
    <?php if(preg_match('/^SK\d{2}1100/',paymentIban())):?>
    TATRABANKA · SWIFT: TATRSKBX<br>
    <?php endif?>
    Príjemca: <?=h($config['beneficiary'])?></td>
    <td class="right large"><b>PREDFAKTÚRA č.: <?=$invoice?></b><br>Variabilný symbol: <b><?=variableSymbol($o['id'])?></b></td></tr>
    <tr><td><b>Odberateľ:</b><br><br><span class="large"><?=documentBuyer($buyer,true)?></span></td></tr>
    <tr><td>Objednávka č./dátum: <?=$o['id']?> / <?=$date?><br>Dodací list č.: <?=$invoice?><br>Spôsob dopravy: osobne<br>Forma úhrady: p.p.</td>
    <td>Dátum vyhotovenia: <b><?=$date?></b><br>Dátum splatnosti: <b><?=date('d.m.Y',strtotime($o['due']))?></b><br>Dátum dodania: <?=$date?></td></tr>
    </table>
    <table class="items"><thead><tr><th style="width:44%">Fakturujeme Vám v cenách s DPH</th><th style="width:5%">MJ</th><th style="width:11%">Počet MJ</th><th style="width:15%">Cena MJ s DPH</th><th style="width:8%">%DPH</th><th>Celkom s DPH</th></tr></thead>
    <tbody><?php foreach(lines($o['id']) as $item):?>
    <tr><td><?=h(documentItem($item))?></td><td>ks</td><td><?=$item['qty']?>,000</td><td><?=documentAmount($item['cents'])?></td><td>23,00</td><td><?=documentAmount($item['qty']*$item['cents'])?></td></tr>
    <?php endforeach?></tbody></table>
    <div class="summary" style="border:0.7pt solid black;padding:4pt">
    <div class="right"><b>Celkom s DPH : &nbsp; <?=$amount?> EUR</b></div>
    <table class="tax" style="width:62%;margin-left:38%">
    <tr><th colspan="4" style="text-align:center">Rozpis DPH v EUR</th></tr>
    <tr><th>Sadzba DPH</th><th>Základ DPH</th><th>DPH</th><th>Celkom</th></tr>
    <?php foreach(['základná 23%','Súčet'] as $label):?>
    <tr><td><?=$label?></td><td><?=documentAmount($base)?></td><td><?=documentAmount($total-$base)?></td><td><?=$amount?></td></tr>
    <?php endforeach?>
    <tr><td colspan="2"><b>Uhradiť :</b></td><td colspan="2" class="total large"><b><?=$amount?> EUR</b></td></tr>
    </table></div>
    <div style="height:147pt;padding:8pt;border:0.7pt solid black;page-break-inside:avoid" id="payment-block">Vystavil: Správca</div>
    <?php endif?>
    </body></html>
    <?php
    return ob_get_clean();
}

function documentFilename(int $id,string $kind): string {
    return ($kind==='receipt'?'PD':'FV').'GC'.variableSymbol($id).'.pdf';
}

function archivedDocument(array $o,string $kind): string {
    global $config;
    $keys=[$o['id'],$kind];
    $select='SELECT pdf FROM order_documents WHERE order_id=? AND kind=?';
    $stored=query($select,$keys)->fetchColumn();
    if($stored!==false)return $stored;
    if(!$config['seller']||!is_file(__DIR__.'/vendor/autoload.php'))throw new DomainException('Skontrolujte údaje predávajúceho a knižnice PDF.');
    require_once __DIR__.'/vendor/autoload.php';
    if($kind==='invoice'){
        if(!paymentIban()||!trim($config['beneficiary']??''))throw new DomainException('Skontrolujte IBAN a príjemcu platby.');
        // Recreate the original unpaid state when rebuilding an older proforma.
        $o['paid']=$o['cancelled']=null;
    }elseif($kind!=='receipt'||!$o['paid']){
        throw new DomainException('Doklad nie je dostupný.');
    }
    $bytes=renderOrderDocument($o);
    // A concurrent sender may have archived the original while this copy rendered.
    query('INSERT INTO order_documents(order_id,kind,pdf) VALUES(?,?,?) ON DUPLICATE KEY UPDATE pdf=pdf',[...$keys,$bytes]);
    return query($select,$keys)->fetchColumn();
}

function renderOrderDocument(array $o): string {
    $invoice='GC'.variableSymbol($o['id']);
    $receipt=null;
    if($o['paid']){
        $number=query('SELECT id FROM payment_receipts WHERE order_id=?',[$o['id']])->fetchColumn();
        if(!$number)throw new RuntimeException('Missing receipt number');
        $receipt=sprintf('BU27%03d',$number);
    }
    $pdf=new Dompdf\Dompdf();
    $pdf->setPaper('A4');
    $pdf->loadHtml(orderDocumentHtml($o,$invoice,$receipt),'UTF-8');
    if(!$receipt&&($png=paymentQr($o))){
        // Follow the signature block even if a long order pushes it onto the next page.
        // Raw RGB PNG embedding works on hosts without GD.
        $pdf->setCallbacks([['event'=>'end_frame','f'=>static function($frame,$canvas)use($png){
            $node=$frame->get_node();
            if(!$node instanceof DOMElement||$node->getAttribute('id')!=='payment-block')return;
            [$x,$y]=$frame->get_position();
            $height=110*600/512;
            $canvas->get_cpdf()->addPngFromBuf($png,'payment.png',$x+8,$canvas->get_height()-$y-26-$height,110,$height);
        }]]);
    }
    $pdf->render();
    return $pdf->output();
}
