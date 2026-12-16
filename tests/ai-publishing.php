<?php
declare(strict_types=1);
require __DIR__.'/Support.php';$fixture=fixture('blank');putenv('CARE_PAGE_BUILDER=1');
require $fixture['root'].'/file-mode/src/bootstrap.php';
$store=careFileStore();$ai=new CareFile\AiApi($store);$draftKey=$ai->createKey('Draft connection');$publisherKey=$ai->createKey('Publishing connection',true);$keys=$ai->keys();$draftId=array_key_first($keys);$publisherId=array_key_last($keys);
// Legacy records must stay draft-only without any migration or key rotation.
$keys[$draftId]=array_diff_key($keys[$draftId],['canPublish'=>true]);file_put_contents($store->root.'/ai-api.json',json_encode(['keys'=>$keys]));
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);$address=stream_socket_get_name($socket,false);fclose($socket);
$process=proc_open([PHP_BINARY,'-S',$address,'-t','public','public/index.php'],[0=>['pipe','r'],1=>['file',$fixture['work'].'/publishing.log','a'],2=>['file',$fixture['work'].'/publishing.log','a']],$pipes,$fixture['root']);fclose($pipes[0]);
$request=function($path,$body=null,$key=null)use($address,$publisherKey){$headers='Authorization: Bearer '.($key??$publisherKey)."\r\nConnection: close\r\nContent-Type: application/json";$text=@file_get_contents('http://'.$address.$path,false,stream_context_create(['http'=>['method'=>$body===null?'GET':'POST','header'=>$headers,'content'=>$body===null?'':json_encode($body),'ignore_errors'=>true,'timeout'=>30]]));return [(int)substr($http_response_header[0]??'',9,3),json_decode((string)$text,true)??$text];};
$ok=function($path,$body=null,$key=null)use($request){[$status,$value]=$request($path,$body,$key);if(!in_array($status,[200,201],true))throw new RuntimeException($path.' returned '.$status.' '.json_encode($value));return $value;};
$document=fn($tag,$text)=>['version'=>1,'nodes'=>[['id'=>'launch-root','type'=>'element','tag'=>$tag,'props'=>[],'children'=>[['id'=>'launch-text','type'=>'element','tag'=>'p','module'=>'paragraph','props'=>[],'children'=>[['id'=>'launch-copy','type'=>'text','text'=>$text]]]]]]];
try{
 for($i=0;$i<50;$i++){$probe=@fsockopen('127.0.0.1',(int)substr(strrchr($address,':'),1),$errno,$error,.1);if($probe){fclose($probe);break;}usleep(100000);}
 $contract=$ok('/api/ai/v1/');expect($contract['permissions']['publish']===true&&isset($contract['operations']['applySiteLayouts'],$contract['operations']['assignBlogTemplate']),'publishing connections discover their live actions');
 $legacy=$ok('/api/ai/v1/',null,$draftKey);expect($legacy['permissions']['publish']===false&&!isset($legacy['operations']['applySiteLayouts']),'legacy connections stay draft-only');
 $locale=$store->workspace()['pages']['home']['locale'];$page=$ok('/api/ai/v1/pages/',['title'=>'Launch page','kind'=>'page','locale'=>$locale,'slug'=>'ai-launch'])['page'];$endpoint='/api/ai/v1/pages/'.$page['id'].'/';
 $release=$store->current();$save=['version'=>$page['version'],'fields'=>['title'=>'AI launched website'],'document'=>$document('main','Built and published through the AI connection'),'publish'=>true];
 expect($request($endpoint,$save,$draftKey)[0]===403&&$store->current()===$release,'draft keys cannot publish or change the current release');
 $saved=$ok($endpoint,$save);expect($saved['published']===true&&$store->current()!==$release,'a publishing connection saves and publishes a complete page');
 expect(str_contains($request($page['path'])[1],'Built and published through the AI connection'),'the published page is visible on the frontend');
 expect($request($endpoint,$save)[0]===409,'publishing connections still cannot overwrite stale versions');
 $bad=$save;$bad['version']=$saved['page']['version'];$bad['document']['nodes'][0]['tag']='script';$before=$store->current();expect($request($endpoint,$bad)[0]===422&&$store->current()===$before,'invalid live saves leave the published release unchanged');
 expect($request('/api/ai/v1/site/',['name'=>'Unexpected setting'])[0]===403,'publishing does not grant site-setting access');
 $headerPath='/api/ai/v1/layouts/'.$locale.'/header/';$header=$ok($headerPath);$headerSave=['version'=>$header['version'],'document'=>$document('header','AI published shared header'),'publish'=>true];
 expect($request($headerPath,$headerSave,$draftKey)[0]===403,'draft connections cannot publish shared headers');$ok($headerPath,$headerSave);expect(str_contains($request($page['path'])[1],'AI published shared header'),'publishing connections can publish shared headers');
 $rules=$ok('/api/ai/v1/site-layouts/');$rules=$ok('/api/ai/v1/site-layouts/',['version'=>$rules['version'],'operation'=>'create','name'=>'Launch layout']);$setId=array_key_last($rules['sets']);
 $rules=$ok('/api/ai/v1/site-layouts/',['version'=>$rules['version'],'operation'=>'settings','id'=>$setId,'include'=>['page:'.$page['id']],'exclude'=>[]]);$areaPath='/api/ai/v1/site-layouts/'.$setId.'/'.$locale.'/footer/';$area=$ok($areaPath);$ok($areaPath,['version'=>$area['version'],'document'=>$document('footer','AI assigned footer'),'publish'=>false]);
 $rules=$ok('/api/ai/v1/site-layouts/');$apply=['version'=>$rules['version'],'operation'=>'publish'];expect($request('/api/ai/v1/site-layouts/',$apply,$draftKey)[0]===403,'draft connections cannot apply layout assignments');$ok('/api/ai/v1/site-layouts/',$apply);expect(str_contains($request($page['path'])[1],'AI assigned footer'),'publishing connections apply layout rules and their saved areas');
 $area=$ok($areaPath);$areaSave=['version'=>$area['version'],'document'=>$document('footer','AI revised footer'),'publish'=>true];expect($request($areaPath,$areaSave,$draftKey)[0]===403,'draft connections cannot publish assigned areas');$ok($areaPath,$areaSave);expect(str_contains($request($page['path'])[1],'AI revised footer'),'assigned layout areas can be published directly');
 $library=$ok('/api/ai/v1/library/');$template=['version'=>$library['version'],'operation'=>'save','kind'=>'template','name'=>'AI blog design','publish'=>true,'document'=>['version'=>1,'nodes'=>[['id'=>'post-title','type'=>'binding','binding'=>'title'],['id'=>'post-content','type'=>'binding','binding'=>'content']]]];
 expect($request('/api/ai/v1/library/',$template,$draftKey)[0]===403,'draft connections cannot publish blog templates');$savedTemplate=$ok('/api/ai/v1/library/',$template);$ok('/api/ai/v1/library/',['version'=>$savedTemplate['version'],'operation'=>'default','id'=>$savedTemplate['id']]);expect($store->published()['builderArticleTemplate']===$savedTemplate['id'],'publishing connections can publish and assign a shared blog design');
 expect($request('/api/ai/v1/library/',['version'=>$ok('/api/ai/v1/library/')['version'],'operation'=>'delete','id'=>$savedTemplate['id']])[0]===403,'publishing access does not add deletion access');
 $ai->setPublishing($publisherId,false);expect($ok('/api/ai/v1/')['permissions']['publish']===false,'disabling publication takes effect on the next request');$current=$ok($endpoint)['page'];$save['version']=$current['version'];expect($request($endpoint,$save)[0]===403,'a downgraded connection immediately loses publishing access');
 $ai->setPublishing($publisherId,true);expect($ok('/api/ai/v1/')['permissions']['publish']===true,'publication can be re-enabled without rotating the key');
 $ai->revokeKey($publisherId);expect($request('/api/ai/v1/')[0]===401,'revoking a publishing key removes all access');
 expect(!str_contains(file_get_contents($store->root.'/ai-api.json'),$draftKey)&&!str_contains(file_get_contents($store->root.'/ai-audit.log'),$publisherKey),'keys remain hashed and absent from the audit log');
 echo "AI publishing permission checks passed.\n";
}finally{proc_terminate($process);proc_close($process);}
