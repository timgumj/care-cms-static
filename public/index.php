<?php
declare(strict_types=1);
$root=dirname(__DIR__);
if(!getenv('CARE_FILE_ROOT'))putenv('CARE_FILE_ROOT='.$root.'/data');
if(!getenv('CARE_THEME_MEDIA_ROOT'))putenv('CARE_THEME_MEDIA_ROOT='.$root.'/examples/demo/theme');
if(!getenv('CARE_FRONTEND_ORIGIN')&&PHP_SAPI==='cli-server'){
 $port=$_SERVER['SERVER_PORT']??'';$host=$_SERVER['HTTP_HOST']??'';
 if(ctype_digit((string)$port)&&in_array($host,['127.0.0.1:'.$port,'localhost:'.$port],true))putenv('CARE_FRONTEND_ORIGIN=http://127.0.0.1:'.$port);
}
require $root.'/file-mode/public/index.php';
