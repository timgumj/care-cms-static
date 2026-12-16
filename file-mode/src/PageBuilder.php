<?php
declare(strict_types=1);
namespace CareFile;

/** Original Care DOM module format. Existing theme attributes remain trusted, immutable sources. */
final class PageBuilder
{
    public static function enabled(): bool {
        $flag=getenv('CARE_PAGE_BUILDER');if($flag==='0')return false;if($flag==='1'||VisualPilot::enabled())return true;
        // A built product uses the same editor on every normal PHP launch, not only the pilot launcher.
        $root=dirname(__DIR__,2).'/public/assets/studio-pilot/';$file=$root.'.vite/manifest.json';
        if(!is_file($file))return false;$manifest=json_decode((string)file_get_contents($file),true);$entry=$manifest['builder.html']['file']??'';
        return is_string($entry)&&$entry!==''&&is_file($root.$entry);
    }
    public static function catalog(): array {return json_decode((string)file_get_contents(dirname(__DIR__,2).'/resources/editor/module-definitions.json'),true,32,JSON_THROW_ON_ERROR)+['advanced'=>BuilderAdvanced::catalog()];}
    public static function builtins(): array {
        static $patterns=null;if($patterns!==null)return $patterns;$patterns=[];$catalog=new \App\Service\ModuleCatalog();
        foreach($catalog->definitions() as $type=>$definition){if($type==='video-embed')continue;$fields=[];
            foreach($definition['fields'] as $name=>$kind)$fields[$name]=match($kind){'columns'=>2,'image'=>'/assets/starters/team.webp','link'=>'/contact/','ratio'=>'auto','position'=>'center',default=>match($name){'heading'=>$definition['label']['en'],'text'=>'Add your own content here.','button'=>'Contact us','alt'=>'','caption'=>'',default=>''}};
            $import=self::import($catalog->renderDocument(['version'=>1,'modules'=>[['type'=>$type,'fields'=>$fields]]]));$id='builtin-'.$type;
            $patterns[$id]=['id'=>$id,'name'=>$definition['label']['en'],'labels'=>$definition['label'],'kind'=>'section','builtin'=>true]+$import;
        }return $patterns;
    }
    public static function library(array $site): array {return array_replace(self::builtins(),$site['builderLibrary']??[]);}
    public static function blank(): array {return ['version'=>1,'nodes'=>[]];}
    public static function import(string $html): array {
        $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$fragment=$parser->loadHTMLFragment($html);$sources=[];$seq=0;
        $walk=function($node)use(&$walk,&$sources,&$seq,$parser):?array{
            if($node instanceof \DOMText)return ['id'=>'n'.++$seq,'type'=>'text','text'=>$node->data];
            if(!$node instanceof \DOMElement)return null;
            $tag=strtolower($node->tagName);$attrs=[];foreach($node->attributes as $a)if(!str_starts_with($a->name,'data-care-builder-'))$attrs[$a->name]=$a->value;
            $locked=in_array($tag,['script','style','svg','form','iframe','video','audio','canvas','table','picture'],true);
            foreach(array_keys($attrs) as $a)if(str_starts_with(strtolower($a),'on'))$locked=true;
            $source=$locked?['html'=>$parser->saveHTML($node)]:['tag'=>$tag,'attrs'=>$attrs];$ref='s'.hash('sha256',json_encode($source,JSON_THROW_ON_ERROR));$sources[$ref]=$source;
            $out=['id'=>'n'.++$seq,'type'=>$locked?'locked':'element','source'=>$ref,'tag'=>$tag,'props'=>[],'children'=>[]];
            if(!$locked)foreach($node->childNodes as $child)if($value=$walk($child))$out['children'][]=$value;
            return $out;
        };
        $nodes=[];foreach($fragment->childNodes as $node)if($value=$walk($node))$nodes[]=$value;
        return ['document'=>['version'=>1,'nodes'=>$nodes],'sources'=>$sources];
    }
    public static function supports(array $page): bool {
        if(!in_array($page['kind']??'page',['page','article'],true))return false;
        if(!isset($page['template'])||isset($page['builderDocument']))return true;
        $template=SitePackage::template($page['template']);$hasMain=false;$dynamic=false;
        $walk=function($nodes)use(&$walk,&$hasMain,&$dynamic){foreach($nodes as $node){if(($node['tag']??'')==='main')$hasMain=true;if(isset($node['collection']))$dynamic=true;$walk($node['children']??[]);}};$walk($template['nodes']);
        return $hasMain&&!$dynamic;
    }
    public static function load(array $page,array $site): array {
        if(isset($page['builderDocument'])){
            $document=$page['builderDocument'];
            $normalize=function(array &$nodes)use(&$normalize):void{foreach($nodes as &$node){if(is_array($node['style']??null)&&isset($node['style']['family'])&&$node['style']['family']!=='global')$node['style']['family']='Inter';if(is_array($node['children']??null))$normalize($node['children']);}unset($node);};
            if(is_array($document['nodes']??null))$normalize($document['nodes']);
            return ['document'=>$document,'sources'=>$page['builderSources']??[]];
        }
        if(!self::supports($page))throw new \InvalidArgumentException('This theme owns dynamic page collections or has no main region. Use its connected editor until a layout adapter is available.');
        $html=$page['content'];
        if(isset($page['template'])){
            $template=SitePackage::resolvedTemplate($page,$site);$html=SitePublisher::nodes($template['nodes'],SitePackage::values($page,$site),$page['themeImageSettings']??[]);
            $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$fragment=$parser->loadHTMLFragment($html);$main=(new \DOMXPath($fragment->ownerDocument))->query('.//main',$fragment)->item(0);
            if(!$main)throw new \InvalidArgumentException('This custom theme has no main content region. Use its existing connected editor.');
            $html=$parser->saveHTML($main);
        }
        return self::import($html);
    }
    public static function sources(array $base,array $site): array {
        $sources=$base;foreach(self::library($site) as $pattern)$sources+=($pattern['sources']??[]);return $sources;
    }
    public static function safeLink(string $value): bool {return $value===''||(!preg_match('~[\x00-\x20\x7f\\\\<>"\x27]~',$value)&&preg_match('~^(?:/(?!/)|https://[^/]+|mailto:[^@]+@|tel:\+?[0-9]|#[a-zA-Z0-9_-]+$)~D',$value)===1);}
    public static function validate(array $document,array $sources,bool $template=false,?array $images=null,bool $layout=false): void {
        if(array_diff(array_keys($document),['version','nodes'])||($document['version']??null)!==1||!is_array($document['nodes']??null)||!array_is_list($document['nodes']))throw new \InvalidArgumentException('Unsupported page module document.');
        $ids=[];$count=0;$slots=[];$catalog=self::catalog();$types=['section','row','column','heading','paragraph','image','button','divider','spacer','posts','slider','slide','richtext'];
        $tags=['main','section','article','header','footer','div','aside','nav','h1','h2','h3','h4','h5','h6','p','a','span','strong','em','b','i','u','s','sub','sup','small','ul','ol','li','blockquote','figure','figcaption','img','br','hr','details','summary','time'];
        $walk=function(array $nodes,int $depth)use(&$walk,&$ids,&$count,&$slots,$sources,$catalog,$types,$tags,$template,$images):void{
            if($depth>$catalog['limits']['depth'])throw new \InvalidArgumentException('Too many nested modules.');
            foreach($nodes as $n){if(!is_array($n)||array_diff(array_keys($n),['id','type','source','tag','props','children','text','module','style','box','columns','binding','image','variant','layout','motion','query','advanced'])||++$count>$catalog['limits']['nodes'])throw new \InvalidArgumentException('Invalid page modules.');
                $id=$n['id']??null;if(!is_string($id)||!preg_match('/^[a-z][a-z0-9-]{0,79}$/D',$id)||isset($ids[$id]))throw new \InvalidArgumentException('Every module needs a unique identity.');$ids[$id]=true;
                $type=$n['type']??'';if(!in_array($type,['text','element','locked','binding'],true))throw new \InvalidArgumentException('Unsupported module type.');
                if($type==='text'){\App\Service\TextDefinitions::validateContent($n['text']??null,'page');if(array_diff(array_keys($n),['id','type','text']))throw new \InvalidArgumentException('Invalid text node.');continue;}
                if($type==='binding'){if((!$template&&!preg_match('/^field:[a-z][a-z0-9_]{0,39}$/D',(string)($n['binding']??'')))||(!in_array($n['binding']??null,$catalog['bindings'],true)&&!preg_match('/^field:[a-z][a-z0-9_]{0,39}$/D',(string)($n['binding']??'')))||array_diff(array_keys($n),['id','type','binding']))throw new \InvalidArgumentException('Choose an available content detail or a layout binding.');$slots[]=$n['binding'];continue;}
                if(isset($n['source'])&&!is_string($n['source']))throw new \InvalidArgumentException('Invalid original component reference.');
                $source=isset($n['source'])?($sources[$n['source']]??throw new \InvalidArgumentException('Unknown original component.')):null;
                if($type==='locked'){if(!$source||!isset($source['html'])||array_diff(array_keys($n),['id','type','source','tag','props','children'])||($n['props']??[])!==[]||($n['children']??[])!==[])throw new \InvalidArgumentException('Custom components must retain their original content.');continue;}
                $tag=$n['tag']??'';if($tag==='main'&&$depth!==0)throw new \InvalidArgumentException('The page content region cannot be nested inside a module.');if(($source&&!isset($source['tag']))||!is_string($tag)||(!$source&&!in_array($tag,$tags,true))||($source&&$tag!==$source['tag']&&!($tag==='div'&&($n['module']??'')==='richtext'&&in_array($source['tag'],['p','h1','h2','h3','h4','h5','h6'],true))&&!(in_array($tag,['h1','h2','h3','h4','h5','h6','p'],true)&&in_array($source['tag'],['h1','h2','h3','h4','h5','h6','p'],true))))throw new \InvalidArgumentException('Unsupported element.');
                if(isset($n['query'])){$q=$n['query'];$key='/^[a-z][a-z0-9_]{0,39}$/D';
                    if(($n['module']??'')!=='posts'||!is_array($q)||array_diff(array_keys($q),['category','limit','where','show'])||(isset($q['category'])&&!is_string($q['category']))||(isset($q['limit'])&&(!is_int($q['limit'])||$q['limit']<1||$q['limit']>24)))throw new \InvalidArgumentException('Invalid post list settings.');
                    foreach(['where','show'] as $list){if(isset($q[$list])&&(!is_array($q[$list])||count($q[$list])>10))throw new \InvalidArgumentException('Invalid post list settings.');}
                    foreach($q['where']??[] as $k=>$v)if(!is_string($k)||!preg_match($key,$k)||!is_string($v)||mb_strlen($v)>200)throw new \InvalidArgumentException('Invalid post list filter.');
                    foreach($q['show']??[] as $k)if(!is_string($k)||!preg_match($key,$k))throw new \InvalidArgumentException('Invalid post list field.');}
                if(isset($n['module'])&&!in_array($n['module'],$types,true))throw new \InvalidArgumentException('Unsupported module.');
                $props=$n['props']??[];if(!is_array($props)||array_diff(array_keys($props),['src','alt','href','title','target','id']))throw new \InvalidArgumentException('Unsupported element property.');
                foreach($props as $key=>$v){if(!is_string($v)||mb_strlen($v)>2000||str_contains($v,"\0"))throw new \InvalidArgumentException('Invalid element property.');if($key==='src'&&($tag!=='img'||!preg_match('~^/(?:assets|uploads|theme|demo-media|optimized-images)/[a-zA-Z0-9/_.-]+\.(?:webp|png|jpe?g|gif|avif)$~iD',$v)||($images!==null&&!in_array($v,$images,true))))throw new \InvalidArgumentException('Choose an image from the library.');if($key==='href'&&($tag!=='a'||!self::safeLink($v)))throw new \InvalidArgumentException('Choose a safe link.');if($key==='target'&&!in_array($v,['_self','_blank'],true))throw new \InvalidArgumentException('Invalid link target.');if($key==='id'&&$v!==''&&!preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,99}$/D',$v))throw new \InvalidArgumentException('Invalid anchor.');}
                if(isset($n['image'])){$v=$n['image'];if($tag!=='img'||!is_array($v)||array_diff(array_keys($v),['ratio','fit','focusX','focusY','width','filter','align'])||!in_array($v['ratio']??'auto',$catalog['image']['ratios'],true)||!in_array($v['fit']??'cover',$catalog['image']['fits'],true))throw new \InvalidArgumentException('Invalid image presentation.');foreach(['focusX','focusY'] as $k)if(isset($v[$k])&&((!is_int($v[$k])&&!is_float($v[$k]))||!is_finite((float)$v[$k])||$v[$k]<0||$v[$k]>100))throw new \InvalidArgumentException('Image focus must be between zero and one hundred.');
                    if(isset($v['width'])&&!in_array($v['width'],$catalog['image']['widths'],true))throw new \InvalidArgumentException('Choose an approved image width.');
                    if(isset($v['filter'])&&!in_array($v['filter'],$catalog['image']['filters'],true))throw new \InvalidArgumentException('Choose an approved image style.');
                    if(isset($v['align'])&&!in_array($v['align'],$catalog['image']['alignments'],true))throw new \InvalidArgumentException('Choose an approved image alignment.');
                }
                if(isset($n['variant'])&&($tag!=='a'||!in_array($n['variant'],$catalog['button']['variants'],true)))throw new \InvalidArgumentException('Choose a supported button style.');
                if(isset($n['layout']))self::validateLayout($n['layout']);
                if(isset($n['advanced']))BuilderAdvanced::validate($n['advanced']);
                if(isset($n['motion'])&&!in_array($n['motion'],$catalog['motion'],true))throw new \InvalidArgumentException('Choose a supported animation.');
                if(isset($n['style']))\App\Service\TextDefinitions::validateStyle($n['style']);
                if(isset($n['box']))self::validateBox($n['box']);
                if(isset($n['columns'])&&(!is_int($n['columns'])||!in_array($n['columns'],$catalog['layout']['columns'],true)))throw new \InvalidArgumentException('Choose one to four columns.');
                if(($n['module']??'')==='slider'&&(count($n['children']??[])<1||count($n['children'])>12||array_filter($n['children'],static fn($child)=>($child['module']??'')!=='slide')))throw new \InvalidArgumentException('A slider needs one to twelve slides.');
                $children=$n['children']??[];if(!is_array($children)||!array_is_list($children)||(in_array($tag,['img','br','hr'],true)&&$children))throw new \InvalidArgumentException('Invalid module children.');if(in_array($tag,['p','h1','h2','h3','h4','h5','h6','span','strong','em','b','i','u','s','sub','sup','small'],true))foreach($children as $child)if((($child['type']??'')==='binding'&&in_array($child['binding']??'',['content','featuredImage'],true))||(($child['type']??'')==='element'&&!in_array($child['tag']??'',['span','strong','em','b','i','u','s','sub','sup','small','a','img','br','time'],true)))throw new \InvalidArgumentException('Place block modules outside headings and paragraphs.');
                $walk($children,$depth+1);
            }
        };$walk($document['nodes'],0);
        if($template&&(count(array_filter($slots,static fn($s)=>$s==='content'))!==1||(!$layout&&count(array_filter($slots,static fn($s)=>$s==='title'))!==1)))throw new \InvalidArgumentException('A blog template needs exactly one post title and one post content field.');
        if(strlen(json_encode($document,JSON_THROW_ON_ERROR))>1500000)throw new \InvalidArgumentException('This page is too large.');
    }
    public static function authorable(array $doc): bool {try{self::validateAuthorDocument($doc,[]);return true;}catch(\InvalidArgumentException){return false;}}
    public static function validateAuthorDocument(array $doc,array $sources): void {
        $walk=function($nodes)use(&$walk,$sources){foreach($nodes as $n){if($n['type']==='text')continue;if($n['type']!=='element'||!in_array($n['tag'],['p','h2','h3','h4','h5','h6','a','span','strong','em','b','i','u','s','sub','sup','small','ul','ol','li','blockquote','img','br','hr','figure','figcaption'],true))throw new \InvalidArgumentException('Blog authors can write article content, not edit layout containers or custom widgets.');
            if(isset($n['style'])&&$n['style']!==\App\Service\TextDefinitions::defaults())throw new \InvalidArgumentException('Blog typography follows the shared design.');
            foreach($n['box']??[] as $settings)if(array_filter($settings,static fn($v)=>$v!==null&&$v!==''))throw new \InvalidArgumentException('Blog spacing follows the shared design.');
            foreach(['columns','variant','image','layout','motion','advanced'] as $setting)if(isset($n[$setting]))throw new \InvalidArgumentException('This design setting is locked for blog authors.');$walk($n['children']??[]);
        }};$walk($doc['nodes']);
    }
    private static function validateLayout(mixed $layout): void {
        if(!is_array($layout)||array_diff(array_keys($layout),['desktop','tablet','mobile']))throw new \InvalidArgumentException('Invalid responsive layout.');$fields=self::catalog()['layout']['fields'];
        foreach($layout as $values){if(!is_array($values)||array_diff(array_keys($values),[...array_keys($fields),'columns']))throw new \InvalidArgumentException('Unknown layout control.');foreach($values as $key=>$v){if($v===''||$v===null)continue;if($key==='columns'){if(!is_int($v)||$v<1||$v>4)throw new \InvalidArgumentException('Choose one to four columns.');}elseif(!in_array($v,$fields[$key],true))throw new \InvalidArgumentException('Unsupported layout choice.');}}
    }
    private static function validateBox(mixed $box): void {
        if(!is_array($box)||array_diff(array_keys($box),['desktop','tablet','mobile']))throw new \InvalidArgumentException('Invalid responsive settings.');
        $ranges=\App\Service\TextDefinitions::catalog()['boxRanges'];foreach($box as $values){if(!is_array($values)||array_diff(array_keys($values),[...array_keys($ranges),'position','hidden','background','borderColor']))throw new \InvalidArgumentException('Unsupported layout setting.');foreach($values as $key=>$v){if($v===null||$v==='')continue;if(isset($ranges[$key])){if((!is_int($v)&&!is_float($v))||!is_finite((float)$v)||$v<$ranges[$key][0]||$v>$ranges[$key][1])throw new \InvalidArgumentException('Size is outside the supported range.');}elseif($key==='position'){if(!in_array($v,['start','center','end'],true))throw new \InvalidArgumentException('Invalid alignment.');}elseif($key==='hidden'){if(!is_bool($v))throw new \InvalidArgumentException('Invalid visibility.');}elseif(!is_string($v)||!preg_match('/^#[a-f0-9]{6}$/iD',$v))throw new \InvalidArgumentException('Invalid layout colour.');}}
    }
    public static function usedSources(array $document,array $sources): array {$used=[];$walk=function($nodes)use(&$walk,&$used,$sources){foreach($nodes as $n){if(isset($n['source']))$used[$n['source']]=$sources[$n['source']];$walk($n['children']??[]);}};$walk($document['nodes']);return $used;}
    private static function declarations(array $v): string {
        $out='';foreach($v as $key=>$value){if($value===null||$value==='')continue;
            if($key==='hidden'){$out.=$value?'display:none!important;':'display:revert!important;';continue;}
            if($key==='position'){$out.=['start'=>'margin-left:0;margin-right:auto;','center'=>'margin-left:auto;margin-right:auto;','end'=>'margin-left:auto;margin-right:0;'][$value];continue;}
            $property=strtolower(preg_replace('/[A-Z]/','-$0',$key));$unit=$key==='width'?'%':(in_array($key,['background','borderColor'],true)?'':'px');if($key==='opacity'){$value/=100;$unit='';}if($key==='radius')$property='border-radius';if($key==='borderWidth')$out.='border-style:solid;';$out.=$property.':'.$value.$unit.'!important;';
        }return $out;
    }
    public static function render(array $document,array $sources,array $context=[],bool $editing=false): string {
        $css='';$walk=function($nodes,$parentModule=null,$parentTag=null)use(&$walk,&$css,$sources,$context,$editing):string{$out='';foreach($nodes as $position=>$n){$id=$n['id'];$type=$n['type'];
            if($type==='text'){$text=Renderer::escape($n['text']);if(!$editing&&in_array($parentTag,['p','h1','h2','h3','h4','h5','h6','span','strong','em','b','i','u','s','sub','sup','small','a','li','blockquote'],true)&&str_contains($n['text'],"\n"))$text=str_replace("\n",'<br>',$text);$out.=($editing&&trim($n['text'])!=='')?'<span data-care-builder-text="'.$id.'">'.$text.'</span>':$text;continue;}
            if($type==='locked'){$html=$sources[$n['source']]['html'];$out.=$editing?'<div data-care-builder-node="'.$id.'" data-care-builder-locked>'.$html.'</div>':$html;continue;}
            if($type==='binding'){if($n['binding']==='inquiry'){if(isset($context['__site'])&&!Plugins::enabled($context['__site'],'forms'))continue;$html=self::inquiryForm((string)($context['__id']??''),(string)($context['__locale']??'en-AT'));$out.=$editing?'<div data-care-builder-node="'.$id.'">'.$html.'</div>':$html;continue;}$value=$context[$n['binding']]??'';if(str_starts_with($n['binding'],'field:')){if(!Fields::visible($context['__fieldDefs'][substr($n['binding'],6)]??[],$context['__fieldValues']??[]))continue;$html=Fields::html($context['__fieldTypes'][substr($n['binding'],6)]??'text',$value,'',$context['__fieldDefs'][substr($n['binding'],6)]??[],$context['__site']??[],$context['__locale']??'en-AT');$out.=$editing?'<div data-care-builder-node="'.$id.'">'.$html.'</div>':$html;continue;}$html=$n['binding']==='content'?$value:($n['binding']==='featuredImage'?($value!==''?'<img src="'.Renderer::escape($value).'" alt="'.Renderer::escape($context['featuredAlt']??'').'">':''):Renderer::escape($value));$out.=$editing?'<div data-care-builder-node="'.$id.'">'.$html.'</div>':$html;continue;}
            $tag=$n['tag'];$attrs=isset($n['source'])?$sources[$n['source']]['attrs']:[];$attrs=array_replace($attrs,$n['props']??[]);if(($attrs['id']??null)==='')unset($attrs['id']);
            $attrs['data-care-builder-id']=$id;if(($n['module']??'')==='richtext')$attrs['class']=trim(($attrs['class']??'').' care-rich-text');if(($n['module']??'')==='slider')$attrs['data-care-builder-slider']='';if(($n['module']??'')==='slide'&&$parentModule==='slider'){$attrs['data-care-builder-slide']='';$attrs['hidden']=!$editing&&$position>0;}if(($n['motion']??'none')!=='none')$attrs['data-care-builder-motion']=$n['motion'];if($tag==='section')$attrs['data-care-builder-section']='';if($editing)$attrs['data-care-builder-node']=$id;
            if(($attrs['target']??'')==='_blank')$attrs['rel']='noopener noreferrer';
            $selector='html body '.str_repeat(':is(#care-builder-specificity,[data-care-builder-id="'.$id.'"])',24);
            $layoutProps=['display'=>'display','direction'=>'flex-direction','align'=>'align-items','justify'=>'justify-content','wrap'=>'flex-wrap','columns'=>'grid-template-columns','proportions'=>'grid-template-columns'];
            $overrides=[];foreach($n['box']??[] as $values)foreach($values as $key=>$v)if($v!==null&&$v!=='')$overrides[]=['radius'=>'border-radius','position'=>'margin','hidden'=>'display'][$key]??strtolower(preg_replace('/[A-Z]/','-$0',$key));
            foreach(['family'=>'font-family','weight'=>'font-weight','lineHeight'=>'line-height','spaceAfter'=>'margin-bottom','color'=>'color','align'=>'text-align'] as $key=>$property){$v=$n['style'][$key]??null;if($v!==null&&$v!==''&&$v!==0&&$v!=='global'&&$v!=='inherit')$overrides[]=$property;}
            preg_match_all('/(?:^|;)([-a-z]+):/',\App\Service\TextDefinitions::extraCss($n['style']??[]),$extraProperties);$overrides=[...$overrides,...$extraProperties[1]];
            foreach($n['style']['sizes']??[] as $v)if($v!==null)$overrides[]='font-size';if(isset($n['columns']))$overrides=[...$overrides,'display','grid-template-columns'];
            foreach($n['layout']??[] as $settings)foreach($settings as $key=>$v)if($v!==null&&$v!=='')$overrides[]=$layoutProps[$key];
            if(isset($n['image'])){foreach(['ratio'=>['aspect-ratio','height'],'fit'=>['object-fit'],'focusX'=>['object-position'],'focusY'=>['object-position'],'width'=>['width','max-width'],'filter'=>['filter'],'align'=>['display','margin-left','margin-right','justify-self']] as $setting=>$properties)if(isset($n['image'][$setting]))$overrides=[...$overrides,...$properties];}
            foreach($n['advanced']['css']??[] as $value){preg_match_all('/(?:^|;)([-a-z]+):/',BuilderAdvanced::declarations($value),$advancedProperties);$overrides=[...$overrides,...$advancedProperties[1]];}
            if(isset($n['advanced']['visibility']))$overrides[]='display';
            if(isset($attrs['style'])&&$overrides){$original=[];$keep=[];foreach(explode(';',$attrs['style']) as $declaration){$property=strtolower(trim(explode(':',$declaration,2)[0]));if(in_array($property,$overrides,true))$original[]=$declaration;else $keep[]=$declaration;}$attrs['style']=implode(';',$keep);if($original)$css.=$selector.'{'.implode(';',$original).'}';}
            if(isset($n['image'])){
                $v=$n['image'];$rules='';
                if(isset($v['ratio']))$rules.='aspect-ratio:'.$v['ratio'].'!important;'.($v['ratio']!=='auto'?'height:auto!important;':'');
                if(isset($v['fit']))$rules.='object-fit:'.$v['fit'].'!important;';
                if(isset($v['focusX'])||isset($v['focusY']))$rules.='object-position:'.($v['focusX']??50).'% '.($v['focusY']??50).'%!important;';
                if(isset($v['width']))$rules.='width:'.$v['width'].'px!important;max-width:100%!important;';
                if(isset($v['filter']))$rules.='filter:'.match($v['filter']){'grayscale'=>'grayscale(1)','sepia'=>'sepia(1)','contrast'=>'contrast(1.25)',default=>'none'}.'!important;';
                if(isset($v['align']))$rules.='display:block!important;margin-left:'.($v['align']==='left'?'0':'auto').'!important;margin-right:'.($v['align']==='right'?'0':'auto').'!important;justify-self:'.match($v['align']){'left'=>'start','right'=>'end',default=>'center'}.'!important;';
                if($rules!=='')$css.=$selector.'{'.$rules.'}';
            }
            $variant=$n['variant']??((($n['module']??'')==='button'&&!isset($n['source']))?'solid':'theme');
            if($tag==='a'&&$variant!=='theme')$css.=$selector.'{display:inline-flex;align-items:center;justify-content:center;gap:12px;padding:14px 22px;text-decoration:none;'.match($variant){'solid'=>'background:var(--primary,#234c4d);color:white;border:1px solid currentColor;','outline'=>'background:transparent;color:inherit;border:1px solid currentColor;',default=>'background:transparent;color:inherit;padding:0;text-decoration:underline;' }.'}';
            if(isset($n['columns']))$css.=$selector.'{display:grid!important;grid-template-columns:repeat('.$n['columns'].',minmax(0,1fr))!important;}@media(max-width:620px){'.$selector.'{grid-template-columns:1fr!important;}}';
            if(($n['module']??'')==='button'&&!isset($n['source']))$attrs['class']='pm-builder-button';
            if(($n['module']??'')==='section'&&!isset($n['source']))$attrs['class']='pm-builder-section';
            $box=[];$typeStyle=$n['style']??[];if(isset($n['advanced']['visibility']))foreach(['desktop','tablet','mobile'] as $d)unset($n['box'][$d]['hidden']);
            foreach(['desktop','tablet','mobile'] as $device){$box=array_replace($box,$n['box'][$device]??[]);$rules=self::declarations($box);
                if($device==='desktop'){
                    foreach(['family'=>'font-family','weight'=>'font-weight','lineHeight'=>'line-height','spaceAfter'=>'margin-bottom','color'=>'color','align'=>'text-align'] as $key=>$prop){$v=$typeStyle[$key]??null;if($v===null||$v===''||$v===0||$v==='global'||$v==='inherit')continue;if($key==='family'){$rules.='font-family:"Inter",Arial,sans-serif!important;';continue;}$rules.=$prop.':'.$v.($key==='spaceAfter'?'px':'').'!important;';}
                    $rules.=\App\Service\TextDefinitions::extraCss($typeStyle);
                }
                if(($typeStyle['sizes'][$device]??null)!==null)$rules.='font-size:'.$typeStyle['sizes'][$device].'px!important;';
                if($rules!==''){$rule=$selector.'{'.$rules.'}';$css.=$device==='desktop'?$rule:'@media(max-width:'.($device==='tablet'?'1100':'620').'px){'.$rule.'}';}
            }
            $layout=[];foreach(['desktop','tablet','mobile'] as $device){$layout=array_replace($layout,array_filter($n['layout'][$device]??[],static fn($v)=>$v!==null&&$v!==''));$rules='';foreach(['display','direction','align','justify','wrap'] as $key)if(isset($layout[$key]))$rules.=$layoutProps[$key].':'.$layout[$key].'!important;';
                if(isset($layout['columns'])||isset($layout['proportions'])){$columns=$device==='mobile'&&!isset($n['layout']['mobile']['columns'])?1:($layout['columns']??$n['columns']??2);$value=$columns===2?match($layout['proportions']??'equal'){'wide-first'=>'2fr 1fr','wide-last'=>'1fr 2fr',default=>'repeat(2,minmax(0,1fr))'}:'repeat('.$columns.',minmax(0,1fr))';$rules.='grid-template-columns:'.$value.'!important;';}
                if($rules!==''){$rule=$selector.'{'.$rules.'}';$css.=$device==='desktop'?$rule:'@media(max-width:'.($device==='tablet'?'1100':'620').'px){'.$rule.'}';}
            }
            if(isset($n['advanced'])){
                $advanced=$n['advanced'];
                $attrs['class']=trim(($attrs['class']??'').' '.($advanced['classes']??''));
                foreach($advanced['attributes']??[] as $name=>$value)$attrs[$name]=$value;
                foreach($advanced['css']??[] as $device=>$value){$rules=BuilderAdvanced::declarations($value);if($rules!==''){$rule=$selector.'{'.$rules.'}';$css.=$device==='desktop'?$rule:'@media(max-width:'.($device==='tablet'?'1100':'620').'px){'.$rule.'}';}}
                foreach($advanced['visibility']??[] as $device=>$visible)if(!$visible){$rule=$selector.'{display:none!important;}';$css.='@media'.match($device){'desktop'=>'(min-width:1101px)','tablet'=>'(min-width:621px) and (max-width:1100px)',default=>'(max-width:620px)' }.'{'.$rule.'}';if($editing)$attrs['data-care-builder-hidden-'.$device]='';}
            }
            if(($n['module']??'')==='posts'){
                $out.='<div'.SitePublisher::attributes($attrs).' class="file-blog-list">'.(isset($context['__site'])?self::postsList($n['query']??[],$context):'').'</div>';continue;
            }
            $out.='<'.$tag.SitePublisher::attributes($attrs).'>';
            if(($n['module']??'')==='slider'){$out.='<nav class="care-builder-slider-nav" aria-label="Slides"><button type="button" data-care-slider-prev aria-label="Previous slide">←</button><span data-care-slider-status>1 / '.count($n['children']).'</span><button type="button" data-care-slider-next aria-label="Next slide">→</button></nav>';$css.='html body:is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide]):is(#care-hidden,[data-care-builder-slide])[hidden]{display:none!important}.care-builder-slider-nav{display:flex;align-items:center;justify-content:flex-end;gap:12px;padding:12px 0}.care-builder-slider-nav button{background:transparent;color:inherit;border:1px solid currentColor;padding:8px 14px;cursor:pointer}';}
            if(!in_array($tag,['img','br','hr','input','source','wbr','area','track','meta','link'],true))$out.=$walk($n['children']??[],$n['module']??null,$tag).'</'.$tag.'>';
        }return $out;};$html=$walk($document['nodes']);
        if(str_contains($html,'care-module-')||str_contains($html,'pm-builder-section'))$css='.pm-builder-section{padding:clamp(24px,4vw,60px) var(--page-pad,24px)}.care-module{min-width:0}.care-module-hero{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:32px;align-items:center}.care-module img{max-width:100%;height:auto}.care-module-hero img{width:100%}.care-module-intro{max-width:48rem;margin-inline:auto;text-align:center}.pm-builder-row{display:grid;gap:24px}.pm-builder-cols-1{grid-template-columns:1fr}.pm-builder-cols-2{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-builder-cols-3{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-builder-button{display:inline-flex;align-items:center;justify-content:center;gap:12px;padding:14px 22px;background:var(--primary,#234c4d);color:white;text-decoration:none}.care-module details summary{cursor:pointer;font-weight:600}@media(max-width:620px){.care-module-hero,.pm-builder-cols-2,.pm-builder-cols-3{grid-template-columns:1fr}}'.$css;
        return $html.($css!==''?'<style data-care-builder-css>'.$css.'</style>':'');
    }
    public static function designInput(array $input): array {
        if(array_diff(array_keys($input),['primary','background','text','font','headingFont','lineHeight','sectionSpace','sizes']))throw new \InvalidArgumentException('Unknown shared design setting.');
        $out=[];foreach(['primary','background','text'] as $key){$v=$input[$key]??'';if(!is_string($v)||($v!==''&&!preg_match('/^#[a-f0-9]{6}$/iD',$v)))throw new \InvalidArgumentException('Use six-digit shared colours.');$out[$key]=$v;}
        foreach(['font','headingFont'] as $key){$v=$input[$key]??'global';if(in_array($v,['Hanken Grotesk','Georgia','Arial'],true))$v='Inter';if(!in_array($v,['global','Inter'],true))throw new \InvalidArgumentException('Choose an installed shared font.');$out[$key]=$v;}
        foreach(['lineHeight'=>[.9,2.5],'sectionSpace'=>[0,160]] as $key=>[$min,$max]){$v=$input[$key]??'';if($v===''||$v===null){$out[$key]=null;continue;}if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||(float)$v<$min||(float)$v>$max)throw new \InvalidArgumentException('Shared spacing is outside its supported range.');$out[$key]=(float)$v;}
        $sizes=$input['sizes']??[];if(!is_array($sizes)||array_diff(array_keys($sizes),['h1','h2','h3','h4','h5','h6','p']))throw new \InvalidArgumentException('Unknown shared text type.');
        foreach(['h1','h2','h3','h4','h5','h6','p'] as $tag){$group=$sizes[$tag]??[];if(!is_array($group)||array_diff(array_keys($group),['desktop','tablet','mobile']))throw new \InvalidArgumentException('Unknown text device.');foreach(['desktop','tablet','mobile'] as $device){$v=$group[$device]??'';if($v===''||$v===null){$out['sizes'][$tag][$device]=null;continue;}if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||(float)$v<10||(float)$v>160)throw new \InvalidArgumentException('Shared type size must be 10–160 px.');$out['sizes'][$tag][$device]=(float)$v;}}
        return $out;
    }
    public static function designCss(array $site): string {
        if(empty($site['builderDesign']))return '';$d=self::designInput($site['builderDesign']);$css='';$body='';
        if($d['primary']!=='')$css.=':root{--primary:'.$d['primary'].';--care-builder-primary:'.$d['primary'].';}';
        foreach(['background'=>'background-color','text'=>'color'] as $key=>$property)if($d[$key]!=='')$body.=$property.':'.$d[$key].';';
        if($d['font']!=='global')$body.='font-family:"Inter",Arial,sans-serif;';if($body!=='')$css.='body{'.$body.'}';
        $specific=str_repeat(':is(#care-global-specificity,body)',21);
        if($d['font']!=='global')$css.='html body'.$specific.' :is(p,a,li,button,input,textarea,select){font-family:"Inter",Arial,sans-serif!important;}';
        if($d['headingFont']!=='global')$css.='html body'.$specific.' :is(h1,h2,h3,h4,h5,h6){font-family:"Inter",Arial,sans-serif!important;}';
        if($d['lineHeight']!==null)$css.='html body'.$specific.' :is(p,li){line-height:'.$d['lineHeight'].'!important;}';
        if($d['sectionSpace']!==null)$css.='html body'.$specific.' :is(.pm-builder-section,[data-care-builder-id][data-care-builder-section]){padding-top:'.$d['sectionSpace'].'px;padding-bottom:'.$d['sectionSpace'].'px;}';
        foreach(['desktop','tablet','mobile'] as $device){$rules='';foreach($d['sizes'] as $tag=>$values)if($values[$device]!==null)$rules.='html body'.$specific.' '.$tag.'{font-size:'.$values[$device].'px!important;}';$css.=$device==='desktop'?$rules:($rules!==''?'@media(max-width:'.($device==='tablet'?'1100':'620').'px){'.$rules.'}':'');}
        return $css;
    }
    /** Published articles as cards, optionally limited to a category tree and matching custom field values. */
    public static function postsList(array $query,array $context): string {
        $site=$context['__site']??[];$locale=$context['__locale']??'en-AT';$limit=$query['limit']??6;$list='';$i=0;
        $in=($query['category']??'')!==''?array_merge([$query['category']],Categories::descendants($site,$query['category'])):null;
        foreach(Renderer::articles($site,$locale) as $post){
            if(isset($post['trashedAt'])||!($post['wasPublished']??false)||($in!==null&&!in_array($post['category']??'',$in,true)))continue;
            foreach($query['where']??[] as $k=>$v)if(is_array($post['fields'][$k]??null)?!in_array($v,$post['fields'][$k],true):(string)($post['fields'][$k]??'')!==$v)continue 2;
            if(++$i>$limit)break;
            $meta='';foreach($query['show']??[] as $k){$def=Fields::find($site,$k);$v=$post['fields'][$k]??'';if($def&&$v!=='')$meta.='<li><span>'.Renderer::escape($def['label']).'</span> '.Fields::html($def['type'],$v,'',$def,$site,$locale).'</li>';}
            $img=($post['featuredImage']??'')!==''?'<img src="'.Renderer::escape($post['featuredImage']).'" alt="'.Renderer::escape($post['featuredAlt']??'').'" loading="lazy">':'';
            $list.='<article>'.$img.'<h2><a href="'.Renderer::escape($post['path']).'">'.Renderer::escape($post['title']).'</a></h2><p>'.Renderer::escape($post['description']).'</p>'.($meta!==''?'<ul class="care-post-fields">'.$meta.'</ul>':'').'</article>';
        }
        return $list;
    }
    public static function inquiryForm(string $postId,string $locale): string {
        return InquiryForm::markup($postId,$locale);
    }
    public static function article(array $page,array $site,string $body): ?string {
        $id=Categories::template($site,(string)($page['category']??''));$layout=$site['builderLibrary'][$id??'']??null;if(!$layout||$layout['kind']!=='template')return null;
        $options=SiteOptions::defaults($site);$context=['__site'=>$site,'__locale'=>$page['locale'],'__id'=>$page['id']??'','title'=>$page['title'],'description'=>$page['description'],'category'=>$options['categories'][$page['category']??'']??($page['category']??''),'date'=>SiteOptions::formatDate($site,$page['publishedAt']??$page['updatedAt'],true),'content'=>$body,'featuredImage'=>$page['featuredImage']??'','featuredAlt'=>$page['featuredAlt']??'']+Fields::context($site,(string)($page['category']??''),$page['fields']??[]);
        if(is_array($context['category']))$context['category']=$context['category']['name']??$context['category']['label']??$page['category'];
        return '<main id="main" class="file-article vh-wrap">'.self::render($layout['document'],$layout['sources'],$context).'</main>';
    }
    public static function replaceMain(string $html,string $replacement): string {
        $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$fragment=$parser->loadHTMLFragment($html);$xpath=new \DOMXPath($fragment->ownerDocument);$main=$xpath->query('.//main',$fragment)->item(0);if(!$main)throw new \InvalidArgumentException('No main content region exists.');
        $new=$parser->loadHTMLFragment($replacement);foreach(iterator_to_array($new->childNodes) as $node)$main->parentNode->insertBefore($main->ownerDocument->importNode($node,true),$main);$main->parentNode->removeChild($main);return $parser->saveHTML($fragment);
    }
}
