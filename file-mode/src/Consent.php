<?php
declare(strict_types=1);
namespace CareFile;

/** Consent is a site-package capability, independent of a frontend framework. */
final class Consent
{
    public static function defaults(): array {return ['provider'=>'','siteId'=>0,'cookiePolicyId'=>0,'cookiePolicyUrl'=>'/cookies/','color'=>'#087FC4','script'=>'/assets/consent-config.js'];}

    public static function input(array $input): array
    {
        $result=self::defaults();$result['provider']=($input['enabled']??'')==='1'?'iubenda':'';
        foreach(['siteId','cookiePolicyId'] as $name){$value=filter_var($input[$name]??'0',FILTER_VALIDATE_INT);if($value===false||$value<0||$value>9999999999)throw new \InvalidArgumentException('Use numeric public Iubenda identifiers.');$result[$name]=$value;}
        $result['cookiePolicyUrl']=Store::field($input,'cookiePolicyUrl',500,true);$result['color']=Store::field($input,'color',7,true);
        if(!preg_match('/^#[a-fA-F0-9]{6}$/D',$result['color']))throw new \InvalidArgumentException('Choose a six-digit banner colour.');
        $url=$result['cookiePolicyUrl'];$parts=parse_url($url);
        if(!Store::isPagePath($url)&&(!filter_var($url,FILTER_VALIDATE_URL)||($parts['scheme']??'')!=='https'||isset($parts['user'])||isset($parts['pass'])))throw new \InvalidArgumentException('Choose a local policy page or an HTTPS policy URL.');
        if($result['provider']!==''&&(!$result['siteId']||!$result['cookiePolicyId']))throw new \InvalidArgumentException('Enter the public site and cookie-policy IDs before enabling Iubenda.');
        return $result;
    }

    public static function enabled(array $template): bool
    {
        return ($template['consent']['provider']??'')==='iubenda';
    }

    public static function head(array $template,string $locale='de',string $origin=''): string
    {
        if(!self::enabled($template))return '';
        $c=$template['consent'];$site=(int)$c['siteId'];$policy=(int)$c['cookiePolicyId'];
        $legacy=rtrim(getenv('CARE_THEME_MEDIA_ROOT')?:'','/').'/js/consent-config.js';
        $script=$c['script']??(is_file($legacy)?'/theme/js/consent-config.js':'/assets/consent-config.js');
        if(!in_array($script,['/theme/js/consent-config.js','/assets/consent-config.js'],true))throw new \InvalidArgumentException('Unsupported consent configuration script.');
        $url=$c['cookiePolicyUrl'];if(str_starts_with($url,'/')&&$origin!=='')$url=rtrim($origin,'/').$url;
        return '<meta name="care-consent-provider" content="iubenda"><script'.SitePublisher::attributes([
            'src'=>Assets::url($script),'data-site-id'=>$site,'data-policy-id'=>$policy,
            'data-policy-url'=>$url,'data-lang'=>str_starts_with($locale,'en')?'en':'de','data-color'=>$c['color']??'#087FC4',
        ]).'></script><script src="https://cdn.iubenda.com/cs/iubenda_cs.js" charset="UTF-8" async></script>';
    }

    /** Withhold external frame URLs before paint in ordinary HTML pages too. */
    public static function markup(string $html,string $locale): string
    {
        return preg_replace_callback('~<iframe\b([^>]*)>.*?</iframe>~is',static function(array $match)use($locale){
            if(!preg_match('~\bsrc="([^"]+)"~i',$match[1],$source)||!EmbedPolicy::source($source[1]))return $match[0];
            $en=str_starts_with($locale,'en');$attrs=preg_replace('~\bsrc="[^"]+"~i','src="about:blank"',$match[1]);
            return '<div class="care-consent-embed"><div class="care-consent-placeholder"><p>'.($en?'External media is disabled until you allow it in cookie settings.':'Externe Medien sind deaktiviert, bis Sie in den Cookie-Einstellungen zustimmen.').'</p><button type="button" class="iubenda-cs-preferences-link">'.($en?'Cookie settings':'Cookie-Einstellungen').'</button></div><iframe'.$attrs.' hidden data-care-embed-src="'.Renderer::escape(html_entity_decode($source[1],ENT_QUOTES|ENT_HTML5,'UTF-8')).'"></iframe></div>';
        },$html)??$html;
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
