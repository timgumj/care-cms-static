<?php
declare(strict_types=1);
require __DIR__.'/Support.php';
$fixture=fixture();
require $fixture['root'].'/file-mode/src/bootstrap.php';
use CareFile\{Categories,Fields,Renderer};
$store=careFileStore();

$store->changeCategories(static function(array &$site):void {
    $site['posts_per_page']=2;
    $site['categories']=['uncategorized'=>'Uncategorized','courses'=>'Courses','other'=>'Other'];
    $base=array_values(array_filter($site['pages'],static fn($p)=>$p['kind']==='article'))[0];
    foreach(['de-AT','en-AT'] as $locale) {
        $archive=$base;
        unset($archive['template'],$archive['themeFields']);
        $archive['id']='archive-check-'.$locale;
        $archive['kind']='archive';
        $archive['locale']=$locale;
        $archive['path']=Renderer::archivePath($locale,$site);
        $archive['title']='Blog';
        $archive['translationKey']=null;
        $site['pages'][$archive['id']]=$archive;
    }
    foreach(['de-AT','en-AT'] as $locale) for($i=1;$i<=5;$i++) {
        $post=$base;
        unset($post['template'],$post['themeFields']);
        $post['id']='archive-check-'.$locale.'-'.$i;
        $post['locale']=$locale;
        $post['path']=Renderer::archivePath($locale,$site).'archive-check-'.$i.'/';
        $post['title']='Category regression '.$locale.' '.$i;
        $post['translationKey']=null;
        $post['category']='courses';
        $post['wasPublished']=true;
        $site['pages'][$post['id']]=$post;
    }
});
foreach(['de-AT','en-AT'] as $locale) {
    $path=Renderer::archivePath($locale,$store->published()).'category/courses/';
    $html=file_get_contents($store->staticFile($path,$store->current()));
    for($i=1;$i<=5;$i++) expect(str_contains($html,'Category regression '.$locale.' '.$i),'category archive retains post '.$locale.' '.$i.' after main archive pagination');
    $second=file_get_contents($store->staticFile(Renderer::archiveNumberPath($locale,2,$store->published()),$store->current()));
    expect(substr_count($second,'<article>')===2,'main archive pagination still limits '.$locale.' posts');
}

$store->changeCategories(static function(array &$site):void {
    Fields::save($site,null,'Course location','','text','',['courses'],true,'');
});
$id='archive-check-en-AT-1';
$page=$store->workspace()['pages'][$id];
$input=$page;unset($input['fields']);
$release=$store->current();
rejects(fn()=>$store->updatePage($id,$page['version'],$input,true),'publication rejects an omitted required field');
expect($store->current()===$release && $store->workspace()['pages'][$id]['version']===$page['version'],'rejected publication leaves release and draft unchanged');
$input['fields']=null;
rejects(fn()=>$store->updatePage($id,$page['version'],$input,true),'null field submission cannot bypass validation');
$input['fields']=[];
rejects(fn()=>$store->updatePage($id,$page['version'],$input,true),'publication rejects an empty field collection');
$input['fields']=['course_location'=>''];
$store->updatePage($id,$page['version'],$input,false);
expect($store->workspace()['pages'][$id]['fields']['course_location']==='','incomplete required fields can be saved as drafts');
$page=$store->workspace()['pages'][$id];
$input=$page;unset($input['fields']);
rejects(fn()=>$store->updatePage($id,$page['version'],$input,true),'publishing a partial update checks existing empty values');
$input['fields']=['course_location'=>'Vienna'];
$store->updatePage($id,$page['version'],$input,true);
$page=$store->workspace()['pages'][$id];
$input=$page;unset($input['fields']);
$input['description']='A metadata-only update';
$store->updatePage($id,$page['version'],$input,true);
expect($store->published()['pages'][$id]['fields']['course_location']==='Vienna','partial updates preserve valid existing required fields');
$created=$store->createEntry(['title'=>'Required course','slug'=>'required-course','kind'=>'article','locale'=>'en-AT']);
$page=$store->workspace()['pages'][$created];$page['category']='courses';
$store->updatePage($created,$page['version'],$page,false);
rejects(fn()=>$store->setPublication($created,true),'alternate publication route also validates required fields');
$page=$store->workspace()['pages'][$created];$page['category']='other';
$store->updatePage($created,$page['version'],$page,true);
expect(isset($store->published()['pages'][$created]),'category-restricted requirements do not affect unrelated posts');
$page=$store->workspace()['pages'][$created];$page['category']='courses';
rejects(fn()=>$store->updatePage($created,$page['version'],$page,true),'changing category cannot bypass a newly applicable required field');

$site=['pages'=>[],'categories'=>['uncategorized'=>'Uncategorized','courses'=>'Courses','other'=>'Other']];
Fields::save($site,null,'Course location','','text','',['courses'],true,'');
$before=$site;
rejects(function()use(&$site):void{Categories::remove($site,['courses']);},'deleting the last field category requires reassignment');
expect($site===$before,'rejected category deletion changes no categories or fields');
Fields::save($site,'course_location','Course location','','text','',['courses','other'],true,'');
$before=$site;
rejects(function()use(&$site):void{Categories::remove($site,['courses','other']);},'bulk deletion cannot erase the last field restriction');
expect($site===$before,'rejected bulk deletion is atomic');
Categories::remove($site,['courses']);
expect(Fields::find($site,'course_location')['categories']===['other'] && Fields::applicable($site,'uncategorized')===[],'deleting one category keeps the remaining field restriction');
Categories::save($site,'other','Renamed','','','');
expect(Fields::find($site,'course_location')['categories']===['renamed'],'renaming categories preserves field restrictions');
Fields::save($site,'course_location','Course location','','text','',[],true,'');
Categories::remove($site,['renamed']);
expect(count(Fields::applicable($site,'uncategorized'))===1,'administrators can explicitly make a field global before deleting its category');
echo "Category archive and custom field regression checks passed.\n";
