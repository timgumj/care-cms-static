<?php
declare(strict_types=1);

namespace CareFile;

/** Custom post fields (like ACF): definitions live in site['customFields'], values in each article's 'fields'. */
final class Fields
{
    public const TYPES = ['text','textarea','number','integer','date','time','datetime','date_span','url','link','image','gallery','files','boolean','select','multiple','radio','email','phone','details','items','related','list','tags','table','color','icon','range','directory','video'];
    public const MAX_FIELDS = 60;

    public static function presets(): array {return json_decode(file_get_contents(dirname(__DIR__,2).'/resources/editor/content-detail-presets.json'),true);}

    /** VITA provides ready-made definitions; no page text or values are replaced. */
    public static function withVitaDetails(array $site): array {
        if(Store::starterOf($site)!=='vita'||!empty($site['vitaDetailsVersion']))return $site;
        $keys=array_column($site['customFields']??[],'key');
        foreach(self::presets() as $field)if(!in_array($field['key'],$keys,true)&&count($site['customFields']??[])<self::MAX_FIELDS){
            $site['customFields'][]=$field+['categories'=>[]];
        }
        $site['vitaDetailsVersion']=1;return $site;
    }

    public static function all(array $site): array
    {
        return array_values(array_filter($site['customFields'] ?? [], static fn($f):bool=>is_array($f)&&(($f['plugin']??'')!=='events'||Plugins::enabled($site,'events'))));
    }

    public static function find(array $site, string $key): ?array
    {
        foreach (self::all($site) as $field) if ($field['key'] === $key) return $field;
        return null;
    }

    /** Fields that apply to a category: those with no category limit, or limited to it or one of its parents. */
    public static function applicable(array $site, string $category, string $kind = 'article'): array
    {
        $chain = [];
        $meta = $site['categoryMeta'] ?? [];
        for ($slug = $category, $i = 0; $slug !== '' && $i <= Categories::MAX_DEPTH; $i++, $slug = (string) ($meta[$slug]['parent'] ?? '')) $chain[] = $slug;
        return array_values(array_filter(self::all($site), static fn(array $f): bool => ($f['plugin']??'')==='events'?($kind==='article'&&str_starts_with($category,'event-')):(in_array($kind==='article'&&str_starts_with($category,'event-')?'event':$kind,$f['targets']??['article','event'],true)&&($kind==='page'||!($f['categories']??[]) || array_intersect($f['categories'], $chain)))));
    }

    /** Create or update a definition (the key of an existing field cannot change). */
    public static function save(array &$site, ?string $current, string $label, string $key, string $type, string $options, array $categories, bool $required, string $help, array $settings = []): string
    {
        $fields = $site['customFields']??[];
        $label = trim($label);
        if ($label === '' || mb_strlen($label) > 80) throw new \InvalidArgumentException(self::message('Enter a field label of up to 80 characters.'));
        $key = $current ?? ($key === '' ? self::slugify($label) : self::slugify($key));
        if (!preg_match('/^[a-z][a-z0-9_]{0,39}$/D', $key)) throw new \InvalidArgumentException(self::message('Use a key that starts with a letter, with lowercase letters, numbers and underscores.'));
        if (!in_array($type, self::TYPES, true)) throw new \InvalidArgumentException(self::message('Choose a field type.'));
        if ($current === null && in_array($key,array_column($fields,'key'),true)) throw new \InvalidArgumentException(self::message('This key is already used by another field.'));
        if ($current === null && count($fields) >= self::MAX_FIELDS) throw new \InvalidArgumentException('You can have up to '.self::MAX_FIELDS.' custom fields.');
        $choices = [];
        if (in_array($type,['select','multiple','radio'],true)) {
            foreach (preg_split('/\R/u', $options) ?: [] as $line) if (trim($line) !== '' && mb_strlen(trim($line)) <= 80) $choices[trim($line)] = true;
            $choices = array_map('strval',array_keys($choices));
            if (!$choices || count($choices) > 100) throw new \InvalidArgumentException(self::message('Add between 1 and 100 choices, one per line.'));
        }
        $known = SiteOptions::defaults($site)['categories'];
        $categories = array_values(array_unique(array_filter($categories, static fn($c): bool => is_string($c) && isset($known[$c]))));
        $settings = self::settings($settings, $type);
        $definition = ['key'=>$key,'label'=>$label,'type'=>$type,'options'=>$choices,'categories'=>$categories,'required'=>$required,'help'=>mb_substr(trim($help), 0, 200)] + $settings;
        if($current!==null&&($previous=self::find($site,$current))&&isset($previous['plugin']))$definition['plugin']=$previous['plugin'];
        $found = false;
        foreach ($fields as $i=>$field) if ($field['key'] === $key) { $fields[$i] = $definition; $found = true; }
        if ($current !== null && !$found) throw new \OutOfBoundsException('Field not found.');
        if (!$found) $fields[] = $definition;
        self::validateConditions($fields);
        if($current!==null)foreach($site['pages']??[] as $page)if(array_key_exists($key,$page['fields']??[])&&!self::empty($page['fields'][$key]))self::cleanValue($definition,$page['fields'][$key],$site,false,$page['fields'][$key]);
        $site['customFields'] = $fields;
        return $key;
    }

    public static function remove(array &$site, array $keys): int
    {
        $before = $site['customFields']??[];
        $remaining=array_values(array_filter($site['customFields']??[], static fn(array $f): bool => !in_array($f['key'], $keys, true)));
        self::validateConditions($remaining);
        $site['customFields'] = $remaining;
        return count($before) - count($site['customFields']);
    }

    /** When a category is renamed or deleted, keep field limits pointing at real categories. */
    public static function renameCategory(array &$site, string $from, ?string $to): void
    {
        foreach ($site['customFields'] ?? [] as $i=>$field) {
            $list = [];
            foreach ($field['categories'] ?? [] as $slug) if ($slug !== $from) $list[] = $slug; elseif ($to !== null) $list[] = $to;
            if ($field['categories'] && !$list) throw new \InvalidArgumentException('Reassign or remove the '.$field['label'].' field before deleting its last category.');
            $site['customFields'][$i]['categories'] = array_values(array_unique($list));
        }
    }

    /** Conditions refer to sibling keys. Hidden values are retained, never silently erased. */
    public static function visible(array $field, array $values): bool
    {
        $condition=$field['when']??null;
        if (!$condition) return true;
        $value=$values[$condition['key']]??'';
        return match($condition['test']) {
            'filled'=>!self::empty($value), 'empty'=>self::empty($value),
            'not'=>is_scalar($value)&&(string)$value!==(string)$condition['value'],
            default=>is_array($value)?in_array($condition['value'],$value,true):(string)$value===(string)$condition['value'],
        };
    }

    private static function empty(mixed $value): bool { return $value===''||$value===null||$value===[]||$value===false; }

    private static function message(string $english): string {return \App\Service\AdminTranslations::text($english,'',$_SESSION['language']??'en');}

    public static function configuration(string $json): array {
        try{$value=json_decode($json?:'{}',true,32,JSON_THROW_ON_ERROR);}catch(\JsonException){throw new \InvalidArgumentException(self::message('Check the content detail setup.'));}
        if(!is_array($value))throw new \InvalidArgumentException(self::message('Check the content detail setup.'));return $value;
    }

    public static function settings(array $input,string $type,int $depth=0): array
    {
        if ($depth>2) throw new \InvalidArgumentException(self::message('Use no more than three levels of content details.'));
        $out=['targets'=>array_values(array_unique(array_intersect(['page','article','event'],(array)($input['targets']??['article','event'])))),
            'shared'=>($input['shared']??false)===true,'placeholder'=>mb_substr((string)($input['placeholder']??''),0,100)];
        if (!$out['targets']) throw new \InvalidArgumentException(self::message('Choose where this content detail appears.'));
        foreach (['min','max','step'] as $limit) if (isset($input[$limit])&&$input[$limit]!=='') {
            if (!is_numeric($input[$limit])||!is_finite((float)$input[$limit])) throw new \InvalidArgumentException(self::message('Enter a valid field limit.'));
            $out[$limit]=0+$input[$limit];
        }
        if(isset($out['min'],$out['max'])&&$out['min']>$out['max']||isset($out['step'])&&$out['step']<=0)throw new \InvalidArgumentException(self::message('Check the field limits.'));
        foreach(['maxLength'=>5000,'maxItems'=>50] as $limit=>$ceiling) if(isset($input[$limit])&&$input[$limit]!==''){
            $value=filter_var($input[$limit],FILTER_VALIDATE_INT);if($value===false||$value<1||$value>$ceiling)throw new \InvalidArgumentException(self::message('Check the field limits.'));$out[$limit]=$value;
        }
        foreach(['labels','helpLabels','choiceLabels'] as $map)if(isset($input[$map])){
            if(!is_array($input[$map])||array_diff(array_keys($input[$map]),['en','de','es','fr','ar','zh-Hans']))throw new \InvalidArgumentException(self::message('Choose an available interface language.'));
            $out[$map]=[];foreach($input[$map] as $lang=>$text){
                if($map==='choiceLabels'){if(!is_array($text)||count($text)>100)throw new \InvalidArgumentException(self::message('Check the translated choices.'));$out[$map][$lang]=[];foreach($text as $key=>$name){if(!is_string($name)||mb_strlen($name)>100)throw new \InvalidArgumentException(self::message('Check the translated choices.'));$out[$map][$lang][(string)$key]=$name;}}
                else{if(!is_string($text)||mb_strlen($text)>($map==='labels'?80:200))throw new \InvalidArgumentException(self::message('Check the translated field name.'));$out[$map][$lang]=$text;}
            }
        }
        if($type==='directory'){$source=$input['source']??'languages';if(!in_array($source,['languages','timezones','currencies','countries'],true))throw new \InvalidArgumentException(self::message('Choose a shared choice list.'));$out['source']=$source;}
        if(!empty($input['when'])){
            $c=$input['when'];if(!is_array($c)||!preg_match('/^[a-z][a-z0-9_]{0,39}$/D',$c['key']??'')||!in_array($c['test']??'',['is','not','filled','empty'],true)||!is_scalar($c['value']??''))throw new \InvalidArgumentException(self::message('Check the display condition.'));
            $out['when']=['key'=>$c['key'],'test'=>$c['test'],'value'=>mb_substr((string)($c['value']??''),0,500)];
        }
        if(in_array($type,['details','items'],true)){
            if(!is_array($input['children']??null)||!count($input['children'])||count($input['children'])>12)throw new \InvalidArgumentException(self::message('Add between 1 and 12 details inside this field.'));
            $out['children']=[];$keys=[];
            foreach($input['children'] as $child){
                if(!is_array($child)||!in_array($child['type']??'',self::TYPES,true)||!preg_match('/^[a-z][a-z0-9_]{0,39}$/D',$child['key']??'')||isset($keys[$child['key']])||!is_string($child['label']??null)||trim($child['label'])===''||mb_strlen($child['label'])>80)throw new \InvalidArgumentException(self::message('Give each detail a unique key, name and type.'));
                $keys[$child['key']]=true;$options=array_values(array_unique(array_filter((array)($child['options']??[]),fn($v)=>is_string($v)&&$v!==''&&mb_strlen($v)<=80)));
                if(count($options)>100||in_array($child['type'],['select','multiple','radio'],true)&&!$options)throw new \InvalidArgumentException(self::message('Add choices for this detail.'));
                $out['children'][]=['key'=>$child['key'],'label'=>trim($child['label']),'type'=>$child['type'],'required'=>($child['required']??false)===true,'help'=>mb_substr((string)($child['help']??''),0,200),'options'=>$options]+self::settings($child,$child['type'],$depth+1);
            }
            self::validateConditions($out['children']);
        }
        return $out;
    }

    private static function validateConditions(array $fields): void
    {
        $map=array_column($fields,null,'key');
        foreach($fields as $field){$seen=[];$next=$field;while(isset($next['when'])){$key=$next['when']['key'];if(!isset($map[$key])||isset($seen[$key])||$key===$field['key'])throw new \InvalidArgumentException(self::message('Display conditions must use existing details without a loop.'));$seen[$key]=true;$next=$map[$key];}}
    }

    public static function clean(array $site,string $category,mixed $input,array $existing,bool $require=true,string $kind='article'): array
    {
        if(!is_array($input))throw new \InvalidArgumentException(self::message('Invalid custom fields.'));
        $definitions=self::applicable($site,$category,$kind);$known=array_column($definitions,null,'key');
        foreach($input as $key=>$value)if(!isset($known[$key])&&(!array_key_exists($key,$existing)||$existing[$key]!==$value))throw new \InvalidArgumentException(self::message('This content detail is not available here.'));
        $values=self::cleanSet($definitions,$input,$existing,$site,$require);
        if($require&&$kind==='article'&&str_starts_with($category,'event-')){
            $start=($values['event_start_date']??'')?:($values['event_opening_date']??'');$end=$values['event_date']??'';
            if($start!==''&&$end!==''&&($end<$start||$end===$start&&!empty($values['event_start_time'])&&!empty($values['event_end_time'])&&$values['event_end_time']<$values['event_start_time']))throw new \InvalidArgumentException(self::message('The event must end after it starts.'));
        }
        return $values;
    }

    private static function cleanSet(array $definitions,array $input,array $existing,array $site,bool $require): array
    {
        $values=$existing;$combined=array_replace($existing,$input);
        foreach($definitions as $f){$key=$f['key'];if(!self::visible($f,$combined))continue;
            if(!array_key_exists($key,$input)&&!array_key_exists($key,$existing)&&(!$require||empty($f['required'])))continue;
            $raw=array_key_exists($key,$input)?$input[$key]:($existing[$key]??'');
            $value=self::cleanValue($f,$raw,$site,$require,$existing[$key]??null);
            if($require&&!empty($f['required'])&&self::empty($value))throw new \InvalidArgumentException(self::message('Complete this required detail.').' '.self::adminName($f,$_SESSION['language']??'en'));
            $values[$key]=$value;
        }
        return $values;
    }

    public static function cleanValue(array $f,mixed $raw,array $site,bool $require=true,mixed $existing=null): mixed
    {
        $type=$f['type'];if($type==='image'&&$raw===$existing&&is_string($raw)&&self::safeUrl($raw))return $raw;$bad=static function()use($f):never{throw new \InvalidArgumentException(self::message('Check this content detail.').' '.self::adminName($f,$_SESSION['language']??'en'));};
        if(in_array($type,['details','items'],true)){
            if($raw==='')$raw=[];if(!is_array($raw))$bad();
            $children=$f['children'];$allowed=array_column($children,'key');
            $cleanRow=function($row,$old=[])use($children,$allowed,$site,$require,$bad){if(!is_array($row)||array_diff(array_keys($row),$allowed))$bad();return self::cleanSet($children,$row,is_array($old)?$old:[],$site,$require);};
            if($type==='details')return $raw?$cleanRow($raw,$existing):[];
            if(!array_is_list($raw)||count($raw)>($f['maxItems']??30))$bad();$out=[];foreach($raw as $i=>$row)$out[]=$cleanRow($row,is_array($existing)?($existing[$i]??[]):[]);return $out;
        }
        if(in_array($type,['multiple','related','gallery','files','list','tags','table'],true)){
            if($raw==='')$raw=[];if(!is_array($raw)||!array_is_list($raw)||count($raw)>($f['maxItems']??30))$bad();$result=[];
            foreach($raw as $item){
                if($type==='table'){if(!is_array($item)||!array_is_list($item)||count($item)>12)$bad();$result[]=array_map(fn($v)=>self::cleanValue(['type'=>'text','label'=>$f['label']],$v,$site),$item);continue;}
                $v=self::cleanValue(['type'=>match($type){'gallery'=>'image','files'=>'file','related'=>'reference',default=>'text'},'label'=>$f['label']],$item,$site);
                if($type==='multiple'&&!in_array($v,$f['options'],true))$bad();if($v!=='')$result[]=$v;
            }
            return $type==='table'?$result:array_values(array_unique($result));
        }
        if($type==='date_span'){
            if($raw==='')return [];if(!is_array($raw)||array_diff(array_keys($raw),['start','end']))$bad();$out=[];
            foreach(['start','end'] as $key)$out[$key]=self::cleanValue(['type'=>'date','label'=>$f['label']],$raw[$key]??'',$site);
            if($out['start']!==''&&$out['end']!==''&&$out['end']<$out['start'])$bad();return $out;
        }
        if(!is_scalar($raw))$bad();$value=is_bool($raw)?($raw?'1':''):trim((string)$raw);
        if(!mb_check_encoding($value,'UTF-8')||str_contains($value,"\0")||mb_strlen($value)>($f['maxLength']??($type==='textarea'?5000:500)))$bad();
        if($value==='')return '';
        $ok=match($type){
            'number','integer','range'=>is_numeric($value)&&is_finite((float)$value)&&($type!=='integer'||floor((float)$value)==(float)$value),
            'date'=>preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)&&checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4)),
            'time'=>(bool)preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$value),
            'datetime'=>self::validDateTime($value),
            'url'=>self::safeUrl($value),
            'link'=>str_starts_with($value,'content:')?self::reference($site,substr($value,8)):self::safeUrl($value),
            'reference'=>self::reference($site,$value),
            'image'=>self::asset($site,$value,true),
            'file'=>preg_match('~^https://~i',$value)?self::safeUrl($value):self::asset($site,$value,false),
            'boolean'=>$value==='1', 'select','radio'=>in_array($value,$f['options']??[],true),
            'directory'=>array_key_exists($value,self::directory($site,$f['source']??'languages')),
            'email'=>filter_var($value,FILTER_VALIDATE_EMAIL)!==false,
            'phone'=>(bool)preg_match('/^[+0-9(). \-]{3,40}$/D',$value),
            'color'=>(bool)preg_match('/^#[a-fA-F0-9]{6}(?:[a-fA-F0-9]{2})?$/D',$value),
            'icon'=>in_array($value,self::icons(),true),
            'video'=>self::safeUrl($value)&&preg_match('~^(https://(?:www\.)?(?:youtube\.com/watch\?|youtu\.be/|vimeo\.com/)|/[^?#]+\.(?:mp4|webm)(?:[?#]|$))~i',$value),
            default=>true,
        };if(!$ok)$bad();
        if(in_array($type,['number','integer','range'],true)){
            $n=(float)$value;if(isset($f['min'])&&$n<$f['min']||isset($f['max'])&&$n>$f['max'])$bad();
            if(isset($f['step'])){$steps=($n-($f['min']??0))/$f['step'];if(abs($steps-round($steps))>0.000001)$bad();}
        }
        return $value;
    }

    private static function validDateTime(string $value): bool { $date=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value);return $date&&$date->format('Y-m-d\TH:i')===$value; }
    public static function safeUrl(string $value): bool { return !str_starts_with($value,'//')&&!str_contains($value,'\\')&&(bool)preg_match('~^(https?://|/|mailto:|tel:)[^\s<>"\x00-\x1f]*$~iD',$value); }
    private static function reference(array $site,string $id): bool { $p=$site['pages'][$id]??null;return $p&&!isset($p['trashedAt'])&&empty($p['autoDraft'])&&Plugins::visible($site,$p)&&in_array($p['kind'],['page','article'],true); }
    private static function asset(array $site,string $src,bool $image): bool {
        // Private attachments cannot be made public simply by putting their URL in a field.
        if(!str_starts_with($src,'/')||str_starts_with($src,'//')||str_contains($src,'..')||str_contains($src,'\\'))return false;
        $entry=(new FileMedia(careFileStore(),dirname(__DIR__,2).'/public'))->files(false)[$src]??null;
        return $entry&&(!$image||$entry['type']==='image');
    }
    public static function directory(array $site,string $source,string $language='en'): array {
        static $lists;$lists??=json_decode(file_get_contents(dirname(__DIR__,2).'/resources/editor/shared-choice-lists.json'),true);$names=$lists[$language]??$lists['en'];
        return match($source){
            'languages'=>array_combine(Languages::active($site),array_map(fn($l)=>Languages::CHOICES[$l]??$l,Languages::active($site))),
            'timezones'=>array_combine(\DateTimeZone::listIdentifiers(),\DateTimeZone::listIdentifiers()),
            'countries'=>$names['countries'],
            'currencies'=>$names['currencies'],
            default=>[],
        };
    }
    public static function icons(): array { return ['calendar','email','phone-call','check','users','home','image','link','globe','sun','info','medication']; }

    public static function context(array $site,string $category,array $values): array {
        $context=['__fieldTypes'=>[],'__fieldDefs'=>[],'__fieldValues'=>$values];
        foreach(self::all($site) as $f){$context['field:'.$f['key']]=$values[$f['key']]??'';$context['__fieldTypes'][$f['key']]=$f['type'];$context['__fieldDefs'][$f['key']]=$f;}
        return $context;
    }
    public static function bindings(array $site): array { return array_map(fn($f)=>'field:'.$f['key'],self::all($site)); }

    public static function html(string $type,mixed $value,string $label='',array $definition=[],array $site=[],string $locale='en-AT'): string {
        if(self::empty($value))return '';$e=Renderer::escape(...);
        if(in_array($type,['details','items'],true)){
            $rows=$type==='details'?[$value]:$value;$html='';
            foreach($rows as $row){$inside='';foreach($definition['children']??[] as $child){if(!self::visible($child,$row))continue;$v=self::html($child['type'],$row[$child['key']]??'',self::name($child,$locale),$child,$site,$locale);if($v!=='')$inside.='<div class="care-detail"><dt>'.$e(self::name($child,$locale)).'</dt><dd>'.$v.'</dd></div>';}$html.='<dl class="care-details">'.$inside.'</dl>';}
            return '<div class="care-detail-items">'.$html.'</div>';
        }
        if(is_array($value)){
            if($type==='date_span')return $e(($value['start']??'').' – '.($value['end']??''));
            if($type==='table'){$html='';foreach($value as $row){$html.='<tr>';foreach($row as $cell)$html.='<td>'.$e((string)$cell).'</td>';$html.='</tr>';}return '<div class="care-data-table-wrap"><table><tbody>'.$html.'</tbody></table></div>';}
            $html='';foreach($value as $v){$item=self::html(match($type){'related'=>'reference','gallery'=>'image','files'=>'file',default=>'text'},$type==='multiple'?($definition['choiceLabels'][Languages::code($locale)][$v]??$v):$v,'',[],$site,$locale);if($item!=='')$html.='<li>'.$item.'</li>';}return '<ul class="care-detail-list care-detail-list--'.$e($type).'">'.$html.'</ul>';
        }
        $value=(string)$value;
        if($type==='link'&&str_starts_with($value,'content:')||$type==='reference'){
            $id=$type==='reference'?$value:substr($value,8);$p=$site['pages'][$id]??null;
            if(!$p||isset($p['trashedAt'])||!Plugins::visible($site,$p))return '';
            if(!Languages::same($p['locale'],$locale)&&!empty($p['translationKey']))foreach($site['pages'] as $translated)if(($translated['translationKey']??null)===$p['translationKey']&&Languages::same($translated['locale'],$locale)&&!isset($translated['trashedAt'])){$p=$translated;break;}
            return '<a href="'.$e($p['path']).'">'.$e($p['title']).'</a>';
        }
        if($type==='image'){
            if(!self::safeUrl($value))return '';$data=MediaLocalization::resolve($site['mediaMetadata'][$value]??[],$locale,Languages::primary($site));
            $x=max(0,min(100,(float)($data['focusX']??50)));$y=max(0,min(100,(float)($data['focusY']??50)));
            return '<figure class="care-detail-image"><img src="'.$e($value).'" alt="'.$e($data['alt_text']??'').'" style="object-position:'.$x.'% '.$y.'%">'.(!empty($data['caption'])?'<figcaption>'.$e($data['caption']).'</figcaption>':'').'</figure>';
        }
        if(in_array($type,['url','link','file'],true))return self::safeUrl($value)?'<a href="'.$e($value).'">'.$e($label?:$value).'</a>':'';
        if($type==='video')return self::safeUrl($value)?'<a href="'.$e($value).'">'.$e($label?:$value).'</a>':'';
        if($type==='email')return '<a href="mailto:'.$e($value).'">'.$e($value).'</a>';
        if($type==='phone')return '<a href="tel:'.$e(preg_replace('/[^+0-9]/','',$value)).'">'.$e($value).'</a>';
        if($type==='icon')return in_array($value,self::icons(),true)?'<svg width="24" height="24" role="img" aria-label="'.$e($value).'"><use href="'.Assets::url('/assets/admin-icons.svg').'#'.$e($value).'"></use></svg>':'';
        if($type==='date'||$type==='datetime'){try{$d=new \DateTimeImmutable($value,new \DateTimeZone($site['timezone']??'Europe/Vienna'));return '<time datetime="'.$e($type==='date'?$d->format('Y-m-d'):$d->format('c')).'">'.$e($d->format(($site['date_format']??'d.m.Y').($type==='datetime'?' '.($site['time_format']??'H:i'):''))).'</time>';}catch(\Exception){return '';}}
        if($type==='boolean')return $e($label?:'Yes');
        if(in_array($type,['select','radio'],true))return $e($definition['choiceLabels'][Languages::code($locale)][$value]??$value);
        if($type==='directory')return $e(self::directory($site,$definition['source']??'languages',Languages::code($locale))[$value]??$value);
        return $type==='textarea'?nl2br($e($value),false):$e($value);
    }

    public static function adminName(array $field,string $language): string {
        if(!empty($field['labels'][$language]))return $field['labels'][$language];
        if(($field['plugin']??'')==='events'){$labels=json_decode(file_get_contents(dirname(__DIR__,2).'/resources/editor/event-field-labels.json'),true);if(($labels[$field['key']]['en']??null)===$field['label'])return \App\Service\AdminTranslations::text($field['label'],$labels[$field['key']]['de'],$language);}
        return $field['label'];
    }

    public static function name(array $field,string $locale): string {return ($field['labels'][Languages::code($locale)]??'')?:$field['label'];}

    public static function assertAccess(array $field,array $caps): void {
        $cap=match($field['type']){'image','gallery'=>'images','link','url','related','files','email','phone','video'=>'links',default=>'text'};
        if(empty($caps[$cap]))throw new \InvalidArgumentException(self::message('This content detail is locked for your account.'));
        foreach($field['children']??[] as $child)self::assertAccess($child,$caps);
    }

    public static function editorOptions(array $site,string $language='en'): array {
        $pages=[];foreach($site['pages']??[] as $id=>$p)if(self::reference($site,$id))$pages[]=['id'=>$id,'title'=>$p['title'],'locale'=>$p['locale'],'kind'=>Plugins::isEvent($p)?'event':$p['kind'],'path'=>$p['path']];
        return ['pages'=>$pages,'directories'=>array_combine(['languages','timezones','countries','currencies'],array_map(fn($s)=>self::directory($site,$s,$language),['languages','timezones','countries','currencies'])),'icons'=>self::icons(),'iconLabels'=>array_map(fn($v)=>\App\Service\AdminTranslations::text($v['en'],$v['de'],$language),json_decode(file_get_contents(dirname(__DIR__,2).'/resources/editor/content-detail-icons.json'),true)),'timezone'=>$site['timezone']??'Europe/Vienna'];
    }

    /** Copy only explicitly shared details to linked translations. */
    public static function syncShared(array &$site,array $source): void {
        if(empty($source['translationKey']))return;
        foreach($site['pages'] as $id=>$p){if($id===$source['id']||($p['translationKey']??null)!==$source['translationKey'])continue;$changed=false;
            foreach(self::applicable($site,$source['category']??'',$source['kind']) as $f)if(!empty($f['shared'])&&array_key_exists($f['key'],$source['fields']??[])){if(($p['fields'][$f['key']]??null)!==$source['fields'][$f['key']]){$p['fields'][$f['key']]=$source['fields'][$f['key']];$changed=true;}}
            if($changed){$p['version']=($p['version']??1)+1;$p['updatedAt']=gmdate('c');$site['pages'][$id]=$p;}
        }
    }

    public static function slugify(string $text): string
    {
        $text = strtr(mb_strtolower($text), ['ä'=>'ae','ö'=>'oe','ü'=>'ue','ß'=>'ss']);
        $text = preg_replace('/[^a-z0-9]+/', '_', $text) ?? '';
        $text = trim($text, '_');
        return preg_match('/^[a-z]/', $text) ? mb_substr($text, 0, 40) : ($text === '' ? '' : mb_substr('f_'.$text, 0, 40));
    }

    /** Public shape of the definitions, for the API schema. */
    public static function schema(array $site): array
    {
        return self::all($site);
    }
}
