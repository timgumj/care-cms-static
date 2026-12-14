<?php
declare(strict_types=1);
namespace CareFile;

/** Consent is a site-package capability, independent of a frontend framework. */
final class Consent
{
    public static function defaults(): array {return ['provider'=>'','siteId'=>0,'cookiePolicyId'=>0,'cookiePolicyUrl'=>'/cookies/','color'=>'#087FC4','script'=>'/assets/consent-config.js','embed'=>'','allowedOrigins'=>'','markup'=>'','sources'=>[],'hashes'=>[]];}

    public static function input(array $input): array
    {
        $result=self::defaults();$provider=$input['provider']??'iubenda';
        if (!in_array($provider,['iubenda','custom'],true)) throw new \InvalidArgumentException('Choose a banner integration.');
        $result['provider']=($input['enabled']??'')==='1'?$provider:'';
        foreach(['siteId','cookiePolicyId'] as $name){$value=filter_var($input[$name]??'0',FILTER_VALIDATE_INT);if($value===false||$value<0||$value>9999999999)throw new \InvalidArgumentException('Use numeric public Iubenda identifiers.');$result[$name]=$value;}
        $result['cookiePolicyUrl']=Store::field($input,'cookiePolicyUrl',500,true);$result['color']=Store::field($input,'color',7,true);
        if(!preg_match('/^#[a-fA-F0-9]{6}$/D',$result['color']))throw new \InvalidArgumentException('Choose a six-digit banner colour.');
        $url=$result['cookiePolicyUrl'];$parts=parse_url($url);
        if(!Store::isPagePath($url)&&(!filter_var($url,FILTER_VALIDATE_URL)||($parts['scheme']??'')!=='https'||isset($parts['user'])||isset($parts['pass'])))throw new \InvalidArgumentException('Choose a local policy page or an HTTPS policy URL.');
        if($result['provider']==='iubenda'&&(!$result['siteId']||!$result['cookiePolicyId']))throw new \InvalidArgumentException('Enter the public site and cookie-policy IDs before enabling Iubenda.');
        $result['embed']=Store::field($input,'embed',24000);
        $result['allowedOrigins']=Store::field($input,'allowedOrigins',1500);
        if ($result['provider']==='custom') $result=array_replace($result,self::customEmbed($result['embed'],$result['allowedOrigins']));
        return $result;
    }

    public static function enabled(array $template): bool
    {
        return match($template['consent']['provider']??''){
            'iubenda'=>true,
            'custom'=>!empty($template['consent']['markup']),
            default=>false,
        };
    }

    public static function manualBlocking(array $template): bool
    {
        return ($template['consent']['provider']??'')==='iubenda';
    }

    private static function scriptOrigin(string $url): string
    {
        if (str_starts_with($url,'//')) $url='https:'.$url;
        if (!preg_match('~^https://([a-z0-9](?:[a-z0-9.-]*[a-z0-9])?)(?::([0-9]{1,5}))?(?:[/?#]|$)~iD',$url,$host)
            ||!filter_var($url,FILTER_VALIDATE_URL)||preg_match('/[\s\x00-\x1f]/',$url)) {
            throw new \InvalidArgumentException('Use a complete HTTPS address for each provider host or asset.');
        }
        return 'https://'.strtolower($host[1]).(isset($host[2])?':'.$host[2]:'');
    }

    private static function customEmbed(string $snippet,string $origins): array
    {
        if ($snippet==='') throw new \InvalidArgumentException('Paste the cookie banner’s installation code or HTTPS script URL.');
        if (str_starts_with($snippet,'https://')||str_starts_with($snippet,'//')) {
            self::scriptOrigin($snippet);
            $snippet='<script src="'.Renderer::escape($snippet).'"></script>';
        }
        $sources = [];
        foreach (preg_split('/\s+/',trim($origins),-1,PREG_SPLIT_NO_EMPTY) as $url) {
            $origin=self::scriptOrigin($url);
            if (strtolower(rtrim($url,'/'))!==$origin) throw new \InvalidArgumentException('Enter provider origins without a path.');
            $sources[$origin]=true;
        }
        $fragment=(new \Masterminds\HTML5(['disable_html_ns'=>true]))->loadHTMLFragment($snippet);
        $markup='';$hashes=[];$hasScript=false;
        foreach ($fragment->childNodes as $node) {
            if ($node instanceof \DOMComment||($node instanceof \DOMText&&trim($node->textContent)==='')) continue;
            if (!$node instanceof \DOMElement||!in_array($node->tagName,['script','style','link'],true)) {
                throw new \InvalidArgumentException('Use the provider’s head installation code containing scripts and styles.');
            }
            $attrs=[];
            foreach ($node->attributes as $attr) {
                if (!preg_match('/^(?:data-[a-z0-9_-]+|id|class|type|async|defer|nomodule|charset|integrity|crossorigin|referrerpolicy|src|href|rel|media)$/iD',$attr->name)) {
                    throw new \InvalidArgumentException('The snippet uses an unsupported script or stylesheet attribute.');
                }
                $attrs[$attr->name]=$attr->value;
            }
            if ($node->tagName==='link'&&!in_array(strtolower($attrs['rel']??''),['stylesheet','dns-prefetch','preconnect'],true)) {
                throw new \InvalidArgumentException('Use stylesheets or connection hints from your cookie banner provider.');
            }
            foreach (['src','href'] as $name) {
                if (!isset($attrs[$name])) continue;
                $url=$attrs[$name];
                if (str_starts_with($url,'//')) $url='https:'.$url;
                if (!str_starts_with($url,'/')||str_starts_with($url,'/\\')) $sources[self::scriptOrigin($url)]=true;
                elseif (!preg_match('~^/[a-zA-Z0-9._/-]+(?:\?[^\s]*)?$~D',$url)||str_contains($url,'..')) throw new \InvalidArgumentException('Use a local asset path or a complete HTTPS address.');
                $attrs[$name]=$url;
            }
            $tag=$node->tagName;
            $body=str_replace(["\r\n","\r"],"\n",$node->textContent);
            if ($tag==='script') {
                $hasScript=true;
                if (!isset($attrs['src'])&&$body!=='') $hashes[]="'sha256-".base64_encode(hash('sha256',$body,true))."'";
            }
            $markup.='<'.$tag.SitePublisher::attributes($attrs).'>'.($tag==='link'?'':$body.'</'.$tag.'>');
        }
        if (!$hasScript) throw new \InvalidArgumentException('Include the cookie banner’s script.');
        if (count($sources)>16||count($hashes)>16) throw new \InvalidArgumentException('Use up to 16 provider origins and inline scripts.');
        return ['markup'=>$markup,'sources'=>array_keys($sources),'hashes'=>array_values(array_unique($hashes))];
    }

    public static function csp(array $consent): array
    {
        return match($consent['provider']??''){
            'iubenda'=>['origins'=>' https://*.iubenda.com','scripts'=>''],
            'custom'=>[
                'origins'=>implode('',array_map(static fn(string $origin):string=>' '.self::scriptOrigin($origin),$consent['sources']??[])),
                'scripts'=>implode('',array_map(static fn(string $hash):string=>preg_match("~^'sha256-[a-zA-Z0-9+/]{43}='$~D",$hash)?' '.$hash:'',$consent['hashes']??[])),
            ],
            default=>['origins'=>'','scripts'=>''],
        };
    }

    public static function head(array $template,string $locale='de',string $origin=''): string
    {
        if(!self::enabled($template))return '';
        $c=$template['consent'];
        if ($c['provider']==='custom') return '<meta name="care-consent-provider" content="custom">'.$c['markup'];
        $site=(int)$c['siteId'];$policy=(int)$c['cookiePolicyId'];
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
