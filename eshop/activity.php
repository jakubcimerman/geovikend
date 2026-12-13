<?php
if(!defined('CUTS'))exit;

const STAFF_ROLES=['admin'=>'Administrátor','volunteer'=>'Dobrovoľník'];
const STAFF_EVENTS=[
    'login'=>'Prihlásenie','logout'=>'Odhlásenie','product'=>'Úprava produktu',
    'paid'=>'Platba potvrdená','cancel'=>'Objednávka zrušená','replace'=>'Kód nahradený',
    'pickup_mail'=>'E-mail s kódom','resend'=>'Opätovné odoslanie faktúry',
    'remind'=>'Pripomienka platby','bulk_remind'=>'Hromadná pripomienka',
    'lookup'=>'Kontrola kódu','collect'=>'Objednávka vydaná',
    'receipt'=>'Potvrdenie odstúpenia e-mailom','resolve'=>'Odstúpenie vybavené',
    'test_mail'=>'Test SMTP','export'=>'Žiadosť o export','backup'=>'Žiadosť o zálohu'
];

// Only pass server-generated details. Never store request bodies, tokens or mail contents.
function logActivity(string $event,?int $orderId=null,string $detail=''): void {
    $actor=$_SESSION['role']??'';
    if(!isset(STAFF_ROLES[$actor],STAFF_EVENTS[$event]))return;
    query('INSERT INTO admin_activity(logged_at,actor,event_type,order_id,detail) VALUES(?,?,?,?,?)',
        [date('Y-m-d H:i:s'),$actor,$event,$orderId,$detail]);
}

function activityPage(): void {
    if(($_SESSION['role']??'')!=='admin')return;
    $params=['page'=>'activity'];
    $where=$args=[];
    $options=['actor'=>STAFF_ROLES,'event_type'=>STAFF_EVENTS];
    foreach($options as $key=>$choices){
        $value=$_GET[$key]??'';
        if(is_string($value)&&isset($choices[$value])){
            $where[]="$key=?";
            $params[$key]=$args[]=$value;
        }
    }
    $number=filter_input(INPUT_GET,'order_id',FILTER_VALIDATE_INT);
    if($number>0){
        $where[]='order_id=?';
        $params['order_id']=$args[]=$number;
    }
    $page=max(1,min(1000000,(int)($_GET['p']??1)));
    $sql='SELECT * FROM admin_activity'.($where?' WHERE '.implode(' AND ',$where):'');
    $rows=query($sql.' ORDER BY id DESC LIMIT 51 OFFSET '.(($page-1)*50),$args)->fetchAll();
    ?>
    <section>
    <h2>Denník aktivít</h2>
    <form method=get class=row>
    <input type=hidden name=page value=activity>
    <label>Číslo objednávky <input type=number min=1 name=order_id value="<?=$params['order_id']??''?>"></label>
    <?php foreach($options as $key=>$choices):?>
    <label><?=$key==='actor'?'Rola':'Akcia'?> <select name="<?=$key?>">
    <option value="">Všetky</option>
    <?php foreach($choices as $value=>$label):?>
    <option value="<?=$value?>" <?=($params[$key]??'')===$value?'selected':''?>><?=$label?></option>
    <?php endforeach?>
    </select></label>
    <?php endforeach?>
    <button>Filtrovať</button><a href="?page=activity">Zrušiť filtre</a>
    </form>
    <?php if(!$rows):?><p>Žiadne záznamy.</p><?php else:?>
    <div class=tablewrap><table class=activity>
    <thead><tr><th>Dátum a čas</th><th>Rola</th><th>Objednávka</th><th>Akcia</th><th>Podrobnosti</th></tr></thead>
    <tbody>
    <?php foreach(array_slice($rows,0,50) as $row):?>
    <tr><td><?=date('d.m.Y H:i:s',strtotime($row['logged_at']))?></td>
    <td><?=h(STAFF_ROLES[$row['actor']]??'—')?></td>
    <td><?php if($row['order_id']):?><a href="?page=activity&amp;order_id=<?=$row['order_id']?>">#<?=$row['order_id']?></a><?php else:?>—<?php endif?></td>
    <td><?=h(STAFF_EVENTS[$row['event_type']]??'—')?></td><td><?=h($row['detail'])?></td></tr>
    <?php endforeach?>
    </tbody></table></div>
    <?php endif?>
    <nav class=row>
    <?php if($page>1):?><a href="?<?=h(http_build_query($params+['p'=>$page-1]))?>">Novšie</a><?php endif?>
    <?php if(count($rows)>50):?><a href="?<?=h(http_build_query($params+['p'=>$page+1]))?>">Staršie</a><?php endif?>
    </nav></section>
    <?php
}
