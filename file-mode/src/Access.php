<?php
declare(strict_types=1);

namespace CareFile;

/** Permissions for the CMS dashboard and its editors. */
final class Access
{
    public const ROLES = [
        'admin'=>['Administrator','Administrator'],
        'editor'=>['Editor','Redaktion'],
        'author'=>['Author','Autor'],
        'collaborator'=>['Collaborator','Mitwirkende'],
    ];

    public const PROTECTED = ['access'];

    public const ADMIN = [
        'access','accounts','siteSettings','sessionPolicy','siteIcon','siteDesign','siteOptions','siteCode','menus','starter','plugins',
        'forms','booking','newsletter','cookieConsent','googleSheets','googleMaps','connections','supportEmail',
        'categories','customFields','releases','restoreRelease','cache','backups','mediaLinks','purgeContent','deleteMedia','compose',
    ];

    public const PLUGINS = [
        'multilingual'=>'siteSettings','forms'=>'forms','booking'=>'booking','newsletter'=>'newsletter','cookie-consent'=>'cookieConsent',
        'google-sheets'=>'googleSheets','google-maps'=>'googleMaps','connect'=>'connections','support-email'=>'supportEmail',
    ];

    private static function defaultsToAdmin(string $key): bool
    {
        return in_array($key,self::ADMIN,true)||str_starts_with($key,'plugin:');
    }

    public static function canEditAccess(array $account, string $role): bool
    {
        return self::enabled($account,'access')&&($account['role']??'')==='admin'
            && ($role!=='admin'||!empty($account['accessOwner']));
    }

    public static function canManageAccount(array $actor, array $member): bool
    {
        if (!self::enabled($actor,'accounts')) return false;
        if (!empty($actor['accessOwner'])) return true;
        if (($member['role']??'')==='admin') return false;
        foreach (self::values($member) as $key=>$enabled) {
            if ($enabled&&!self::enabled($actor,$key)) return false;
        }
        return true;
    }

    public static function canOpenPlugins(array $account): bool
    {
        foreach (['plugins',...array_values(self::PLUGINS)] as $feature) {
            if (self::enabled($account,$feature)) return true;
        }
        return false;
    }

    public static function route(string $path): ?string
    {
        $parts = explode('/',trim($path,'/'));
        $screen = $parts[1]??'';
        $sub = $parts[2]??'';
        return match ($screen) {
            'languages'=>'siteSettings','team-access'=>'access','accounts'=>'accounts','site-layouts','design'=>'siteDesign','care-options'=>'siteOptions',
            'menus'=>'menus','starter'=>'starter','categories'=>'categories','fields'=>'customFields',
            'plugins'=>self::PLUGINS[$sub]??'plugins',
            'integrations'=>match($sub) {'google'=>'googleSheets','consent'=>'cookieConsent','newsletter'=>'newsletter',default=>'plugins'},
            'inquiries'=>'forms','connect'=>'connections','booking'=>'booking','email'=>'supportEmail',
            'settings'=>match($sub) {'sessions'=>'sessionPolicy','icon'=>'siteIcon','add-ons'=>'plugins',default=>'siteSettings'},
            'releases'=>'releases','restore'=>'restoreRelease','cache'=>'cache','support'=>'support',
            'security'=>'security','announcements'=>'announcements','compose'=>'compose',
            'pages'=>'pages','articles'=>'articles','events'=>'events','trash'=>'trash','library'=>'media',
            'media'=>match($sub) {'links'=>'mediaLinks','audio'=>'audio',default=>'media'},
            'layouts','builder-library'=>'workspace:layouts','builder-design'=>'workspace:globalStyles',
            default=>null,
        };
    }

    public static function groups(): array
    {
        $groups = [
            ['Content','Inhalte',[
                'pages'=>['Pages','Seiten'], 'articles'=>['Articles','Artikel'], 'events'=>['Events','Veranstaltungen'],
                'createPages'=>['Create pages','Seiten erstellen'], 'createArticles'=>['Create articles','Artikel erstellen'],
                'editor:posts'=>['Write articles with a locked layout','Artikel mit festem Layout schreiben'],
                'editor:text'=>['Edit text','Texte bearbeiten'], 'editor:images'=>['Replace images and alt text','Bilder und Alternativtexte ändern'],
                'editor:links'=>['Edit links','Links bearbeiten'], 'editor:settings'=>['Edit page details and SEO','Seitendetails und SEO bearbeiten'],
                'editor:publish'=>['Publish content','Inhalte veröffentlichen'], 'publishFromList'=>['Change publication from content lists','Veröffentlichung in Inhaltslisten ändern'], 'editor:shared'=>['Edit shared content','Gemeinsame Inhalte bearbeiten'],
                'trash'=>['View Trash','Papierkorb ansehen'], 'trashContent'=>['Move content to Trash','Inhalte in den Papierkorb legen'],
                'restoreContent'=>['Restore content','Inhalte wiederherstellen'], 'purgeContent'=>['Delete content permanently','Inhalte endgültig löschen'],
                'categories'=>['Manage categories','Kategorien verwalten'], 'customFields'=>['Manage custom fields','Benutzerdefinierte Felder verwalten'],
            ]],
            ['Editor and Workspace','Editor und Arbeitsbereich',[
                'editor:design'=>['Edit layouts and styles','Layouts und Gestaltung bearbeiten'],
                'workspace:reorder'=>['Move modules','Module verschieben'], 'workspace:modules'=>['Add, duplicate and remove modules','Module hinzufügen, duplizieren und entfernen'],
                'workspace:design'=>['Change advanced design','Erweiterte Gestaltung ändern'], 'workspace:formatting'=>['Format text','Text formatieren'],
                'workspace:imageAdjustments'=>['Adjust image appearance','Bilddarstellung anpassen'], 'workspace:layouts'=>['Use layouts and patterns','Layouts und Vorlagen verwenden'],
                'workspace:navigation'=>['Show editor navigation','Editor-Navigation anzeigen'], 'workspace:wireframe'=>['Show wireframe','Drahtmodell anzeigen'],
                'workspace:metadata'=>['Show page details controls','Seitendetails anzeigen'], 'workspace:links'=>['Show link tools','Link-Werkzeuge anzeigen'],
                'workspace:history'=>['Use editing history','Bearbeitungsverlauf verwenden'], 'workspace:autosave'=>['Use autosave','Automatisch speichern'],
                'workspace:fullscreen'=>['Use full screen','Vollbild verwenden'], 'workspace:globalStyles'=>['Edit global styles','Globale Stile bearbeiten'],
                'workspace:publishing'=>['Use publishing controls','Veröffentlichungsfunktionen verwenden'], 'workspace:moduleTools'=>['Show module tools','Modulwerkzeuge anzeigen'],
                'workspace:devices'=>['Preview device sizes','Gerätegrößen anzeigen'], 'workspace:help'=>['Show editor help','Editor-Hilfe anzeigen'],
                'compose'=>['Import module layouts','Modul-Layouts importieren'],
            ]],
            ['Media','Medien',[
                'media'=>['Browse the media library','Mediathek ansehen'], 'uploadMedia'=>['Upload media','Medien hochladen'],
                'editMedia'=>['Edit media details','Mediendetails bearbeiten'], 'downloadMedia'=>['Download media','Medien herunterladen'],
                'optimizeMedia'=>['Optimize images','Bilder optimieren'], 'deleteMedia'=>['Delete media permanently','Medien endgültig löschen'],
                'mediaLinks'=>['Replace shared media links','Gemeinsame Medienlinks ersetzen'], 'audio'=>['Manage public audio','Öffentliche Audiodateien verwalten'],
            ]],
            ['Website and plugins','Website und Plugins',[
                'siteDesign'=>['Manage website design','Website-Design verwalten'], 'siteOptions'=>['Manage Care Options','Care Options verwalten'],
                'siteCode'=>['Publish custom website code','Eigenen Website-Code veröffentlichen'],
                'menus'=>['Manage navigation menus','Navigation verwalten'], 'starter'=>['Manage starter content','Starter-Inhalte verwalten'],
                'plugins'=>['Manage plugin activation','Plugins aktivieren und deaktivieren'], 'announcements'=>['Manage announcements','Ankündigungen verwalten'],
                'forms'=>['Manage contact forms and inbox','Kontaktformulare und Posteingang verwalten'], 'booking'=>['Manage online booking','Online-Termine verwalten'],
                'newsletter'=>['Set up newsletter signup','Newsletter-Anmeldung einrichten'], 'cookieConsent'=>['Set up cookie consent','Cookie-Einwilligung einrichten'],
                'googleSheets'=>['Connect Google Sheets','Google Tabellen verbinden'], 'googleMaps'=>['Set up Google Maps','Google Maps einrichten'],
                'connections'=>['Manage AI and frontend connections','KI- und Frontend-Verbindungen verwalten'], 'supportEmail'=>['View support email settings','Support-E-Mail-Einstellungen ansehen'],
            ]],
            ['Administration','Verwaltung',[
                'access'=>['Open Team access','Teamzugriff öffnen'], 'accounts'=>['Manage accounts and invitations','Konten und Einladungen verwalten'],
                'security'=>['Manage personal sign-in security','Persönliche Anmeldesicherheit verwalten'], 'backups'=>['Download private backups','Private Sicherungen herunterladen'],
                'siteSettings'=>['Manage website settings','Website-Einstellungen verwalten'], 'sessionPolicy'=>['Set sign-in duration','Anmeldedauer einstellen'],
                'siteIcon'=>['Manage website icon','Website-Icon verwalten'], 'releases'=>['View published releases','Veröffentlichungen ansehen'],
                'restoreRelease'=>['Restore a published release','Veröffentlichung wiederherstellen'], 'cache'=>['Refresh the publication cache','Veröffentlichungs-Cache erneuern'],
                'support'=>['Use support tickets','Supportanfragen verwenden'],
            ]],
        ];
        $plugins = [];
        foreach (Plugins::catalog() as $id=>$plugin) {
            $plugins['plugin:'.$id] = [$plugin['name'],$plugin['nameDe']];
        }
        $groups[] = ['Individual plugin activation','Einzelne Plugins aktivieren',$plugins];
        $modules = [];
        foreach (PageBuilder::catalog()['modules'] as $id=>$module) {
            if (empty($module['internal'])) $modules['module:'.$id] = [$module['label']['en'],$module['label']['de']];
        }
        $groups[] = ['Builder modules','Builder-Module',$modules];
        return $groups;
    }

    public static function editorDefaults(string $role): array
    {
        $defaults = array_fill_keys(EditorAccess::KEYS,$role==='admin');
        return $role==='admin' ? $defaults : array_replace($defaults,[
            'text'=>true,'images'=>true,'publish'=>$role==='editor'||$role==='author','posts'=>$role==='author',
        ]);
    }

    public static function overrides(array $account): array
    {
        $values = [];
        foreach ($account['editorPermissions']??[] as $key=>$enabled) $values['editor:'.$key] = $enabled;
        foreach ($account['workspaceRules']??[] as $key=>$enabled) $values['workspace:'.$key] = $enabled;
        return $values;
    }

    public static function enabled(array $account, string $key): bool
    {
        $role = $account['role']??'editor';
        if (in_array($key,self::PROTECTED,true) && !empty($account['accessOwner'])) return true;
        if (array_key_exists($key,$account['accessPolicy']??[])) return $account['accessPolicy'][$key]===true;
        if (str_starts_with($key,'editor:')) {
            $name = substr($key,7);
            return $account['editorPermissions'][$name]??self::editorDefaults($role)[$name]??false;
        }
        if (str_starts_with($key,'workspace:')) return $account['workspaceRules'][substr($key,10)]??true;
        if (self::defaultsToAdmin($key)) return $role==='admin';
        if (str_starts_with($key,'module:')) return true;
        return match ($key) {
            'pages','events'=>$role!=='author',
            'trashContent','restoreContent','publishFromList'=>self::enabled($account,'editor:design'),
            'createPages','createArticles','articles','trash','media',
            'uploadMedia','editMedia','downloadMedia','optimizeMedia','audio','announcements','security','support'=>true,
            default=>false,
        };
    }

    public static function values(array $account): array
    {
        $values = [];
        foreach (self::groups() as [,, $options]) {
            foreach ($options as $key=>$_) $values[$key] = self::enabled($account,$key);
        }
        return $values;
    }

    public static function modules(array $account): array
    {
        $allowed = [];
        foreach (PageBuilder::catalog()['modules'] as $id=>$_) $allowed[$id] = self::enabled($account,'module:'.$id);
        return $allowed;
    }

    public static function contentFeature(array $page): string
    {
        if (Plugins::isEvent($page)||!empty($page['eventArchive'])) return 'events';
        return in_array($page['kind']??'',['article','archive'],true)?'articles':'pages';
    }

    public static function canCreate(array $account, array $site, string $feature): bool
    {
        $action = $feature==='pages'?'createPages':'createArticles';
        if (!self::enabled($account,$feature)||!self::enabled($account,$action)) return false;
        if (self::enabled($account,'editor:design')&&self::enabled($account,'workspace:modules')) return true;
        return $feature==='articles'&&self::enabled($account,'editor:posts')&&(PageBuilder::enabled()||isset($site['packageVersion']));
    }

    public static function assertModules(array $account, array $new, array $previous = []): void
    {
        $denied = [];
        foreach ($account['accessPolicy']??[] as $key=>$enabled) {
            if (!$enabled&&str_starts_with($key,'module:')) $denied[] = substr($key,7);
        }
        if (!$denied) return;
        $collect = static function (array $nodes, callable $walk) use ($denied): array {
            $found = [];
            foreach ($nodes as $node) {
                $type = $node['module']??match ($node['tag']??'') {
                    'h1','h2','h3','h4','h5','h6'=>'heading','p'=>'paragraph','img'=>'image','hr'=>'divider','section'=>'section',default=>'',
                };
                if (in_array($type,$denied,true)) $found[$node['id']] = $type;
                $found += $walk($node['children']??[],$walk);
            }
            return $found;
        };
        $old = $collect($previous['nodes']??[],$collect);
        foreach ($collect($new['nodes']??[],$collect) as $id=>$type) {
            if (($old[$id]??null)!==$type) throw new \InvalidArgumentException('This module is unavailable for your account.');
        }
    }
}
