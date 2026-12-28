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
    $counts=query('SELECT COUNT(CASE WHEN paid IS NULL AND due < ? THEN 1 END) AS overdue,
        COUNT(CASE WHEN collected IS NULL THEN 1 END) AS pending FROM orders WHERE cancelled IS NULL',[date('Y-m-d')])->fetch();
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
    <div class=dashboard>
    <?php foreach([
        'paid'=>['Prijaté platby',money($paid)],
        'unpaid'=>['Čaká na platbu',money($unpaid)],
        'overdue'=>['Po splatnosti',$counts['overdue']],
        'pending'=>['Nevydané',$counts['pending']]
    ] as $key=>[$label,$value]):?>
    <a class="<?=$key?>" href="?page=orders&amp;filter=<?=$key?>"><?=$label?> ↗<strong><?=$value?></strong></a>
    <?php endforeach?>
    </div>
    <p>Spolu <b><?=money($paid+$unpaid)?></b> · Objednávky: <?=$nPaid+$nDue?> (zaplatené: <?=$nPaid?>, nezaplatené: <?=$nDue?>)</p>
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

function exportRows($includeCancelled,$collection=false){
    $filter=$includeCancelled?'':'WHERE o.cancelled IS NULL';
    $sort='o.id,i.sku,i.variant';
    if($collection){
        $filter='WHERE o.cancelled IS NULL AND o.paid IS NOT NULL AND o.collected IS NULL';
        $sort="COALESCE(NULLIF(JSON_VALUE(o.customer,'$.nick'),''),JSON_VALUE(o.customer,'$.name')), ".$sort;
    }
    $sql='SELECT o.id,o.created,o.customer,o.email,o.total,o.due,o.paid,o.collected,o.cancelled,i.sku,i.variant,i.qty
        FROM orders o LEFT JOIN items i ON i.order_id=o.id '.$filter.' ORDER BY '.$sort;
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
    <h1>Stredoslovenský Geovíkend 2027 · Objednávky</h1>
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

function printCollectionList(){
    $orders=iterator_to_array(exportRows(false,true));
    ?>
    <!doctype html><html lang="sk"><head><meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stredoslovenský Geovíkend 2027 · Výdajný zoznam · <?=date('Y-m-d-His')?></title>
    <style>
    @page{size:A4 portrait;margin:12mm}
    body{font:10pt/1.35 Arial,sans-serif;color:#111;max-width:190mm;margin:0 auto}
    nav{display:flex;align-items:center;justify-content:space-between;padding:16px;background:#f6edd7}
    button{background:#133d2e;color:white;font:inherit;border:0;border-radius:8px;padding:12px;cursor:pointer}
    a{color:#133d2e}
    h1{font-size:16pt;margin:0 0 2mm}
    table{width:100%;border-collapse:collapse;table-layout:fixed}
    thead{display:table-header-group}
    th,td{border:1px solid #999;padding:2mm;text-align:left;overflow-wrap:anywhere}
    th{background:#eee}
    .heading{background:white;border:0;padding:5mm 0 3mm;font-weight:normal}
    tbody tr{break-inside:avoid;page-break-inside:avoid;height:13mm}
    .check{display:inline-block;width:5mm;height:5mm;border:1.5px solid;vertical-align:middle}
    @media print{nav{display:none}}
    </style></head><body>
    <nav><a href="admin.php?page=orders">← Objednávky</a>
    <?php if($orders):?><button onclick="window.print()">Tlačiť / uložiť PDF</button><?php endif?></nav>
    <table>
    <colgroup><col style="width:12%"><col style="width:26%"><col style="width:41%"><col style="width:21%"></colgroup>
    <thead><tr><th colspan=4 class=heading>
    <h1>Stredoslovenský Geovíkend 2027 · Výdajný zoznam</h1>
    <?=date('d.m.Y H:i')?> · Zaplatené a nevydané objednávky (<?=count($orders)?>) · Zoradené podľa GC nicku alebo mena
    </th></tr>
    <tr><th>Číslo</th><th>GC nick / meno</th><th>Položky</th><th>Vydané / čas</th></tr></thead>
    <tbody>
    <?php if(!$orders):?><tr><td colspan=4>Žiadne objednávky na vydanie.</td></tr><?php endif?>
    <?php foreach($orders as $o):
        $customer=$o['customer'];?>
    <tr><td><b>#<?=$o['id']?></b></td>
    <td><?php if($customer['nick']!==''):?><b><?=h($customer['nick'])?></b><br><?php endif?><?=h($customer['name'])?></td>
    <td><?php foreach($o['items'] as $code=>$qty):?>
    <div><b><?=$qty?> ×</b> <?=h(reportItem(...explode('-',$code,2)))?></div>
    <?php endforeach?></td>
    <td><span class=check></span></td></tr>
    <?php endforeach?>
    </tbody></table></body></html>
    <?php
    exit;
}
