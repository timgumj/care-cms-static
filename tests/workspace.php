<?php
declare(strict_types=1);
require __DIR__.'/Support.php';$f=fixture('vita');require $f['root'].'/file-mode/src/bootstrap.php';
use CareFile\{Access,Workspace,PageBuilder,EditorAccess};
$store=careFileStore();$store->saveTeamMember(null,['email'=>'workspace@example.invalid','name'=>'Workspace Client','role'=>'editor','enabled'=>'1','password'=>bin2hex(random_bytes(20)),'editorPermissionsPresent'=>'1','editorPermissions'=>array_fill_keys(EditorAccess::KEYS,'1')]);
foreach($store->accounts() as $key=>$a)if($a['username']==='workspace@example.invalid')$client=$key;
$all=array_fill_keys(Workspace::KEYS,true);$basic=array_fill_keys(Workspace::KEYS,false);
expect(Workspace::rules($store->accounts()[$client])===$all,'existing accounts retain all their current tools by default');
$saved=$store->saveWorkspacePreferences('owner',$basic,1);
expect($store->profile('owner')['workspace']===$basic&&$store->profile($client)===[],'preferences persist privately and are isolated per account');
rejects(fn()=>$store->saveWorkspacePreferences('owner',$all,1),'stale preference writes are rejected');
rejects(fn()=>$store->saveWorkspacePreferences('owner',['unexpected'=>true],$saved['version']),'unknown or incomplete options are rejected');
rejects(fn()=>$store->saveWorkspaceAccess($client,$client,$basic,1),'clients cannot grant or restrict account access');
$result=$store->saveWorkspaceAccess('owner',$client,$basic,1);
expect(Workspace::rules($store->accounts()[$client])===$basic,'admin restrictions persist in the existing team account store');
expect(EditorAccess::resolve($store->accounts()[$client])['publish']&&EditorAccess::resolve($store->accounts()[$client])['posts'],'Workspace does not change publishing or blog-authoring rights');
rejects(fn()=>$store->saveWorkspaceAccess('owner',$client,$all,1),'stale client policy writes are rejected');
$import=PageBuilder::import('<main><h1>Title</h1><p>First paragraph</p><p>Second paragraph</p><img src="/assets/starters/team.webp" alt="Team"></main>');
$before=['kind'=>'page','content'=>PageBuilder::render($import['document'],$import['sources']),'builderDocument'=>$import['document'],'builderSources'=>$import['sources']];
$after=$before;$after['builderDocument']['nodes'][0]['children'][1]['children'][0]['text']='Edited content';Workspace::assertPage($before,$after,$basic);expect(true,'basic access allows text changes without replacing the structure');
$changed=$before;$changed['builderDocument']['nodes'][0]['children'][3]['props']['alt']='Another description';Workspace::assertPage($before,$changed,$basic);expect(true,'basic access allows image alternative text changes');
$changed=$before;$children=&$changed['builderDocument']['nodes'][0]['children'];[$children[0],$children[1]]=[$children[1],$children[0]];rejects(fn()=>Workspace::assertPage($before,$changed,$basic),'forged module reordering is rejected');
$changed=$before;$changed['builderDocument']['nodes'][0]['children'][1]['box']['desktop']['paddingTop']=30;rejects(fn()=>Workspace::assertPage($before,$changed,$basic),'forged spacing changes are rejected');
$changed=$before;$changed['builderDocument']['nodes'][0]['children'][3]['image']=['focusX'=>10];rejects(fn()=>Workspace::assertPage($before,$changed,$basic),'forged focal-point changes are rejected');
$changed=$before;$changed['builderDocument']['nodes'][0]['children'][0]['tag']='h2';rejects(fn()=>Workspace::assertPage($before,$changed,$basic),'forged heading-type changes are rejected');
$changed=$before;array_pop($changed['builderDocument']['nodes'][0]['children']);rejects(fn()=>Workspace::assertPage($before,$changed,$basic),'forged module removal is rejected');
$format=$all;$format['modules']=false;$format['reorder']=false;$changed=$before;$text=&$changed['builderDocument']['nodes'][0]['children'][1]['children'][0];$text=['id'=>'formatting-wrapper','type'=>'element','tag'=>'strong','props'=>[],'children'=>[$text]];Workspace::assertPage($before,$changed,$format);expect(true,'formatting can remain enabled independently of adding or moving modules');
rejects(fn()=>Workspace::assertPage($before,$changed,$basic),'forged inline formatting is rejected');
rejects(fn()=>$store->updateBuilderLibrary(['version'=>1,'name'=>'Forbidden layout','kind'=>'page','document'=>$import['document']],$client),'layout permissions are enforced in the storage layer');
$changed=$before;$changed['title']='Blocked title';rejects(fn()=>Workspace::assertPage($before,$changed,$basic),'client metadata restrictions are enforced when saving');
$changed=$before;$changed['builderDocument']['nodes'][0]['children'][1]['children']=[['id'=>'blockedlink','type'=>'element','tag'=>'a','props'=>['href'=>'/contact/'],'children'=>[['id'=>'linktext','type'=>'text','text'=>'Link']]]];rejects(fn()=>Workspace::assertPage($before,$changed,array_replace($all,['links'=>false])),'forged link changes are rejected');
$page=$store->workspace()['pages']['vita-en-about'];rejects(fn()=>$store->updatePage($page['id'],$page['version'],[],true,$client),'publishing restrictions are enforced in storage');

$switches=static fn(array $account,array $changes=[]):array=>array_map(
    static fn(bool $on):string=>$on?'1':'0',array_replace(Access::values($account),$changes)
);
$version=$store->accessState()['version'];
$store->saveAccess('owner','roles','editor','editor',$switches(['role'=>'editor'],['workspace:layouts'=>true,'media'=>false,'module:paragraph'=>false]),false,$version);
expect(!Access::enabled($store->accessAccount($client),'media')&&!Access::enabled($store->accessAccount($client),'workspace:layouts'),
    'existing account overrides take precedence over role defaults while new capabilities inherit the role');
rejects(fn()=>$store->saveAccess('owner','roles','editor','editor',[],true,$version),'stale Team access writes are rejected');
$store->saveAccess('owner','accounts',$client,'editor',[],true,$version+1);
expect(Access::enabled($store->accessAccount($client),'workspace:layouts'),'reset replaces legacy overrides with role defaults');
$settings=$switches($store->accessAccount($client),['media'=>true,'editor:design'=>true]);
$store->saveAccess('owner','accounts',$client,'editor',$settings,false,$version+2);
expect(Access::enabled($store->accessAccount($client),'media')&&!Access::modules($store->accessAccount($client))['paragraph'],
    'account exceptions coexist with role restrictions on modules');
$document=$import['document'];$new=$document;
$new['nodes'][0]['children'][]=['id'=>'new-paragraph','type'=>'element','module'=>'paragraph','tag'=>'p','props'=>[],'children'=>[]];
Access::assertModules($store->accessAccount($client),$document,$document);
rejects(fn()=>Access::assertModules($store->accessAccount($client),$new,$document),'existing modules stay intact and new disabled modules are rejected');
$owner=$switches($store->accessAccount('owner'),['access'=>false,'accounts'=>false,'security'=>false]);
$store->saveAccess('owner','accounts','owner','admin',$owner,false,$version+3);
expect(Access::enabled($store->accessAccount('owner'),'access')&&!Access::enabled($store->accessAccount('owner'),'accounts')&&!Access::enabled($store->accessAccount('owner'),'security'),
    'the site owner can change their own permissions and retains Team access for recovery');
expect(Access::enabled(['role'=>'author'],'editor:posts')&&!Access::enabled(['role'=>'author'],'pages')&&!Access::enabled(['role'=>'collaborator'],'editor:publish'),
    'Authors start with article access and Collaborators save drafts');
echo "Workspace policy checks passed.\n";
