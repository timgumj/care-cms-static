<?php
declare(strict_types=1);
$root=dirname(__DIR__);
if(PHP_SAPI==='cli-server'&&in_array($_SERVER['REQUEST_METHOD']??'GET',['GET','HEAD'],true)){
 $assetPath=parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);
 if(is_string($assetPath)&&preg_match('~^/assets/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_.-]+\.(?:css|js|woff2?|ttf|svg)$~D',$assetPath)){
  $asset=realpath(__DIR__.$assetPath);$assetRoot=realpath(__DIR__.'/assets');
  if($asset&&$assetRoot&&str_starts_with($asset,$assetRoot.DIRECTORY_SEPARATOR)&&is_file($asset))return false;
 }
}
if(!getenv('CARE_FILE_ROOT'))putenv('CARE_FILE_ROOT='.$root.'/data');
if(!getenv('CARE_THEME_MEDIA_ROOT'))putenv('CARE_THEME_MEDIA_ROOT='.$root.'/examples/vita/theme');
if(!getenv('CARE_FRONTEND_ORIGIN')&&PHP_SAPI==='cli-server'){
 $port=$_SERVER['SERVER_PORT']??'';$host=$_SERVER['HTTP_HOST']??'';
 if(ctype_digit((string)$port)&&in_array($host,['127.0.0.1:'.$port,'localhost:'.$port],true))putenv('CARE_FRONTEND_ORIGIN=http://127.0.0.1:'.$port);
}
require $root.'/file-mode/public/index.php';
