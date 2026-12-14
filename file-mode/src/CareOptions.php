<?php
declare(strict_types=1);
namespace CareFile;

/** Global frontend options. Custom code is administrator-authored, never evaluated as PHP. */
final class CareOptions
{
    public const FONTS=['Inter'];
    public const SOCIAL=['facebook'=>'Facebook','x'=>'X','instagram'=>'Instagram','linkedin'=>'LinkedIn','youtube'=>'YouTube','tiktok'=>'TikTok','threads'=>'Threads','whatsapp'=>'WhatsApp'];
    public static function defaults(): array {return ['googleFonts'=>false,'font'=>'Inter','backToTop'=>true,'smoothScrolling'=>false,'maps'=>false,'mapsKey'=>'','css'=>'','js'=>'','cssEnabled'=>true,'jsEnabled'=>true,'social'=>array_fill_keys(array_keys(self::SOCIAL),['enabled'=>false,'url'=>''])];}
    public static function input(array $input): array {
        $out=self::defaults();foreach(['googleFonts','backToTop','maps','smoothScrolling'] as $key)$out[$key]=($input[$key]??'')==='1';
        if(($input['codeControls']??'')==='1')foreach(['cssEnabled','jsEnabled'] as $key)$out[$key]=($input[$key]??'')==='1';
        $out['font']=Store::field($input,'font',60,true);if(!in_array($out['font'],self::FONTS,true))throw new \InvalidArgumentException('Choose a listed Google font.');
        $out['mapsKey']=Store::field($input,'mapsKey',160);if($out['mapsKey']!==''&&!preg_match('/^[a-zA-Z0-9_-]+$/D',$out['mapsKey']))throw new \InvalidArgumentException('Enter a valid public browser Maps key.');
        if($out['maps']&&$out['mapsKey']==='')throw new \InvalidArgumentException('Google Maps needs a public browser API key.');
        foreach(['css','js'] as $key){$value=$input[$key]??'';if(!is_string($value)||strlen($value)>50000||!mb_check_encoding($value,'UTF-8')||str_contains($value,"\0")||preg_match('~<\?|</?(?:style|script)\b~i',$value))throw new \InvalidArgumentException('Enter plain CSS or JavaScript without PHP or script/style tags (maximum 50 KB).');$out[$key]=$value;}
        foreach(self::SOCIAL as $key=>$name){$v=$input['social'][$key]??[];if(!is_array($v))throw new \InvalidArgumentException('Invalid social link.');$url=Store::field($v,'url',500);$enabled=($v['enabled']??'')==='1';if($url!==''&&(!filter_var($url,FILTER_VALIDATE_URL)||parse_url($url,PHP_URL_SCHEME)!=='https'||parse_url($url,PHP_URL_USER)!==null||parse_url($url,PHP_URL_PASS)!==null))throw new \InvalidArgumentException('Social links must use a complete HTTPS address.');if($enabled&&$url==='')throw new \InvalidArgumentException('Enter the '.$name.' profile URL before enabling it.');$out['social'][$key]=['enabled'=>$enabled,'url'=>$url];}
        return $out;
    }

    public static function frontendSettings(array $site): array
    {
        $settings = array_replace(self::defaults(), $site['careOptions']??[]);
        $settings['googleFonts'] = Plugins::enabled($site,'google-fonts');
        $settings['maps'] = Plugins::enabled($site,'google-maps') && $settings['mapsKey']!=='';
        if (!$settings['maps']) $settings['mapsKey'] = '';
        return $settings;
    }
    public static function apply(string $html,array $site,bool $preview=false): string {
        $o=self::frontendSettings($site);
        if(!isset($site['careOptions'])&&!$o['googleFonts'])return $html;
        $esc=Renderer::escape(...);$head='';
        if($o['googleFonts']){
            $head.='<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">';
            $selector='html body'.str_repeat(':is(#top,body)',14);$family='"Inter",Arial,sans-serif';
            $head.='<style data-care-font>'.$selector.','.$selector.' :is(h1,h2,h3,h4,h5,h6,p,a,button,input,textarea,select,li,blockquote,summary,label,span):not([class*="icon"]):not(.fa):not(.fas):not(.fab){font-family:'.$family.'!important}</style>';
        }
        $head.='<style>.care-back-to-top[hidden]{display:none!important}</style>';
        if(!$o['backToTop'])$head.='<style>.back-to-top,.scroll-to-top,#back-to-top,#scroll-top,.et_pb_scroll_top,.care-back-to-top,[data-back-to-top]{display:none!important}</style>';
        if($o['smoothScrolling'])$head.='<style data-care-smooth-scroll>@media(prefers-reduced-motion:no-preference){html{scroll-behavior:smooth}}</style>';
        if($o['cssEnabled']&&$o['css']!=='')$head.='<style data-care-custom-css>'.$o['css'].'</style>';
        $html=str_replace('</head>',$head.'</head>',$html);
        $social='';foreach(self::SOCIAL as $key=>$name){$value=$o['social'][$key]??['enabled'=>false,'url'=>''];$domain=match($key){'x'=>'(?:x|twitter)\.com','youtube'=>'(?:youtube\.com|youtu\.be)','whatsapp'=>'(?:wa\.me|whatsapp\.com)',default=>preg_quote($key,'~').'\.com'};
            $pattern='~<a\b[^>]*\bhref=["\']https?://(?:www\.)?'.$domain.'(?:[/"\'])[^>]*>.*?</a>~is';$found=false;
            $html=preg_replace_callback($pattern,static function($m)use($value,$esc,&$found){$found=true;return $value['enabled']?preg_replace('~\bhref=(["\']).*?\1~is','href="'.$esc($value['url']).'"',$m[0],1):'';},$html)??$html;
            if($value['enabled']&&!$found)$social.='<a href="'.$esc($value['url']).'" target="_blank" rel="noopener noreferrer">'.$esc($name).'</a>';
        }
        if($social!==''){$nav='<nav class="care-social-links" aria-label="Social media" style="display:flex;flex-wrap:wrap;gap:16px;padding:16px">'.$social.'</nav>';if(str_contains($html,'</footer>'))$html=preg_replace('~</footer>~',$nav.'</footer>',$html,1);else $html=str_replace('</body>',$nav.'</body>',$html);}
        if(!$preview){$config=['backToTop'=>$o['backToTop'],'maps'=>$o['maps'],'mapsKey'=>$o['mapsKey']];$json=json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR);$hash=substr(hash('sha256',self::script($site)),0,16);$html=str_replace('</body>','<script type="application/json" id="care-options-config">'.$json.'</script><script defer src="/assets/care-site-options.js?v='.$hash.'"></script></body>',$html);}
        return $html;
    }
    public static function script(array $site): string {return file_get_contents(dirname(__DIR__).'/public/care-options.js')."\n;(()=>{\n".(($site['careOptions']['jsEnabled']??true)?($site['careOptions']['js']??''):'')."\n})();\n";}
}
