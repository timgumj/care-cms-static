<?php
declare(strict_types=1);
namespace CareFile;

/** Shared builder documents, independent of page bodies and theme-specific field templates. */
final class SiteLayout
{
    public static function target(string $id): ?array
    {
        return preg_match('/^care-global-(de|en)-(header|footer)$/D',$id,$m)?['locale'=>$m[1].'-AT','slot'=>$m[2]]:null;
    }

    public static function load(array $site,string $locale,string $slot): array
    {
        if(!in_array($locale,['de-AT','en-AT'],true)||!in_array($slot,['header','footer'],true))throw new \InvalidArgumentException('Choose a supported language and header or footer.');
        if(isset($site['globalLayouts'][$locale][$slot]))return $site['globalLayouts'][$locale][$slot];
        $sourceSite=$site;unset($sourceSite['globalLayouts']);
        $page=null;
        foreach($site['pages'] as $candidate)if(!isset($candidate['trashedAt'])&&str_starts_with($candidate['locale'],substr($locale,0,2))){$page=$candidate;break;}
        $page??=reset($sourceSite['pages']);
        if(!$page)throw new \InvalidArgumentException('Create a homepage before editing the global layout.');
        $html=isset($page['template'])?SitePublisher::page($page,$sourceSite,true):(new Renderer())->page($page,$sourceSite,true);
        $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$dom=$parser->loadHTML($html);
        $element=(new \DOMXPath($dom))->query('//'.$slot.'[not(ancestor::main)]')->item(0);
        return ['version'=>1,'enabled'=>true]+PageBuilder::import($element?$parser->saveHTML($element):'<'.$slot.'></'.$slot.'>');
    }

    public static function page(array $site,string $locale,string $slot): array
    {
        $base=self::load($site,$locale,$slot);
        return ['id'=>'care-global-'.substr($locale,0,2).'-'.$slot,'title'=>'Global '.ucfirst($slot).' · '.substr($locale,0,2),'seoTitle'=>'','description'=>'Shared across all pages in this language.','path'=>'/','kind'=>'page','locale'=>$locale,'version'=>$base['version'],'updatedAt'=>$base['updatedAt']??gmdate('c'),'globalLayout'=>true,'content'=>PageBuilder::render($base['document'],$base['sources']),'footer'=>'','builderDocument'=>$base['document'],'builderSources'=>$base['sources']];
    }

    public static function markup(array $site,string $locale,string $slot): ?string
    {
        $key=str_starts_with($locale,'en')?'en-AT':'de-AT';
        $part=$site['globalLayouts'][$key][$slot]??null;
        if(!$part||!($part['enabled']??true))return null;
        $document=$part['document'];$prefix='global-'.substr($key,0,2).'-'.$slot.'-';
        $namespace=function(array &$nodes)use(&$namespace,$prefix):void{foreach($nodes as &$node){$node['id']=$prefix.$node['id'];if(isset($node['children']))$namespace($node['children']);}unset($node);};$namespace($document['nodes']);
        return PageBuilder::render($document,$part['sources'],['__site'=>$site,'__locale'=>$locale]);
    }

    public static function apply(string $html,array $site,string $locale): string
    {
        $header=self::markup($site,$locale,'header');$footer=self::markup($site,$locale,'footer');
        if($header===null&&$footer===null&&count(SiteOptions::languages($site))>1)return $html;
        $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$dom=$parser->loadHTML($html);$xpath=new \DOMXPath($dom);
        foreach(['header'=>$header,'footer'=>$footer] as $slot=>$replacement){
            if($replacement===null)continue;
            $matches=iterator_to_array($xpath->query('//*[@data-care-shared-chrome="'.$slot.'"]|//'.$slot.'[not(ancestor::main) and not(ancestor::*[@data-care-shared-chrome])]'));
            $fragment=$parser->loadHTMLFragment($replacement);$imported=$dom->importNode($fragment,true);
            if($matches){$first=array_shift($matches);$first->parentNode->replaceChild($imported,$first);foreach($matches as $old)if($old->parentNode)$old->parentNode->removeChild($old);}
            else{$body=$dom->getElementsByTagName('body')->item(0);if($slot==='header')$body->insertBefore($imported,$body->firstChild);else $body->appendChild($imported);}
        }
        if(count(SiteOptions::languages($site))===1)foreach(iterator_to_array($xpath->query('//header//a[@hreflang]|//a[contains(concat(" ",normalize-space(@class)," ")," care-language ")]')) as $link)$link->parentNode->removeChild($link);
        return $parser->saveHTML($dom);
    }
}
