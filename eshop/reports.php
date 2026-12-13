<?php
if(!defined('CUTS'))exit;

function reportItem($sku,$variant=''){
    if($sku!=='shirt'||!$variant)return t($sku);
    [$cut,$size]=explode('-',$variant,2);
    return t($sku).' · '.t($cut).' '.$size;
}

function salesOverview(){
    global $db;
    $db->beginTransaction();
    $orders=query('SELECT paid IS NOT NULL AS settled, COUNT(*) AS n, SUM(total) AS cents
        FROM orders WHERE cancelled IS NULL GROUP BY settled')->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
    $sales=query('SELECT sku, variant, paid IS NOT NULL AS settled, SUM(qty) AS n, SUM(qty*cents) AS amount
        FROM items JOIN orders ON orders.id=items.order_id WHERE cancelled IS NULL
        GROUP BY sku,variant,settled')->fetchAll();
    $cancelled=query('SELECT COUNT(*) AS n, COALESCE(SUM(total),0) AS cents FROM orders
        WHERE paid IS NOT NULL AND cancelled IS NOT NULL')->fetch();
    $db->commit();

    $products=array_fill_keys(['silver','copper','pair','swg','shirt'],[0,0,0,0]);
    $shirts=[];
    $sum=[0,0,0,0];
    foreach($sales as $line){
        $sku=$line['sku'];
        $i=$line['settled']?0:1;
        $products[$sku][$i]+=$line['n'];
        $products[$sku][$i+2]+=$line['amount'];
        $sum[$i]+=$line['n'];
        $sum[$i+2]+=$line['amount'];
        if($sku==='shirt'){
            $v=$line['variant'];
            $shirts[$v]??=[0,0,0,0];
            $shirts[$v][$i]+=$line['n'];
            $shirts[$v][$i+2]+=$line['amount'];
        }
    }
    $paid=$orders[1]['cents']??0;
    $unpaid=$orders[0]['cents']??0;
    $nPaid=$orders[1]['n']??0;
    $nDue=$orders[0]['n']??0;
    ?>
    <section>
    <h2>Prehľad predaja</h2>
    <div class=metrics>
    <?php foreach([['Prijaté',$paid,$nPaid],['Očakávané',$unpaid,$nDue],['Spolu',$paid+$unpaid,$nPaid+$nDue]] as [$label,$amount,$n]):?>
    <div><?=$label?><strong><?=money($amount)?></strong>Počet objednávok: <?=$n?></div>
    <?php endforeach?>
    </div>
    <div class=tablewrap><table class=sales>
    <thead><tr><th rowspan=2>Produkt</th><th colspan=3>Počet kusov</th><th colspan=3>Suma vrátane DPH</th></tr>
    <tr><th>Uhradené</th><th>Neuhradené</th><th>Spolu</th><th>Prijaté</th><th>Očakávané</th><th>Spolu</th></tr></thead>
    <tbody>
    <?php foreach($products as $sku=>$values)salesRow(t($sku),$values);?>
    </tbody><tfoot><?php salesRow('Spolu',$sum)?></tfoot></table></div>
    <p>Bez zrušených objednávok. Pár geocoinov sa počíta ako jedna položka.</p>
    <?php if($shirts):?>
    <details><summary>Tričká podľa strihu a veľkosti</summary>
    <div class=tablewrap><table class=sales><thead><tr><th>Variant</th><th>Uhradené</th><th>Neuhradené</th><th>Spolu</th><th>Prijaté</th><th>Očakávané</th><th>Spolu</th></tr></thead>
    <tbody><?php foreach(CUTS as $cut)foreach(SIZES as $size){
        $v="$cut-$size";
        if(isset($shirts[$v]))salesRow(t($cut).' '.$size,$shirts[$v]);
    }?></tbody></table></div></details>
    <?php endif?>
    <?php if($cancelled['n']):?>
    <a href="?page=cancellations">Zaplatené a následne zrušené: <?=$cancelled['n']?> · <?=money($cancelled['cents'])?> — skontrolovať vrátenie platieb</a>
    <?php endif?>
    </section>
    <?php
}

function salesRow($name,$values){
    [$paid,$due,$received,$expected]=$values;
    echo '<tr><th scope=row>'.h($name).'</th>';
    foreach([$paid,$due,$paid+$due,money($received),money($expected),money($received+$expected)] as $v)echo '<td>'.$v.'</td>';
    echo '</tr>';
}

function exportRows($includeCancelled){
    $sql='SELECT o.id,o.created,o.customer,o.email,o.total,o.due,o.paid,o.collected,o.cancelled,i.sku,i.variant,i.qty
        FROM orders o LEFT JOIN items i ON i.order_id=o.id '.
        ($includeCancelled?'':'WHERE o.cancelled IS NULL ').'ORDER BY o.id,i.sku,i.variant';
    $current=null;
    foreach(query($sql) as $line){
        if($current===null||$line['id']!==$current['id']){
            if($current!==null)yield $current;
            $current=$line;
            $current['customer']=json_decode($line['customer'],true);
            $current['items']=[];
        }
        if($line['sku']){
            $code=$line['sku'].($line['variant']?'-'.$line['variant']:'');
            $current['items'][$code]=$line['qty'];
        }
    }
    if($current!==null)yield $current;
}

function csvCell($value){
    $text=(string)$value;
    // Keep spreadsheet programs from interpreting customer text as formulas.
    return preg_match('/^[\s\p{Z}\p{Cf}]*[=+@\-]/u',$text)?"'".$text:$text;
}

function exportOrders($format,$includeCancelled){
    $base='geovikend-objednavky-'.date('Y-m-d');
    $codes=variants();
    $names=[];
    foreach($codes as $code)$names[$code]=reportItem(...explode('-',$code,2));
    if($format==='csv'){
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="'.$base.'.csv"');
        $file=fopen('php://output','wb');
        fwrite($file,"\xEF\xBB\xBF");
        fputcsv($file,['Objednávka','Vytvorená','GC nick','Meno','E-mail','Stav','Splatnosť','Uhradená','Vydaná','Zrušená','Suma EUR',...array_values($names)],';','"','');
        foreach(exportRows($includeCancelled) as $o){
            $values=[$o['id'],$o['created'],$o['customer']['nick'],$o['customer']['name'],$o['email'],
                $o['cancelled']?'Zrušená':($o['paid']?'Uhradená':'Neuhradená'),$o['due'],$o['paid'],$o['collected'],$o['cancelled'],
                number_format($o['total']/100,2,',','')];
            foreach($codes as $code)$values[]=$o['items'][$code]??0;
            fputcsv($file,array_map('csvCell',$values),';','"','');
        }
        fclose($file);
        exit;
    }
    if(is_file(__DIR__.'/vendor/autoload.php'))require_once __DIR__.'/vendor/autoload.php';
    $direct=class_exists(Dompdf\Dompdf::class);
    ob_start();
    ?>
    <!doctype html><html lang="sk"><head><meta charset="utf-8"><title><?=h($base)?></title>
    <style>
    @page{size:A4 landscape;margin:12mm}
    body{font:10px "DejaVu Sans",sans-serif;color:#133d2e}
    table{width:100%;border-collapse:collapse;table-layout:fixed}
    td,th{padding:6px;border-bottom:1px solid #ccc;text-align:left;vertical-align:top;word-wrap:break-word}
    th{background:#e4ecdb}tr{page-break-inside:avoid}
    @media print{button,.help{display:none}}
    </style></head><body>
    <h1>GeoVíkend 2027 · Objednávky</h1>
    <p><?=date('d.m.Y H:i')?> · <?=$includeCancelled?'Vrátane zrušených':'Bez zrušených objednávok'?></p>
    <table><thead><tr><th style="width:12%">Číslo / dátum</th><th style="width:24%">Zákazník / GC nick</th><th style="width:34%">Položky</th><th>Stav</th><th style="width:11%">Suma</th></tr></thead><tbody>
    <?php foreach(exportRows($includeCancelled) as $o):?>
    <tr><td>#<?=$o['id']?><br><?=h($o['created'])?></td>
    <td><?=h($o['customer']['name'])?><br><?=h($o['customer']['nick'])?><br><?=h($o['email'])?></td>
    <td><?php foreach($o['items'] as $code=>$qty)echo $qty.' × '.h($names[$code]).'<br>';?></td>
    <td><?=$o['cancelled']?'<b>Zrušená</b><br>':''?><?=$o['paid']?'Uhradená':'Neuhradená'?>
    <?=$o['collected']?'<br>Vydaná':''?></td><td><?=money($o['total'])?></td></tr>
    <?php endforeach?>
    </tbody></table>
    <?php if(!$direct):?>
    <p class=help>V tlačovom dialógu vyberte možnosť Uložiť ako PDF.</p>
    <button onclick="window.print()">Tlačiť / uložiť PDF</button><script>window.print()</script>
    <?php endif?></body></html>
    <?php
    $html=ob_get_clean();
    if(!$direct){echo $html;exit;}
    $pdf=new Dompdf\Dompdf();
    $pdf->setPaper('A4','landscape');
    $pdf->loadHtml($html,'UTF-8');
    $pdf->render();
    $pdf->stream($base.'.pdf');
    exit;
}
