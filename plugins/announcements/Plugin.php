<?php
declare(strict_types=1);
namespace CarePlugin\Announcements;
final class Plugin
{
    public static function manifest(): array {return ['name'=>'Announcements','nameDe'=>'Ankündigungen','version'=>'1.0.0','description'=>'Closure notices, homepage banners and optional first-visit popups.','descriptionDe'=>'Schließtage, Hinweise auf der Startseite und optionale Pop-ups.'];}
    public static function install(array $site): array
    {
        $site['announcements']??=(new \App\Service\AnnouncementSettings('unused'))->defaults();
        return $site;
    }
    public static function render(array $site,string $lang): string
    {
        return \CareFile\Plugins::enabled($site,'announcements')?\CareFile\Renderer::announcement($site['announcements'][$lang]??[],$lang==='en'):'';
    }
}
