<?php
declare(strict_types=1);
namespace CareFile;

/** Content contract for independently built frontends; no theme-specific HTML editing. */
final class SitePackage
{
    public static function template(string $id): array
    {
        $file = careFileStore()->root.'/site-package.json';
        static $packages=[],$templates=[];
        $package = $packages[$file]??=is_file($file)?json_decode((string)file_get_contents($file),true,128,JSON_THROW_ON_ERROR):[];
        return $templates[$file][$id]??=SharedChrome::compose($package,$id);
    }

    /** Group existing editable fields without introducing a theme-specific content format. */
    public static function sliders(array $nodes): array
    {
        $sliders=[];
        $labels=function(array $nodes)use(&$labels):array{$result=[];foreach($nodes as $node){
            $classes=explode(' ',$node['attrs']['class']??'');
            $label=($node['type']??'')==='image'?'Image':(in_array('hero-slide-number',$classes,true)?'Slide number':(in_array('hero-slide-category',$classes,true)?'Category':(in_array('hero-slide-button',$classes,true)?'Button text':(($node['tag']??'')==='h2'?'Title':null))));
            if($label&&isset($node['field']))$result[$node['field']]=$label;
            if(isset($node['altField']))$result[$node['altField']]='Alternative text';
            if(isset($node['linkField']))$result[$node['linkField']]='Link';
            $result=array_replace($result,$labels($node['children']??[]));
        }return $result;};
        $collect=function(array $nodes)use(&$collect):array{$ids=[];foreach($nodes as $node){foreach(['field','altField','linkField'] as $key)if(isset($node[$key]))$ids[]=$node[$key];$ids=array_merge($ids,$collect($node['children']??[]));}return array_values(array_unique($ids));};
        $walk=function(array $nodes)use(&$walk,&$sliders,$collect,$labels):void{foreach($nodes as $node){
            $classes=explode(' ',$node['attrs']['class']??'');
            if(in_array('hero-slider',$classes,true)){
                $slides=[];$scan=function(array $children)use(&$scan,&$slides,$collect,$labels):void{foreach($children as $child){if(in_array('hero-slide',explode(' ',$child['attrs']['class']??''),true))$slides[]=['fields'=>$collect([$child]),'labels'=>$labels([$child])];else $scan($child['children']??[]);}};
                $scan($node['children']??[]);if($slides)$sliders[]=$slides;
            }else $walk($node['children']??[]);
        }};$walk($nodes);return $sliders;
    }

    public static function values(array $page,?array $site=null): array
    {
        $template=self::template($page['template']);
        $values=array_replace(array_map(static fn($field)=>$field['value'],$template['fields']),array_intersect_key($page['themeFields']??[],$template['fields']));
        $site??=careFileStore()->workspace();
        foreach($template['fields'] as $id=>$field)if(isset($field['sharedKey'])){
            $key=substr($page['locale'],0,2).':'.$field['sharedKey'];
            if(isset($site['themeSharedFields'][$key]))$values[$id]=$site['themeSharedFields'][$key];
            elseif(isset($site['themeSharedFields'][$field['sharedKey']]))$values[$id]=$site['themeSharedFields'][$field['sharedKey']];
            if(isset($page['themeSharedDraft'][$key]))$values[$id]=$page['themeSharedDraft'][$key];
            elseif(isset($page['themeSharedDraft'][$field['sharedKey']]))$values[$id]=$page['themeSharedDraft'][$field['sharedKey']];
        }
        if(!empty($site['mediaReplacements']))foreach($values as &$value)$value=strtr($value,$site['mediaReplacements']);
        unset($value);return $values;
    }

    /** Rearrange existing footer nodes, preserving their editable field IDs and shared values. */
    private static function footerColumns(array $nodes): array
    {
        $has=static fn(array $node,string $class):bool=>in_array($class,explode(' ',$node['attrs']['class']??''),true);
        $find=function(array $nodes,string $class)use(&$find,$has):?array{foreach($nodes as $node){if($has($node,$class))return $node;if($found=$find($node['children']??[],$class))return $found;}return null;};
        $frame=static fn(string $class,array $children):array=>['type'=>'frame','tag'=>'div','attrs'=>['class'=>$class],'children'=>$children];
        foreach($nodes as &$node){
            if(($node['tag']??'')!=='footer') {if(isset($node['children']))$node['children']=self::footerColumns($node['children']);continue;}
            $nav=$find([$node],'footer-nav');$brand=$find([$node],'footer-brand-column');$bottom=$find([$node],'footer-bottom');
            if(!$nav||!$brand||!$bottom)continue;
            $explore=null;$extra=null;
            foreach($nav['children'] as $column){if(($column['attrs']['data-footer-column']??'')==='explore')$explore=$column;if(($column['attrs']['data-footer-column']??'')==='extra')$extra=$column;}
            if(!$explore||!$extra)continue;
            $follow=[];$credits=[];$credit=false;
            foreach($extra['children'] as $item){if($has($item,'footer-credit-heading'))$credit=true;if($credit)$credits[]=$item;else $follow[]=$item;}
            $info=array_values(array_filter($brand['children'],static fn($item)=>!$has($item,'footer-brand')));
            if($copyright=$find([$bottom],'footer-copyright'))$info[]=$copyright;
            $legal=$find([$bottom],'footer-legal');
            if(!$legal)continue;
            $legal['attrs']['class']='footer-legal-row';
            $logo=$find([$brand],'footer-brand');$panel=$find([$node],'footer-panel');if(!$logo||!$panel)continue;
            $info=[$logo,...$info];
            foreach(['care-footer-photo-label'=>'footer-photo-label','care-footer-photo-credit'=>'footer-first-photographer','care-footer-photo-credit-2'=>'footer-second-photographer','care-footer-build-credit'=>'footer-build-credit'] as $field=>$class)$credits[]=['type'=>'text','tag'=>'span','attrs'=>['class'=>'h3-credit footer-extra-credit '.$class],'field'=>$field];
            $panel['children']=[
                ['type'=>'frame','tag'=>'nav','attrs'=>$nav['attrs'],'children'=>[
                    $frame('footer-nav-column footer-info-column',$info),$explore,
                    $frame('footer-nav-column footer-follow-column',$follow),
                    $frame('footer-nav-column footer-credits-column',$credits)
                ]],
                $frame('footer-divider',[]),$legal
            ];
            $node['attrs']['class'].=' footer-column-layout';
            $replace=function(array $items)use(&$replace,$panel,$has):array{foreach($items as &$item){if($has($item,'footer-panel'))$item=$panel;elseif(isset($item['children']))$item['children']=$replace($item['children']);}unset($item);return $items;};
            $node['children']=$replace($node['children']);
              $node['children'][]=['type'=>'frame','tag'=>'a','attrs'=>['class'=>'care-scroll-top','href'=>'#top','aria-label'=>'Zurück nach oben','title'=>'Zurück nach oben'],'children'=>[
                  ['type'=>'art','html'=>'<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5m-6 6 6-6 6 6"/></svg>']
              ]];
        }unset($node);return $nodes;
    }

    public static function resolvedTemplate(array $page,array $site): array
    {
        $template=self::template($page['template']);
        if(isset($site['consent']))$template['consent']=$site['consent'];
        if (($site['plugins']['cookie-consent']['enabled'] ?? true) === false) unset($template['consent']);
        $sections=Sections::decorate($template['nodes'],$page['template'],self::values($page,$site),$page['themeHiddenSections']??[]);
        $template['nodes']=$sections['nodes'];$template['sections']=$sections['catalog'];
        $literal=static fn(string $text):array=>['type'=>'literal','text'=>$text];
        $element=static fn(string $tag,array $attrs,array $children=[]):array=>['type'=>'frame','tag'=>$tag,'attrs'=>$attrs,'children'=>$children];
        $articles=array_values(array_filter($site['pages'],static fn($p)=>$p['kind']==='article'&&!isset($p['trashedAt'])&&($p['wasPublished']??false)));
        usort($articles,static fn($a,$b)=>strcmp($b['publishedAt']??$b['updatedAt'],$a['publishedAt']??$a['updatedAt']));
        $language=substr($page['locale'],0,2);
        $newsletterUrl=$template['newsletterUrl']??null;
        $menuNodes=static function(array $items,bool $mobile=false)use($element,$literal,$newsletterUrl):array{
            $nodes=[];foreach($items as $item){
                if($mobile&&str_contains(strtolower($item['title']),'newsletter'))continue;
                if($newsletterUrl&&str_contains(strtolower($item['title']),'newsletter')){$item['url']=$newsletterUrl;$item['new_tab']=true;}
                $attrs=['href'=>$item['url']];if($item['button']&&!$mobile)$attrs['class']='header-nav-cta';
                if($item['new_tab']){$attrs['target']='_blank';$attrs['rel']='noopener noreferrer';}
                $children=$mobile?[$element('span',[],[$literal($item['title'])])]:[$literal($item['title'])];
                $nodes[]=$element('a',$attrs,$children);
            }return $nodes;
        };
        $expand=function(array $nodes)use(&$expand,$site,$articles,$element,$literal,$language,$menuNodes):array{
            foreach($nodes as &$node){
                $classes=explode(' ',$node['attrs']['class']??'');
                if(!empty($site['themeMenuLocales'][$language])&&(in_array('header-nav',$classes,true)||in_array('header-mobile-links',$classes,true))){
                    $node['children']=$menuNodes($site['menus'][$language]??[],in_array('header-mobile-links',$classes,true));continue;
                }
                if(!empty($site['themeFooterMenuLocales'][$language])&&($node['attrs']['data-footer-column']??'')==='explore'){
                    $headings=array_values(array_filter($node['children']??[],static fn($n)=>str_contains($n['attrs']['class']??'','footer-nav-title')));
                    $node['children']=[...$headings,...$menuNodes($site['footerMenus'][$language]??[])];continue;
                }
                if($node['type']==='collection'){
                    $kind=$node['collection'];$list=$kind==='directory'?array_values(array_filter($site['pages'],static fn($p)=>!isset($p['trashedAt'])&&($p['wasPublished']??false))):$articles;
                    if(isset($node['topic'])){
                        $topic=$node['topic'];$list=array_values(array_filter($list,static function($entry)use($topic){
                            $topics=isset($entry['template'])?(self::template($entry['template'])['seo']['topics']??[]):[];
                            return ($entry['category']??'')===$topic||in_array($topic,$topics,true);
                        }));
                    }
                    if(isset($node['limit']))$list=array_slice($list,0,$node['limit']);
                    $node['type']='frame';$node['children']=[];
                    foreach($list as $entry){
                        $isJournal=$kind==='journal';$image='';
                        if(isset($entry['template'])){$t=self::template($entry['template']);$image=self::values($entry,$site)[$t['featuredField']??'']??'';}
                        $date=new \DateTimeImmutable($entry['publishedAt']??$entry['updatedAt']);
                        if($kind==='directory')$children=[$element('span',[],[$literal($entry['kind']==='article'?'JOURNAL':'SEITE')]),$element('h2',[],[$literal($entry['title'])]),$element('span',[],[$literal('↗')])];
                        elseif($isJournal)$children=[$element('time',['class'=>'home12-journal-date','datetime'=>$date->format('Y-m-d')],[$element('span',[],[$literal(strtoupper($date->format('M')))]),$element('strong',[],[$literal($date->format('d'))])]),$element('figure',['class'=>'h3-figure'],[$element('img',['src'=>$image,'alt'=>'','loading'=>'lazy'])]),$element('span',['class'=>'h3-journal-top'],[$element('span',['class'=>'h3-journal-title'],[$literal($entry['title'])])]),$element('span',['class'=>'h3-journal-btn'],[$literal('ARTIKEL LESEN')])];
                        else $children=[$element('img',['src'=>$image,'alt'=>'','loading'=>'lazy']),$element('time',['datetime'=>$date->format('Y-m-d')],[$literal($date->format('d.m.Y'))]),$element('h2',[],[$literal($entry['title'])])];
                        $node['children'][]=$element('a',['class'=>$kind==='directory'?'import-directory-link':($isJournal?'h3-journal-card':'import-card'),'href'=>$entry['path']],$children);
                    }
                }elseif(isset($node['children']))$node['children']=$expand($node['children']);
            }unset($node);return $nodes;
        };
        $template['nodes']=EmbedPolicy::prepare($expand($template['nodes']));
        // Legacy client layout refinements are opt-in, never selected by a generic template ID.
        if(!empty($template['legacyLayoutCompatibility'])){
            $template['nodes']=self::footerColumns(self::cleanSectionHeaders($template['nodes'],self::values($page,$site)));
            $template['nodes']=self::progressLayout($template['nodes']);
        }
        if($page['kind']==='article' && str_contains($template['bodyClass']??'','journal-single')){
            $template['nodes']=self::articleChrome($template['nodes'],$page,$articles,$site);
        }
        if(Consent::manualBlocking($template)){
            $template['nodes']=Consent::nodes($template['nodes'],$page['locale']);
            $template['styles'][]='/theme/css/consent.css';
        }
        $template['embedFrameSources']=EmbedPolicy::fromNodes($template['nodes']);
        return $template;
    }

    public static function consentSettings(array $site): array
    {
        if (isset($site['consent'])) return $site['consent'];
        foreach (array_unique(array_column($site['pages']??[],'template')) as $template) {
            $settings = self::template($template);
            if (Consent::enabled($settings)) return $settings['consent'];
        }
        return [];
    }

    /** Remove ornamental section circles and numbered overlines, preserving real headings and step counts. */
    private static function cleanSectionHeaders(array $nodes,array $fields): array
    {
        $out=[];
        foreach($nodes as $node){
            $classes=explode(' ',$node['attrs']['class']??'');
            if(in_array('section-orbit',$classes,true))continue;
            $text=html_entity_decode(strip_tags($fields[$node['field']??'']??''),ENT_QUOTES|ENT_HTML5,'UTF-8');
            if(preg_match('/(?:^|\s)(?:ym-kicker|section-kicker|eyebrow)(?:\s|$)/',$node['attrs']['class']??'')&&preg_match('/^\s*\d{1,2}\s*[—–-]\s*\p{L}/u',$text))continue;
            if(isset($node['children']))$node['children']=self::cleanSectionHeaders($node['children'],$fields);
            $out[]=$node;
        }return $out;
    }

    /** Publish the finished card structure; CSS handles device changes without moving editable nodes. */
    private static function progressLayout(array $nodes): array
    {
        $has=static fn(array $n,string $c):bool=>in_array($c,explode(' ',$n['attrs']['class']??''),true);
        $nodes=array_values(array_filter($nodes,static fn($n)=>!$has($n,'wh-photo-credit')));
        $take=function(array &$list,string $class)use(&$take,$has):?array{
            foreach($list as $i=>&$n){
                if($has($n,$class)){$found=$n;array_splice($list,$i,1);return $found;}
                if(isset($n['children'])){$found=$take($n['children'],$class);if($found!==null)return $found;}
            }unset($n);return null;
        };
        foreach($nodes as &$node){
            if(isset($node['attrs']['data-wh-design'])||isset($node['attrs']['data-wh-targets']))$node['attrs']['data-care-layout']=substr(hash('sha256',json_encode([$node['attrs']['data-wh-design']??'', $node['attrs']['data-wh-targets']??''])),0,16);
            if(($node['tag']??'')==='a'&&$has($node,'ym-button')){
                foreach($node['children']??[] as $i=>$child)if(($child['tag']??'')==='p')$node['children'][$i]['tag']='span';
            }
            if($has($node,'h4-rows'))$node['attrs']['data-progress-layout']='static';
            if($has($node,'h4-row')){
                $children=$node['children']??[];
                $top=$take($children,'h4-top');$intro=$take($children,'h4-row-intro');
                $body=$take($children,'h4-bottom');$tag=$take($children,'h12-row-tag');
                // Tags can originally live in the body we just extracted.
                if(!$tag&&$body)$tag=$take($body['children'],'h12-row-tag');
                if(!$intro&&$body)$intro=$take($body['children'],'h4-row-intro');
                $media=$take($children,'h4-right');
                if($top&&$intro&&$body&&$tag&&$media){
                    $photos=array_values(array_filter($media['children']??[],static fn($n)=>$has($n,'h4-media')&&!$has($n,'h4-media--small')));
                    $heading=['type'=>'frame','tag'=>'div','attrs'=>['class'=>'home-progress-card-heading'],'children'=>[$intro,$tag]];
                    $copy=['type'=>'frame','tag'=>'div','attrs'=>['class'=>'h12-row-editorial-copy ym-stage-copy'],'children'=>[$heading,$body]];
                    $media['attrs']['class']=trim(($media['attrs']['class']??'').' h12-photo-story');
                    $media['children']=[$copy,...$photos];
                    $node['attrs']['data-progress-card']='static';
                    $node['children']=[$top,$media,...$children];
                }
            }
            if(isset($node['children']))$node['children']=self::progressLayout($node['children']);
        }unset($node);return $nodes;
    }

    /** Resolve publication metadata and neighbouring posts from the published content index. */
    private static function articleChrome(array $nodes,array $page,array $articles,array $site): array
    {
        $element=static fn(string $tag,array $attrs,array $children=[]):array=>['type'=>'frame','tag'=>$tag,'attrs'=>$attrs,'children'=>$children];
        $literal=static fn(string $text):array=>['type'=>'literal','text'=>$text];
        $language=substr($page['locale'],0,2);
        $date=null;
        try{if(!empty($page['publishedAt']))$date=new \DateTimeImmutable($page['publishedAt']);}catch(\Exception){}
        $list=array_values(array_filter($articles,static fn($p)=>substr($p['locale'],0,2)===$language));
        usort($list,static fn($a,$b)=>strcmp($b['publishedAt']??$b['updatedAt'],$a['publishedAt']??$a['updatedAt'])?:strcmp($a['path'],$b['path']));
        $ids=array_column($list,'id');$position=array_search($page['id'],$ids,true);
        $links=[];
        foreach(['prev'=>is_int($position)?($list[$position+1]??null):null,'next'=>is_int($position)?($list[$position-1]??null):null] as $direction=>$entry){
            if(!$entry)continue;
            $previous=$direction==='prev';
            $label=$language==='de'?($previous?'Vorheriger Artikel':'Nächster Artikel'):($previous?'Previous article':'Next article');
            $title=$entry['title'];
            if(isset($entry['template'])){$entryTemplate=self::template($entry['template']);$title=self::values($entry,$site)[$entryTemplate['titleField']??'']??$title;}
            $title=html_entity_decode(strip_tags($title),ENT_QUOTES|ENT_HTML5,'UTF-8');
            $arrow=['type'=>'art','html'=>'<svg class="journal-pagination-arrow" viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="'.($previous?'M27 16H5m0 0 9 9M5 16l9-9':'M5 16h22m0 0-9-9m9 9-9 9').'" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>'];
            $copy=$element('span',['class'=>'journal-pagination-copy'],[$element('span',['class'=>'journal-pagination-label'],[$literal($label)]),$element('span',['class'=>'journal-pagination-title'],[$literal($title)])]);
            $links[]=$element('a',['class'=>'journal-pagination-link journal-pagination-'.$direction,'href'=>$entry['path'],'rel'=>$direction],$previous?[$arrow,$copy]:[$copy,$arrow]);
        }
        $navigation=$links?$element('nav',['class'=>'journal-pagination','aria-label'=>$language==='de'?'Weitere Artikel':'More articles'],[$element('div',['class'=>'ym-shell journal-pagination-inner'],$links)]):null;
        $identity=isset($page['template'])?(self::template($page['template'])['seo']??[]):[];
        $byline=!empty($identity['personName'])?$element('a',['class'=>'journal-author','href'=>$identity['personPath']??'/'],[$literal(($language==='de'?'Von ':'By ').$identity['personName'])]):null;
        $walk=function(array $items)use(&$walk,$date,$element,$literal,$language,$navigation,$byline):array{
            $result=[];
            foreach($items as $node){
                $classes=explode(' ',$node['attrs']['class']??'');
                if($date&&in_array('ym-kicker',$classes,true)){
                    $meta=[$node,$element('time',['class'=>'journal-published-date','datetime'=>$date->format('Y-m-d')],[$literal($date->format($language==='de'?'d.m.Y':'M j, Y'))])];if($byline)$meta[]=$byline;
                    $result[]=$element('div',['class'=>'journal-hero-meta'],$meta);continue;
                }
                if(($node['tag']??'')==='footer'){if($navigation)$result[]=$navigation;$result[]=$node;continue;}
                if(isset($node['children']))$node['children']=$walk($node['children']);
                $result[]=$node;
            }return $result;
        };
        return $walk($nodes);
    }

    public static function navigationDefaults(array $site,string $location='header'): array
    {
        $home=null;foreach($site['pages'] as $entry)if($entry['path']==='/'&&isset($entry['template'])){$home=$entry;break;}
        if(!$home)return [];
        $template=self::template($home['template']);$values=self::values($home,$site);$found=[];
        $text=function($node)use(&$text,$values):string{return isset($node['field'])?strip_tags($values[$node['field']]??''):($node['text']??implode('',array_map($text,$node['children']??[])));};
        $walk=function($nodes)use(&$walk,&$found,$location,$values,$text){foreach($nodes as $node){
            $matches=$location==='footer'?($node['attrs']['data-footer-column']??'')==='explore':in_array('header-nav',explode(' ',$node['attrs']['class']??''),true);
            if($matches){foreach($node['children']??[] as $child){if(($child['tag']??'')!=='a')continue;$url=isset($child['linkField'])?($values[$child['linkField']]??''):($child['attrs']['href']??'');
                $found[]=['title'=>trim($text($child)),'url'=>$url,'type'=>Store::isPagePath($url)?'page':'custom','new_tab'=>($child['attrs']['target']??'')==='_blank','button'=>str_contains($child['attrs']['class']??'','header-nav-cta')];
            }return;}$walk($node['children']??[]);
        }};$walk($template['nodes']);return $found;
    }

    public static function validateImageSettings(array $page,mixed $settings): array
    {
        if (!is_array($settings)) throw new \InvalidArgumentException('Invalid image settings.');
        $schema=self::template($page['template'])['fields'];
        $images=array_intersect_key($schema,array_filter($schema,static fn(array $field):bool=>($field['type']??'')==='image'));
        if (array_diff_key($settings,$images)) throw new \InvalidArgumentException('Unknown image setting.');
        $widths=['auto','320','480','640','960','1280','1920'];
        $ratios=['auto','1:1','4:3','3:4','3:2','2:3','16:9','9:16'];
        $filters=['none','grayscale','sepia','contrast'];
        $alignments=['theme','left','center','right'];
        $validated=[];
        foreach ($settings as $id=>$item) {
            if (!is_array($item) || array_diff(array_keys($item),['width','ratio','filter','align','focusX','focusY'])) {
                throw new \InvalidArgumentException('Invalid image settings.');
            }
            $width=$item['width']??'auto';
            $ratio=$item['ratio']??'auto';
            $filter=$item['filter']??'none';
            $align=$item['align']??'theme';
            $focusX=$item['focusX']??50;
            $focusY=$item['focusY']??50;
            if (!is_string($width)||!in_array($width,$widths,true)
                || !is_string($ratio)||!in_array($ratio,$ratios,true)
                || !is_string($filter)||!in_array($filter,$filters,true)
                || !is_string($align)||!in_array($align,$alignments,true)
                || (!is_int($focusX)&&!is_float($focusX))||!is_finite((float)$focusX)||(float)$focusX<0||(float)$focusX>100
                || (!is_int($focusY)&&!is_float($focusY))||!is_finite((float)$focusY)||(float)$focusY<0||(float)$focusY>100) {
                throw new \InvalidArgumentException('Choose valid image dimensions, crop, style, alignment and focus.');
            }
            $validated[$id]=['width'=>$width,'ratio'=>$ratio,'filter'=>$filter,'align'=>$align,
                'focusX'=>round((float)$focusX,2),'focusY'=>round((float)$focusY,2)];
        }
        return $validated;
    }

    public static function validate(array $page,array $values): array
    {
        $schema=self::template($page['template'])['fields'];$out=[];
        $existing=self::values($page);
        if (array_diff_key($values,$schema)) throw new \InvalidArgumentException('Unknown content field.');
        foreach ($schema as $id=>$field) {
            $value=Store::field($values,$id,20000);
            if ($field['type']==='count' && (!preg_match('/^[0-9]{1,2}$/D',$value)||(int)$value<($field['min']??1)||(int)$value>($field['max']??30))) throw new \InvalidArgumentException('Choose a valid number of items.');
            if ($field['type']==='richtext') $value=($values[$id]??'')===($existing[$id]??'')?$values[$id]:(new \App\Security\EditorContentSanitizer())->sanitize($values[$id]??'');
            elseif (in_array($field['type'],['image','link'],true)) {
                if ($value!=='' && !preg_match('~^(?:/(?!/)|https://|mailto:|tel:|\#)~i',$value)) throw new \InvalidArgumentException('Use a local path or a secure link.');
                if (preg_match('/[\x00-\x20<>"\x7f]/',$value)) throw new \InvalidArgumentException('Invalid media path or link.');
            }
            $out[$id]=$value;
        }
        return $out;
    }

    public static function frontend(): string
    {
        $origin=getenv('CARE_FRONTEND_ORIGIN');
        if (!is_string($origin)||!preg_match('~^(?:http://127\.0\.0\.1:[0-9]{4,5}|https://[a-z0-9.-]+(?::[0-9]+)?)$~iD',$origin)) throw new \RuntimeException('Configure the website origin before starting the CMS.');
        return $origin;
    }

    public static function draftUrl(Store $store,array $page): string
    {
        $expires=(string)(time()+3600);
        $key=self::previewKey($store);
        if($key===null)throw new \RuntimeException('Draft previews are unavailable: the private preview key is missing or invalid.');
        $signature=hash_hmac('sha256',$page['id'].':'.$expires,$key);
        $path=getenv('CARE_STATIC_PUBLISH')==='1'?'/preview/'.$page['id'].'/':$page['path'];
        return self::frontend().$path.'?'.http_build_query(['draft'=>$page['id'],'expires'=>$expires,'signature'=>$signature]);
    }

    public static function authorizedDraft(Store $store,array $query): bool
    {
        foreach(['draft','expires','signature'] as $key) if(!isset($query[$key])||!is_string($query[$key])) return false;
        if(!preg_match('/^[a-zA-Z0-9-]+$/D',$query['draft'])||!preg_match('/^[0-9]{10}$/D',$query['expires'])||!preg_match('/^[a-f0-9]{64}$/D',$query['signature'])||(int)$query['expires']<time())return false;
        $key=self::previewKey($store);if($key===null)return false;
        return hash_equals(hash_hmac('sha256',$query['draft'].':'.$query['expires'],$key),$query['signature']);
    }

    private static function previewKey(Store $store): ?string
    {
        $file=$store->root.'/preview-key';
        if(!is_file($file)||is_link($file))return null;
        $bytes=@file_get_contents($file,false,null,0,1025);
        if($bytes===false||strlen($bytes)>1024)return null;
        $key=trim($bytes);
        return preg_match('/^[a-f0-9]{64}$/iD',$key)?$key:null;
    }

    public static function publicEntry(array $page,?array $site=null,bool $preview=false): array
    {
        $fields=self::values($page,$site);$template=self::resolvedTemplate($page,$site??careFileStore()->published());
        $template['typographyCss']=SitePublisher::typographyCss($template['design']).PageBuilder::designCss($site??careFileStore()->published());
        $template['layoutCss']=SitePublisher::elementLayoutCss($template['nodes']);
        if(!$preview&&!empty($page['themeHiddenSections'])){
            $used=[];$prune=function(array $nodes)use(&$prune,&$used):array{
                $out=[];foreach($nodes as $node){if($node['sectionHidden']??false)continue;
                    foreach(['field','altField','linkField'] as $key)if(isset($node[$key]))$used[$node[$key]]=true;
                    if(isset($node['children']))$node['children']=$prune($node['children']);$out[]=$node;
                }return $out;
            };
            $template['nodes']=$prune($template['nodes']);$template['fields']=array_intersect_key($template['fields'],$used);$fields=array_intersect_key($fields,$used);
            unset($template['sections'],$template['repeaters']);
        }
        if(isset($page['builderDocument'])){
            $template['scripts']=array_values(array_unique([...$template['scripts'],'/assets/builder-motion.js']));
            $snapshot=$site??careFileStore()->published();$body=PageBuilder::render($page['builderDocument'],$page['builderSources'],['__site'=>$snapshot,'__locale'=>$page['locale']]);
            if($page['kind']==='article')$body=PageBuilder::article($page,$snapshot,$body)??(preg_match('~<main\b~i',$body)?$body:'<main id="main">'.$body.'</main>');
            $replace=function($nodes)use(&$replace,$body){foreach($nodes as &$node){if(($node['tag']??'')==='main')$node=['type'=>'art','html'=>$body];elseif(isset($node['children']))$node['children']=$replace($node['children']);}unset($node);return $nodes;};$template['nodes']=$replace($template['nodes']);
            $used=[];$scan=function($nodes)use(&$scan,&$used){foreach($nodes as $node){foreach(['field','altField','linkField'] as $key)if(isset($node[$key]))$used[$node[$key]]=true;$scan($node['children']??[]);}};$scan($template['nodes']);
            $fields=array_intersect_key($fields,$used);$template['fields']=array_intersect_key($template['fields'],$used);unset($template['sections'],$template['repeaters']);
        }
        return array_intersect_key($page,array_flip(['id','path','title','seoTitle','description','locale','kind','template','version']))+[
            'fields'=>$fields,
            'templateData'=>$template,
            'imageSettings'=>self::validateImageSettings($page,$page['themeImageSettings']??[]),
            'hiddenSections'=>$page['themeHiddenSections']??[],
            'seo'=>Seo::data($page,$site??careFileStore()->published(),$template,$preview),
        ];
    }
}
