<?php
declare(strict_types=1);

namespace CareFile;

use App\Service\SiteSettings;

final class SiteOptions
{
    public static function languages(array $site): array
    {
        return Languages::active($site);
    }
    public static function languageInput(mixed $value): array {return Languages::input($value);}
    public static function homeLanguage(array $site,string $path='/'): string {return Languages::code(Languages::atPath($site,$path));}

    public static function formatDate(array $site,string $value,bool $time=false): string
    {
        return (new \DateTimeImmutable($value))->setTimezone(new \DateTimeZone($site['timezone']??'Europe/Vienna'))
            ->format(($site['date_format']??'d M Y').($time?' '.($site['time_format']??'H:i'):''));
    }
    public static function defaults(array $site): array
    {
        foreach(Languages::configured($site) as $language)$site['home_'.Languages::code($language)]??='';
        return $site + ['tagline'=>'','favicon'=>'','admin_language'=>'en','language'=>'de-AT','timezone'=>'Europe/Vienna','date_format'=>'d.m.Y','time_format'=>'H:i',
            'homepage'=>'theme','home_de'=>'','home_en'=>'','posts_per_page'=>9,'discourage_indexing'=>true,
            'categories'=>['uncategorized'=>'Uncategorized'],'default_category'=>'uncategorized'];
    }

    public static function readInput(string $section,array $input,array $live,array $images): array
    {
        return match ($section) {
            'general'=>self::general($input,$images,$live),
            'reading'=>self::reading($input,$live),
            'writing'=>self::writing($input),
        };
    }

    private static function general(array $input,array $images,array $live): array
    {
        $adminLanguage=$input['admin_language']??$live['admin_language']??'en';
        if (!\App\Service\AdminTranslations::supported($adminLanguage)) throw new \InvalidArgumentException('Unsupported dashboard language.');
        unset($input['admin_language']);
        $input['week_start'] = '1';
        $options = new SiteSettings(new \App\Service\PrivateSettings(dirname(__DIR__,2)),'http://localhost');
        $values = $options->validateGeneral($input);
        $values['admin_language']=$adminLanguage;
        $icon = Store::field($input,'favicon',300);
        if ($icon!=='' && $icon!==($live['favicon']??'') && !isset($images[$icon])) throw new \InvalidArgumentException('Choose a website icon from the media library.');
        unset($values['week_start']);
        $values['origin'] = $values['public_url'];
        $values['name'] = $values['title'];
        $values['favicon'] = $icon;
        unset($values['title'],$values['public_url']);
        return $values;
    }

    private static function reading(array $input,array $live): array
    {
        $homepage = Store::field($input,'homepage',10,true);
        $limit = filter_var($input['posts_per_page']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>50]]);
        if (!in_array($homepage,['theme','static','posts'],true) || $limit===false) throw new \InvalidArgumentException('Choose a homepage and between 1 and 50 articles per page.');
        $languages=self::languages($live);
        $values = ['homepage'=>$homepage,'contentLanguages'=>Languages::configured($live),'posts_per_page'=>$limit,'discourage_indexing'=>($input['discourage_indexing']??'')==='1'];
        if(count($languages)===1)$values['language']=$languages[0];
        foreach ($languages as $locale) {
            $lang=Languages::code($locale);$id=Store::field($input,'home_'.$lang,40);
            $page=$live['pages'][$id]??null;
            if($homepage==='static'&&(!$page||!Languages::same($page['locale'],$locale)||$page['kind']!=='page'))throw new \InvalidArgumentException('Select a published homepage for each enabled website language.');
            $values['home_'.$lang]=$id;
        }
        return $values;
    }

    private static function writing(array $input): array
    {
        return [];
    }
}
