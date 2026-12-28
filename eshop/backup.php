<?php
// Only shop tables, in foreign-key order. Never dump unrelated hosting data.
const SHOP_TABLES = ['products', 'orders', 'items', 'withdrawals', 'admin_activity', 'payment_receipts', 'order_documents'];

function backupValue($value){
    if($value===null)return 'NULL';
    if(is_int($value))return (string)$value;
    // Hex literals preserve quotes, line breaks and UTF-8 independently of SQL escaping modes.
    return "X'".bin2hex($value)."'";
}

function buildShopBackup(PDO $db){
    // Finish the dump before sending headers. Larger exports spill to a temporary file.
    $file=fopen('php://temp/maxmemory:2097152','w+b');
    if(!$file)throw new RuntimeException('Cannot open backup stream');
    $write=static function($text)use($file){
        if(fwrite($file,$text)!==strlen($text))throw new RuntimeException('Incomplete backup write');
    };
    $buffered=$db->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);
    try{
        $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false);
        $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $db->beginTransaction();
        $write("-- Stredoslovenský Geovíkend · ".date(DATE_ATOM)."\n-- Import into an empty MariaDB database.\nSET NAMES utf8mb4;\n\n");
        foreach(SHOP_TABLES as $table){
            $schema=$db->query("SHOW CREATE TABLE `$table`");
            $ddl=$schema->fetchColumn(1);
            $schema->closeCursor();
            if(!$ddl)throw new RuntimeException('Missing table definition');
            $write($ddl.";\n\n");
        }
        $write("START TRANSACTION;\n");
        foreach(SHOP_TABLES as $table){
            $rows=$db->query("SELECT * FROM `$table`");
            $count=0;
            try{
                while($row=$rows->fetch(PDO::FETCH_ASSOC)){
                    if(!$count){
                        $columns=implode(', ',array_map(static fn($key)=>'`'.str_replace('`','``',$key).'`',array_keys($row)));
                        $prefix="INSERT INTO `$table` ($columns) VALUES ";
                    }
                    $write($prefix.'('.implode(',',array_map('backupValue',$row)).");\n");
                    $count++;
                }
            }finally{
                $rows->closeCursor();
            }
            $write("-- $table: $count\n");
        }
        $write("COMMIT;\n-- End of Stredoslovenský Geovíkend backup\n");
        $db->commit();
        if(!rewind($file))throw new RuntimeException('Cannot read backup stream');
        return $file;
    }finally{
        if($db->inTransaction())$db->rollBack();
        $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,$buffered);
    }
}

function downloadShopBackup(PDO $db){
    try{
        $file=buildShopBackup($db);
    }catch(Throwable $e){
        error_log('Shop backup failed: '.get_class($e).' '.$e->getCode());
        throw new DomainException('Zálohu sa nepodarilo vytvoriť. Skontrolujte prístup k databáze a voľné miesto na serveri.');
    }
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="geovikend-'.date('Y-m-d_H-i-s').'.sql"');
    header('X-Content-Type-Options: nosniff');
    fpassthru($file);
    fclose($file);
    exit;
}
