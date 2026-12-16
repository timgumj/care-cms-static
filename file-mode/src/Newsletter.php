<?php
declare(strict_types=1);
namespace CareFile;

/** Optional provider-owned subscriptions. No subscriber database or secret API key. */
final class Newsletter
{
    public static function defaults(?array $site=null): array
    {
        $result=['enabled'=>false,'formId'=>'','popup'=>false,'requireMarketingConsent'=>true,'consentField'=>'','copy'=>[
            'de'=>['title'=>'In Verbindung bleiben','intro'=>'Erhalten Sie Neuigkeiten und angeforderte Inhalte per E-Mail.','button'=>'Anmelden','consent'=>'Ich möchte die angeforderten Inhalte und weitere E-Mails erhalten. Ich kann mich jederzeit abmelden.'],
            'en'=>['title'=>'Stay in touch','intro'=>'Receive our news and requested content by email.','button'=>'Subscribe','consent'=>'I would like to receive the requested content and further emails. I can unsubscribe at any time.']], 'paths'=>[
            'de'=>['signup'=>'/newsletter/','received'=>'/newsletter/received/','confirmed'=>'/newsletter/confirmed/','privacy'=>'/privacy/'],
            'en'=>['signup'=>'/en/newsletter/','received'=>'/en/newsletter/received/','confirmed'=>'/en/newsletter/confirmed/','privacy'=>'/en/privacy/']]];
        if($site!==null){
            $copy=[];$paths=[];
            foreach(Languages::active($site) as $locale){$code=Languages::code($locale);$copy[$code]=$site['newsletter']['copy'][$code]??$result['copy'][$code]??$result['copy']['en'];$prefix=Languages::prefix($site,$locale);$paths[$code]=$site['newsletter']['paths'][$code]??['signup'=>$prefix.'newsletter/','received'=>$prefix.'newsletter/received/','confirmed'=>$prefix.'newsletter/confirmed/','privacy'=>$prefix.'privacy/'];}
            $result['copy']=$copy;$result['paths']=$paths;
        }
        return $result;
    }
    public static function input(array $input,array $site): array
    {
        $result=array_replace(self::defaults($site),$site['newsletter']??[]);
        $active=self::defaults($site);$result['copy']=array_replace($result['copy'],$active['copy']);$result['paths']=array_replace($result['paths'],$active['paths']);
        foreach(['enabled','popup','requireMarketingConsent'] as $name)$result[$name]=($input[$name]??'')==='1';
        $result['formId']=Store::field($input,'formId',20);
        $result['consentField']=Store::field($input,'consentField',80);
        if($result['formId']!==''&&!preg_match('/^[0-9]{1,20}$/D',$result['formId']))throw new \InvalidArgumentException('Enter the numeric public Kit form ID.');
        if($result['enabled']&&$result['formId']==='')throw new \InvalidArgumentException('A public Kit form ID is required.');
        if($result['consentField']!==''&&!preg_match('/^[a-zA-Z][a-zA-Z0-9_]{0,79}$/D',$result['consentField']))throw new \InvalidArgumentException('Use a Kit custom field key, or leave it empty.');
        $paths=array_column($site['pages'],'path');
        foreach(array_keys($active['paths']) as $lang){
            foreach($result['copy'][$lang] as $key=>$default){
                $posted=$input['copy'][$lang]??[];
                if(!is_array($posted))throw new \InvalidArgumentException('Use text for the form wording.');
                $result['copy'][$lang][$key]=Store::field($posted+[$key=>$default],$key,$key==='consent'?2000:500,true);
            }
            $available=(bool)array_filter($site['pages'],static fn($p)=>str_starts_with($p['locale'],$lang));
            foreach($result['paths'][$lang] as $role=>$default){
                $path=$input['paths'][$lang][$role]??$default;
                if(!is_string($path)||!Store::isPagePath($path))throw new \InvalidArgumentException('Choose local page paths for the newsletter funnel.');
                if($result['enabled']&&$available&&!in_array($path,$paths,true))throw new \InvalidArgumentException('Publish the signup, received, confirmed and privacy pages before enabling this integration.');
                $result['paths'][$lang][$role]=$path;
            }
            if(count(array_unique(array_intersect_key($result['paths'][$lang],array_flip(['signup','received','confirmed']))))!==3)throw new \InvalidArgumentException('Signup, received and confirmed must be separate pages.');
        }
        return $result;
    }
    public static function head(array $site,array $page,bool $preview=false): string
    {
        $settings=array_replace(self::defaults($site),$site['newsletter']??[]);
        if($preview||empty($settings['enabled'])||!Plugins::enabled($site,'newsletter'))return '';
        $lang=Languages::code($page['locale']);
        if(!isset($settings['paths'][$lang]))return '';
        $home=$page['path']===Languages::prefix($site,$page['locale']);
        if($page['path']!==$settings['paths'][$lang]['signup']&&!( !empty($settings['popup'])&&$home))return '';
        $config=['formId'=>$settings['formId'],'paths'=>$settings['paths'][$lang],'copy'=>$settings['copy'][$lang]??self::defaults($site)['copy'][$lang],'popup'=>!empty($settings['popup'])&&$home,'requireMarketingConsent'=>$settings['requireMarketingConsent'],'consentField'=>$settings['consentField'],'lang'=>$lang];
        return '<link rel="stylesheet" href="'.Assets::url('/assets/newsletter.css').'"><script type="application/json" id="care-newsletter-config">'.json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR).'</script><script src="'.Assets::url('/assets/newsletter.js').'" defer></script>';
    }
}
