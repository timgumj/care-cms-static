<?php
declare(strict_types=1);
require __DIR__.'/Support.php';$fixture=fixture();require $fixture['root'].'/file-mode/src/bootstrap.php';$store=careFileStore();
$editorPassword=bin2hex(random_bytes(20));$store->saveTeamMember(null,['email'=>'editor@example.invalid','name'=>'Example Editor','role'=>'editor','enabled'=>'1','password'=>$editorPassword]);
$server=proc_open([PHP_BINARY,'-S','127.0.0.1:8088','-t','public','public/index.php'],[0=>['pipe','r'],1=>['file',$fixture['work'].'/server.log','a'],2=>['file',$fixture['work'].'/server.log','a']],$pipes,$fixture['root']);fclose($pipes[0]);
final class Browser {
 public array $cookies=[];public string $token='';
 public function request(string $path,string $method='GET',?array $fields=null,bool $csrf=true):array {
  if($fields!==null&&$csrf)$fields['_token']=$this->token;
  $headers=['Cookie: '.implode('; ',array_map(static fn($k,$v)=>$k.'='.$v,array_keys($this->cookies),$this->cookies))];if($fields!==null)$headers[]='Content-Type: application/x-www-form-urlencoded';
  $stream=@fopen('http://127.0.0.1:8088'.$path,'r',false,stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n",$headers),'content'=>$fields===null?'':http_build_query($fields),'ignore_errors'=>true,'follow_location'=>0,'timeout'=>20]]));if(!$stream)throw new RuntimeException('HTTP request failed');
  $meta=stream_get_meta_data($stream);$html=stream_get_contents($stream);fclose($stream);$status=(int)substr($meta['wrapper_data'][0],9,3);
  foreach($meta['wrapper_data'] as $header)if(preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i',$header,$match))$this->cookies[$match[1]]=$match[2];
  if(preg_match('/name="_token"[^>]*value="([^"]+)"/',$html,$match))$this->token=html_entity_decode($match[1]);
  return ['status'=>$status,'html'=>$html,'headers'=>$meta['wrapper_data']];
 }
 public function login(string $name,string $password):void {$this->request('/manage/login/');$result=$this->request('/manage/login/','POST',['username'=>$name,'password'=>$password]);expect($result['status']===303,'account can sign in');$this->request('/manage/');}
}
try {
 for($i=0;$i<50;$i++){if(@fsockopen('127.0.0.1',8088,$error,$message,.1))break;usleep(100000);}
 $anonymous=new Browser();expect($anonymous->request('/')['status']===200,'public static homepage responds');expect($anonymous->request('/manage/accounts/')['status']===303,'anonymous account access blocked');expect($anonymous->request('/manage/login/','POST',['username'=>'invalid','password'=>'invalid'],false)['status']===403,'login requires CSRF');
 $missing=$anonymous->request('/missing-page/');
 expect($missing['status']===404&&str_contains($missing['html'],'Page not found')&&str_contains($missing['html'],'Go to homepage')&&in_array('X-Robots-Tag: noindex, nofollow',$missing['headers'],true),'missing pages return a branded HTML 404');
 expect($anonymous->request('/missing-page/','HEAD')['html']===''&&$anonymous->request('/assets/missing.css')['status']===404,'HEAD and asset errors retain their HTTP behavior');
 $owner=new Browser();$owner->login($fixture['username'],$fixture['password']);
 foreach(['/manage/','/manage/pages/','/manage/media/','/manage/accounts/','/manage/security/','/manage/settings/general/','/manage/settings/sessions/','/manage/plugins/','/manage/plugins/forms/','/manage/media/audio/','/manage/edit/home/','/manage/new/?kind=article'] as $path){$response=$owner->request($path);if($response['status']===303&&str_starts_with($path,'/manage/new/')){foreach($response['headers'] as $header)if(str_starts_with($header,'Location: ')){$response=$owner->request(substr($header,10));break;}}if($response['status']!==200)throw new RuntimeException($path.' returned '.$response['status'].': '.$response['html'].' Log: '.file_get_contents($fixture['work'].'/server.log'));expect(true,'screen works: '.$path);}
 foreach(['/manage/integrations/','/manage/settings/add-ons/'] as $path)expect(in_array('Location: /manage/plugins/',$owner->request($path)['headers'],true),'old settings bookmark opens Plugins');
 expect(str_contains($owner->request('/manage/plugins/')['html'],'id="plugin-support-email"'),'plugin directory renders its complete catalogue');
 $version=$store->workspace()['configVersion'];
 expect($owner->request('/manage/plugins/','POST',['plugin'=>'google-sheets','enabled'=>'1','version'=>$version])['status']===303,'administrator can activate Google Sheets');
 $sheets=$owner->request('/manage/plugins/google-sheets/');
 expect($sheets['status']===200&&str_contains($sheets['html'],'<h1>Google Sheets</h1>'),'active Google Sheets has its own setup page');
 $connect=$owner->request('/manage/plugins/connect/');expect($connect['status']===200&&str_contains($connect['html'],'AI editing connection'),'administrator can manage AI editing keys');
 $created=$owner->request('/manage/plugins/connect/','POST',['action'=>'ai-create','name'=>'My AI']);expect($created['status']===303,'AI key creation redirects without resubmitting');
 $created=$owner->request('/manage/plugins/connect/');expect($created['status']===200&&preg_match('/cak_[a-f0-9]{64}/',$created['html'])===1,'AI key is shown once when created');
 expect(preg_match('/cak_[a-f0-9]{64}/',$owner->request('/manage/plugins/connect/')['html'])===0,'AI key is not shown again');
 $keys=(new CareFile\AiApi($store))->keys();$keyId=array_key_first($keys);expect($keyId!==null,'AI key is saved');
 expect($owner->request('/manage/plugins/connect/','POST',['action'=>'ai-revoke','id'=>$keyId])['status']===303,'administrator can revoke an AI key');
 expect($owner->request('/manage/cache/','POST',[],false)['status']===403,'authenticated publish requires CSRF');
 $editor=new Browser();$editor->login('editor@example.invalid',$editorPassword);expect($editor->request('/manage/accounts/')['status']===403,'editor cannot manage accounts');expect($editor->request('/manage/settings/sessions/')['status']===403,'editor cannot change session limits');expect($editor->request('/manage/plugins/newsletter/')['status']===403,'editor cannot configure newsletter provider');expect($editor->request('/manage/content/home/purge/','POST',['confirmed'=>'1'])['status']===403,'editor cannot permanently delete content');
 expect($editor->request('/manage/plugins/connect/')['status']===403,'editor cannot manage AI keys');
 $grants=CareFile\Access::values(['role'=>'editor']);$grants['googleMaps']=true;
 $store->saveAccess('owner','roles','editor','editor',array_map(static fn(bool $on):string=>$on?'1':'0',$grants),false,$store->accessState()['version']);
 $editorPlugins=$editor->request('/manage/plugins/');
 expect($editorPlugins['status']===200&&str_contains($editorPlugins['html'],'id="plugin-google-maps"')&&!str_contains($editorPlugins['html'],'id="plugin-connect"'),'delegated plugin settings appear without granting plugin activation');
 expect($editor->request('/manage/plugins/','POST',['plugin'=>'google-maps','enabled'=>'1'])['status']===403,'plugin activation remains separately controlled');
 foreach(['/data/account.json','/app/file-mode/config.php','/assets/../../data/account.json'] as $path)expect($anonymous->request($path)['status']>=400,'private path cannot be downloaded');
 $api=$anonymous->request('/api/content/?path=/');expect($api['status']===200&&!str_contains($api['html'],$fixture['username'])&&!str_contains($api['html'],$fixture['password']),'public API excludes installation credentials');
 $pluginsPage=$owner->request('/manage/plugins/');
 preg_match('/name="version" value="([0-9]+)"/',$pluginsPage['html'],$currentVersion);
 expect($owner->request('/manage/plugins/','POST',['plugin'=>'connect','enabled'=>'0','version'=>$currentVersion[1]])['status']===303&&$anonymous->request('/api/content/?path=/')['status']===404,'turning off Connect pauses the frontend API');
 expect($owner->request('/manage/plugins/','POST',['plugin'=>'connect','enabled'=>'1','version'=>(int)$currentVersion[1]+1])['status']===303,'the administrator can restore Connect');
 $signed=CareFile\SitePackage::draftUrl($store,$store->workspace()['pages']['home']);$query=parse_url($signed,PHP_URL_QUERY);expect($anonymous->request('/api/content/?path=/&'.$query)['status']===200,'signed API preview works');
 expect($anonymous->request('/api/content/?path=/preview/home/&'.$query)['status']===200,'signed preview routes work for independent frontend adapters');
 $selectedId=$store->createEntry(['title'=>'Selected homepage','slug'=>'selected-homepage','locale'=>CareFile\Languages::primary($store->workspace()),'kind'=>'page','template'=>'page-pattern']);
 $selected=$store->workspace()['pages'][$selectedId];
 $store->updatePage($selectedId,$selected['version'],['title'=>$selected['title'],'description'=>$selected['description'],'content'=>$selected['content']],true);
 $site=$store->workspace();$store->updateSiteSettings(['homepage'=>'static','home_'.CareFile\Languages::code(CareFile\Languages::primary($site))=>$selectedId],$site['configVersion']);
 $root=$owner->request('/');
 expect($root['status']===200&&str_contains($root['html'],'/manage/edit/'.$selectedId.'/'),'homepage Edit toolbar opens the selected page rather than the old placeholder');
 expect(in_array($editor->request('/manage/builder/care-global-de-header/')['status'],[403,404],true),'content-only editors cannot access global layout editing');
 echo "HTTP integration checks passed.\n";
}finally{proc_terminate($server);proc_close($server);}
