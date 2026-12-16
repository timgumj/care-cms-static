<?php
declare(strict_types=1);
namespace CareFile;

/** Website languages are independent of each administrator's interface language. */
final class Languages
{
    public const CHOICES=\App\Service\WebsiteLanguages::CHOICES;
    public static function code(string $locale): string {return strtolower(explode('-',$locale)[0]);}
    public static function locale(string $code): string {
        foreach(self::CHOICES as $locale=>$name)if(self::code($locale)===self::code($code))return $locale;
        throw new \InvalidArgumentException('Choose a supported website language.');
    }
    public static function same(string $a,string $b): bool {return self::code($a)===self::code($b);}
    public static function input(mixed $locales): array {
        if(!is_array($locales)||!array_is_list($locales)||!$locales||count($locales)>2)throw new \InvalidArgumentException('Choose one or two website languages.');
        foreach($locales as $locale)if(!is_string($locale)||!isset(self::CHOICES[$locale]))throw new \InvalidArgumentException('Choose a supported website language.');
        if(count(array_unique($locales))!==count($locales))throw new \InvalidArgumentException('Choose different website languages.');
        return $locales;
    }
    public static function configured(array $site): array {
        if(isset($site['contentLanguages']))return self::input($site['contentLanguages']);
        $result=[];foreach($site['pages']??[] as $p)if(!isset($p['trashedAt'])&&empty($p['blankStarter']))$result[self::locale($p['locale'])]=true;
        return array_keys($result)?:[self::locale($site['language']??'de-AT')];
    }
    public static function primary(array $site): string {
        if(!isset($site['contentLanguages'])&&array_filter($site['pages']??[],fn($p)=>!empty($p['blankStarter']))){$real=self::configured($site);if(count($real)===1)return $real[0];}
        return self::locale($site['language']??self::configured($site)[0]);
    }
    public static function active(array $site): array {
        $primary=self::primary($site);
        return Plugins::enabled($site,'multilingual')?array_values(array_unique([$primary,...self::configured($site)])):[$primary];
    }
    public static function prefix(array $site,string $locale): string {return self::same($locale,self::primary($site))?'/':'/'.self::code($locale).'/';}
    public static function isHome(array $site,string $path): bool {foreach(self::active($site) as $locale)if($path===self::prefix($site,$locale))return true;return false;}
    public static function atPath(array $site,string $path): string {foreach(self::active($site) as $locale){$prefix=self::prefix($site,$locale);if($prefix!=='/'&&str_starts_with($path,$prefix))return $locale;}return self::primary($site);}
    public static function enabled(array $site,string $locale): bool {foreach(self::active($site) as $active)if(self::same($locale,$active))return true;return false;}
    public static function homeId(array $site,string $locale): string {return $site['home_'.self::code($locale)]??'';}
    public static function alternate(array $site,array $page): ?array {
        if(empty($page['translationKey']))return null;
        foreach($site['pages'] as $candidate)if($candidate['id']!==$page['id']&&($candidate['translationKey']??null)===$page['translationKey']&&!isset($candidate['trashedAt'])&&self::enabled($site,$candidate['locale'])&&!self::same($candidate['locale'],$page['locale']))return $candidate;
        return null;
    }
    /** Rebase language URL prefixes without relabelling or translating any existing content. */
    public static function rebase(array $site,array $locales,array $homes=[]): array {
        $locales=self::input($locales);$old=$site;$primary=$locales[0];$site['contentLanguages']=$locales;$site['language']=$primary;
        foreach($homes as $code=>$id)if(!is_string($code)||!is_string($id)||strlen($id)>80)throw new \InvalidArgumentException('Choose valid homepages.');
        if(count($site['pages'])===1){$id=array_key_first($site['pages']);$p=$site['pages'][$id];if(!empty($p['blankStarter'])&&$p['version']===1&&!self::same($p['locale'],$primary)){$site['pages'][$id]['locale']=$primary;$homes[self::code($primary)]=$id;}}
        foreach($locales as $locale){$code=self::code($locale);$id=$homes[$code]??self::homeId($site,$locale);
            if($id==='')foreach($site['pages'] as $p)if(!isset($p['trashedAt'])&&self::same($p['locale'],$locale)&&$p['path']===self::prefix($old,$locale)&&$p['kind']==='page'){$id=$p['id'];break;}
            if($id!==''){if(!isset($site['pages'][$id])||!self::same($site['pages'][$id]['locale'],$locale)||$site['pages'][$id]['kind']!=='page')throw new \InvalidArgumentException('Select a homepage of the matching language.');$site['home_'.$code]=$id;}
        }
        if(!self::same($primary,self::primary($old))&&self::homeId($site,$primary)==='')throw new \InvalidArgumentException('Create and publish a homepage in the new default language first.');
        $roots=[];foreach($site['pages'] as $candidate)if($candidate['path']===self::prefix($old,$candidate['locale']))$roots[self::code($candidate['locale'])]=$candidate['id'];
        $paths=[];$moves=[];
        foreach($site['pages'] as $id=>&$page){
            $prefix=self::prefix($old,$page['locale']);$relative=$prefix!=='/'&&str_starts_with($page['path'],$prefix)?substr($page['path'],strlen($prefix)):ltrim($page['path'],'/');
            $next=self::prefix($site,$page['locale']).$relative;
            if($id===self::homeId($site,$page['locale'])&&!isset($roots[self::code($page['locale'])]))$next=self::prefix($site,$page['locale']);
            if(isset($paths[$next])||!Store::isPagePath($next))throw new \InvalidArgumentException('The language change would create a duplicate URL.');
            $paths[$next]=true;$moves[$page['path']]=$next;
            if($next!==$page['path']){$page['path']=$next;$page['version']++;$page['updatedAt']=gmdate('c');}
        }unset($page);
        // Rewrite only link attributes, never arbitrary prose or external addresses.
        $rewrite=function(mixed $value,?string $key=null)use(&$rewrite,$moves):mixed {
            if(is_array($value)){foreach($value as $k=>&$v)$v=$rewrite($v,(string)$k);unset($v);return $value;}
            if(!is_string($value))return $value;
            if(in_array($key,['href','url','canonical'],true))return self::movedUrl($value,$moves);
            if(in_array($key,['content','footer','headerLayout','footerLayout'],true))return preg_replace_callback('~(\b(?:href|action)=["\x27])(/[^"\x27]*)(["\x27])~',static fn($m)=>$m[1].self::movedUrl($m[2],$moves).$m[3],$value);
            return $value;
        };
        foreach(['pages','menus','footerMenus','navigationMenus','sharedFooters','globalLayouts'] as $key)if(isset($site[$key]))$site[$key]=$rewrite($site[$key]);
        // Template URL fields have arbitrary names: change exact local route values only.
        $fieldLinks=function(mixed $value)use(&$fieldLinks,$moves):mixed {if(is_array($value))return array_map($fieldLinks,$value);return is_string($value)?self::movedUrl($value,$moves):$value;};
        foreach($site['pages'] as &$page)if(isset($page['themeFields']))$page['themeFields']=$fieldLinks($page['themeFields']);unset($page);
        if(isset($site['themeSharedFields']))$site['themeSharedFields']=$fieldLinks($site['themeSharedFields']);
        $aliases=$old['aliases']??[];foreach($aliases as &$target)$target=$moves[$target]??$target;unset($target);
        foreach($moves as $from=>$to)if($from!==$to&&!isset($paths[$from]))$aliases[$from]=$to;
        $site['aliases']=array_diff_key($aliases,$paths);
        return $site;
    }
    private static function movedUrl(string $value,array $moves): string {return preg_match('~^(/[^?#]*)([?#].*)?$~',$value,$m)?($moves[$m[1]]??$m[1]).($m[2]??''):$value;}
}
