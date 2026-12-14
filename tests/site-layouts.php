<?php
declare(strict_types=1);
require __DIR__.'/Support.php';
$fixture=fixture('blank');putenv('CARE_PAGE_BUILDER=1');
require $fixture['root'].'/file-mode/src/bootstrap.php';
$store=careFileStore();$ai=new CareFile\AiApi($store);$key=$ai->createKey('Site layout test');
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);$address=stream_socket_get_name($socket,false);fclose($socket);
$process=proc_open([PHP_BINARY,'-S',$address,'-t','public','public/index.php'],[0=>['pipe','r'],1=>['file',$fixture['work'].'/site.log','a'],2=>['file',$fixture['work'].'/site.log','a']],$pipes,$fixture['root']);fclose($pipes[0]);
$request=static function(string $path,?array $body=null)use($address,$key,$fixture,$process):array{
 $headers=['Authorization: Bearer '.$key];if($body!==null)$headers[]='Content-Type: application/json';
 $text=file_get_contents('http://'.$address.$path,false,stream_context_create(['http'=>['method'=>$body===null?'GET':'POST','header'=>implode("\r\n",$headers),'content'=>$body===null?'':json_encode($body,JSON_THROW_ON_ERROR),'ignore_errors'=>true,'follow_location'=>0,'timeout'=>30]]));
 if($text===false||empty($http_response_header[0]))throw new RuntimeException('Request failed for '.$path.'; server status: '.json_encode(proc_get_status($process),JSON_THROW_ON_ERROR)."\n".file_get_contents($fixture['work'].'/site.log'));
 return [(int)substr($http_response_header[0],9,3),$text];
};
$json=static function(array $response):array{if($response[0]!==200)throw new RuntimeException('Request failed: '.$response[0].' '.$response[1]);return json_decode($response[1],true,128,JSON_THROW_ON_ERROR);};
$document=static fn(string $tag,string $text):array=>['version'=>1,'nodes'=>[['id'=>'shared','type'=>'element','tag'=>$tag,'props'=>[],'box'=>['desktop'=>['paddingTop'=>20,'background'=>'#17324D']],'children'=>[['id'=>'text','type'=>'element','tag'=>'p','module'=>'paragraph','props'=>[],'style'=>['color'=>'#FFFFFF'],'children'=>[['id'=>'word','type'=>'text','text'=>$text]]]]]]];
try{
 for($i=0;$i<50;$i++){$probe=@fsockopen('127.0.0.1',(int)substr(strrchr($address,':'),1),$errno,$error,.1);if($probe){fclose($probe);break;}usleep(100000);}
 $contract=$json($request('/api/ai/v1/'));expect(isset($contract['operations']['readSite'],$contract['operations']['saveGlobalLayout']),'AI discovers global layouts and site configuration');
 $settings=$json($request('/api/ai/v1/site/'));expect($settings['defaultHomepage']['id']==='home','AI receives the existing built-in homepage identity');
 $json($request('/api/ai/v1/site/',['version'=>$settings['version'],'fields'=>['languages'=>['de-AT'],'name'=>'Rohrwerk Test'],'publish'=>true]));
 $html=file_get_contents($store->staticFile('/',$store->current()));
 expect(str_contains($html,'<html lang="de">')&&!str_contains($html,'class="care-language"'),'German-only configuration uses the existing root and hides automatic language links');
 expect(!str_contains($html,'Family practice')&&!str_contains($html,'care-shortcuts'),'blank websites do not inherit practice labels or shortcut widgets');
 $settings=$json($request('/api/ai/v1/site/'));
 expect($request('/api/ai/v1/site/',['version'=>$settings['version']-1,'fields'=>['languages'=>['en-AT']],'publish'=>true])[0]===409,'stale site configuration cannot overwrite newer settings');
 expect($request('/api/ai/v1/site/',['version'=>$settings['version'],'fields'=>['origin'=>'https://unexpected.invalid'],'publish'=>true])[0]===422,'AI site settings cannot modify hosting or arbitrary settings');
 $page=$store->workspace()['pages']['home'];$body=$document('main','Existing built-in homepage edited by AI');
 $json($request('/api/ai/v1/pages/home/',['version'=>$page['version'],'fields'=>['title'=>'Startseite'],'document'=>$body,'publish'=>true]));
 expect(count($store->workspace()['pages'])===1,'building a homepage does not create an unnecessary second homepage');
 $second=$store->createEntry(['title'=>'Leistungen','slug'=>'leistungen','locale'=>'de-AT','kind'=>'page']);$p=$store->workspace()['pages'][$second];
 $store->updatePage($second,$p['version'],['title'=>$p['title'],'description'=>'','content'=>$p['content'],'builderDocument'=>$document('main','Our services')],true);
 $header=$json($request('/api/ai/v1/layouts/de-AT/header/'));
 $save=['version'=>$header['version'],'document'=>$document('header','One shared plumber header'),'publish'=>false];
 $draft=$json($request('/api/ai/v1/layouts/de-AT/header/',$save));
 expect(!str_contains(file_get_contents($store->staticFile('/',$store->current())),'One shared plumber header'),'global header drafts do not alter published pages');
 expect($request('/api/ai/v1/layouts/de-AT/header/',$save)[0]===409,'stale global layout saves are rejected');
 $save['version']=$draft['layout']['version'];$save['publish']=true;$json($request('/api/ai/v1/layouts/de-AT/header/',$save));
 $footer=$json($request('/api/ai/v1/layouts/de-AT/footer/'));
 $json($request('/api/ai/v1/layouts/de-AT/footer/',['version'=>$footer['version'],'document'=>$document('footer','One shared plumber footer'),'publish'=>true]));
 foreach(['/','/leistungen/'] as $path){$html=file_get_contents($store->staticFile($path,$store->current()));expect(substr_count($html,'One shared plumber header')===1&&substr_count($html,'One shared plumber footer')===1,'global layout applies once to '.$path);expect(str_contains($html,'global-de-header-shared')&&str_contains($html,'global-de-footer-shared'),'global module styles have separate namespaces');}
 $before=$store->workspace()['pages']['home'];
 $header=$json($request('/api/ai/v1/layouts/de-AT/header/'));$header['document']['nodes'][0]['children'][0]['children'][0]['text']='Updated shared header';
 $json($request('/api/ai/v1/layouts/de-AT/header/',['version'=>$header['version'],'document'=>$header['document'],'publish'=>true]));
 expect($store->workspace()['pages']['home']===$before,'global editing preserves page content and versions');
 $bad=$document('header','Invalid');$bad['nodes'][0]['children'][0]['tag']='script';
 $header=$json($request('/api/ai/v1/layouts/de-AT/header/'));
 expect($request('/api/ai/v1/layouts/de-AT/header/',['version'=>$header['version'],'document'=>$bad,'publish'=>true])[0]===422,'global editing rejects executable markup');
 $site=$store->workspace();$p=$site['pages'][$second];$reading=['homepage'=>'static','home_de'=>$second,'posts_per_page'=>9,'website_languages'=>'de','discourage_indexing'=>'1'];
 $values=CareFile\SiteOptions::readInput('reading',$reading,$store->published(),[]);$store->updateSiteSettings($values,$site['configVersion']);
 expect(str_contains(file_get_contents($store->staticFile('/',$store->current())),'Our services'),'Reading can switch a German-only site to another published page');
 rejects(fn()=>CareFile\SiteOptions::readInput('reading',$reading+['home_en'=>'home'],array_replace($store->published(),['pages'=>[]]),[]),'Reading does not select unpublished or missing homepages');
 $reading['website_languages']='de,en';$reading['home_en']='';
 rejects(fn()=>CareFile\SiteOptions::readInput('reading',$reading,$store->published(),[]),'bilingual mode requests a real homepage for both languages');
 $settings=$json($request('/api/ai/v1/site/'));$json($request('/api/ai/v1/site/',['version'=>$settings['version'],'fields'=>['languages'=>['en-AT'],'homepage'=>'theme'],'publish'=>true]));
 $html=file_get_contents($store->staticFile('/',$store->current()));expect(str_contains($html,'<html lang="en">')&&!str_contains($html,'class="care-language"'),'English-only sites also keep the root address without a language switcher');
 echo "Site language and global layout checks passed.\n";
}finally{proc_terminate($process);proc_close($process);}
