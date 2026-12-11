<?php
declare(strict_types=1);

namespace CareFile;

use App\Service\SiteSettings;

final class SiteOptions
{
    public static function languages(array $site): array
    {
        if(isset($site['contentLanguages']))return $site['contentLanguages'];
        $languages=[];
        foreach($site['pages']??[] as $page)if(empty($page['blankStarter'])&&!isset($page['trashedAt']))$languages[str_starts_with($page['locale'],'en')?'en-AT':'de-AT']=true;
        return array_keys($languages)?:[str_starts_with($site['language']??'de','en')?'en-AT':'de-AT'];
    }

    public static function languageInput(mixed $value): array
    {
        if(!is_array($value)||!array_is_list($value)||!$value||count($value)>2||array_diff($value,['de-AT','en-AT'])||count(array_unique($value))!==count($value))throw new \InvalidArgumentException('Choose German, English or both website languages.');
        return count($value)===2?['de-AT','en-AT']:$value;
    }

    public static function homeLanguage(array $site,string $path='/'): string
    {
        $languages=self::languages($site);
        return count($languages)===1?substr($languages[0],0,2):($path==='/en/'?'en':'de');
    }
    public static function formatDate(array $site,string $value,bool $time=false): string
    {
        return (new \DateTimeImmutable($value))->setTimezone(new \DateTimeZone($site['timezone']??'Europe/Vienna'))
            ->format(($site['date_format']??'d M Y').($time?' '.($site['time_format']??'H:i'):''));
    }
    public static function defaults(array $site): array
    {
        return $site + ['tagline'=>'','favicon'=>'','language'=>'de-AT','timezone'=>'Europe/Vienna','date_format'=>'d.m.Y','time_format'=>'H:i',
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
        $input['week_start'] = '1';
        $options = new SiteSettings(new \App\Service\PrivateSettings(dirname(__DIR__,2)),'http://localhost');
        $values = $options->validateGeneral($input);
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
        $languages=isset($input['website_languages'])?self::languageInput(match($input['website_languages']){'de'=>['de-AT'],'en'=>['en-AT'],'de,en'=>['de-AT','en-AT'],default=>[]}):self::languages($live);
        $values = ['homepage'=>$homepage,'contentLanguages'=>$languages,'posts_per_page'=>$limit,'discourage_indexing'=>($input['discourage_indexing']??'')==='1'];
        if(count($languages)===1)$values['language']=$languages[0];
        foreach (['de','en'] as $lang) {
            if(!in_array($lang.'-AT',$languages,true)){$values['home_'.$lang]='';continue;}
            $id = Store::field($input,'home_'.$lang,40);
            $page = $live['pages'][$id] ?? null;
            if ($homepage==='static' && $id!=='' && (!$page || $page['locale']!==$lang.'-AT' || $page['kind']!=='page')) {
                throw new \InvalidArgumentException('Select a published page of the matching language.');
            }
            $values['home_'.$lang] = $id;
        }
        if ($homepage==='static')foreach($languages as $locale)if($values['home_'.substr($locale,0,2)]==='')throw new \InvalidArgumentException('Select a published homepage for each enabled website language.');
        return $values;
    }

    private static function writing(array $input): array
    {
        return [];
    }
}
