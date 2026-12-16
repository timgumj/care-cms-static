<?php
declare(strict_types=1);
require __DIR__.'/Support.php';require dirname(__DIR__).'/file-mode/src/bootstrap.php';
use CareFile\{PageBuilder,BuilderAdvanced,EditorAccess};
$base=PageBuilder::import('<section class="theme-section" id="original"><p>Original words</p></section>');$doc=$base['document'];
$doc['nodes'][0]['advanced']=['classes'=>'practice-section','attributes'=>['aria-label'=>'Practice information','data-topic'=>'practice'],'css'=>['desktop'=>'color: #123456; max-width: min(100%, 900px);','mobile'=>'padding: 12px;'],'visibility'=>['desktop'=>false,'tablet'=>true,'mobile'=>false]];
PageBuilder::validate($doc,$base['sources']);$html=PageBuilder::render($doc,$base['sources']);
expect(str_contains($html,'class="theme-section practice-section"')&&str_contains($html,'aria-label="Practice information"')&&str_contains($html,'data-topic="practice"'),'module classes and safe attributes preserve the theme classes');
expect(str_contains($html,'color:#123456!important')&&str_contains($html,'@media(max-width:620px)')&&str_contains($html,'padding:12px!important'),'module CSS is scoped and responsive');
expect(str_contains($html,'@media(min-width:1101px)')&&str_contains($html,'@media(max-width:620px)')&&!str_contains($html,'@media(min-width:621px) and (max-width:1100px)'),'desktop/mobile visibility is independent of tablet');
expect(str_contains(PageBuilder::render($doc,$base['sources'],[],true),'data-care-builder-hidden-desktop'),'hidden content retains editor identity for layer selection');
expect(PageBuilder::catalog()['advanced']['nodeKey']==='advanced','the AI receives the same advanced module contract');
foreach(['color:red;}body{display:none','@import "https://example.invalid/x";','background-color:url(https://example.invalid/x);','width:expression(alert(1));','color:red/*unfinished','color:red</style><script>alert(1)</script>'] as $css)rejects(fn()=>BuilderAdvanced::validate(['css'=>['desktop'=>$css]]),'unsafe or unscoped CSS is rejected');
foreach(['onclick','style','data-care-builder-node','data-builder-test','data-rich-original'] as $attribute)rejects(fn()=>BuilderAdvanced::validate(['attributes'=>[$attribute=>'value']]),'reserved/executable attribute is rejected: '.$attribute);
rejects(fn()=>BuilderAdvanced::validate(['visibility'=>['desktop'=>'false','tablet'=>true,'mobile'=>true]]),'visibility must use real booleans');
rejects(fn()=>BuilderAdvanced::validate(['classes'=>'x" onclick="alert(1)']),'class names cannot add HTML attributes');
$before=['kind'=>'page','content'=>PageBuilder::render($base['document'],$base['sources']),'builderDocument'=>$base['document'],'builderSources'=>$base['sources']];$after=$before;$after['builderDocument']=$doc;$after['content']=$html;
rejects(fn()=>EditorAccess::assertPage($before,$after,EditorAccess::resolve(['role'=>'editor'])),'advanced changes require designer access');
$rules=array_fill_keys(CareFile\Workspace::KEYS,true);$rules['design']=false;rejects(fn()=>CareFile\Workspace::assertPage($before,$after,$rules),'Workspace design restrictions also protect advanced options');
$author=['version'=>1,'nodes'=>[['id'=>'body','type'=>'element','tag'=>'p','props'=>[],'children'=>[],'advanced'=>['classes'=>'x']]]];
rejects(fn()=>PageBuilder::validateAuthorDocument($author,[]),'article content permission cannot add advanced design');
$doc['nodes'][0]['props']['id']='';PageBuilder::validate($doc,$base['sources']);expect(!str_contains(PageBuilder::render($doc,$base['sources']),'id="original"'),'clearing an imported element ID works');
$doc['nodes'][0]['box']=['desktop'=>['hidden'=>true]];$doc['nodes'][0]['advanced']['visibility']=['desktop'=>true,'tablet'=>true,'mobile'=>false];$html=PageBuilder::render($doc,$base['sources']);expect(!str_contains($html,'@media(min-width:1101px)'),'explicit visibility replaces the legacy inherited visibility setting');

$inline=PageBuilder::import('<section style="color:red!important;display:block!important"><p>Inline theme</p></section>');$inlineDoc=$inline['document'];$inlineDoc['nodes'][0]['advanced']=['css'=>['desktop'=>'color:blue;'],'visibility'=>['desktop'=>false,'tablet'=>true,'mobile'=>true]];$inlineHtml=PageBuilder::render($inlineDoc,$inline['sources']);expect(!str_contains($inlineHtml,'style="color:')&&!str_contains($inlineHtml,'style="display:')&&strpos($inlineHtml,'color:red!important')<strpos($inlineHtml,'color:blue!important'),'advanced rules can override existing inline theme declarations without losing their fallback');
