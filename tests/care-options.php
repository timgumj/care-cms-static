<?php
declare(strict_types=1);
require __DIR__.'/Support.php';$f=fixture('vita');require $f['root'].'/file-mode/src/bootstrap.php';
use CareFile\{CareOptions,PageBuilder};
$store=careFileStore();$input=['font'=>'Inter','googleFonts'=>'1','backToTop'=>'1','css'=>'header{border-bottom:3px solid red}','js'=>'window.careCustomWorked=true;','social'=>['facebook'=>['enabled'=>'1','url'=>'https://facebook.com/example']]];
$options=CareOptions::input($input);rejects(fn()=>CareOptions::input($input+['maps'=>'1']),'Maps requires a key');
$bad=$input;$bad['css']='</style><script>alert(1)</script>';rejects(fn()=>CareOptions::input($bad),'style/script tag injection is rejected');
$bad=$input;$bad['js']='<?php phpinfo();';rejects(fn()=>CareOptions::input($bad),'PHP cannot execute through custom code');
$bad=$input;$bad['social']['facebook']['url']='javascript:alert(1)';rejects(fn()=>CareOptions::input($bad),'unsafe social URLs are rejected');
$site=$store->published();$store->updateSiteSettings(['careOptions'=>$options,'date_format'=>'Y-m-d'],$store->workspace()['configVersion']);$site=$store->published();
$html=(new CareFile\Renderer())->page($site['pages']['vita-en-home'],$site);expect(str_contains($html,'fonts.googleapis.com/css2?family=Inter')&&str_contains($html,'data-care-font'),'Google font applies to the whole rendered frontend');
expect(str_contains($html,'data-care-custom-css')&&str_contains($html,'https://facebook.com/example'),'custom CSS and enabled social links are published');
expect(str_contains(CareOptions::script($site),'window.careCustomWorked=true;'),'administrator JavaScript is delivered separately without inline CSP exceptions');
$disabled=$site;$disabled['careOptions']=CareOptions::input($input+['codeControls'=>'1','smoothScrolling'=>'1']);
$disabledHtml=CareOptions::apply('<html><head></head><body></body></html>',$disabled);
expect(!str_contains($disabledHtml,'data-care-custom-css')&&!str_contains(CareOptions::script($disabled),'window.careCustomWorked=true;'),'custom code switches disable delivery');
expect($disabled['careOptions']['css']===$input['css']&&$disabled['careOptions']['js']===$input['js'],'disabling code preserves stored content');
expect(str_contains($disabledHtml,'prefers-reduced-motion:no-preference')&&str_contains($disabledHtml,'scroll-behavior:smooth'),'smooth scrolling respects reduced-motion preferences');
expect(str_contains(CareOptions::script($site),'window.careCustomWorked=true;')&&str_contains($html,'data-care-custom-css'),'existing options remain enabled without migration');
expect(CareFile\SiteOptions::formatDate($site,'2026-12-07')==='2026-12-07','existing CMS date formatting uses Care Options');
$id=$store->createEntry(['title'=>'Permalink test','slug'=>'permalink-test','kind'=>'page','locale'=>'en-AT']);$p=$store->workspace()['pages'][$id];$p['content']='<main><h1>Original heading</h1></main>';$store->updatePage($id,$p['version'],$p,true);$p=$store->workspace()['pages'][$id];
$draft=$p;$draft['path']='/en/new-permalink/';$store->updatePage($id,$p['version'],$draft,false);expect($store->published()['pages'][$id]['path']==='/en/permalink-test/','saving a draft URL keeps the published address unchanged');
$draft=$store->workspace()['pages'][$id];$store->updatePage($id,$draft['version'],$draft,true);$live=$store->published();expect($live['pages'][$id]['path']==='/en/new-permalink/'&&$live['aliases']['/en/permalink-test/']==='/en/new-permalink/','publishing updates the URL and redirects the old address');
$p=$store->workspace()['pages'][$id];$bad=$p;$bad['path']='/en/about/';rejects(fn()=>$store->updatePage($id,$p['version'],$bad,false),'duplicate URLs are rejected');
$bad=$p;$bad['path']='/manage/trap/';rejects(fn()=>$store->updatePage($id,$p['version'],$bad,false),'reserved routes cannot become page URLs');
$home=$store->workspace()['pages']['vita-en-home'];$bad=$home;$bad['path']='/en/not-home/';rejects(fn()=>$store->updatePage($home['id'],$home['version'],$bad,false),'required homepage URL remains protected');
$p['path']='/en/next-permalink/';$store->updatePage($id,$p['version'],$p,true);expect($store->published()['aliases']['/en/permalink-test/']==='/en/next-permalink/','successive renames update redirects without chains');
$about=$store->workspace()['pages']['vita-en-about'];$about['path']='/en/practice-story/';$store->updatePage($about['id'],$about['version'],$about,true);$live=$store->published();expect(in_array('/en/practice-story/',array_column(\CareFile\Navigation::items($live,$live['pages']['vita-en-home'],'header'),'url'),true),'default navigation retains renamed pages');

$cat=['pages'=>[],'builderLibrary'=>['t1'=>['kind'=>'template'],'t2'=>['kind'=>'template']],'builderArticleTemplate'=>'t1'];
$fcat=['pages'=>[],'builderLibrary'=>[]];
$fcat['categories']=['uncategorized'=>'Uncategorized','news'=>'News','local'=>'Local'];$fcat['categoryMeta']=['local'=>['parent'=>'news','description'=>'']];
\CareFile\Fields::save($fcat,null,'Monthly rent','','number','',['news'],true,'');
\CareFile\Fields::save($fcat,null,'City','','select',"Vienna\nGraz",[],false,'');
expect(array_column(\CareFile\Fields::applicable($fcat,'uncategorized'),'key')===['city'],'custom fields limited to a category are hidden elsewhere');
expect(array_column(\CareFile\Fields::applicable($fcat,'local'),'key')===['monthly_rent','city'],'custom fields reach sub categories');
expect(\CareFile\Fields::clean($fcat,'local',['monthly_rent'=>'950.5','city'=>'Graz'],[])===['monthly_rent'=>'950.5','city'=>'Graz'],'declared custom field values are saved');
rejects(fn()=>\CareFile\Fields::clean($fcat,'local',['other'=>'x'],[]),'undeclared custom fields are rejected');
rejects(fn()=>\CareFile\Fields::clean($fcat,'local',['monthly_rent'=>'abc'],[]),'number fields reject text');
rejects(fn()=>\CareFile\Fields::clean($fcat,'local',['monthly_rent'=>'1','city'=>'Paris'],[]),'choice fields reject unlisted values');
rejects(fn()=>\CareFile\Fields::clean($fcat,'local',['monthly_rent'=>''],[]),'required fields cannot be empty');
expect(str_contains(\CareFile\PageBuilder::render(['version'=>1,'nodes'=>[['id'=>'a','type'=>'binding','binding'=>'field:city']]],[],['field:city'=>'Graz<b>','__fieldTypes'=>['city'=>'select'],'__site'=>$fcat,'__locale'=>'en-AT']),'Graz&lt;b&gt;'),'field bindings render escaped values in templates');
$fcat['pages']=[
 'p1'=>['id'=>'p1','kind'=>'article','locale'=>'en-AT','title'=>'Flat A','description'=>'','path'=>'/en/blog/a/','category'=>'local','fields'=>['city'=>'Graz','monthly_rent'=>'900'],'wasPublished'=>true,'updatedAt'=>'2026-01-02'],
 'p2'=>['id'=>'p2','kind'=>'article','locale'=>'en-AT','title'=>'Flat B','description'=>'','path'=>'/en/blog/b/','category'=>'uncategorized','fields'=>['city'=>'Vienna'],'wasPublished'=>true,'updatedAt'=>'2026-01-01'],
 'p3'=>['id'=>'p3','kind'=>'article','locale'=>'en-AT','title'=>'Draft C','description'=>'','path'=>'/en/blog/c/','category'=>'local','fields'=>['city'=>'Graz'],'wasPublished'=>false,'updatedAt'=>'2026-01-03'],
];
$ctx=['__site'=>$fcat,'__locale'=>'en-AT'];
$list=\CareFile\PageBuilder::postsList(['category'=>'news'],$ctx);
expect(str_contains($list,'Flat A')&&!str_contains($list,'Flat B')&&!str_contains($list,'Draft C'),'post lists filter by category tree and skip unpublished posts');
$list=\CareFile\PageBuilder::postsList(['where'=>['city'=>'Vienna'],'show'=>['city']],$ctx);
expect(str_contains($list,'Flat B')&&!str_contains($list,'Flat A')&&str_contains($list,'City'),'post lists filter by field value and show chosen fields');
$qdoc=static fn(array $q):array=>['version'=>1,'nodes'=>[['id'=>'a','type'=>'element','tag'=>'div','module'=>'posts','query'=>$q]]];
\CareFile\PageBuilder::validate($qdoc(['category'=>'news','limit'=>3,'where'=>['city'=>'Graz'],'show'=>['city']]),[]);
rejects(fn()=>\CareFile\PageBuilder::validate($qdoc(['limit'=>500]),[]),'post list size is capped');
rejects(fn()=>\CareFile\PageBuilder::validate($qdoc(['where'=>['Bad Key'=>'x']]),[]),'post list filters use field keys only');
expect(str_contains(\CareFile\PageBuilder::inquiryForm('p1','en-AT'),'name="post" value="p1"')&&str_contains(\CareFile\PageBuilder::inquiryForm('p1','de-AT'),'Anfrage senden'),'inquiry form names its post and follows the language');
$istore=careFileStore();$ipost=array_key_first(array_filter($istore->published()['pages'],static fn($p)=>$p['kind']==='article'&&($p['wasPublished']??false)));
if($ipost!==null){
 $item=$istore->addInquiry(['post'=>$ipost,'name'=>'Eva','email'=>'eva@example.com','message'=>'Is it free?']);
 expect($item['postId']===$ipost&&$item['postTitle']!==''&&count($istore->inquiries())===1,'inquiries record the post they were sent from');
 rejects(fn()=>$istore->addInquiry(['post'=>$ipost,'name'=>'Eva','email'=>'nope','message'=>'x']),'inquiries need a valid email');
 rejects(fn()=>$istore->addInquiry(['post'=>'missing','name'=>'Eva','email'=>'eva@example.com','message'=>'x']),'inquiries need an existing published post');
 $istore->changeInquiry('read',[$item['id']]);expect($istore->inquiries()[$item['id']]['read']===true,'inquiries can be marked read');
 $istore->changeInquiry('delete',[$item['id']]);expect($istore->inquiries()===[],'inquiries can be deleted');
}
\CareFile\Categories::save($cat,null,'News','','','','t2');\CareFile\Categories::save($cat,null,'Local','','news','');
expect(\CareFile\Categories::template($cat,'local')==='t2'&&\CareFile\Categories::template($cat,'uncategorized')==='t1','category blog designs inherit from parents and fall back to the site default');
rejects(fn()=>\CareFile\Categories::save($cat,null,'Bad','','','','missing'),'category blog design must be an existing template');

echo "Care Options and permalink checks passed.\n";
expect(\CareFile\Assets::studioCss(['builder'=>['imports'=>['shared'],'css'=>['builder.css']],'shared'=>['imports'=>['builder'],'css'=>['shared.css','builder.css']]],'builder')===['shared.css','builder.css'],'editor CSS includes shared chunks once, even with an import cycle');
