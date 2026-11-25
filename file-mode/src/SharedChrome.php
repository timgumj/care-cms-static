<?php
declare(strict_types=1);
namespace CareFile;

/** One editable header/footer source for every template in an opted-in site package. */
final class SharedChrome
{
    public static function selectors(string $value): array
    {
        $parts=[];$start=0;$depth=0;$quote=null;$escaped=false;
        for($i=0,$length=strlen($value);$i<$length;$i++){
            $c=$value[$i];if($escaped){$escaped=false;continue;}if($c==='\\'){$escaped=true;continue;}
            if($quote!==null){if($c===$quote)$quote=null;continue;}if($c==='"'||$c==="'"){$quote=$c;continue;}
            if($c==='('||$c==='[')$depth++;elseif($c===')'||$c===']')$depth--;
            elseif($c===','&&$depth===0){$parts[]=trim(substr($value,$start,$i-$start));$start=$i+1;}
        }
        $parts[]=trim(substr($value,$start));return array_values(array_filter($parts,static fn($p)=>$p!==''));
    }
    public static function compose(array $package,string $id): array
    {
        $template=$package['templates'][$id]??throw new \InvalidArgumentException('The page template is unavailable.');
        $sourceId=$package['sharedChrome']['template']??null;
        if(!$sourceId||!isset($package['templates'][$sourceId]))return $template;
        $source=$package['templates'][$sourceId];
        $find=function(array $nodes,callable $test)use(&$find):?array{foreach($nodes as $node){if($test($node))return $node;if($found=$find($node['children']??[],$test))return $found;}return null;};
        $isHeader=static fn(array $n):bool=>in_array('hero-header',explode(' ',$n['attrs']['class']??''),true);
        $isFooter=static fn(array $n):bool=>($n['tag']??'')==='footer'&&(($n['attrs']['id']??'')==='footer'||in_array('site-footer',explode(' ',$n['attrs']['class']??''),true));
        $header=$find($source['nodes'],$isHeader)??$find($source['nodes'],static fn($n)=>($n['tag']??'')==='header');$footer=$find($source['nodes'],$isFooter)??$find($source['nodes'],static fn($n)=>($n['tag']??'')==='footer');
        if(!$header||!$footer)throw new \RuntimeException('The shared layout source must contain a header and footer.');
        $map=[];
        $prepare=function(array $node,string $part)use(&$prepare,&$map,$source,&$template):array{
            foreach(['field','altField','linkField'] as $key)if(isset($node[$key])){
                $old=$node[$key];$new='care-shared-'.$part.'-'.$old;$map[$old]=$new;
                $definition=$source['fields'][$old];$definition['sharedKey']??='chrome:'.$part.':'.$old;
                $template['fields'][$new]=$definition;$node[$key]=$new;
            }
            if(isset($node['children']))$node['children']=array_map(fn($n)=>$prepare($n,$part),$node['children']);
            return $node;
        };
        $header=$prepare($header,'header');$footer=$prepare($footer,'footer');
        foreach($map as $new)foreach(['altField','linkField'] as $key)if(isset($template['fields'][$new][$key],$map[$template['fields'][$new][$key]]))$template['fields'][$new][$key]=$map[$template['fields'][$new][$key]];
        foreach(['care-footer-photo-label','care-footer-photo-credit','care-footer-photo-credit-2','care-footer-build-credit'] as $key)if(isset($source['fields'][$key]))$template['fields'][$key]=$source['fields'][$key];
        $header['attrs']['data-care-shared-chrome']='header';$footer['attrs']['data-care-shared-chrome']='footer';
        $headers=0;$footers=0;
        $replace=function(array $nodes)use(&$replace,$isHeader,$isFooter,$header,$footer,&$headers,&$footers):array{
            foreach($nodes as &$node){
                if($isHeader($node)||(($node['tag']??'')==='header'&&(isset($node['attrs']['data-header'])||in_array('site-header',explode(' ',$node['attrs']['class']??''),true)))){$node=$header;$headers++;}
                elseif($isFooter($node)){$node=$footer;$footers++;}
                elseif(isset($node['children']))$node['children']=$replace($node['children']);
            }unset($node);return $nodes;
        };
        $template['nodes']=$replace($template['nodes']);
        if(!$headers)array_unshift($template['nodes'],$header);
        if(!$footers)$template['nodes'][]=$footer;
        $template['bodyClass']=trim(($template['bodyClass']??'').' care-shared-chrome');
        $template['sharedChromeTemplate']=$sourceId;
        $design=$source['design'];
        foreach($design['schema']['typography']??[] as $key=>$group){
            $selectors=array_map(static fn($selector)=>':is('.preg_replace('~#main\b~',':is(#main,body)',$selector).'):where([data-care-shared-chrome],[data-care-shared-chrome] *)',self::selectors($group['selector']));
            $design['schema']['typography'][$key]['selector']=implode(',',$selectors);
        }
        $template['design']['sharedChrome']=$design;
        if(isset($source['newsletterUrl']))$template['newsletterUrl']=$source['newsletterUrl'];
        if(isset($source['consent']))$template['consent']=$source['consent'];
        foreach($package['sharedChrome']['styles']??[] as $style)if(!in_array($style,$template['styles'],true))$template['styles'][]=$style;
        foreach($package['sharedChrome']['scripts']??[] as $script)if(!in_array($script,$template['scripts'],true))$template['scripts'][]=$script;
        return $template;
    }
}
