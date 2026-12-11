<?php
declare(strict_types=1);

$root=dirname(__DIR__);$port=$argv[1]??'8062';
if(!ctype_digit($port)||(int)$port<1024||(int)$port>65535)exit("Choose a port between 1024 and 65535.\n");
$data=$root.'/data/demo-local';$marker=$data.'/.local-demo-baseline';
if(is_dir($data)&&!is_file($marker))exit("Existing unmarked storage was left untouched. Use a separate demo installation.\n");
putenv('CARE_CONFIG_FILE='.$root.'/dist/no-demo-hosting-config.php');
putenv('CARE_FILE_ROOT='.$data);putenv('CARE_THEME_MEDIA_ROOT='.$root.'/examples/vita/theme');
putenv('CARE_FRONTEND_ORIGIN=http://127.0.0.1:'.$port);putenv('CARE_PUBLIC_DEMO=1');
putenv('CARE_STATIC_PUBLISH=1');putenv('CARE_ALLOW_INDEXING=0');
require $root.'/file-mode/src/bootstrap.php';
if(!is_file($marker)){
    $origin='http://127.0.0.1:'.$port;
    $seed=(static function(string $origin):array{return require dirname(__DIR__).'/examples/vita/site.php';})($origin);
    $store=careFileStore();$store->initialize($seed);
    $store->writeAccount('private-demo-owner@example.invalid',(new Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher())->hash(bin2hex(random_bytes(32))));
    file_put_contents($marker,"Fictional VITA playground only.\n");
}
echo "Open http://127.0.0.1:$port/demo/\nKeep this window open. Click Enter demo; no password is needed.\n";
passthru(escapeshellarg(PHP_BINARY).' -S 127.0.0.1:'.$port.' -t '.escapeshellarg($root.'/public').' '.escapeshellarg($root.'/public/index.php'),$status);
exit($status);
