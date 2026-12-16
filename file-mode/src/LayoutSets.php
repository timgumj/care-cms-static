<?php
declare(strict_types=1);
namespace CareFile;

/** Ordered presentation rules. Page content and layout publication remain independent. */
final class LayoutSets
{
    public const SLOTS=['header','body','footer'];
    public static function defaults(): array {return ['id'=>'default','name'=>'Website default','enabled'=>true,'include'=>['all'],'exclude'=>[],'parts'=>[]];}
    public static function all(array $site): array {return array_replace(['default'=>self::defaults()],$site['layoutSets']??[]);}
    /** Materialize the starter's real shared areas, once; never replace user layouts. */
    public static function withVitaDefaults(array $site): array
    {
        if(Store::starterOf($site)!=='vita'||!empty($site['vitaLayoutSetsVersion']))return $site;
        $plain=$site;unset($plain['layoutSets'],$plain['globalLayouts']);$plain=Plugins::set($plain,'multilingual',count(Languages::configured($site))>1);$sets=self::all($site);
        foreach(Languages::configured($site) as $locale){
            $code=Languages::code($locale);if(!in_array($code,['de','en'],true))continue;
            $pages=array_values(array_filter($plain['pages'],static fn($p)=>empty($p['trashedAt'])&&empty($p['autoDraft'])&&Languages::same($p['locale'],$locale)));
            $home=null;$ordinary=null;$blog=null;foreach($pages as $page){if(Languages::isHome($plain,$page['path']))$home=$page;elseif($page['kind']==='page')$ordinary??=$page;if($page['kind']==='article'&&!Plugins::isEvent($page))$blog??=$page;}
            $home=$plain['pages']['vita-'.$code.'-home']??$home;$ordinary=$plain['pages']['vita-'.$code.'-about']??$ordinary;$blog=$plain['pages']['vita-'.$code.'-article']??$blog;if(!$home||!$ordinary)continue;$blog??=$ordinary;
            foreach(['home'=>$home,'blog'=>$blog,'pages'=>$ordinary] as $role=>$sample){
                $id='set-'.substr(hash('sha256','vita-layout-'.$code.'-'.$role),0,12);if(isset($sets[$id]))continue;
                $title=match($role){'home'=>$code==='de'?'Startseite':'Homepage','blog'=>'Blog',default=>$code==='de'?'Weitere Seiten':'Other pages'};
                $set=['id'=>$id,'name'=>$title,'enabled'=>true,'scopeLocale'=>$locale,'starterRole'=>$role,'samplePage'=>$sample['id'],'include'=>match($role){'home'=>['home'],'blog'=>['kind:post','kind:archive'],default=>['all']},'exclude'=>$role==='pages'?['home','kind:post','kind:archive']:[],'parts'=>[]];
                $html=isset($sample['template'])?SitePublisher::page($sample,$plain,true):(new Renderer())->page($sample,$plain,true);
                foreach(self::SLOTS as $slot)$set['parts'][$locale][$slot]=self::fromHtml($html,$slot);
                $sets[$id]=$set;
            }
        }
        $site['layoutSets']=$sets;$site['layoutSetsVersion']=($site['layoutSetsVersion']??1)+1;$site['vitaLayoutSetsVersion']=1;return $site;
    }
    public static function fromHtml(string $html,string $slot): array
    {
        $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$dom=$parser->loadHTML($html);$xpath=new \DOMXPath($dom);$tag=$slot==='body'?'main':$slot;
        $element=$xpath->query('//'.$tag.($slot==='body'?'':'[not(ancestor::main)]'))->item(0);
        if(!$element)throw new \RuntimeException('The VITA layout area is missing.');
        if($slot==='header'&&$element->parentNode instanceof \DOMElement&&str_contains(' '.$element->parentNode->getAttribute('class').' ',' vh-header-shell ')){
            // Preserve the shell that positions VITA navigation over the homepage hero.
            $shell=$dom->createElement('header');foreach($element->parentNode->attributes as $a)$shell->setAttribute($a->name,$a->value);
            $inner=$dom->createElement('div');foreach($element->attributes as $a)$inner->setAttribute($a->name,$a->value);foreach(iterator_to_array($element->childNodes) as $child)$inner->appendChild($child);$shell->appendChild($inner);$element=$shell;
        }
        $part=PageBuilder::import($parser->saveHTML($element));
        if($slot==='body'){$part['document']['nodes'][0]['children']=[['id'=>'vita-page-content','type'=>'binding','binding'=>'content']];$part['sources']=PageBuilder::usedSources($part['document'],$part['sources']);}
        return ['version'=>1,'mode'=>'custom','preserveBody'=>$slot==='body','document'=>$part['document'],'sources'=>$part['sources']];
    }
    public static function choices(array $site): array
    {
        $result=['all'=>['Everywhere','Überall'],'home'=>['Homepage','Startseite'],'kind:page'=>['All pages','Alle Seiten'],'kind:post'=>['All posts','Alle Beiträge'],'kind:archive'=>['Article archives','Artikelarchive']];
        if(Plugins::enabled($site,'events'))$result['kind:event']=['All events','Alle Veranstaltungen'];
        foreach(SiteOptions::languages($site) as $locale)$result['locale:'.$locale]=[Languages::CHOICES[$locale],Languages::CHOICES[$locale]];
        foreach($site['pages'] as $page)if(empty($page['trashedAt'])&&empty($page['autoDraft'])&&Plugins::visible($site,$page))$result['page:'.$page['id']]=[$page['title'].' · '.Languages::code($page['locale']),$page['title'].' · '.Languages::code($page['locale'])];
        foreach(Categories::options($site) as $id=>$name){if(str_starts_with($id,'event-')&&!Plugins::enabled($site,'events'))continue;$name=is_array($name)?($name['name']??$name['label']??$id):$name;$result['category:'.$id]=[$name,$name];}
        return $result;
    }
    private static function matches(string $rule,array $page,array $site): bool
    {
        if($rule==='all')return true;
        if($rule==='home')return Languages::isHome($site,$page['path']);
        if(str_starts_with($rule,'page:'))return substr($rule,5)===($page['id']??'');
        if(str_starts_with($rule,'locale:'))return substr($rule,7)===Languages::locale($page['locale']);
        if(str_starts_with($rule,'category:'))return substr($rule,9)===($page['category']??'')||in_array($page['category']??'',Categories::descendants($site,substr($rule,9)),true);
        $kind=Plugins::isEvent($page)?'event':($page['kind']==='article'?'post':$page['kind']);
        return $rule==='kind:'.$kind;
    }
    public static function selected(array $site,array $page): array
    {
        $sets=self::all($site);$selected=$sets['default'];$best=-1;
        foreach($sets as $id=>$set){if($id==='default'||!$set['enabled']||isset($set['scopeLocale'])&&!Languages::same($set['scopeLocale'],$page['locale']))continue;
            if(array_filter($set['exclude'],fn($r)=>self::matches($r,$page,$site)))continue;
            $rules=array_filter($set['include'],fn($r)=>self::matches($r,$page,$site));if(!$rules)continue;
            $score=max(array_map(static fn($r)=>str_starts_with($r,'page:')?100:($r==='home'?80:(str_starts_with($r,'category:')?60:(str_starts_with($r,'kind:')?40:0))),$rules));
            if($score>$best){$best=$score;$selected=$set;}
        }
        return $selected;
    }
    public static function part(array $site,array $page,string $slot): ?array
    {
        if(!empty($page['globalLayout']))return null;
        $locale=Languages::locale($page['locale']);$set=self::selected($site,$page);$part=$set['parts'][$locale][$slot]??null;
        if(($part['mode']??'inherit')==='inherit')$part=self::all($site)['default']['parts'][$locale][$slot]??null;
        return ($part['mode']??'inherit')==='inherit'?null:$part;
    }
    public static function renderPart(array $part,array $site,array $page,string $slot,string $body=''): string
    {
        if($part['mode']==='hidden')return '';
        $document=$part['document'];$prefix='layout-'.$slot.'-';
        $walk=function(array &$nodes)use(&$walk,$prefix){foreach($nodes as &$node){$node['id']=$prefix.$node['id'];if(isset($node['children']))$walk($node['children']);}unset($node);};$walk($document['nodes']);
        $context=['__site'=>$site,'__locale'=>$page['locale'],'__id'=>$page['id']??'','title'=>$page['title'],'description'=>$page['description']??'','content'=>$body,'date'=>SiteOptions::formatDate($site,$page['publishedAt']??$page['updatedAt']??gmdate('c')),'featuredImage'=>$page['featuredImage']??'','featuredAlt'=>$page['featuredAlt']??'','category'=>$page['category']??'']+Fields::context($site,$page['category']??'',$page['fields']??[]);
        return PageBuilder::render($document,$part['sources']??[],$context);
    }
    public static function body(array $site,array $page,string $body): string
    {
        $part=self::part($site,$page,'body');if(!$part)return $body;
        if($page['kind']==='article'&&empty($part['preserveBody']))$body=$page['content'];
        // Dynamic content receives the contents of main, never another nested main landmark.
        $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$dom=$parser->loadHTMLFragment($body);$main=(new \DOMXPath($dom->ownerDocument))->query('.//main',$dom)->item(0);
        if($main){$body='';foreach($main->childNodes as $child)$body.=$parser->saveHTML($child);}
        $styles='';foreach((new \DOMXPath($dom->ownerDocument))->query('.//style',$dom) as $style){
            // Avoid XPath predicates on document-fragment contexts: libxml versions differ here.
            $inside=false;for($parent=$style->parentNode;$parent;$parent=$parent->parentNode)if($parent instanceof \DOMElement&&$parent->localName==='main'){$inside=true;break;}
            if(!$inside)$styles.=$parser->saveHTML($style);
        }
        return $styles.self::renderPart($part,$site,$page,'body',$body);
    }
    public static function load(array $site,string $setId,string $locale,string $slot): array
    {
        $set=self::all($site)[$setId]??throw new \OutOfBoundsException('Layout not found.');
        if(!Languages::enabled($site,$locale)||!in_array($slot,self::SLOTS,true))throw new \InvalidArgumentException('Choose an active website language and layout area.');
        $part=$set['parts'][$locale][$slot]??null;
        if(isset($part['document']))return array_replace($part,['mode'=>'custom']);
        if($slot!=='body')return array_replace(SiteLayout::load($site,$locale,$slot),['version'=>$part['version']??1,'mode'=>'custom']);
        $children=[];
        if($set['include']&&count(array_filter($set['include'],static fn($r)=>in_array($r,['kind:post','kind:event'],true)))===count($set['include']))$children[]=['id'=>'layout-title','type'=>'element','tag'=>'h1','props'=>[],'children'=>[['id'=>'title-value','type'=>'binding','binding'=>'title']]];
        $children[]=['id'=>'content-value','type'=>'binding','binding'=>'content'];
        return ['version'=>$part['version']??1,'mode'=>'custom','sources'=>[],'document'=>['version'=>1,'nodes'=>[['id'=>'layout-body','type'=>'element','tag'=>'main','props'=>['id'=>'main'],'children'=>$children]]]];
    }
    public static function page(array $site,string $setId,string $locale,string $slot): array
    {
        $part=self::load($site,$setId,$locale,$slot);$name=self::all($site)[$setId]['name'];
        return ['id'=>'care-layout-'.$setId.'-'.Languages::code($locale).'-'.$slot,'title'=>$name.' · '.ucfirst($slot),'seoTitle'=>'','description'=>'','path'=>Languages::prefix($site,$locale),'kind'=>'page','locale'=>$locale,'version'=>$part['version'],'updatedAt'=>$part['updatedAt']??gmdate('c'),'globalLayout'=>true,'layoutSet'=>$setId,'layoutSlot'=>$slot,'layoutRole'=>self::all($site)[$setId]['starterRole']??null,'layoutSample'=>self::all($site)[$setId]['samplePage']??null,'layoutPreserveBody'=>!empty($part['preserveBody']),'content'=>'','footer'=>'','builderDocument'=>$part['document'],'builderSources'=>$part['sources']];
    }
    public static function editorSample(array $site,array $page): ?array
    {
        $sample=$site['pages'][$page['layoutSample']??'']??null;if(!$sample)return null;
        $html=isset($sample['template'])?SitePublisher::page($sample,$site,true):(new Renderer())->page($sample,$site,true);
        $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$dom=$parser->loadHTML($html);$main=$dom->getElementsByTagName('main')->item(0);$body='';if($main)foreach($main->childNodes as $child)$body.=$parser->saveHTML($child);
        return ['page'=>$sample,'html'=>$html,'body'=>$body];
    }
    public static function editorPreview(array $sample,string $slot,string $markup): string
    {
        $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$dom=$parser->loadHTML($sample['html']);$xpath=new \DOMXPath($dom);$tag=$slot==='body'?'main':$slot;
        $target=$xpath->query('//'.$tag.($slot==='body'?'':'[not(ancestor::main)]'))->item(0);if(!$target)return $sample['html'];
        $fragment=$parser->loadHTMLFragment($markup);$target->parentNode->replaceChild($dom->importNode($fragment,true),$target);return $parser->saveHTML($dom);
    }
    public static function change(array $site,array $input): array
    {
        $sets=self::all($site);$op=$input['operation']??'';$id=$input['id']??'';
        if($op==='create'||$op==='restore'){
            $id='set-'.bin2hex(random_bytes(6));$set=$op==='restore'?($site['layoutSetLibrary'][$input['libraryId']??'']??throw new \OutOfBoundsException('Saved layout not found.')):self::defaults();
            $set['id']=$id;$set['name']=trim((string)($input['name']??$set['name']));if($set['name']===''||mb_strlen($set['name'])>100)throw new \InvalidArgumentException('Enter a layout name of up to 100 characters.');$set['include']=[];$set['exclude']=[];$sets[$id]=$set;
        }elseif($op==='reorder'){
            $order=$input['order']??[];$expected=array_keys(array_diff_key($sets,['default'=>true]));$sorted=$order;sort($sorted);sort($expected);
            if($sorted!==$expected)throw new \InvalidArgumentException('Provide every layout once, excluding the website default.');
            $sets=['default'=>$sets['default']]+array_replace(array_flip($order),array_intersect_key($sets,array_flip($order)));
        }elseif($op==='library-delete'){unset($site['layoutSetLibrary'][$input['libraryId']??'']);}
        elseif($op==='publish'){}
        else{
            $set=$sets[$id]??throw new \OutOfBoundsException('Layout not found.');
            if($op==='delete'){if($id==='default')throw new \InvalidArgumentException('The website default must stay first.');unset($sets[$id]);}
            elseif($op==='duplicate'){$new='set-'.bin2hex(random_bytes(6));$set['id']=$new;$set['name'].=' · Copy';$set['include']=[];$set['exclude']=[];$sets[$new]=$set;}
            elseif($op==='library-save'){$key='saved-'.bin2hex(random_bytes(6));$site['layoutSetLibrary'][$key]=$set;}
            elseif($op==='settings'){
                $name=trim((string)($input['name']??$set['name']));if($name===''||mb_strlen($name)>100)throw new \InvalidArgumentException('Enter a layout name of up to 100 characters.');$set['name']=$name;
                if($id!=='default'){
                    $choices=self::choices($site);foreach(['include','exclude'] as $key){$rules=$input[$key]??$set[$key];if(!is_array($rules)||count($rules)>500||array_diff($rules,array_keys($choices)))throw new \InvalidArgumentException('Choose existing website destinations.');$set[$key]=array_values(array_unique($rules));}
                    if(isset($input['enabled'])&&!is_bool($input['enabled']))throw new \InvalidArgumentException('Choose an enabled or paused layout.');$set['enabled']=$input['enabled']??$set['enabled'];
                }
                $sets[$id]=$set;
            }elseif($op==='paste-area'){
                $locale=$input['locale']??'';$slot=$input['slot']??'';$base=self::load($site,$id,$locale,$slot);$part=self::load($site,$input['sourceId']??'',$input['sourceLocale']??'',$slot);
                $part['mode']='custom';$part['version']=$base['version']+1;$part['updatedAt']=gmdate('c');$set['parts'][$locale][$slot]=$part;$sets[$id]=$set;
            }elseif($op==='part-mode'){
                $locale=$input['locale']??'';$slot=$input['slot']??'';$mode=$input['mode']??'';
                if(!Languages::enabled($site,$locale)||!in_array($slot,self::SLOTS,true)||(!in_array($mode,['inherit','hidden','custom'],true)||$mode==='custom'&&!isset($set['parts'][$locale][$slot]['document'])))throw new \InvalidArgumentException('Invalid layout area.');
                $set['parts'][$locale][$slot]=array_replace($set['parts'][$locale][$slot]??[],['mode'=>$mode,'version'=>($set['parts'][$locale][$slot]['version']??1)+1]);$sets[$id]=$set;
            }else throw new \InvalidArgumentException('Unsupported layout action.');
        }
        if(count($sets)>100||count($site['layoutSetLibrary']??[])>100)throw new \InvalidArgumentException('The layout library is full.');
        $site['layoutSets']=$sets;return $site;
    }
}
