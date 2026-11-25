<?php
declare(strict_types=1);

namespace CareFile;

use App\Service\SiteSettings;

final class SiteOptions
{
    public static function formatDate(array $site,string $value,bool $time=false): string
    {
        return (new \DateTimeImmutable($value))->setTimezone(new \DateTimeZone($site['timezone']??'Europe/Vienna'))
            ->format(($site['date_format']??'d M Y').($time?' '.($site['time_format']??'H:i'):''));
    }
    public static function defaults(array $site): array
    {
        return $site + ['tagline'=>'','favicon'=>'','language'=>'de-AT','timezone'=>'Europe/Vienna','date_format'=>'d.m.Y','time_format'=>'H:i',
            'homepage'=>'theme','home_de'=>'','home_en'=>'','posts_per_page'=>9,'discourage_indexing'=>true,
            'categories'=>['practice'=>'Practice / Praxis','planning'=>'Planning / Planung'],'default_category'=>'practice'];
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
        $values = ['homepage'=>$homepage,'posts_per_page'=>$limit,'discourage_indexing'=>($input['discourage_indexing']??'')==='1'];
        foreach (['de','en'] as $lang) {
            $id = Store::field($input,'home_'.$lang,40);
            $page = $live['pages'][$id] ?? null;
            if ($homepage==='static' && $id!=='' && (!$page || $page['locale']!==$lang.'-AT' || $page['kind']!=='page')) {
                throw new \InvalidArgumentException('Select a published page of the matching language.');
            }
            $values['home_'.$lang] = $id;
        }
        if ($homepage==='static' && $values['home_de']==='' && $values['home_en']==='') throw new \InvalidArgumentException('Select at least one published homepage.');
        return $values;
    }

    private static function writing(array $input): array
    {
        $categories = [];
        foreach (preg_split('/\R/',Store::field($input,'categories',6000,true)) as $line) {
            if (trim($line)==='') continue;
            [$slug,$label] = array_map('trim',array_pad(explode('|',$line,2),2,''));
            if (!preg_match('/^[a-z0-9][a-z0-9-]{0,59}$/D',$slug) || $label==='' || mb_strlen($label)>100 || isset($categories[$slug])) {
                throw new \InvalidArgumentException('Use a unique lowercase slug and label, separated by |.');
            }
            $categories[$slug] = $label;
        }
        $default = Store::field($input,'default_category',60,true);
        if (!isset($categories[$default]) || count($categories)>30) throw new \InvalidArgumentException('Choose an existing default category, with at most 30 categories.');
        return ['categories'=>$categories,'default_category'=>$default];
    }
}
