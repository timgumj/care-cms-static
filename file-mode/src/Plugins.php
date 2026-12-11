<?php
declare(strict_types=1);
namespace CareFile;

/** Bundled, trusted extensions. No arbitrary PHP uploads or client data in plugin code. */
final class Plugins
{
    private const BUNDLED=['events'=>\CarePlugin\Events\Plugin::class,'announcements'=>\CarePlugin\Announcements\Plugin::class];
    public static function catalog(): array
    {
        $catalog=[];foreach(self::BUNDLED as $id=>$class)$catalog[$id]=$class::manifest();return $catalog;
    }
    public static function enabled(array $site, string $id): bool
    {
        if (!isset(self::catalog()[$id])) return false;
        if (array_key_exists($id, $site['plugins']??[])) return ($site['plugins'][$id]['enabled']??false)===true;
        // Preserve installations made before plugin activation was introduced.
        if ($id==='announcements') return !array_key_exists('plugins',$site);
        return (bool)array_filter($site['pages']??[],self::isEvent(...));
    }
    public static function isEvent(array $page): bool { return str_starts_with($page['category']??'','event-'); }
    public static function visible(array $site, array $page): bool
    {
        $owner=$page['carePlugin']??(self::isEvent($page)?'events':'');return $owner===''||self::enabled($site,$owner);
    }
    /** Used by new installs and activation changes; never deletes content on deactivation. */
    public static function configure(array $site, array $enabled): array
    {
        foreach($enabled as $id) if(!is_string($id)||!isset(self::catalog()[$id])) throw new \InvalidArgumentException('Choose a bundled plugin.');
        foreach(self::catalog() as $id=>$meta){
            if(($site['plugins'][$id]['schemaVersion']??1)>1)throw new \InvalidArgumentException('This plugin requires a newer Care CMS version.');
            $on=in_array($id,$enabled,true);
            $site['plugins'][$id]=['enabled'=>$on,'version'=>$meta['version'],'schemaVersion'=>1];
            if($on){$class=self::BUNDLED[$id];$site=$class::install($site);}
        }
        return $site;
    }
    /** A public view of the snapshot; stored plugin data remains untouched. */
    public static function frontend(array $site): array
    {
        $hidden=[];foreach($site['pages']??[] as $p)if(!self::visible($site,$p))$hidden[]=$p['path'];
        $site['pages']=array_filter($site['pages']??[],fn($p)=>self::visible($site,$p));
        foreach($site['menus']??[] as $locale=>$items)$site['menus'][$locale]=array_values(array_filter($items,fn($item)=>!in_array($item['url']??'',$hidden,true)));
        return $site;
    }
    public static function requirePage(array $site, array $page): void
    {
        if(!self::visible($site,$page)) throw new \InvalidArgumentException('Activate the Events plugin before editing this event. Its content has been preserved.');
    }
}
