<?php
declare(strict_types=1);
require __DIR__.'/Support.php';
$fixture = fixture('blank');
putenv('CARE_THEME_MEDIA_ROOT='.$fixture['root'].'/examples/vita/theme');
putenv('CARE_PAGE_BUILDER=1');
require $fixture['root'].'/file-mode/src/bootstrap.php';
$store = careFileStore();
$ai = new CareFile\AiApi($store);
$key = $ai->createKey('Test tool');
$readApi = new CareFile\ContentApi($store->root);
$readKey = $readApi->createKey('Read-only test');
$readApi->setEnabled(true);
expect(!str_contains(file_get_contents($store->root.'/ai-api.json'), $key), 'AI key is stored as a hash');
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if (!$socket) throw new RuntimeException($errstr);
$address = stream_socket_get_name($socket, false);
fclose($socket);
$server = proc_open([PHP_BINARY, '-S', $address, '-t', 'public', 'public/index.php'], [0=>['pipe','r'],1=>['file',$fixture['work'].'/ai-server.log','a'],2=>['file',$fixture['work'].'/ai-server.log','a']], $pipes, $fixture['root']);
fclose($pipes[0]);
$request = static function (string $path, string $method = 'GET', ?array $input = null, string $token = '', array $extra = []) use ($address, $fixture, $server): array {
    $headers = ['Accept: application/json'];
    if ($token !== '') $headers[] = 'Authorization: Bearer '.$token;
    if ($input !== null) $headers[] = 'Content-Type: application/json';
    $headers = array_merge($headers, $extra);
    $stream = fopen('http://'.$address.$path, 'r', false, stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n", $headers),'content'=>$input === null ? '' : json_encode($input, JSON_THROW_ON_ERROR),'ignore_errors'=>true,'follow_location'=>0,'timeout'=>30]]));
    if (!$stream) throw new RuntimeException('AI request failed for '.$path.'; server status: '.json_encode(proc_get_status($server), JSON_THROW_ON_ERROR)."\n".file_get_contents($fixture['work'].'/ai-server.log'));
    $meta = stream_get_meta_data($stream); $body = stream_get_contents($stream); fclose($stream);
    return [(int)substr($meta['wrapper_data'][0], 9, 3), $body];
};
try {
    for ($i=0; $i<50; $i++) {
        $probe = @fsockopen('127.0.0.1', (int)substr(strrchr($address, ':'), 1), $errno, $errstr, .1);
        if ($probe) { fclose($probe); break; }
        usleep(100000);
    }
    expect($request('/api/ai/v1/')[0] === 401, 'AI API rejects anonymous requests');
    expect($request('/api/ai/v1/', 'GET', null, $readKey)[0] === 401, 'read-only keys cannot edit');
    expect($request('/api/ai/v1/', 'GET', null, $key, ['Origin: https://example.invalid'])[0] === 403, 'AI API rejects browser-origin requests');
    expect($request('/api/ai/v1/', 'GET', null, $key)[0] === 200, 'AI key can read the editing contract');
    [$status, $body] = $request('/api/ai/v1/pages/', 'POST', ['title'=>'First page','slug'=>'first','locale'=>'en-AT','kind'=>'page'], $key);
    expect($status === 201, 'AI can create a CMS page');
    $page = json_decode($body, true, 128, JSON_THROW_ON_ERROR)['page'];
    $path = '/api/ai/v1/pages/'.$page['id'].'/';
    expect($request($path, 'GET', null, $key)[0] === 200, 'AI can read page builder state');
    $document = ['version'=>1,'nodes'=>[['id'=>'main','type'=>'element','tag'=>'main','props'=>[],'children'=>[['id'=>'heading','type'=>'element','tag'=>'h1','module'=>'heading','props'=>[],'children'=>[['id'=>'text','type'=>'text','text'=>'Published by the AI connection']]]]]]];
    $save = ['version'=>$page['version'],'fields'=>['title'=>'First page'],'document'=>$document,'publish'=>true];
    [$status, $body] = $request($path, 'POST', $save, $key);
    if ($status !== 200) throw new RuntimeException('Publish failed: '.$status.' '.$body.' '.file_get_contents($fixture['work'].'/ai-server.log'));
    expect(true, 'AI can publish a validated builder page');
    [$status, $body] = $request('/en/first/');
    expect($status === 200 && str_contains($body, 'Published by the AI connection'), 'published builder page is publicly visible');
    expect($request($path, 'POST', $save, $key)[0] === 409, 'stale AI edits cannot overwrite newer content');
    $invalid = $save; $invalid['version']++; $invalid['document']['nodes'][0]['tag'] = 'script';
    expect($request($path, 'POST', $invalid, $key)[0] === 422, 'AI cannot publish unsupported builder markup');
    $withPosts = $save; $withPosts['version']++;
    $withPosts['document']['nodes'][0]['children'][] = ['id'=>'posts','type'=>'element','module'=>'posts','tag'=>'div','props'=>[],'children'=>[]];
    expect($request($path, 'POST', $withPosts, $key)[0] === 200, 'AI can publish a builder page containing a post list');
    $template = ['version'=>1,'nodes'=>[['id'=>'title','type'=>'binding','binding'=>'title'],['id'=>'body','type'=>'binding','binding'=>'content']]];
    [$status, $body] = $request('/api/ai/v1/library/', 'POST', ['version'=>1,'operation'=>'save','kind'=>'template','name'=>'Shared blog','document'=>$template,'publish'=>true], $key);
    if ($status !== 200) throw new RuntimeException('Template save failed: '.$status.' '.$body);
    $library = json_decode($body, true, 128, JSON_THROW_ON_ERROR);
    expect($request('/api/ai/v1/library/', 'POST', ['version'=>$library['version'],'operation'=>'default','id'=>$library['id']], $key)[0] === 200, 'AI can publish and assign a shared blog design');
    [$status, $body] = $request('/api/ai/v1/pages/', 'POST', ['title'=>'First article','slug'=>'first-article','locale'=>'en-AT','kind'=>'article'], $key);
    $article = json_decode($body, true, 128, JSON_THROW_ON_ERROR)['page'] ?? [];
    expect($status === 201, 'AI can create an article');
    $articleDoc = ['version'=>1,'nodes'=>[['id'=>'p','type'=>'element','tag'=>'p','module'=>'paragraph','props'=>[],'children'=>[['id'=>'text','type'=>'text','text'=>'Article text']]]]];
    $articlePath = '/api/ai/v1/pages/'.$article['id'].'/';
    expect($request($articlePath, 'POST', ['version'=>$article['version'],'fields'=>['title'=>'First article'],'document'=>$articleDoc,'publish'=>true], $key)[0] === 200, 'AI can publish an article');
    [$status, $body] = $request('/en/articles/first-article/');
    expect($status === 200 && str_contains($body, 'Article text'), 'published article uses the shared blog design');
    $store->changeCategories(static function(array &$site):void {
        \CareFile\Fields::save($site,null,'Location','','text','',[],true,'');
    });
    [$status,$body]=$request($articlePath,'GET',null,$key);
    $article=json_decode($body,true,128,JSON_THROW_ON_ERROR)['page'];
    $requiredSave=['version'=>$article['version'],'fields'=>['description'=>'Metadata update'],'publish'=>true];
    expect($request($articlePath,'POST',$requiredSave,$key)[0]===422,'AI cannot publish with an omitted required field');
    $requiredSave['publish']=false;
    [$status,$body]=$request($articlePath,'POST',$requiredSave,$key);
    expect($status===200,'AI can save an incomplete draft');
    $article=json_decode($body,true,128,JSON_THROW_ON_ERROR)['page'];
    $requiredSave['version']=$article['version'];$requiredSave['publish']=true;
    $requiredSave['fields']['fields']=['location'=>'Vienna'];
    expect($request($articlePath,'POST',$requiredSave,$key)[0]===200,'AI can publish after filling the required field');
    expect(is_file($store->root.'/ai-audit.log') && !str_contains(file_get_contents($store->root.'/ai-audit.log'), $key), 'AI writes are logged without the key');
    $ai->revokeKey(array_key_first($ai->keys()));
    expect($request('/api/ai/v1/', 'GET', null, $key)[0] === 401, 'revoked AI keys stop working');
    echo "AI API checks passed.\n";
} finally {
    proc_terminate($server);
    proc_close($server);
}
