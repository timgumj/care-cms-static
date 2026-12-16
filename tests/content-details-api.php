<?php
declare(strict_types=1);
require __DIR__.'/Support.php';$fixture=fixture('blank');putenv('CARE_PAGE_BUILDER=1');
require $fixture['root'].'/file-mode/src/bootstrap.php';
$store=careFileStore();$store->changeCategories(function(array &$s){CareFile\Fields::save($s,null,'Opening hours','opening_hours','items','',[],false,'',['targets'=>['page'],'children'=>[['key'=>'day','label'=>'Day','type'=>'text'],['key'=>'opens','label'=>'Opens','type'=>'time']]]);});
$ai=new CareFile\AiApi($store);$key=$ai->createKey('Content detail test');
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);$address=stream_socket_get_name($socket,false);fclose($socket);
$process=proc_open([PHP_BINARY,'-d','opcache.enable_cli=0','-S',$address,'-t','public','public/index.php'],[0=>['pipe','r'],1=>['file',$fixture['work'].'/api.log','a'],2=>['file',$fixture['work'].'/api.log','a']],$pipes,$fixture['root']);fclose($pipes[0]);
$request=function($path,$body=null)use($address,$key){$text=@file_get_contents('http://'.$address.$path,false,stream_context_create(['http'=>['method'=>$body===null?'GET':'POST','header'=>"Authorization: Bearer ".$key."\r\nContent-Type: application/json\r\nConnection: close",'content'=>$body===null?'':json_encode($body),'ignore_errors'=>true,'timeout'=>30]]));return [(int)substr($http_response_header[0]??'',9,3),json_decode((string)$text,true)];};
try{
 for($i=0;$i<50;$i++){$probe=@fsockopen('127.0.0.1',(int)substr(strrchr($address,':'),1),$errno,$error,.1);if($probe){fclose($probe);break;}usleep(100000);}
 $schema=$request('/api/ai/v1/');expect($schema[0]===200&&isset($schema[1]['customFields'][0]['children'],$schema[1]['fieldRules']),'AI discovers structured details and their value rules');
 $release=$store->current();$page=$request('/api/ai/v1/pages/home/')[1]['page'];
 $input=['version'=>$page['version'],'fields'=>['fields'=>['opening_hours'=>[['day'=>'Monday','opens'=>'09:00']]]],'publish'=>false];
 $saved=$request('/api/ai/v1/pages/home/',$input);expect($saved[0]===200&&$saved[1]['page']['fields']['opening_hours'][0]['opens']==='09:00','AI saves structured detail values as a draft');expect($store->current()===$release,'AI detail edits cannot change the published release');
 $input['version']=$saved[1]['page']['version'];$input['publish']=true;expect($request('/api/ai/v1/pages/home/',$input)[0]===403,'AI cannot publish structured details');
 $input['publish']=false;$input['fields']['fields']['opening_hours'][0]['opens']='29:00';expect($request('/api/ai/v1/pages/home/',$input)[0]===422,'AI uses the same server validation as the dashboard');
 $input['fields']['fields']['opening_hours']=['not-a-list'=>[]];expect($request('/api/ai/v1/pages/home/',$input)[0]===422,'AI cannot replace a repeatable field with an invalid shape');
 echo "Content detail AI checks passed.\n";
}finally{proc_terminate($process);proc_close($process);}
