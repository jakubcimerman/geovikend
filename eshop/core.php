<?php
date_default_timezone_set('Europe/Bratislava');
const CUTS=['M','W'], SIZES=['XS','S','M','L','XL','XXL'];
function variants(){
    $v=['silver','copper','pair','swg'];
    foreach(CUTS as $cut) foreach(SIZES as $size) $v[]="shirt-$cut-$size";
    return $v;
}
function demand($lines){
    $used=[];
    foreach($lines as $l){
        foreach($l['sku']==='pair'?['silver','copper']:[$l['sku']] as $sku)
            $used[$sku]=($used[$sku]??0)+$l['qty'];
    }
    return $used;
}
function deadline($today){
    return min($today->modify('+14 days')->format('Y-m-d'),'2027-05-28');
}
function money($n){return number_format($n/100,2,',',' ').' €';}
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function query($sql,$args=[]){
    global $db;
    $s=$db->prepare($sql);
    $s->execute($args);
    return $s;
}
function catalog($lock=false){
    return query('SELECT * FROM products ORDER BY sku'.($lock?' FOR UPDATE':''))->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
}
function lines($id){return query('SELECT * FROM items WHERE order_id=?',[$id])->fetchAll();}
function order($id,$lock=false){
    return query('SELECT * FROM orders WHERE id=?'.($lock?' FOR UPDATE':''),[$id])->fetch();
}
function reserve($cart,$customer,$key,$prices){
    global $db,$lang,$config;
    $db->beginTransaction();
    $p=catalog(true);
    $old=query('SELECT id FROM orders WHERE request_key=?',[$key])->fetchColumn();
    if($old){$db->commit();return $old;}
    $today=new DateTimeImmutable();
    $due=deadline($today);
    if(!$config['open']||$due<$today->format('Y-m-d')) throw new DomainException('closed');
    $used=query('SELECT sku,SUM(qty) FROM items JOIN orders ON orders.id=items.order_id WHERE email=? AND cancelled IS NULL GROUP BY sku',[$customer['email']])->fetchAll(PDO::FETCH_KEY_PAIR);
    $total=0;$items=[];
    foreach(variants() as $code){
        $qty=$cart[$code]??'0';
        if($qty==='0'||$qty==='') continue;
        if(!is_string($qty)||!preg_match('/^[1-9][0-9]{0,3}$/D',$qty)) throw new DomainException('invalid');
        [$sku,$variant]=array_pad(explode('-',$code,2),2,'');
        $cents=$p[$sku]['cents'];
        if(!$p[$sku]['active']||($prices[$sku]??null)!=(string)$cents) throw new DomainException('changed');
        if($sku!=='shirt'&&($used[$sku]??0)+$qty>5) throw new DomainException('limit');
        $total+=$qty*$cents;
        $items[]=compact('sku','variant','qty','cents');
    }
    if(!$items||$total>4294967295) throw new DomainException('invalid');
    foreach(demand($items) as $sku=>$qty){
        if($sku==='shirt')continue;
        if($p[$sku]['stock']<$qty) throw new DomainException('changed');
        query('UPDATE products SET stock=stock-? WHERE sku=?',[$qty,$sku]);
    }
    query('INSERT INTO orders(request_key,email,customer,lang,total,created,due,terms_snapshot) VALUES(?,?,?,?,?,?,?,?)',
        [$key,$customer['email'],json_encode($customer,JSON_THROW_ON_ERROR),$lang,$total,$today->format('Y-m-d H:i:s'),$due,termsSnapshot()]);
    $id=$db->lastInsertId();
    foreach($items as $l) query('INSERT INTO items VALUES(?,?,?,?,?)',[$id,...array_values($l)]);
    $db->commit();
    return $id;
}
