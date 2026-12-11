<?php
declare(strict_types=1);
namespace CarePlugin\Events;
use CareFile\{Renderer,SiteOptions,Plugins};

final class Plugin
{
    public static function manifest(): array {return ['name'=>'Events','nameDe'=>'Veranstaltungen','version'=>'1.0.0','description'=>'Events, featured images, dates and times, and automatic category archives.','descriptionDe'=>'Veranstaltungen mit Bildern, Datum, Uhrzeit und automatischer Archivierung.'];}
    public static function categories(): array {return ['event-general'=>'Events'];}
    public static function install(array $site): array
    {
        $site['categories']=SiteOptions::defaults($site)['categories']+self::categories();
        $eventCategories=array_keys(array_filter($site['categories'],static fn($key)=>str_starts_with($key,'event-'),ARRAY_FILTER_USE_KEY));
        $keys=array_column($site['customFields']??[],'key');
        foreach(['event_date'=>['Closing date','date'],'event_start_date'=>['Start date','date'],'event_opening_date'=>['Opening date','date'],'event_start_time'=>['Opening time','time'],'event_end_time'=>['Closing time','time'],'event_location'=>['Venue','text'],'event_address'=>['Address','text'],'event_website'=>['Event website','url']] as $key=>[$label,$type]){
            if(in_array($key,$keys,true)){
                foreach($site['customFields'] as &$field)if($field['key']===$key){$field['plugin']='events';$field['categories']=array_values(array_unique(array_merge($field['categories'],$eventCategories)));if($type==='time')$field['type']='time';}unset($field);continue;
            }
            $site['customFields'][]=['plugin'=>'events','key'=>$key,'label'=>$label,'type'=>$type,'options'=>[],'categories'=>$eventCategories,'required'=>$key==='event_date','help'=>$key==='event_end_time'?'Local time in the website time zone. Leave empty to archive at the end of the closing day.':''];
        }
        $now=gmdate('c');
        foreach(SiteOptions::languages($site) as $locale){
            $en=str_starts_with($locale,'en');$id=$en?'care-events-en':'care-events-de';$path=$en&&count(SiteOptions::languages($site))>1?'/en/events/':'/events/';
            if(isset($site['pages'][$id]))continue;
            foreach($site['pages'] as $p)if($p['path']===$path)throw new \InvalidArgumentException('The Events plugin needs '.$path.'. Move the existing page to another address first.');
            $site['pages'][$id]=['id'=>$id,'carePlugin'=>'events','eventArchive'=>true,'path'=>$path,'title'=>$en?'Upcoming Events':'Kommende Veranstaltungen','seoTitle'=>'','description'=>'','kind'=>'page','locale'=>$locale,'content'=>'','footer'=>'','translationKey'=>'care-events','wasPublished'=>true,'version'=>1,'updatedAt'=>$now,'publishedAt'=>$now];
        }
        return $site;
    }
    public static function end(array $page,array $site): ?\DateTimeImmutable
    {
        $f=$page['fields']??[];$date=$f['event_date']??'';$time=($f['event_end_time']??'')?:'23:59';
        $zone=new \DateTimeZone($site['timezone']??'Europe/Vienna');
        $end=\DateTimeImmutable::createFromFormat('!Y-m-d H:i',$date.' '.$time,$zone);
        return $end&&$end->format('Y-m-d H:i')===$date.' '.$time?((($f['event_end_time']??'')==='')?$end->setTime(23,59,59):$end):null;
    }
    public static function finished(array $page,array $site,?\DateTimeImmutable $now=null): bool
    {
        $end=self::end($page,$site);return $end!==null&&($now??new \DateTimeImmutable())>$end;
    }
    public static function time(string $time,array $site): string
    {
        if(!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$time))return '';
        $d=\DateTimeImmutable::createFromFormat('!H:i',$time);
        return ($site['time_format']??'H:i')==='g:i a'?$d->format('g:i a'):$d->format('H:i').' Uhr';
    }
    private static function date(string $date,bool $en): string
    {
        $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);return $d?$d->format($en?'d F Y':'d.m.Y'):'';
    }
    /** Description and image groups are separate so the event link always precedes media. */
    private static function content(string $html): array
    {
        $dom=new \DOMDocument();$previous=libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><html><body>'.$html.'</body></html>',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);libxml_clear_errors();libxml_use_internal_errors($previous);
        $xp=new \DOMXPath($dom);$media='';
        foreach(iterator_to_array($xp->query('//figure[not(ancestor::figure)] | //img[not(ancestor::figure)]')) as $image){$media.=$dom->saveHTML($image);$image->parentNode->removeChild($image);}
        $body='';foreach($dom->getElementsByTagName('body')->item(0)->childNodes as $node)$body.=$dom->saveHTML($node);
        return [$body,$media];
    }
    public static function detail(array $page,array $site): string
    {
        $e=Renderer::escape(...);$en=str_starts_with($page['locale'],'en');$f=$page['fields']??[];
        [$body,$media]=self::content($page['content']);
        $html='<article class="care-event-row"><h2>'.$e($page['title']).'</h2>';
        $address=implode(' · ',array_filter([$f['event_location']??'',$f['event_address']??'']));if($address!=='')$html.='<p>'.$e($address).'</p>';
        foreach([[$en?'Opening':'Beginn',$f['event_opening_date']??$f['event_start_date']??'',$f['event_start_time']??''],[$en?'Ends':'Ende',$f['event_date']??'',$f['event_end_time']??'']] as [$label,$date,$time]){
            if($date==='')$date=$f['event_date']??'';
            $html.='<p class="care-event-time">'.$label.': '.$e(self::date($date,$en)).($time!==''?'<br>'.$e(self::time($time,$site)):'').'</p>';
        }
        $html.='<div class="care-event-description">'.$body.'</div>';
        if(($f['event_website']??'')!=='')$html.='<a class="care-event-link" href="'.$e($f['event_website']).'" target="_blank" rel="noopener noreferrer">'.($en?'Visit event website':'Zur Veranstaltung').'<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 12h16M14 6l6 6-6 6"/></svg></a>';
        if($media==='')$media=($page['featuredImage']??'')!==''?'<img src="'.$e($page['featuredImage']).'" alt="'.$e($page['featuredAlt']??'').'" loading="lazy">':'';
        return $html.'<div class="care-event-media">'.$media.'</div></article>';
    }
    public static function listing(array $page,array $site,?\DateTimeImmutable $now=null): string
    {
        $e=Renderer::escape(...);$en=str_starts_with($page['locale'],'en');$upcoming=[];$past=[];
        foreach($site['pages'] as $item){if(!Plugins::isEvent($item)||isset($item['trashedAt'])||empty($item['wasPublished'])||$item['locale']!==$page['locale'])continue;if(self::finished($item,$site,$now))$past[$item['category']][]=$item;else $upcoming[]=$item;}
        usort($upcoming,fn($a,$b)=>strcmp($a['fields']['event_date']??'',$b['fields']['event_date']??''));
        $html='<section id="main" class="care-events" data-care-events><div class="care-events-upcoming"><h1>'.$e($page['title']).'</h1><p class="care-events-empty"'.($upcoming?' hidden':'').'>'.($en?'No upcoming events at the moment.':'Derzeit keine kommenden Veranstaltungen.').'</p><div data-upcoming-events>';
        foreach($upcoming as $item)$html.='<div data-event-ends="'.(self::end($item,$site)?->getTimestamp()??0).'" data-event-category="'.$e($item['category']).'" data-event-title="'.$e($item['title']).'" data-event-year="'.$e(substr($item['fields']['event_date']??'',0,4)).'">'.self::detail($item,$site).'</div>';
        $html.='</div></div>';
        $categories=SiteOptions::defaults($site)['categories'];foreach(array_unique(array_merge(array_keys(array_filter($categories,static fn($key)=>str_starts_with($key,'event-'),ARRAY_FILTER_USE_KEY)),array_keys($past))) as $category){
            $items=$past[$category]??[];usort($items,fn($a,$b)=>strcmp($b['fields']['event_date']??'',$a['fields']['event_date']??''));
            $name=$categories[$category]??$category;if(is_array($name))$name=$name['name']??$category;
            $html.='<section data-event-archive="'.$e($category).'"'.(!$items?' hidden':'').'><h2>'.$e($name).'</h2><ul>';
            foreach($items as $item)$html.='<li>'.$e(substr($item['fields']['event_date']??'',0,4).' · '.$item['title']).'</li>';
            $html.='</ul></section>';
        }
        return $html.'</section>';
    }
}
