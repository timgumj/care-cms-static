<?php
declare(strict_types=1);
require __DIR__.'/Support.php';
$templateMode = ($argv[1] ?? '') === '--template';
$fixture = fixture($templateMode ? 'demo' : 'vita');
putenv('CARE_PAGE_BUILDER=1');
require $fixture['root'].'/file-mode/src/bootstrap.php';
$store = careFileStore();
$api = new CareFile\ContentApi($store->root);
$key = $api->createKey('VITA read test');
$api->setEnabled(true);
$ai = new CareFile\AiApi($store);
$editingKey = $ai->createKey('VITA edit test');
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if (!$socket) throw new RuntimeException($errstr);
$address = stream_socket_get_name($socket, false);
fclose($socket);
$server = proc_open([PHP_BINARY,'-S',$address,'-t','public','public/index.php'],[0=>['pipe','r'],1=>['file',$fixture['work'].'/server.log','a'],2=>['file',$fixture['work'].'/server.log','a']],$pipes,$fixture['root']);
fclose($pipes[0]);
$request = static function(string $path,string $token='',string $method='GET',?array $input=null) use($address): array {
    $headers=['Accept: application/json'];
    if ($token!=='') $headers[]='Authorization: Bearer '.$token;
    if ($input!==null) $headers[]='Content-Type: application/json';
    $context=stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n",$headers),'content'=>$input===null?'':json_encode($input,JSON_THROW_ON_ERROR),'ignore_errors'=>true,'follow_location'=>0,'timeout'=>30]]);
    $body=file_get_contents('http://'.$address.$path,false,$context);
    if ($body===false || empty($http_response_header[0])) throw new RuntimeException('Request failed for '.$path.'.');
    return [(int)substr($http_response_header[0],9,3),$body];
};
$json = static function(array $response): array {
    if($response[0]!==200) throw new RuntimeException('Unexpected API response: '.$response[0].' '.$response[1]);
    return json_decode($response[1],true,128,JSON_THROW_ON_ERROR);
};
try {
    for($i=0;$i<50;$i++){
        $probe=@fsockopen('127.0.0.1',(int)substr(strrchr($address,':'),1),$errno,$errstr,.1);
        if($probe){fclose($probe);break;} usleep(100000);
    }
    if ($templateMode) {
        $schema=$json($request('/api/v1/schema/',$key));
        expect(count($schema['templates'])>0,'declared-field templates remain in the frontend schema');
        $list=$json($request('/api/v1/pages/',$key));
        $row=$list['pages'][0];
        $entry=$json($request('/api/v1/pages/?path='.rawurlencode($row['path']),$key))['entry'];
        expect($entry['contentModel']==='template'&&isset($entry['fields'],$entry['templateData']),'existing template fields and rendering data remain compatible');
        echo "Template frontend compatibility checks passed.\n";
        return;
    }
    expect($request('/api/v1/schema/')[0]===401,'VITA content still requires a key');
    expect($request('/api/ai/v1/',$key)[0]===401,'read-only credentials cannot use the editing API');
    expect($request('/api/v1/pages/',$key,'POST',[])[0]===405,'Content API remains read-only');
    $schema=$json($request('/api/v1/schema/',$key));
    expect(isset($schema['builder']['catalog']['modules']['heading'],$schema['builder']['textControls'],$schema['contentModels']['builder']),'VITA schema describes builder modules and typography');
    expect(count($schema['pageModels'])>=20,'VITA schema lists actual pages even without field templates');
    $prompt=CareFile\ContentApi::prompt($store->published(),'https://cms.example');
    expect(str_contains($prompt,'entry.builder.document')&&str_contains($prompt,'VITA builder pages')&&str_contains($prompt,'/api/ai/v1/'),'generated frontend instructions explain VITA and the editing boundary');
    $aiPrompt=CareFile\AiApi::prompt('https://cms.example');
    expect(str_contains($aiPrompt,'publish=false')&&str_contains($aiPrompt,'409')&&str_contains($aiPrompt,'do not turn off VITA'),'AI instructions use drafts, conflict checks and existing VITA content');
    $details=$json($request('/api/v1/pages/?path=/en/',$key))['entry'];
    expect($details['contentModel']==='builder'&&count($details['builder']['document']['nodes'])>0,'unmodified VITA home exposes its complete builder body');
    $types=[];$texts=[];$sources=$details['builder']['sources'];
    // Check references without printing a line for every node.
    $references=function(array $nodes) use(&$references,$sources): bool {
        foreach($nodes as $n){if(isset($n['source'])&&!isset($sources[$n['source']]))return false;if(!$references($n['children']??[]))return false;}return true;
    };
    expect($references($details['builder']['document']['nodes']),'all VITA source references resolve');
    $collect=function(array $nodes) use(&$collect,&$types,&$texts):void{foreach($nodes as $n){if($n['type']==='text')$texts[]=$n['text'];if(isset($n['tag']))$types[$n['tag']]=true;$collect($n['children']??[]);}};
    $collect($details['builder']['document']['nodes']);
    expect(isset($types['h1'],$types['p'],$types['img'],$types['a'])&&strlen(implode('',$texts))>100,'VITA API includes headings, paragraphs, images and links');
    expect(!array_intersect(['builderLibrary','accounts','builderSources'],array_keys($details)),'public response does not dump private workspace state');
    $path='/api/ai/v1/pages/vita-en-home/';
    $editing=$json($request($path,$editingKey));
    $document=$editing['document'];
    $changed=false;
    $edit=function(array &$nodes) use(&$edit,&$changed):void {
        foreach($nodes as &$node){
            if(!$changed&&($node['tag']??'')==='h1'){
                $node['children']=[['id'=>'ai-test-title','type'=>'text','text'=>'A VITA AI draft that stays editable']];$changed=true;
            } elseif(isset($node['children'])) $edit($node['children']);
        }unset($node);
    };
    $edit($document['nodes']);
    expect($changed,'AI finds and edits an existing VITA heading');
    $save=['version'=>$editing['page']['version'],'fields'=>[],'document'=>$document,'publish'=>false];
    $draft=$json($request($path,$editingKey,'POST',$save));
    $published=$json($request('/api/v1/pages/?path=/en/',$key))['entry'];
    expect(!str_contains(json_encode($published),'A VITA AI draft that stays editable'),'read-only API never leaks unpublished draft changes');
    $reread=$json($request($path,$editingKey));
    expect($reread['document']===$document,'AI draft rereads as the same visual-builder document');
    CareFile\PageBuilder::validate($reread['document'],$reread['sources']);
    // The dashboard loads this same Store/PageBuilder state. Simulate a subsequent visual edit.
    $page=$store->workspace()['pages']['vita-en-home'];
    $loaded=CareFile\PageBuilder::load($page,$store->workspace());
    expect($loaded['document']===$document,'visual editor loads AI edits without conversion');
    $visual=$document;
    $append=function(array &$nodes) use(&$append):bool{foreach($nodes as &$n){if(($n['id']??'')==='ai-test-title'){$n['text']='AI and visual editing work together';return true;}if(isset($n['children'])&&$append($n['children']))return true;}unset($n);return false;};
    expect($append($visual['nodes']),'visual edit can target the AI-created text node');
    $store->updatePage($page['id'],$page['version'],['title'=>$page['title'],'description'=>$page['description'],'content'=>$page['content'],'builderDocument'=>$visual],false,'owner');
    expect($request($path,$editingKey,'POST',$save)[0]===409,'stale AI changes cannot overwrite a visual edit');
    $latest=$json($request($path,$editingKey));
    expect($request($path,$editingKey,'POST',['version'=>$latest['page']['version'],'fields'=>[],'document'=>$latest['document'],'publish'=>true])[0]===403,'AI cannot publish the visual edit');
    $current=$latest['page'];$store->updatePage($current['id'],$current['version'],$current,true,'owner');
    $published=$json($request('/api/v1/pages/?path=/en/',$key))['entry'];
    expect(str_contains(json_encode($published['builder']['document']),'AI and visual editing work together'),'published API returns the final shared builder document');
    [$status,$html]=$request('/en/');
    expect($status===200&&str_contains($html,'AI and visual editing work together'),'AI and visual changes appear on the published frontend');
    $privateDraft=$store->createEntry(['title'=>'Private connection draft','slug'=>'private-connection-draft','locale'=>'en-AT','kind'=>'page']);
    expect($request('/api/v1/pages/?path=/en/private-connection-draft/',$key)[0]===404,'new unpublished pages are unavailable to frontend clients');
    $list=$json($request('/api/v1/pages/',$key));
    expect(!str_contains(json_encode($list),$privateDraft),'frontend lists exclude private drafts');
    $list=$json($request('/api/ai/v1/pages/',$editingKey));
    expect(str_contains(json_encode($list),$privateDraft)&&isset($list['pages'][0]['builderSupported']),'editing API discovers drafts and builder support');
    $api->revokeKey(array_key_first($api->config()['keys']));
    expect($request('/api/v1/schema/',$key)[0]===401,'revoked frontend keys stop working');
    $zip=new ZipArchive();$zipFile=$fixture['work'].'/frontend.zip';$zip->open($zipFile,ZipArchive::CREATE);
    $zip->addFromString('frontend.js','const secret="'.$editingKey.'";');$zip->close();
    expect(count(CareFile\ContentApi::check($zipFile,$store->published())['errors'])>0,'frontend scan rejects embedded AI editing keys');
    echo "VITA AI connection checks passed.\n";
} finally {
    proc_terminate($server);proc_close($server);
}
