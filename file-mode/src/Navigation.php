<?php
declare(strict_types=1);
namespace CareFile;

/** Named, language-specific menus; legacy per-language menus migrate on the first save. */
final class Navigation
{
    public const MAX_ITEMS=100;
    public const MAX_DEPTH=3;
    public const SLOTS=['header','mobile','footer'];
    public static function state(array $site): array
    {
        if(isset($site['navigationMenus']))return ['menus'=>$site['navigationMenus'],'assignments'=>$site['navigationAssignments']??[],'pages'=>$site['navigationPageAssignments']??[]];
        $menus=[];$assignments=[];$byPath=[];foreach($site['pages'] as $entry)$byPath[$entry['path']]=$entry['id'];
        foreach($site['aliases']??[] as $from=>$to)if(isset($byPath[$to]))$byPath[$from]=$byPath[$to];
        foreach(array_values(array_unique([...Languages::active($site),...array_map([Languages::class,'locale'],array_keys(($site['menus']??[])+($site['footerMenus']??[])))])) as $locale){$code=Languages::code($locale);
            foreach(['header'=>'menus','footer'=>'footerMenus'] as $slot=>$key){
                $items=$site[$key][$code]??(isset($site['packageVersion'])?SitePackage::navigationDefaults($site,$slot):($slot==='header'?Renderer::defaultMenu($code,$site):[]));
                if(!$items&&$slot==='footer')$items=self::footerDefaults($site,$locale);
                if(!$items&&$slot==='footer')continue;
                $id='legacy-'.$slot.'-'.$code;
                foreach($items as $i=>&$item){if(($item['type']??'')==='page'&&isset($byPath[$item['url']]))$item['ref']=$byPath[$item['url']];$item+=['id'=>'item-'.substr(hash('sha256',$id.':'.$i),0,16),'depth'=>0,'titleAttribute'=>'','classes'=>''];}unset($item);
                $menus[$id]=['id'=>$id,'name'=>Languages::CHOICES[$locale].' · '.($slot==='header'?'Main menu':'Footer'),'locale'=>$locale,'items'=>$items];$assignments[$locale][$slot]=$id;
            }
        }
        return compact('menus','assignments')+['pages'=>[]];
    }
    private static function footerDefaults(array $site,string $locale): array
    {
        $html=$site['sharedFooters'][Languages::code($locale)]??'';
        if($html==='')foreach($site['pages'] as $page)if(Languages::same($page['locale'],$locale)&&!empty($page['footer'])){$html=$page['footer'];break;}
        if($html==='')return [];
        $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$dom=$parser->loadHTML($html);$items=[];
        foreach((new \DOMXPath($dom))->query('//nav//a[@href]') as $link){$url=$link->getAttribute('href');$title=trim($link->textContent);if($title==='')continue;
            $type='custom';foreach($site['pages'] as $page)if($page['path']===$url){$type='page';break;}
            $items[]=['title'=>$title,'type'=>$type,'url'=>$url,'new_tab'=>$link->getAttribute('target')==='_blank','button'=>false];
        }return $items;
    }
    public static function categoryUrl(array $site,string $locale,string $slug,bool $event=false): string
    {
        return Languages::prefix($site,$locale).($event?'events/':'blog/').'category/'.$slug.'/';
    }
    public static function sources(array $site,string $locale): array
    {
        $sources=['pages'=>[],'posts'=>[],'events'=>[],'categories'=>[],'event-categories'=>[]];
        foreach($site['pages'] as $page){if(isset($page['trashedAt'])||!empty($page['autoDraft'])||!Languages::same($page['locale'],$locale)||!Plugins::visible($site,$page))continue;
            $group=Plugins::isEvent($page)?'events':($page['kind']==='article'?'posts':'pages');
            $sources[$group][]=['type'=>'page','ref'=>$page['id'],'url'=>$page['path'],'title'=>$page['title'],'date'=>$page['updatedAt'],'draft'=>empty($page['wasPublished'])];
        }
        foreach(SiteOptions::defaults($site)['categories'] as $slug=>$name){$event=str_starts_with($slug,'event-');if($event&&!Plugins::enabled($site,'events'))continue;
            $sources[$event?'event-categories':'categories'][]=['type'=>$event?'event-category':'category','ref'=>$slug,'url'=>self::categoryUrl($site,$locale,$slug,$event),'title'=>is_array($name)?($name['name']??$slug):$name,'date'=>'','count'=>count(array_filter($site['pages'],static fn($p)=>Languages::same($p['locale'],$locale)&&!isset($p['trashedAt'])&&($p['category']??'')===$slug)),'draft'=>false];
        }
        return $sources;
    }
    public static function settings(array $state,array $site): array
    {
        $settings=['menus'=>$site['menus']??[],'footerMenus'=>$site['footerMenus']??[],'themeMenuLocales'=>$site['themeMenuLocales']??[],'themeFooterMenuLocales'=>$site['themeFooterMenuLocales']??[],'navigationMenus'=>$state['menus'],'navigationAssignments'=>$state['assignments'],'navigationPageAssignments'=>$state['pages']];
        // Keep the previous read-only API shape and imported template adapters compatible.
        foreach(Languages::active($site) as $locale){$code=Languages::code($locale);
            foreach(['header'=>'menus','footer'=>'footerMenus'] as $slot=>$key){$id=$state['assignments'][$locale][$slot]??'';$settings[$key][$code]=$state['menus'][$id]['items']??[];}
            if(isset($site['packageVersion'])){$settings['themeMenuLocales'][$code]=true;$settings['themeFooterMenuLocales'][$code]=true;}
        }
        return $settings;
    }
    public static function save(array $site,array $input): array
    {
        $state=self::state($site);$operation=Store::field($input,'operation',16,true);
        if($operation==='create'){
            if(count($state['menus'])>=30)throw new \InvalidArgumentException('You can create up to 30 menus.');
            $locale=Store::field($input,'locale',10,true);if(!Languages::enabled($site,$locale))throw new \InvalidArgumentException('Choose an enabled website language.');$locale=Languages::locale($locale);
            $id='menu-'.bin2hex(random_bytes(8));$state['menus'][$id]=['id'=>$id,'name'=>Store::field($input,'name',100,true),'locale'=>$locale,'items'=>[]];
        }elseif($operation==='locations'){
            $posted=$input['locations']??[];if(!is_array($posted))throw new \InvalidArgumentException('Check the menu assignments.');
            foreach(Languages::active($site) as $locale)foreach(self::SLOTS as $slot){$id=Store::field($posted[$locale]??[],$slot,80);self::assertAssignment($state,$locale,$id);$state['assignments'][$locale][$slot]=$id;}
            $pageId=Store::field($input,'page',80);if($pageId!==''){
                $page=$site['pages'][$pageId]??throw new \InvalidArgumentException('Choose an existing page.');if(isset($page['trashedAt'])||!empty($page['autoDraft'])||!Languages::enabled($site,$page['locale']))throw new \InvalidArgumentException('Choose an available page.');
                $overrides=$input['pageLocations']??[];if(!is_array($overrides))throw new \InvalidArgumentException('Check the menu assignments.');
                foreach(self::SLOTS as $slot){$id=Store::field($overrides,$slot,80);self::assertAssignment($state,Languages::locale($page['locale']),$id);$state['pages'][$pageId][$slot]=$id;}
                if(!array_filter($state['pages'][$pageId]))unset($state['pages'][$pageId]);
            }
            return ['state'=>$state,'id'=>''];
        }else{
            $id=Store::field($input,'menu',80,true);$menu=$state['menus'][$id]??throw new \InvalidArgumentException('Choose an existing menu.');
            if(!Languages::enabled($site,$menu['locale']))throw new \InvalidArgumentException('This menu language is inactive.');
            if($operation==='delete'){
                unset($state['menus'][$id]);foreach(['assignments','pages'] as $key)foreach($state[$key] as &$slots)foreach($slots as &$value)if($value===$id)$value='';unset($slots,$value);
                return ['state'=>$state,'id'=>''];
            }
            if($operation!=='save')throw new \InvalidArgumentException('Choose a menu action.');
            $menu['name']=Store::field($input,'name',100,true);$posted=$input['items']??[];if(!is_array($posted)||!array_is_list($posted)||count($posted)>self::MAX_ITEMS)throw new \InvalidArgumentException('A menu can contain up to 100 items.');
            $items=[];$used=[];$previous=-1;$validator=new \App\Service\MenuSettings('unused');$sources=[];foreach(self::sources($site,$menu['locale']) as $group)foreach($group as $source)$sources[$source['type'].':'.$source['ref']]=$source;
            foreach($posted as $raw){if(!is_array($raw))throw new \InvalidArgumentException('Check the menu items.');
                $type=Store::field($raw,'type',20,true);$ref=Store::field($raw,'ref',100);$url=Store::field($raw,'url',2048,true);
                if(!in_array($type,['page','custom','category','event-category'],true))throw new \InvalidArgumentException('Choose a link type.');
                if($type!=='custom'){
                    if($ref!==''&&isset($sources[$type.':'.$ref]))$url=$sources[$type.':'.$ref]['url'];
                    elseif(!array_filter($menu['items'],static fn($old)=>($old['type']??'')===$type&&($old['url']??'')===$url&&($old['ref']??'')===$ref))throw new \InvalidArgumentException('Choose existing content for the menu.');
                }
                if($url!=='#'&&!$validator->safeUrl($url))throw new \InvalidArgumentException('Use a safe local path, HTTPS, email, telephone or section link.');
                $depth=filter_var($raw['depth']??0,FILTER_VALIDATE_INT);if($depth===false||$depth<0||$depth>self::MAX_DEPTH||$depth>$previous+1)throw new \InvalidArgumentException('A submenu needs a parent directly above it.');$previous=$depth;
                $itemId=Store::field($raw,'id',80,true);if(!preg_match('/^[a-zA-Z0-9-]+$/D',$itemId)||isset($used[$itemId]))throw new \InvalidArgumentException('Menu item identifiers must be unique.');$used[$itemId]=true;
                $classes=Store::field($raw,'classes',200);if($classes!==''&&!preg_match('/^[a-zA-Z0-9_ -]+$/D',$classes))throw new \InvalidArgumentException('Use plain CSS class names.');
                $items[]=['id'=>$itemId,'type'=>$type,'ref'=>$ref,'url'=>$url,'title'=>Store::field($raw,'title',100,true),'depth'=>$depth,'new_tab'=>($raw['new_tab']??'')==='1','button'=>($raw['button']??'')==='1','titleAttribute'=>Store::field($raw,'titleAttribute',200),'classes'=>$classes];
            }
            $menu['items']=$items;$state['menus'][$id]=$menu;
            $slots=$input['slots']??[];if(!is_array($slots))throw new \InvalidArgumentException('Check the menu assignments.');
            foreach(self::SLOTS as $slot){if(in_array($slot,$slots,true))$state['assignments'][$menu['locale']][$slot]=$id;elseif(($state['assignments'][$menu['locale']][$slot]??'')===$id)$state['assignments'][$menu['locale']][$slot]='';}
        }
        return ['state'=>$state,'id'=>$id];
    }
    private static function assertAssignment(array $state,string $locale,string $id): void
    {
        if($id!==''&&(!isset($state['menus'][$id])||!Languages::same($state['menus'][$id]['locale'],$locale)))throw new \InvalidArgumentException('Assign a menu in the same language as the page.');
    }
    public static function items(array $site,array $page,string $slot): array
    {
        $code=Languages::code($page['locale']);
        if(!isset($site['navigationMenus']))return $slot==='footer'?($site['footerMenus'][$code]??[]):($site['menus'][$code]??Renderer::defaultMenu($code,$site));
        $locale=Languages::locale($page['locale']);$id=($site['navigationPageAssignments'][$page['id']][$slot]??'')?:($site['navigationAssignments'][$locale][$slot]??'');
        if($id===''&&$slot==='mobile')return self::items($site,$page,'header');
        $menu=$site['navigationMenus'][$id]??null;if(!$menu||!Languages::same($menu['locale'],$locale))return [];
        $result=[];$skip=null;$paths=array_flip(array_column($site['pages'],'path'));
        foreach($menu['items'] as $item){$depth=$item['depth']??0;if($skip!==null&&$depth>$skip)continue;$skip=null;
            if($item['type']==='page'){$target=!empty($item['ref'])?($site['pages'][$item['ref']]??null):null;
                if($target)$item['url']=$target['path'];
                if((!empty($item['ref'])&&!$target)||($target&&(isset($target['trashedAt'])||!empty($target['autoDraft'])||!Plugins::visible($site,$target)))||!isset($paths[$item['url']])){$skip=$depth;continue;}
            }
            if($item['type']==='event-category'&&!Plugins::enabled($site,'events')){$skip=$depth;continue;}
            if(in_array($item['type'],['category','event-category'],true)){
                if(!isset(SiteOptions::defaults($site)['categories'][$item['ref']??''])){$skip=$depth;continue;}
                $item['url']=self::categoryUrl($site,$menu['locale'],$item['ref'],$item['type']==='event-category');
            }
            $result[]=$item;
        }
        return $result;
    }
    public static function markup(array $site,array $page,string $slot): string
    {
        $items=self::items($site,$page,$slot);if(!$items)return ''; $e=Renderer::escape(...);$index=0;
        $render=function(int $depth)use(&$render,&$index,$items,$e,$page,$slot):string{
            $html='<ul class="care-nav-list'.($depth?' care-nav-submenu':'').'">';
            while(isset($items[$index])&&($items[$index]['depth']??0)===$depth){$item=$items[$index++];$child=isset($items[$index])&&($items[$index]['depth']??0)>$depth;$id='care-submenu-'.substr(hash('sha256',$slot.':'.($item['id']??$index).':'.$page['id']),0,12);
                $classes=trim(($item['classes']??'').(!empty($item['button'])?' cp-contact-link':''));
                $html.='<li class="care-nav-item'.($child?' care-nav-parent':'').'"><div class="care-nav-label"><a href="'.$e($item['url']).'"'.($classes!==''?' class="'.$e($classes).'"':'').(!empty($item['new_tab'])?' target="_blank" rel="noopener noreferrer"':'').(!empty($item['titleAttribute'])?' title="'.$e($item['titleAttribute']).'"':'').($item['url']===$page['path']?' aria-current="page"':'').'>'.$e($item['title']).'</a>';
                if($child)$html.='<button type="button" class="care-nav-toggle" aria-label="'.$e($item['title']).'" aria-expanded="false" aria-controls="'.$id.'"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>';
                $html.='</div>';if($child)$html.='<div id="'.$id.'" class="care-nav-children">'.$render($depth+1).'</div>';$html.='</li>';
            }return $html.'</ul>';
        };
        return $render(0);
    }
    public static function api(array $site): array
    {
        $defaults=[];$footers=[];$named=[];$state=self::state($site);
        foreach($state['menus'] as $id=>$menu){if(!Languages::enabled($site,$menu['locale']))continue;$copy=$site;$copy['navigationMenus']=$state['menus'];$copy['navigationAssignments'][$menu['locale']]['header']=$id;$named[$id]=$menu;$named[$id]['items']=self::items($copy,['id'=>'','locale'=>$menu['locale']],'header');}
        foreach(Languages::active($site) as $locale){$page=['id'=>'','locale'=>$locale];$defaults[Languages::code($locale)]=self::items($site,$page,'header');$footers[Languages::code($locale)]=self::items($site,$page,'footer');}
        return ['menus'=>$defaults,'footerMenus'=>$footers,'namedMenus'=>$named,'locations'=>array_intersect_key($state['assignments'],array_flip(Languages::active($site))),'pageLocations'=>array_intersect_key($state['pages'],$site['pages'])];
    }
    /** Apply menu locations after global layouts and imported template chrome are composed. */
    public static function apply(string $html,array $site,array $page): string
    {
        if(!isset($site['navigationMenus'])||!empty($page['globalLayout']))return $html;
        $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$dom=$parser->loadHTML($html);$xp=new \DOMXPath($dom);
        $hasClass=static fn($name)=>'contains(concat(" ",normalize-space(@class)," ")," '.$name.' ")';
        $replace=function(\DOMNode $node,string $markup)use($dom,$parser):void{while($node->firstChild)$node->removeChild($node->firstChild);$fragment=$parser->loadHTMLFragment($markup);if($fragment->hasChildNodes())$node->appendChild($dom->importNode($fragment,true));};
        $desktop=$xp->query('//*['.$hasClass('care-desktop-links').' or '.$hasClass('header-nav').']');
        $mobile=$xp->query('//*['.$hasClass('vita-menu-drawer').' or '.$hasClass('header-mobile-links').']');
        foreach([['header',$desktop],['mobile',$mobile]] as [$slot,$nodes])foreach($nodes as $node){$language='';foreach($xp->query('.//a[@hreflang]',$node) as $link)$language.=$parser->saveHTML($link);$replace($node,self::markup($site,$page,$slot).$language);}
        if(!$desktop->length){$nav=$xp->query('//header//nav[not(ancestor::nav)]')->item(0);$header=$xp->query('//header')->item(0);
            if(!$nav&&$header){$nav=$dom->createElement('nav');$header->appendChild($nav);}
            if($nav){$language='';foreach($xp->query('.//a[@hreflang]',$nav) as $link)$language.=$parser->saveHTML($link);$replace($nav,'<div class="care-assigned-desktop">'.self::markup($site,$page,'header').$language.'</div><details class="care-assigned-mobile"><summary>☰</summary>'.self::markup($site,$page,'mobile').$language.'</details>');}
        }
        $footerHtml=self::markup($site,$page,'footer');$footer=$xp->query('//footer')->item(0);
        if($footer){$nav=$xp->query('.//*['.$hasClass('care-footer-navigation').' or '.$hasClass('footer-links').' or @data-footer-column="explore" or self::nav]',$footer)->item(0);
            if(!$nav&&$footerHtml!==''){$nav=$dom->createElement('nav');$nav->setAttribute('class','care-footer-navigation');$footer->appendChild($nav);}if($nav){$headings='';foreach($xp->query('./h1|./h2|./h3|./h4|./h5|./h6|./*['.$hasClass('footer-nav-title').']',$nav) as $heading)$headings.=$parser->saveHTML($heading);$replace($nav,$headings.$footerHtml);}
        }
        $head=$dom->getElementsByTagName('head')->item(0);if($head){$fragment=$parser->loadHTMLFragment('<link rel="stylesheet" href="'.Assets::url('/assets/care-navigation.css').'"><script src="'.Assets::url('/assets/care-navigation.js').'" defer></script>');$head->appendChild($dom->importNode($fragment,true));}
        return $parser->saveHTML($dom);
    }
}
