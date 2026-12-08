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
expect(CareFile\SiteOptions::formatDate($site,'2026-12-07')==='2026-12-07','existing CMS date formatting uses Care Options');
$id=$store->createEntry(['title'=>'Permalink test','slug'=>'permalink-test','kind'=>'page','locale'=>'en-AT']);$p=$store->workspace()['pages'][$id];$p['content']='<main><h1>Original heading</h1></main>';$store->updatePage($id,$p['version'],$p,true);$p=$store->workspace()['pages'][$id];
$draft=$p;$draft['path']='/en/new-permalink/';$store->updatePage($id,$p['version'],$draft,false);expect($store->published()['pages'][$id]['path']==='/en/permalink-test/','saving a draft URL keeps the published address unchanged');
$draft=$store->workspace()['pages'][$id];$store->updatePage($id,$draft['version'],$draft,true);$live=$store->published();expect($live['pages'][$id]['path']==='/en/new-permalink/'&&$live['aliases']['/en/permalink-test/']==='/en/new-permalink/','publishing updates the URL and redirects the old address');
$p=$store->workspace()['pages'][$id];$bad=$p;$bad['path']='/en/about/';rejects(fn()=>$store->updatePage($id,$p['version'],$bad,false),'duplicate URLs are rejected');
$bad=$p;$bad['path']='/manage/trap/';rejects(fn()=>$store->updatePage($id,$p['version'],$bad,false),'reserved routes cannot become page URLs');
$home=$store->workspace()['pages']['vita-en-home'];$bad=$home;$bad['path']='/en/not-home/';rejects(fn()=>$store->updatePage($home['id'],$home['version'],$bad,false),'required homepage URL remains protected');
$p['path']='/en/next-permalink/';$store->updatePage($id,$p['version'],$p,true);expect($store->published()['aliases']['/en/permalink-test/']==='/en/next-permalink/','successive renames update redirects without chains');
$about=$store->workspace()['pages']['vita-en-about'];$about['path']='/en/practice-story/';$store->updatePage($about['id'],$about['version'],$about,true);$live=$store->published();expect(in_array('/en/practice-story/',array_column($live['menus']['en'],'url'),true),'default navigation retains renamed pages');
$cat=['pages'=>[],'builderLibrary'=>['t1'=>['kind'=>'template'],'t2'=>['kind'=>'template']],'builderArticleTemplate'=>'t1'];
\CareFile\Categories::save($cat,null,'News','','','','t2');\CareFile\Categories::save($cat,null,'Local','','news','');
expect(\CareFile\Categories::template($cat,'local')==='t2'&&\CareFile\Categories::template($cat,'uncategorized')==='t1','category blog designs inherit from parents and fall back to the site default');
rejects(fn()=>\CareFile\Categories::save($cat,null,'Bad','','','','missing'),'category blog design must be an existing template');

echo "Care Options and permalink checks passed.\n";
