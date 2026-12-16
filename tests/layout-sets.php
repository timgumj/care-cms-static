<?php
declare(strict_types=1);
require __DIR__.'/Support.php';
$fixture=fixture('blank');putenv('CARE_PAGE_BUILDER=1');require $fixture['root'].'/file-mode/src/bootstrap.php';
$store=careFileStore();
function action(array $input):array {global $store;return $store->updateLayoutSets($input+['version'=>$store->workspace()['layoutSetsVersion']??1]);}
function part(string $id,string $slot,string $text):void {global $store;$locale=$store->workspace()['pages']['home']['locale'];$base=CareFile\LayoutSets::load($store->workspace(),$id,$locale,$slot);$doc=['version'=>1,'nodes'=>[['id'=>'area','type'=>'element','tag'=>$slot==='body'?'main':$slot,'props'=>[],'children'=>[['id'=>'copy','type'=>'element','tag'=>'p','props'=>[],'children'=>[['id'=>'text','type'=>'text','text'=>$text]]]]]]];if($slot==='body')$doc['nodes'][0]['children'][]=['id'=>'dynamic','type'=>'binding','binding'=>'content'];$store->updateLayoutPart($id,$locale,$slot,['version'=>$base['version'],'document'=>$doc,'publish'=>false]);}
$beforePages=$store->workspace()['pages'];$beforeRelease=$store->current();
$result=action(['operation'=>'create','name'=>'Special pages']);$first=array_key_last($result['sets']);
part('default','header','Default identity');part('default','footer','Default footer');part($first,'header','Special identity');part($first,'body','Special content wrapper');
action(['operation'=>'settings','id'=>$first,'include'=>['kind:page'],'exclude'=>['page:home']]);
expect($store->current()===$beforeRelease&&$store->workspace()['pages']===$beforePages,'layout drafts preserve published release and page drafts');
$second=$store->createEntry(['title'=>'Services','slug'=>'services','kind'=>'page','locale'=>$beforePages['home']['locale']]);$store->setPublication($second,true);
action(['operation'=>'publish']);$live=$store->published();
$home=(new CareFile\Renderer())->page($live['pages']['home'],$live);$services=(new CareFile\Renderer())->page($live['pages'][$second],$live);
expect(str_contains($home,'Default identity')&&!str_contains($home,'Special identity'),'excluded homepage falls back to default');
expect(str_contains($services,'Special identity')&&str_contains($services,'Default footer')&&str_contains($services,'Special content wrapper'),'assigned pages render custom header and content with inherited footer');
$parser=new Masterminds\HTML5(['disable_html_ns'=>true]);$dom=$parser->loadHTML($services);expect((new DOMXPath($dom))->query('//main')->length===1,'body layouts keep one main landmark');
$result=action(['operation'=>'duplicate','id'=>$first]);$copy=array_key_last($result['sets']);expect($result['sets'][$copy]['include']===[],'duplicates start unassigned');
action(['operation'=>'settings','id'=>$copy,'include'=>['kind:page']]);
action(['operation'=>'reorder','order'=>[$copy,$first]]);expect(array_keys(CareFile\LayoutSets::all($store->workspace()))===['default',$copy,$first],'default stays first during reorder');
expect(CareFile\LayoutSets::selected($store->workspace(),$live['pages'][$second])['id']===$copy,'first matching layout wins');
action(['operation'=>'settings','id'=>$copy,'enabled'=>false]);expect(CareFile\LayoutSets::selected($store->workspace(),$live['pages'][$second])['id']===$first,'paused layouts are skipped');
action(['operation'=>'part-mode','id'=>$first,'locale'=>$live['pages']['home']['locale'],'slot'=>'footer','mode'=>'hidden']);action(['operation'=>'publish']);$live=$store->published();expect(!str_contains((new CareFile\Renderer())->page($live['pages'][$second],$live),'Default footer'),'hidden area does not inherit footer');
expect(CareFile\LayoutSets::load($store->workspace(),$first,$live['pages']['home']['locale'],'header')['document']['nodes'][0]['tag']==='header','layout areas remain editable after other areas are hidden');
$result=action(['operation'=>'library-save','id'=>$first]);$libraryId=array_key_last($result['library']);$result=action(['operation'=>'restore','libraryId'=>$libraryId]);$restored=array_key_last($result['sets']);expect($result['sets'][$restored]['include']===[]&&$result['sets'][$restored]['parts']===$result['library'][$libraryId]['parts'],'library reuse makes independent unassigned copy');
rejects(fn()=>action(['operation'=>'delete','id'=>'default']),'default cannot be deleted');
rejects(fn()=>action(['operation'=>'reorder','order'=>['default',$first]]),'default cannot be dragged');
rejects(fn()=>action(['operation'=>'settings','id'=>$first,'include'=>['page:not-real']]),'invalid assignments rejected');
try{$store->updateLayoutSets(['version'=>1,'operation'=>'publish']);throw new RuntimeException('Stale save accepted');}catch(CareFile\Conflict){}
$invalid=CareFile\LayoutSets::load($store->workspace(),$first,$live['pages']['home']['locale'],'header');$bad=$invalid['document'];$bad['nodes'][0]['tag']='script';rejects(fn()=>$store->updateLayoutPart($first,$live['pages']['home']['locale'],'header',['version'=>$invalid['version'],'document'=>$bad,'publish'=>false]),'executable layout markup rejected');
action(['operation'=>'delete','id'=>$first]);action(['operation'=>'publish']);$live=$store->published();expect(str_contains((new CareFile\Renderer())->page($live['pages'][$second],$live),'Default identity'),'deletion returns to fallback');
// A blog shortcut must support its own header, content and footer together.
$blogResult=action(['operation'=>'create','name'=>'Blog posts']);$blogId=array_key_last($blogResult['sets']);action(['operation'=>'settings','id'=>$blogId,'include'=>['kind:post']]);
$locale=$live['pages']['home']['locale'];$postId=$store->createEntry(['title'=>'A shared blog design','slug'=>'blog-design-check','kind'=>'article','locale'=>$locale]);$post=$store->workspace()['pages'][$postId];$store->updatePage($postId,$post['version'],['title'=>$post['title'],'description'=>'','content'=>$post['content'],'builderDocument'=>['version'=>1,'nodes'=>[['id'=>'post-body','type'=>'element','tag'=>'p','props'=>[],'children'=>[['id'=>'post-copy','type'=>'text','text'=>'Independent blog content.']]]]]],true);
$body=CareFile\LayoutSets::load($store->workspace(),$blogId,$locale,'body');expect(str_contains(json_encode($body['document']),'"binding":"title"'),'blog content layouts start with the post title and content fields');
$store->updateLayoutPart($blogId,$locale,'body',['version'=>$body['version'],'document'=>$body['document'],'publish'=>false]);part($blogId,'header','Blog-wide header');part($blogId,'footer','Blog-wide footer');action(['operation'=>'publish']);$blogLive=$store->published();$postHtml=(new CareFile\Renderer())->page($blogLive['pages'][$postId],$blogLive);
expect(str_contains($postHtml,'Blog-wide header')&&str_contains($postHtml,'Blog-wide footer')&&str_contains($postHtml,'Independent blog content.')&&substr_count($postHtml,'<h1')===1,'all posts receive the assigned blog header, content layout and footer while preserving their own content');
expect(!str_contains((new CareFile\Renderer())->page($blogLive['pages']['home'],$blogLive),'Blog-wide header'),'blog assignments do not affect ordinary pages');
$store->saveTeamMember(null,['email'=>'layout-editor@example.invalid','name'=>'Content editor','role'=>'editor','enabled'=>'1','password'=>bin2hex(random_bytes(16))]);$editor=array_key_last($store->accounts());
rejects(fn()=>$store->updateLayoutSets(['version'=>$store->workspace()['layoutSetsVersion'],'operation'=>'create','name'=>'Forbidden'],$editor),'content accounts cannot change site layouts');
$base=CareFile\LayoutSets::load($store->workspace(),'default',$live['pages']['home']['locale'],'header');
rejects(fn()=>$store->updateLayoutPart('default',$live['pages']['home']['locale'],'header',['version'=>$base['version'],'document'=>$base['document'],'publish'=>false],$editor),'content accounts cannot edit shared areas');
echo "Site layout assignment, exclusion, inheritance, publication, ordering and library checks passed.\n";

$styled=CareFile\PageBuilder::render(['version'=>1,'nodes'=>[['id'=>'responsive-copy','type'=>'element','tag'=>'p','props'=>[],'style'=>['letterSpacing'=>2],'advanced'=>['visibility'=>['desktop'=>true,'tablet'=>true,'mobile'=>false]],'children'=>[['id'=>'responsive-text','type'=>'text','text'=>'Responsive page content']]]]],[]);
$styledPage=$blogLive['pages'][$postId];$styledPage['content']=$styled;$styledBody=CareFile\LayoutSets::body($blogLive,$styledPage,$styled);
expect(str_contains($styledBody,'data-care-builder-css')&&str_contains($styledBody,'letter-spacing:2px!important')&&str_contains($styledBody,'display:none!important'),'assigned content layouts retain page typography and responsive visibility CSS');
