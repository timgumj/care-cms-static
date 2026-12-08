<?php
declare(strict_types=1);
require __DIR__.'/Support.php';$f=fixture('vita');require $f['root'].'/file-mode/src/bootstrap.php';$store=careFileStore();
$store->saveTeamMember(null,['email'=>'client@example.invalid','name'=>'Client','role'=>'editor','enabled'=>'1','password'=>bin2hex(random_bytes(20))]);$accounts=$store->accounts();$id=array_search('client@example.invalid',array_column($accounts,'username','id'));
foreach($accounts as $key=>$a)if($a['username']==='client@example.invalid')$id=$key;
$caps=CareFile\EditorAccess::resolve($accounts[$id]);expect($caps['text']&&$caps['images']&&!$caps['design']&&!$caps['links']&&!$caps['settings'],'editors default to text and image edits only');
$page=$store->workspace()['pages']['vita-en-home'];$map=CareFile\ContentMap::build($page['content']);$values=array_column($map['fields'],'value');$values=[];foreach($map['fields'] as $key=>$field)$values[$key]=$field['value'];
$text=array_values(array_filter(array_keys($map['fields']),fn($key)=>str_starts_with($key,'text-')))[0];$edited=$values;$edited[$text]='Client text updated without changing the layout.';
$next=$page;$next['content']=CareFile\ContentMap::build($page['content'],$edited,$caps)['html'];CareFile\EditorAccess::assertPage($page,$next,$caps);expect(!str_contains($next['content'],'data-care-field'),'saved content contains no inline editing controls');
$store->updatePage($page['id'],$page['version'],$next,false,$id);expect(str_contains($store->workspace()['pages'][$page['id']]['content'],'Client text updated'),'client can save edits on the actual complete VITA page');
$bad=$page;$bad['content']=str_replace('<h1','<h1 style="color:red"',$page['content']);rejects(fn()=>CareFile\EditorAccess::assertPage($page,$bad,$caps),'forged style changes are rejected');
$bad=$page;$bad['content'].='<section><p>Added layout</p></section>';rejects(fn()=>CareFile\EditorAccess::assertPage($page,$bad,$caps),'forged added sections are rejected');
$bad=$page;$bad['seoTitle']='Changed SEO';rejects(fn()=>CareFile\EditorAccess::assertPage($page,$bad,$caps),'page settings stay locked');
$link=array_key_first(array_filter($map['fields'],fn($v)=>$v['type']==='link'));if($link){$bad=$values;$bad[$link]='https://example.invalid/';rejects(fn()=>CareFile\ContentMap::build($page['content'],$bad,$caps),'link destinations stay locked');}
$locked=$caps;$locked['text']=false;rejects(fn()=>CareFile\ContentMap::build($page['content'],$edited,$locked),'per-user text restriction is enforced');
$image=array_key_first(array_filter($map['fields'],fn($v)=>$v['type']==='image'));$files=(new CareFile\FileMedia($store,$f['root'].'/public'))->files(false);if($image){$other=array_values(array_diff(array_keys($files),[$values[$image]]))[0]??null;if($other){$img=$values;$img[$image]=$other;$next=$page;$next['content']=CareFile\ContentMap::build($page['content'],$img,$caps)['html'];CareFile\EditorAccess::assertPage($page,$next,$caps);expect(true,'image replacement preserves structure and styles');$none=$caps;$none['images']=false;rejects(fn()=>CareFile\ContentMap::build($page['content'],$img,$none),'per-user image restriction is enforced');}}
$draft=$caps;$draft['publish']=false;rejects(fn()=>CareFile\EditorAccess::assertPage($page,$page,$draft,true),'draft-only accounts cannot publish');
$store->saveTeamMember($id,['email'=>'client@example.invalid','name'=>'Client','role'=>'editor','enabled'=>'1','password'=>'','editorPermissionsPresent'=>'1','editorPermissions'=>['images'=>'1']]);$updated=$store->accounts()[$id];expect(CareFile\EditorAccess::resolve($updated)['images']&&!CareFile\EditorAccess::resolve($updated)['text'],'account-specific switches persist in the existing account file');
echo "Editor access checks passed.\n";
