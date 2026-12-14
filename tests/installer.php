<?php
declare(strict_types=1);
require __DIR__.'/Support.php';
$fixture = fixture();
putenv('CARE_PAGE_BUILDER');
$root = $fixture['root'];
$zipPath = $fixture['work'].'/installer.zip';
$package = $fixture['work'].'/package';
$process = proc_open([PHP_BINARY, $root.'/file-mode/bin/build-installer.php', '--output='.$zipPath], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes, $root);
fclose($pipes[0]); $output = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
if (proc_close($process) !== 0) throw new RuntimeException($output);
$zip = new ZipArchive();
if ($zip->open($zipPath) !== true || !$zip->extractTo($package)) throw new RuntimeException('Cannot extract installer fixture.');
foreach (['Store.php','Fields.php','Categories.php','Plugins.php','PublicDemo.php','Workspace.php','PageBuilder.php','CareOptions.php'] as $source) {
    expect($zip->getFromName('app/file-mode/src/'.$source) === file_get_contents($root.'/file-mode/src/'.$source), 'installer includes current '.$source.' fixes');
}
foreach(['care-settings.css','care-settings.js'] as $asset)expect($zip->getFromName('public/assets/'.$asset)===file_get_contents($root.'/public/assets/'.$asset),'installer includes current '.$asset);
expect($zip->getFromName('app/file-mode/templates/care-options.php')===file_get_contents($root.'/file-mode/templates/care-options.php'),'installer includes current tabbed Care Options');
expect($zip->getFromName('public/assets/page-editor.js') === file_get_contents($root.'/public/assets/page-editor.js'), 'installer includes the current editor drop-area fix');
$builderManifest=json_decode(file_get_contents($root.'/public/assets/studio-pilot/.vite/manifest.json'),true,32,JSON_THROW_ON_ERROR);
$builderFile='public/assets/studio-pilot/'.$builderManifest['builder.html']['file'];
expect($zip->getFromName($builderFile)===file_get_contents($root.'/'.$builderFile),'installer includes the current shared visual editor bundle');
foreach($builderManifest['builder.html']['css']??[] as $css){$asset='public/assets/studio-pilot/'.$css;expect($zip->getFromName($asset)===file_get_contents($root.'/'.$asset),'installer includes current editor workspace styling');}
expect($zip->getFromName('app/file-mode/public/index.php')===file_get_contents($root.'/file-mode/public/index.php'),'installer includes current global style controls and access checks');
expect($zip->getFromName('app/vendor/spomky-labs/otphp/src/OTP.php') === file_get_contents($root.'/vendor/spomky-labs/otphp/src/OTP.php'), 'installer includes the current OTP dependency');
expect($zip->getFromName('app/plugins/events/Plugin.php')===file_get_contents($root.'/plugins/events/Plugin.php')&&$zip->getFromName('app/plugins/announcements/Plugin.php')===file_get_contents($root.'/plugins/announcements/Plugin.php'),'installer bundles both current plugin implementations');
$zip->close();
expect(!is_file($package.'/data/account.json') && !is_file($package.'/data/installed'), 'installer contains no installation credentials');
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if (!$socket) throw new RuntimeException($errstr);
$address = stream_socket_get_name($socket, false);
fclose($socket);
$router = $fixture['work'].'/installer-router.php';
file_put_contents($router, '<?php $path=parse_url($_SERVER["REQUEST_URI"],PHP_URL_PATH); if(is_file($_SERVER["DOCUMENT_ROOT"].$path)) return false; $_SERVER["HTTPS"]="on"; if($path==="/bad-root") $_SERVER["DOCUMENT_ROOT"]=dirname($_SERVER["DOCUMENT_ROOT"]); if($path==="/no-https"){unset($_SERVER["HTTPS"]);$_SERVER["REMOTE_ADDR"]="192.0.2.1";} require '.var_export($package.'/public/index.php', true).';');
$server = proc_open([PHP_BINARY, '-S', $address, '-t', $package.'/public', $router], [0=>['pipe','r'],1=>['file',$fixture['work'].'/installer-server.log','a'],2=>['file',$fixture['work'].'/installer-server.log','a']], $pipes, $root);
fclose($pipes[0]);
$request = static function (string $method, array $fields = [], string $path = '/', string $cookie = '') use ($address): array {
    $stream = fopen('http://'.$address.$path, 'r', false, stream_context_create(['http'=>['method'=>$method,'header'=>"Content-Type: application/x-www-form-urlencoded\r\nCookie: ".$cookie,'content'=>http_build_query($fields),'ignore_errors'=>true,'follow_location'=>0,'timeout'=>30]]));
    if (!$stream) throw new RuntimeException('Installer request failed.');
    $meta = stream_get_meta_data($stream); $body = stream_get_contents($stream); fclose($stream);
    return [(int)substr($meta['wrapper_data'][0], 9, 3), $body, $meta['wrapper_data']];
};
try {
    for ($i=0; $i<50; $i++) {
        $probe = @fsockopen('127.0.0.1', (int)substr(strrchr($address, ':'), 1), $errno, $errstr, .1);
        if ($probe) { fclose($probe); break; }
        usleep(100000);
    }
    expect($request('GET', [], '/bad-root')[0] === 503 && !is_file($package.'/data/account.json'), 'installer rejects an incorrect document root');
    expect($request('GET', [], '/no-https')[0] === 403 && !is_file($package.'/data/account.json'), 'installer requires HTTPS on hosting');
    [$status] = $request('GET');
    expect($status === 200 && is_file($package.'/data/installation-code.txt'), 'installer creates a private ownership code');
    $validCode = file_get_contents($package.'/data/installation-code.txt');
    file_put_contents($package.'/data/installation-code.txt', '');
    expect($request('GET')[0] === 503, 'an empty ownership code fails closed');
    file_put_contents($package.'/data/installation-code.txt', $validCode);
    $password = bin2hex(random_bytes(16));
    $fields = ['code'=>'wrong','name'=>'Example','email'=>'owner@example.invalid','password'=>$password,'password_confirm'=>$password,'starter'=>'blank'];
    [$status, $body] = $request('POST', $fields);
    expect($status === 200 && str_contains($body, 'incorrect') && !is_file($package.'/data/account.json'), 'incorrect installation code cannot create an account');
    for ($i = 0; $i < 9; $i++) [$status, $body] = $request('POST', $fields);
    clearstatcache();
    expect(str_contains($body, 'Too many') && !is_file($package.'/data/installation-code.txt'), 'repeated wrong codes replace the installation code');
    $request('GET');
    $replaced = file_get_contents($package.'/data/installation-code.txt');
    expect($replaced !== $validCode, 'a fresh installation code is generated');
    $validCode = $replaced;
    touch($package.'/data/installation-code.txt', time() - 90000);
    $request('GET');
    clearstatcache();
    $validCode = file_get_contents($package.'/data/installation-code.txt');
    expect(filemtime($package.'/data/installation-code.txt') > time() - 60, 'expired installation codes are renewed');
    $fields['code'] = trim($validCode);
    $invalidPlugins=$fields;$invalidPlugins['plugins']=['unknown'];expect($request('POST',$invalidPlugins)[0]===200&&!is_file($package.'/data/install-in-progress'),'invalid plugin choices do not lock installation');
    file_put_contents($package.'/data/workspace.json', '{"existing":true}');
    expect($request('POST', $fields)[0] === 409 && file_get_contents($package.'/data/workspace.json') === '{"existing":true}', 'installer refuses to overwrite an existing data folder');
    unlink($package.'/data/workspace.json');
    [$status] = $request('POST', $fields);
    expect($status === 303 && is_file($package.'/data/current') && is_file($package.'/app/file-mode/config.php'), 'valid setup creates an installed website');
    expect(!is_file($package.'/data/installation-code.txt'), 'installation code is removed');
    expect($request('GET')[0] === 200, 'installed homepage responds');
    [$status, $html, $headers] = $request('GET', [], '/manage/login/');
    preg_match('/name="_token"[^>]*value="([^"]+)"/', $html, $token);
    $cookies = [];
    foreach ($headers as $header) if (preg_match('/^Set-Cookie: ([^;]+)/i', $header, $match)) $cookies[] = $match[1];
    expect($status === 200 && isset($token[1]) && (bool)$cookies, 'installed login screen responds');
    [$status, , $headers] = $request('POST', ['_token'=>html_entity_decode($token[1]),'username'=>$fields['email'],'password'=>$password], '/manage/login/', implode('; ', $cookies));
    expect($status === 303, 'new administrator can sign in');
    $cookies = [];
    foreach ($headers as $header) if (preg_match('/^Set-Cookie: ([^;]+)/i', $header, $match)) $cookies[] = $match[1];
    [$status, $html] = $request('GET', [], '/manage/builder/home/', implode('; ', $cookies));
    preg_match('~src="(/assets/studio-pilot/[^"]+\.js)"~', $html, $script);
    $assetStatus=isset($script[1])?$request('GET', [], $script[1])[0]:0;
    if($status!==200||$assetStatus!==200){$log=is_file($package.'/data/log/php.log')?file_get_contents($package.'/data/log/php.log'):'';preg_match('/PHP (?:Fatal error|Warning):[^\r\n]+/',$log,$diagnostic);echo 'Builder diagnostic: HTTP '.$status.', asset '.$assetStatus.' '.($diagnostic[0]??'')."\n";}
    expect($status === 200 && isset($script[1]) && $assetStatus === 200, 'installed visual builder and its JavaScript asset respond');
    [$status] = $request('POST', $fields);
    expect($status !== 303, 'the installer cannot run again');
    echo "Installer checks passed.\n";
} finally {
    proc_terminate($server);
    proc_close($server);
}
$package = $fixture['work'].'/package-vita';
$zip = new ZipArchive();
if ($zip->open($zipPath) !== true || !$zip->extractTo($package)) throw new RuntimeException('Cannot extract VITA installer fixture.');
$zip->close();
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if (!$socket) throw new RuntimeException($errstr);
$address = stream_socket_get_name($socket, false);
fclose($socket);
$router = $fixture['work'].'/vita-router.php';
file_put_contents($router, '<?php $_SERVER["HTTPS"]="on"; require '.var_export($package.'/public/index.php', true).';');
$server = proc_open([PHP_BINARY, '-S', $address, '-t', $package.'/public', $router], [0=>['pipe','r'],1=>['file',$fixture['work'].'/vita-server.log','a'],2=>['file',$fixture['work'].'/vita-server.log','a']], $pipes, $root);
fclose($pipes[0]);
try {
    for ($i=0; $i<50; $i++) {
        $probe = @fsockopen('127.0.0.1', (int)substr(strrchr($address, ':'), 1), $errno, $errstr, .1);
        if ($probe) { fclose($probe); break; }
        usleep(100000);
    }
    $vitaRequest = static function (string $method, array $fields = []) use ($address): int {
        $stream = fopen('http://'.$address.'/', 'r', false, stream_context_create(['http'=>['method'=>$method,'header'=>'Content-Type: application/x-www-form-urlencoded','content'=>http_build_query($fields),'ignore_errors'=>true,'follow_location'=>0,'timeout'=>30]]));
        if (!$stream) throw new RuntimeException('VITA installer request failed.');
        $meta = stream_get_meta_data($stream); fclose($stream);
        return (int)substr($meta['wrapper_data'][0], 9, 3);
    };
    expect($vitaRequest('GET') === 200, 'VITA installer opens');
    $password = bin2hex(random_bytes(16));
    $fields = ['code'=>trim(file_get_contents($package.'/data/installation-code.txt')),'name'=>'Example','email'=>'owner@example.invalid','password'=>$password,'password_confirm'=>$password,'starter'=>'vita','plugins'=>['events','announcements']];
    expect($vitaRequest('POST', $fields) === 303, 'VITA starter installs');
    $site = json_decode(file_get_contents($package.'/data/workspace.json'), true, 128, JSON_THROW_ON_ERROR);
    expect(($site['plugins']['events']['enabled']??false)&&($site['plugins']['announcements']['enabled']??false)&&isset($site['pages']['care-events-en']),'installer applies optional plugin selections');
    expect(($site['starter'] ?? '') === 'vita' && isset($site['pages']['vita-en-home']) && $vitaRequest('GET') === 200, 'VITA site is published');
} finally {
    proc_terminate($server);
    proc_close($server);
}
