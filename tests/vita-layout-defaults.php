<?php
declare(strict_types=1);
require __DIR__.'/Support.php';$fixture=fixture('vita');putenv('CARE_PAGE_BUILDER=1');require $fixture['root'].'/file-mode/src/bootstrap.php';$store=careFileStore();$site=$store->workspace();
$sets=CareFile\LayoutSets::all($site);$seeded=array_filter($sets,static fn($set)=>isset($set['starterRole']));expect(count($seeded)===6,'VITA installs Home, Blog and Other pages for German and English');
$store->setPlugin('multilingual',true,$site['configVersion']);$site=$store->workspace();
foreach(['de','en'] as $code){
 $locale=$code.'-AT';$roles=[];foreach($seeded as $id=>$set)if($set['scopeLocale']===$locale)$roles[$set['starterRole']]=$id;
 foreach(['home'=>'home','about'=>'pages','article'=>'blog','archive'=>'blog'] as $page=>$role){$entry=$site['pages']['vita-'.$code.'-'.$page];expect(CareFile\LayoutSets::selected($site,$entry)['id']===$roles[$role],$code.' '.$page.' uses its own shared layout');}
 foreach($roles as $role=>$id)foreach(['header','body','footer'] as $slot){$part=CareFile\LayoutSets::load($site,$id,$locale,$slot);CareFile\PageBuilder::validate($part['document'],$part['sources'],$slot==='body',null,$slot==='body');}
 $header=CareFile\LayoutSets::load($site,$roles['home'],$locale,'header');$markup=CareFile\PageBuilder::render($header['document'],$header['sources']);expect(str_contains($markup,'vh-header-shell')&&str_contains($markup,'cp-header'),'homepage header preserves VITA hero positioning shell for '.$code);
 $homeHtml=(new CareFile\Renderer())->page($site['pages']['vita-'.$code.'-home'],$site);$aboutHtml=(new CareFile\Renderer())->page($site['pages']['vita-'.$code.'-about'],$site);expect(str_contains($homeHtml,'vh-hero')&&!str_contains($aboutHtml,'class="vh-hero"'),'homepage keeps its hero and ordinary pages stay independent for '.$code);
}
$before=$store->workspace();$store->ensureVitaLayouts();expect($before===$store->workspace(),'starter migration is idempotent and preserves subsequent edits');
$de=array_values(array_filter($seeded,static fn($set)=>$set['scopeLocale']==='de-AT'&&$set['starterRole']==='home'))[0];$en=array_values(array_filter($seeded,static fn($set)=>$set['scopeLocale']==='en-AT'&&$set['starterRole']==='home'))[0];
$store->updateLayoutSets(['version'=>$site['layoutSetsVersion'],'operation'=>'paste-area','id'=>$en['id'],'locale'=>'en-AT','slot'=>'header','sourceId'=>$de['id'],'sourceLocale'=>'de-AT']);expect($store->workspace()['layoutSets'][$en['id']]['parts']['en-AT']['header']['version']===2,'copy and paste creates an independent validated area draft');
echo "VITA shared layout defaults passed.\n";
