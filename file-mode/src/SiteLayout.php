<?php
declare(strict_types=1);
namespace CareFile;

/** Shared builder documents, independent of page bodies and theme-specific field templates. */
final class SiteLayout
{
    public static function target(string $id): ?array
    {
        if(preg_match('/^care-layout-(default|set-[a-f0-9]{12})-(de|en|es|fr|ar|zh)-(header|body|footer)$/D',$id,$m))return ['set'=>$m[1],'locale'=>Languages::locale($m[2]),'slot'=>$m[3]];
        return preg_match('/^care-global-(de|en|es|fr|ar|zh)-(header|footer)$/D',$id,$m)?['locale'=>Languages::locale($m[1]),'slot'=>$m[2]]:null;
    }

    public static function load(array $site,string $locale,string $slot): array
    {
        if(!Languages::enabled($site,$locale)||!in_array($slot,['header','footer'],true))throw new \InvalidArgumentException('Choose a supported language and header or footer.');
        if(($site['layoutSets']['default']['parts'][$locale][$slot]['mode']??'')==='custom')return $site['layoutSets']['default']['parts'][$locale][$slot];
        if(isset($site['globalLayouts'][$locale][$slot]))return $site['globalLayouts'][$locale][$slot];
        $sourceSite=$site;unset($sourceSite['globalLayouts'],$sourceSite['layoutSets']);
        $page=null;
        foreach($site['pages'] as $candidate)if(!isset($candidate['trashedAt'])&&str_starts_with($candidate['locale'],substr($locale,0,2))){$page=$candidate;break;}
        $page??=reset($sourceSite['pages']);
        if(!$page)throw new \InvalidArgumentException('Create a homepage before editing the global layout.');
        $html=isset($page['template'])?SitePublisher::page($page,$sourceSite,true):(new Renderer())->page($page,$sourceSite,true);
        if(Store::starterOf($site)==='vita')return ['version'=>1,'enabled'=>true]+LayoutSets::fromHtml($html,$slot);
        $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$dom=$parser->loadHTML($html);
        $element=(new \DOMXPath($dom))->query('//'.$slot.'[not(ancestor::main)]')->item(0);
        return ['version'=>1,'enabled'=>true]+PageBuilder::import($element?$parser->saveHTML($element):'<'.$slot.'></'.$slot.'>');
    }

    public static function page(array $site,string $locale,string $slot): array
    {
        $base=self::load($site,$locale,$slot);
        return ['id'=>'care-global-'.substr($locale,0,2).'-'.$slot,'title'=>'Global '.ucfirst($slot).' · '.substr($locale,0,2),'seoTitle'=>'','description'=>'Shared across all pages in this language.','path'=>Languages::prefix($site,$locale),'kind'=>'page','locale'=>$locale,'version'=>$base['version'],'updatedAt'=>$base['updatedAt']??gmdate('c'),'globalLayout'=>true,'content'=>PageBuilder::render($base['document'],$base['sources']),'footer'=>'','builderDocument'=>$base['document'],'builderSources'=>$base['sources']];
    }

    public static function markup(array $site,string $locale,string $slot,?array $page=null): ?string
    {
        $key=Languages::locale($locale);
        if($page&&($part=LayoutSets::part($site,$page,$slot)))return LayoutSets::renderPart($part,$site,$page,$slot);
        if(!$page){$part=$site['layoutSets']['default']['parts'][$key][$slot]??null;if(($part['mode']??'inherit')!=='inherit')return LayoutSets::renderPart($part,$site,['locale'=>$locale,'title'=>''],$slot);}
        $part=$site['globalLayouts'][$key][$slot]??null;
        if(!$part||!($part['enabled']??true))return null;
        $document=$part['document'];$prefix='global-'.substr($key,0,2).'-'.$slot.'-';
        $namespace=function(array &$nodes)use(&$namespace,$prefix):void{foreach($nodes as &$node){$node['id']=$prefix.$node['id'];if(isset($node['children']))$namespace($node['children']);}unset($node);};$namespace($document['nodes']);
        return PageBuilder::render($document,$part['sources'],['__site'=>$site,'__locale'=>$locale]);
    }

    public static function apply(string $html,array $site,string $locale,?array $page=null): string
    {
        $header=self::markup($site,$locale,'header',$page);$footer=self::markup($site,$locale,'footer',$page);
        if($header===null&&$footer===null&&count(SiteOptions::languages($site))>1&&$page===null)return $html;
        $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$dom=$parser->loadHTML($html);$xpath=new \DOMXPath($dom);
        if($page&&LayoutSets::part($site,$page,'body')){$main=$xpath->query('//main')->item(0);if($main){$replacement=LayoutSets::body($site,$page,$parser->saveHTML($main));$fragment=$parser->loadHTMLFragment($replacement);$main->parentNode->replaceChild($dom->importNode($fragment,true),$main);}}
        foreach(['header'=>$header,'footer'=>$footer] as $slot=>$replacement){
            if($replacement===null)continue;
            $matches=iterator_to_array($xpath->query('//*[@data-care-shared-chrome="'.$slot.'"]|//'.$slot.'[not(ancestor::main) and not(ancestor::*[@data-care-shared-chrome])]'));
            $fragment=$parser->loadHTMLFragment($replacement);$imported=$dom->importNode($fragment,true);
            if($matches){$first=array_shift($matches);$first->parentNode->replaceChild($imported,$first);foreach($matches as $old)if($old->parentNode)$old->parentNode->removeChild($old);}
            else{$body=$dom->getElementsByTagName('body')->item(0);if($slot==='header')$body->insertBefore($imported,$body->firstChild);else $body->appendChild($imported);}
        }
        $alternate=$page?Languages::alternate($site,$page):null;
        foreach(iterator_to_array($xpath->query('//header//a[@hreflang]|//a[contains(concat(" ",normalize-space(@class)," ")," care-language ")]')) as $link){
            if(count(SiteOptions::languages($site))===1||($page!==null&&$alternate===null)){$link->parentNode->removeChild($link);continue;}
            if($alternate){$code=Languages::code($alternate['locale']);$link->setAttribute('href',$alternate['path']);$link->setAttribute('hreflang',$alternate['locale']);$link->setAttribute('lang',$alternate['locale']);$link->textContent=strtoupper($code);}
        }
        return $parser->saveHTML($dom);
    }
}
