<?php
require __DIR__.'/core.php';
require __DIR__.'/lang.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
ini_set('display_errors','0');
session_name('geovikendshop');
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','cookie_secure'=>!empty($_SERVER['HTTPS'])]);
$csrf=$_SESSION['csrf']??=bin2hex(random_bytes(32));
$post=$_SERVER['REQUEST_METHOD']==='POST';
if($post&&!hash_equals($csrf,(string)($_POST['csrf']??''))) {http_response_code(403);exit('Refresh');}
function field(){global $csrf;echo '<input type="hidden" name="csrf" value="'.$csrf.'">';}
$config=is_file(__DIR__.'/config.php')?require __DIR__.'/config.php':null;
if(!$config){http_response_code(503);exit('Configure config.php and import schema.sql.');}
$db=new PDO($config['dsn'],$config['user'],$config['password'],[
 PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$lang='sk';
require_once __DIR__.'/policies.php';
require_once __DIR__.'/layout.php';
