<?php
declare(strict_types=1);
namespace CareFile;

/** Consent is a site-package capability, independent of a frontend framework. */
final class Consent
{
    public static function enabled(array $template): bool
    {
        return ($template['consent']['provider']??'')==='iubenda';
    }

    public static function head(array $template): string
    {
        if(!self::enabled($template))return '';
        $c=$template['consent'];$site=(int)$c['siteId'];$policy=(int)$c['cookiePolicyId'];
        return '<meta name="care-consent-provider" content="iubenda"><script'.SitePublisher::attributes([
            'src'=>Assets::url('/theme/js/consent-config.js'),'data-site-id'=>$site,'data-policy-id'=>$policy,
            'data-policy-url'=>$c['cookiePolicyUrl'],'data-lang'=>'de',
        ]).'></script><script src="https://cdn.iubenda.com/cs/iubenda_cs.js" charset="UTF-8" async></script>';
    }

    public static function nodes(array $nodes,string $locale): array
    {
        $en=str_starts_with($locale,'en');
        foreach($nodes as &$node){
            if(($node['tag']??'')==='iframe'&&EmbedPolicy::source($node['attrs']['src']??'')){
                $iframe=$node;$iframe['attrs']['data-care-embed-src']=$iframe['attrs']['src'];
                $iframe['attrs']['src']='about:blank';$iframe['attrs']['hidden']=true;
                $label=$en?'External media is disabled. Open cookie settings to allow external audio and video.':'Externe Medien sind deaktiviert. Öffne die Cookie-Einstellungen, um externe Audio- und Videoinhalte zuzulassen.';
                $node=['type'=>'frame','tag'=>'div','attrs'=>['class'=>'care-consent-embed'],'children'=>[
                    ['type'=>'frame','tag'=>'div','attrs'=>['class'=>'care-consent-placeholder'],'children'=>[
                        ['type'=>'frame','tag'=>'p','attrs'=>[],'children'=>[['type'=>'literal','text'=>$label]]],
                        ['type'=>'frame','tag'=>'button','attrs'=>['type'=>'button','class'=>'iubenda-cs-preferences-link care-cookie-button'],'children'=>[['type'=>'literal','text'=>$en?'Cookie settings':'Cookie-Einstellungen']]],
                    ]],$iframe,
                ]];
                continue;
            }
            if(isset($node['children']))$node['children']=self::nodes($node['children'],$locale);
            if(in_array('footer-legal-row',explode(' ',$node['attrs']['class']??''),true)){
                array_splice($node['children'],1,0,[['type'=>'frame','tag'=>'div','attrs'=>['class'=>'footer-cookie-settings'],'children'=>[
                    ['type'=>'frame','tag'=>'button','attrs'=>['type'=>'button','class'=>'iubenda-cs-preferences-link care-cookie-button'],'children'=>[['type'=>'literal','text'=>$en?'Cookie settings':'Cookie-Einstellungen']]],
                ]]]);
            }
        }unset($node);return $nodes;
    }
}
