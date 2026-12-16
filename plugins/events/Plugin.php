<?php
declare(strict_types=1);
namespace CarePlugin\Events;
use CareFile\{Renderer,SiteOptions,Plugins,Languages};

final class Plugin
{
    public static function manifest(): array {return ['name'=>'Events','nameDe'=>'Veranstaltungen','version'=>'1.1.0','description'=>'Events with descriptions, featured images, dates, times and venue details.','descriptionDe'=>'Veranstaltungen mit Beschreibung, Beitragsbild, Datum, Uhrzeit und Veranstaltungsort.'];}
    public static function categories(): array {return ['event-general'=>'Events'];}
    public static function install(array $site): array
    {
        $site['categories']=SiteOptions::defaults($site)['categories']+self::categories();
        $eventCategories=array_keys(array_filter($site['categories'],static fn($key)=>str_starts_with($key,'event-'),ARRAY_FILTER_USE_KEY));
        $keys=array_column($site['customFields']??[],'key');
        foreach(['event_date'=>['Closing date','date'],'event_start_date'=>['Start date','date'],'event_opening_date'=>['Opening date','date'],'event_start_time'=>['Opening time','time'],'event_end_time'=>['Closing time','time'],'event_location'=>['Venue','text'],'event_address'=>['Address','text'],'event_website'=>['Event website','url']] as $key=>[$label,$type]){
            if(in_array($key,$keys,true)){
                foreach($site['customFields'] as &$field)if($field['key']===$key){$field['plugin']='events';$field['categories']=array_values(array_unique(array_merge($field['categories'],$eventCategories)));if(in_array($type,['date','time'],true))$field['type']=$type;if($type==='time'&&in_array($field['help']??'',['','Local time in the website time zone. Leave empty to archive at the end of the closing day.'],true))$field['help']='Choose a time using the time picker.';}unset($field);continue;
            }
            $site['customFields'][]=['plugin'=>'events','key'=>$key,'label'=>$label,'type'=>$type,'options'=>[],'categories'=>$eventCategories,'required'=>$key==='event_date','help'=>$type==='time'?'Choose a time using the time picker.':''];
        }
        $now=gmdate('c');
        foreach(SiteOptions::languages($site) as $locale){
            $en=str_starts_with($locale,'en');$id='care-events-'.Languages::code($locale);$path=Languages::prefix($site,$locale).'events/';
            if(isset($site['pages'][$id])){if(in_array($site['pages'][$id]['title'],['Upcoming Events','Kommende Veranstaltungen'],true))$site['pages'][$id]['title']=$en?'Events':'Veranstaltungen';continue;}
            foreach($site['pages'] as $p)if($p['path']===$path)throw new \InvalidArgumentException('The Events plugin needs '.$path.'. Move the existing page to another address first.');
            $site['pages'][$id]=['id'=>$id,'carePlugin'=>'events','eventArchive'=>true,'path'=>$path,'title'=>$en?'Events':'Veranstaltungen','seoTitle'=>'','description'=>'','kind'=>'page','locale'=>$locale,'content'=>'','footer'=>'','translationKey'=>'care-events','wasPublished'=>true,'version'=>1,'updatedAt'=>$now,'publishedAt'=>$now];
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
        $start=($f['event_start_date']??'')?:($f['event_opening_date']??'')?:($f['event_date']??'');
        $opening=$f['event_opening_date']??'';
        $dates=[[$en?'Starts':'Beginn',$start,($opening===''||$opening===$start)?($f['event_start_time']??''):'']];
        if($opening!==''&&$opening!==$start)$dates[]=[$en?'Opening':'Eröffnung',$opening,$f['event_start_time']??''];
        $dates[]=[$en?'Ends':'Ende',$f['event_date']??'',$f['event_end_time']??''];
        foreach($dates as [$label,$date,$time]){
            if($date==='')continue;
            $html.='<p class="care-event-time">'.$label.': '.$e(self::date($date,$en)).($time!==''?'<br>'.$e(self::time($time,$site)):'').'</p>';
        }
        $html.='<div class="care-event-description">'.$body.'</div>';
        if(($f['event_website']??'')!=='')$html.='<a class="care-event-link" href="'.$e($f['event_website']).'" target="_blank" rel="noopener noreferrer">'.($en?'Visit event website':'Zur Veranstaltung').'<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 12h16M14 6l6 6-6 6"/></svg></a>';
        if($media==='')$media=($page['featuredImage']??'')!==''?'<img src="'.$e($page['featuredImage']).'" alt="'.$e($page['featuredAlt']??'').'" loading="lazy">':'';
        return $html.'<div class="care-event-media">'.$media.'</div></article>';
    }
    public static function listing(array $page,array $site,?\DateTimeImmutable $now=null): string
    {
        $e=Renderer::escape(...);$en=str_starts_with($page['locale'],'en');$items=[];
        foreach($site['pages'] as $item)if(Plugins::isEvent($item)&&!isset($item['trashedAt'])&&!empty($item['wasPublished'])&&Languages::same($item['locale'],$page['locale'])&&(empty($page['eventCategory'])||in_array($item['category'],array_merge([$page['eventCategory']],\CareFile\Categories::descendants($site,$page['eventCategory'])),true)))$items[]=$item;
        usort($items,static fn($a,$b)=>strcmp(($a['fields']['event_start_date']??'')?:($a['fields']['event_date']??''),($b['fields']['event_start_date']??'')?:($b['fields']['event_date']??'')));
        $html='<section id="main" class="care-events"><div class="care-events-upcoming"><h1>'.$e($page['title']).'</h1>';
        if(!$items)$html.='<p class="care-events-empty">'.($en?'No events at the moment.':'Derzeit keine Veranstaltungen.').'</p>';
        foreach($items as $item)$html.=self::detail($item,$site);
        return $html.'</div></section>';
    }
}
