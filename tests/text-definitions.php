<?php
declare(strict_types=1);
require __DIR__.'/Support.php';$f=fixture('vita');require $f['root'].'/file-mode/src/bootstrap.php';
use App\Service\TextDefinitions as T;
$schema=T::catalog();expect($schema['version']===1,'Care text definitions have a versioned contract');
expect(T::tags('heading')===['h1','h2','h3','h4','h5','h6']&&T::tags('paragraph')===['p'],'heading and paragraph tags share one contract');
$old=['family'=>'global','weight'=>0,'sizes'=>['desktop'=>null,'tablet'=>null,'mobile'=>null],'lineHeight'=>null,'align'=>'inherit','color'=>'','spaceAfter'=>null];expect(T::defaults()===$old&&CareFile\VisualPilot::textStyle()===$old,'existing typography defaults are preserved');
$style=T::defaults();$style['weight']=700;$style['sizes']=['desktop'=>48,'tablet'=>36,'mobile'=>26];T::validateStyle($style);expect(true,'responsive settings validate against the shared fields');
$bad=$style;$bad['family']='Arial;display:none';rejects(fn()=>T::validateStyle($bad),'unregistered and injected font values are rejected');
$bad=$style;$bad['sizes']['watch']=14;rejects(fn()=>T::validateStyle($bad),'unregistered device sizes are rejected');
$bad=$style;$bad['sizes']['mobile']='26';rejects(fn()=>T::validateStyle($bad),'numeric text sizes must use the correct value type');
$bad=$style;$bad['lineHeight']=3;rejects(fn()=>T::validateStyle($bad),'the server uses the shared line-height range');
rejects(fn()=>T::validateContent(str_repeat('x',T::limit()+1)),'structured text uses its existing length limit');T::validateContent(str_repeat('x',5000),'module');expect(T::limit('module')===5000&&T::limit('page')===20000,'legacy import and full-page limits are preserved');
$catalog=new App\Service\ModuleCatalog();expect($catalog->definitions()['text']['editorTypes']===['heading'=>'heading','text'=>'paragraph'],'the existing module catalogue references the text definitions');
expect(str_contains($catalog->renderDocument(['version'=>1,'modules'=>[['type'=>'hero','fields'=>['heading'=>'Title','text'=>'Description']]]]),'<h1>Title</h1>'),'existing module rendering keeps its heading hierarchy');
$map=CareFile\ContentMap::build('<main><h1><em>A title</em></h1><p>A paragraph.</p></main>');$fields=array_values($map['fields']);expect($fields[0]['editorType']==='heading'&&$fields[0]['semanticTag']==='h1'&&$fields[1]['editorType']==='paragraph','existing-page text bindings use registered semantic types');
expect(CareFile\EditorAccess::allowedFields($map['fields'],CareFile\EditorAccess::resolve(['role'=>'editor']))===array_keys($map['fields']),'text permissions keep the existing client editing policy');
$store=careFileStore();$pilot=new CareFile\VisualPilot($store);$doc=$pilot->state();$file=$pilot->root().'/draft.json';$bytes=file_get_contents($file);$pilot->state();expect(file_get_contents($file)===$bytes,'loading the registry does not rewrite an existing studio draft');
echo "Shared text definition checks passed.\n";
