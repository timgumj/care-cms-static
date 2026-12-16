<?php
declare(strict_types=1);
namespace CareFile;

/** Bundled, trusted extensions. No arbitrary PHP uploads or client data in plugin code. */
final class Plugins
{
    private const BUNDLED=['events'=>\CarePlugin\Events\Plugin::class,'announcements'=>\CarePlugin\Announcements\Plugin::class];

    public static function catalog(): array
    {
        static $catalog;
        if ($catalog !== null) return $catalog;

        $catalog = [];
        foreach (self::BUNDLED as $id=>$class) {
            $catalog[$id] = $class::manifest() + ['group'=>'website','path'=>'/manage/'.$id.'/'];
        }
        $integrations = [
            'multilingual'=>['website','Multilingual website','Mehrsprachige Website','Choose a default and optional second website language. Translate pages, posts and media.','Standard- und optionale zweite Website-Sprache wählen. Seiten, Beiträge und Medien übersetzen.'],
            'forms'=>['website','Contact forms','Kontaktformulare','Collect messages and send email notifications.','Nachrichten empfangen und E-Mail-Benachrichtigungen senden.'],
            'booking'=>['website','Online booking','Online-Termine','Let visitors book through Google Calendar, CLICKDOC or another provider.','Termine über Google Kalender, CLICKDOC oder einen anderen Anbieter buchen lassen.'],
            'newsletter'=>['website','Newsletter signup','Newsletter-Anmeldung','Connect a Kit signup form and its confirmation pages.','Ein Kit-Anmeldeformular und seine Bestätigungsseiten verbinden.'],
            'cookie-consent'=>['website','Cookie consent','Cookie-Einwilligung','Connect a cookie banner from your consent provider.','Verbinden Sie ein Cookie-Banner Ihres Einwilligungsanbieters.'],
            'google-sheets'=>['connections','Google Sheets','Google Tabellen','Export published content to a spreadsheet.','Veröffentlichte Inhalte in eine Tabelle exportieren.'],
            'google-maps'=>['connections','Google Maps','Google Maps','Load Google Maps for map components on your website.','Google Maps für Karten-Komponenten auf der Website laden.'],
            'google-fonts'=>['connections','Google Fonts','Google Fonts','Load Inter from Google across your website.','Inter auf der gesamten Website von Google laden.'],
            'connect'=>['connections','Connect AI / frontend','KI / Frontend verbinden','Give an AI tool editing access or connect a separate frontend.','Ein KI-Tool zum Bearbeiten oder ein separates Frontend verbinden.'],
            'support-email'=>['connections','Support email','Support-E-Mail','Send email notifications for support tickets.','E-Mail-Benachrichtigungen für Supportanfragen senden.'],
        ];
        foreach ($integrations as $id=>[$group,$name,$nameDe,$description,$descriptionDe]) {
            $catalog[$id] = compact('group','name','nameDe','description','descriptionDe') + ['version'=>'1.0.0','path'=>'/manage/plugins/'.$id.'/'];
        }
        return $catalog;
    }
    public static function enabled(array $site, string $id): bool
    {
        if (!isset(self::catalog()[$id])) return false;
        if (array_key_exists($id, $site['plugins']??[])) return ($site['plugins'][$id]['enabled']??false)===true;
        // Existing installations keep their configuration until a plugin is explicitly toggled.
        return match ($id) {
            'announcements'=>true,
            'multilingual'=>count(Languages::configured($site))>1,
            'events'=>(bool)array_filter($site['pages']??[],self::isEvent(...)),
            'forms','connect'=>true,
            'booking'=>($site['bookingVisible']??true) && !empty($site['bookingUrl']),
            'newsletter'=>!empty($site['newsletter']['enabled']),
            'cookie-consent'=>Consent::enabled(['consent'=>SitePackage::consentSettings($site)]),
            'google-maps'=>!empty($site['careOptions']['maps']),
            'google-fonts'=>!empty($site['careOptions']['googleFonts']),
            'google-sheets'=>(bool)getenv('GOOGLE_CLIENT_ID'),
            'support-email'=>(bool)getenv('CARE_SUPPORT_EMAIL'),
            default=>false,
        };
    }
    public static function isEvent(array $page): bool { return str_starts_with($page['category']??'','event-'); }
    public static function visible(array $site, array $page): bool
    {
        if(empty($page['blankStarter'])&&!Languages::enabled($site,$page['locale']))return false;
        $owner=$page['carePlugin']??(self::isEvent($page)?'events':'');return $owner===''||self::enabled($site,$owner);
    }
    /** Used by new installs and activation changes; never deletes content on deactivation. */
    public static function configure(array $site, array $enabled): array
    {
        foreach($enabled as $id) if(!is_string($id)||!isset(self::catalog()[$id])) throw new \InvalidArgumentException('Choose a bundled plugin.');
        $configured = array_intersect(array_keys(self::catalog()), array_keys($site['plugins']??[]));
        foreach(array_unique([...array_keys(self::BUNDLED), ...$configured, ...$enabled]) as $id){
            $site = self::set($site, $id, in_array($id,$enabled,true));
        }
        return $site;
    }

    public static function set(array $site, string $id, bool $enabled): array
    {
        $meta = self::catalog()[$id] ?? throw new \InvalidArgumentException('Choose a bundled plugin.');
        if (($site['plugins'][$id]['schemaVersion']??1)>1) throw new \InvalidArgumentException('This plugin requires a newer Care CMS version.');
        $site['plugins'][$id] = ['enabled'=>$enabled,'version'=>$meta['version'],'schemaVersion'=>1];
        $class = self::BUNDLED[$id] ?? null;
        return $enabled && $class !== null ? $class::install($site) : $site;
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
