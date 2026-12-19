<?php
if(!defined('CUTS'))exit;

function downloadDocument(int $id,string $kind): never {
    $o=order($id);
    if(!$o||!in_array($kind,['invoice','receipt'],true))throw new DomainException('Neplatný doklad.');
    $pdf=archivedDocument($o,$kind);
    $filename=documentFilename($id,$kind);
    logActivity('export',$id,$filename);
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    echo $pdf;
    exit;
}

// PDF streams are already compressed. Write a standard stored ZIP without ext-zip.
// Buffer only the directory and one PDF at a time on shared hosting.
function downloadDocumentArchive(): never {
    global $db;
    $db->beginTransaction();
    [$count,$size]=query('SELECT COUNT(*),SUM(OCTET_LENGTH(pdf)) FROM order_documents')->fetch(PDO::FETCH_NUM);
    if(!$count)throw new DomainException('Archív dokladov je prázdny.');
    if($count>=65535||$size+200*$count>=4294967295)throw new DomainException('Archív prekračuje limit ZIP.');
    logActivity('export',null,'Archív dokladov ZIP · '.$count);
    $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false);
    $rows=query('SELECT order_id,kind,created,pdf FROM order_documents ORDER BY order_id,kind');
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="geovikend-doklady-'.date('Y-m-d').'.zip"');
    $directory='';
    $offset=0;
    foreach($rows as $row){
        $name=documentFilename($row['order_id'],$row['kind']);
        $d=getdate(strtotime($row['created']));
        $time=($d['hours']<<11)|($d['minutes']<<5)|($d['seconds']>>1);
        $date=(($d['year']-1980)<<9)|($d['mon']<<5)|$d['mday'];
        $length=strlen($row['pdf']);
        $fields=pack('vvvvvVVVvv',20,0,0,$time,$date,crc32($row['pdf']),$length,$length,strlen($name),0);
        $directory.="PK\x01\x02".pack('v',20).$fields.pack('vvvVV',0,0,0,0,$offset).$name;
        echo "PK\x03\x04",$fields,$name,$row['pdf'];
        $offset+=30+strlen($name)+$length;
    }
    $rows->closeCursor();
    $db->commit();
    echo $directory,"PK\x05\x06",pack('vvvvVVv',0,0,$count,$count,strlen($directory),$offset,0);
    exit;
}
