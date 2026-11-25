<?php
declare(strict_types=1);
// Fictional reusable content. Never import a client installation into this repository.
$text=static fn(string $tag,string $field):array=>['type'=>'text','tag'=>$tag,'field'=>$field,'attrs'=>[]];
$frame=static fn(string $tag,array $children,array $attrs=[]):array=>['type'=>'frame','tag'=>$tag,'attrs'=>$attrs,'children'=>$children];
$template=static function(string $id,string $path,string $title,string $kind='page')use($text,$frame):array{
 $result=['id'=>$id,'path'=>$path,'title'=>$title,'description'=>'A fictional example website for testing Care CMS.','kind'=>$kind,'date'=>null,
 'titleField'=>'heading','bodyClass'=>'care-demo','styles'=>['/theme/demo.css'],'scripts'=>[],'spacing'=>'','design'=>['schema'=>['typography'=>[]],'settings'=>[]],
 'seo'=>['siteName'=>'Care CMS Demo','locale'=>'en-AT'],
 'fields'=>['brand'=>['type'=>'text','value'=>'Care CMS Demo','sharedKey'=>'brand'], 'heading'=>['type'=>'text','value'=>$title],
 'description'=>['type'=>'richtext','value'=>'<p>This is fictional example content. Select this text in the editor to change it.</p>'],
 'image'=>['type'=>'image','value'=>'/theme/images/example.svg'],'alt'=>['type'=>'text','value'=>'Abstract shapes'],
 'section-heading'=>['type'=>'text','value'=>'An optional section'],'section-text'=>['type'=>'richtext','value'=>'<p>You can hide this section without changing the approved page pattern.</p>'],
 'footer'=>['type'=>'text','value'=>'Fictional demo website','sharedKey'=>'footer']],
 'nodes'=>[$frame('header',[$text('strong','brand'),$frame('nav',[$frame('a',[['type'=>'literal','text'=>'Home']],['href'=>'/']),$frame('a',[['type'=>'literal','text'=>'Journal']],['href'=>'/journal/'])])]),
 $frame('main',[$frame('section',[$text('h1','heading'),$text('div','description'),['type'=>'image','tag'=>'img','field'=>'image','altField'=>'alt','attrs'=>['width'=>'800','height'=>'400']]],['class'=>'hero']),
 $frame('section',[$text('h2','section-heading'),$text('div','section-text')],['id'=>'optional-section'])],['id'=>'main']),$frame('footer',[$text('p','footer')])]];
 foreach($result['fields'] as $key=>&$field)$field['label']=ucwords(str_replace('-',' ',$key));unset($field);return $result;
};
$home=$template('home','/','A website you can edit');$article=$template('article','/journal/','Example journal article','article');
$pattern=$template('page-pattern','/page-pattern/','New page pattern');$pattern['creationOnly']=true;
return ['id'=>'care-demo','version'=>'0.1.0','revision'=>1,'creationTemplates'=>['page'=>'page-pattern','article'=>'article'],'sharedChrome'=>['template'=>'home','styles'=>['/theme/demo.css'],'scripts'=>[]],'templates'=>['home'=>$home,'article'=>$article,'page-pattern'=>$pattern]];
