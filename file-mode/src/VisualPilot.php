<?php
declare(strict_types=1);
namespace CareFile;

/** Local, opt-in trial. Its drafts and releases never replace the normal site. */
final class VisualPilot
{
    public function __construct(private Store $store) {}
    public static function enabled(): bool { return getenv('CARE_VISUAL_PILOT')==='1'; }
    public function root(): string { return $this->store->root.'/visual-pilot'; }
    private function locked(callable $fn): mixed {
        if(!is_dir($this->root()))(new \Symfony\Component\Filesystem\Filesystem())->mkdir($this->root(),0700);
        $lock=fopen($this->root().'/write.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new \RuntimeException('Cannot lock the pilot workspace.');
        try{return $fn();}finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    private function write(string $file,string $value): void {
        (new \Symfony\Component\Filesystem\Filesystem())->dumpFile($this->root().'/'.$file,$value);chmod($this->root().'/'.$file,0600);
    }
    public function state(): array {
        return $this->locked(function(){
            if(!is_file($this->root().'/draft.json'))$this->write('draft.json',json_encode(self::seed(),JSON_THROW_ON_ERROR));
            if(!is_file($this->root().'/renderer-key'))$this->write('renderer-key',bin2hex(random_bytes(32)));
            $doc=json_decode((string)file_get_contents($this->root().'/draft.json'),true,32,JSON_THROW_ON_ERROR);
            $upgraded=self::withTextElements($doc);
            if($upgraded!==$doc)$this->write('draft.json',json_encode($upgraded,JSON_THROW_ON_ERROR));
            return $upgraded;
        });
    }
    public static function seed(): array {
        $section=static fn($id,$type,$title,$text,$image)=>['id'=>$id,'type'=>$type,'title'=>$title,'text'=>$text,'image'=>$image,'alt'=>'VITA practice','button'=>'Discover our care','href'=>'/pilot-site/about/','layout'=>['columns'=>'equal','imageSide'=>'right','align'=>'center','spacing'=>'large'],'animation'=>'none'];
        return ['schema'=>1,'revision'=>1,'site'=>['name'=>'VITA','tagline'=>'Your health. Our care.','footer'=>'Personal care, every step of the way.'],
            'design'=>['primary'=>'#234c4d','background'=>'#ffffff','text'=>'#172d33','font'=>'Hanken Grotesk','spacing'=>'comfortable','bodySize'=>17],
            'pages'=>[
                ['id'=>'home','title'=>'Home','sections'=>[
                    $section('hero-home','hero','Care that starts with you.','A welcoming practice with time to listen, understand and find the right care for you.','/assets/starters/team.webp'),
                    $section('split-home','split','A little more time. A lot more care.','Meet a team that puts you first. Clear advice, thoughtful treatment and support for your everyday wellbeing.','/assets/starters/team.webp'),
                    ['id'=>'slider-home','type'=>'slider','title'=>'Care for every stage.','text'=>'Explore how we can support you.','slides'=>[
                        ['id'=>'slide-one','title'=>'A team you can trust.','text'=>'Get to know the people behind your care.','image'=>'/assets/starters/team.webp','alt'=>'VITA team','button'=>'Meet the team','href'=>'/pilot-site/about/'],
                        ['id'=>'slide-two','title'=>'Your next step, made simple.','text'=>'Find the right support for your wellbeing.','image'=>'/assets/starters/team.webp','alt'=>'VITA practice','button'=>'Find out more','href'=>'/pilot-site/about/']
                    ],'layout'=>['columns'=>'equal','imageSide'=>'right','align'=>'center','spacing'=>'large'],'animation'=>'none']
                ]],
                ['id'=>'about','title'=>'About','sections'=>[$section('hero-about','hero','People first. Always.','We believe good care begins with a conversation. Meet VITA, your friendly local practice.','/assets/starters/team.webp')]]
            ]
        ];
    }
    private static function only(array $value,array $keys): void { if(array_diff(array_keys($value),$keys))throw new \InvalidArgumentException('Unsupported pilot field.'); }
    private static function text(mixed $value,int $max=1000): void {if(!is_string($value)||mb_strlen($value)>$max||str_contains($value,"\0"))throw new \InvalidArgumentException('Invalid text.');}
    private static function choice(mixed $value,array $choices): void {if(!in_array($value,$choices,true))throw new \InvalidArgumentException('Choose a supported setting.');}
    public static function textStyle(): array {
        return \App\Service\TextDefinitions::defaults();
    }
    /** Upgrade only the pilot document; preserve content and existing publication files. */
    public static function withTextElements(array $doc): array {
        $upgrade=static function(array $item,string $heading,bool $media=true):array{
            if(!isset($item['elements']))$item['elements']=[
                ['id'=>'heading','tag'=>$heading,'text'=>$item['title']??'','style'=>self::textStyle()],
                ['id'=>'description','tag'=>'p','text'=>$item['text']??'','style'=>self::textStyle()]
            ];
            foreach(['contentBox','imageBox','buttonBox'] as $key)$item[$key]??=['desktop'=>[],'tablet'=>[],'mobile'=>[]];
            foreach($item['elements'] as &$element){$element['box']??=['desktop'=>[],'tablet'=>[],'mobile'=>[]];$element['column']??='content';}unset($element);
            if(($item['moduleVersion']??0)!==1){
                $unique=static function(string $base)use(&$item):string{$ids=array_column($item['elements'],'id');$id=$base;$n=1;while(in_array($id,$ids,true))$id=$base.'-'.++$n;return $id;};
                if($media&&!empty($item['button']))$item['elements'][]=['id'=>$unique('button'),'kind'=>'button','text'=>$item['button'],'href'=>$item['href'],'style'=>self::textStyle(),'box'=>$item['buttonBox'],'column'=>'content'];
                if($media&&!empty($item['image']))$item['elements'][]=['id'=>$unique('image'),'kind'=>'image','src'=>$item['image'],'alt'=>$item['alt']??'','box'=>$item['imageBox'],'column'=>'media'];
                $item['moduleVersion']=1;
            }
            return $item;
        };
        foreach($doc['pages'] as &$page)foreach($page['sections'] as &$section){
            $section=$upgrade($section,$section['type']==='hero'?'h1':'h2',$section['type']!=='slider');foreach(['box','gridBox'] as $key)$section[$key]??=['desktop'=>[],'tablet'=>[],'mobile'=>[]];
            if($section['type']==='slider')foreach($section['slides'] as &$slide)$slide=$upgrade($slide,'h2');
            unset($slide);
        }unset($section,$page);return $doc;
    }
    private static function box(mixed $box): void {
        if(!is_array($box))throw new \InvalidArgumentException('Invalid module settings.');
        self::only($box,['desktop','tablet','mobile']);
        $ranges=\App\Service\TextDefinitions::catalog()['boxRanges'];
        foreach($box as $settings){
            if(!is_array($settings))throw new \InvalidArgumentException('Invalid device settings.');self::only($settings,[...array_keys($ranges),'position','hidden','background','borderColor']);
            foreach($settings as $key=>$v){if($v===null||$v==='')continue;
                if(isset($ranges[$key])){[$min,$max]=$ranges[$key];if((!is_int($v)&&!is_float($v))||!is_finite((float)$v)||$v<$min||$v>$max)throw new \InvalidArgumentException('Module size is outside its supported range.');}
                elseif($key==='position')self::choice($v,['start','center','end']);
                elseif($key==='hidden'){if(!is_bool($v))throw new \InvalidArgumentException('Invalid visibility.');}
                elseif(!is_string($v)||!preg_match('/^#[a-f0-9]{6}$/iD',$v))throw new \InvalidArgumentException('Use a six-digit module colour.');
            }
        }
    }
    private static function elements(mixed $elements,array $images): void {
        if(!is_array($elements)||!array_is_list($elements)||count($elements)>48)throw new \InvalidArgumentException('Use up to 48 modules per content area.');
        $ids=[];foreach($elements as $element){
            if(!is_array($element))throw new \InvalidArgumentException('Invalid text element.');$kind=$element['kind']??'text';self::choice($kind,['text','image','button']);
            self::only($element,$kind==='image'?['id','kind','src','alt','box','column']:($kind==='button'?['id','kind','text','href','style','box','column']:['id','kind','tag','text','style','box','column']));
            self::choice($element['column']??'content',['content','media']);
            $id=$element['id']??'';if(!is_string($id)||!preg_match('/^[a-z][a-z0-9-]{0,59}$/D',$id)||isset($ids[$id]))throw new \InvalidArgumentException('Each text element needs its own identity.');$ids[$id]=true;
            if(isset($element['box']))self::box($element['box']);
            if($kind==='image'){self::text($element['src']??null,1000);self::text($element['alt']??null,300);if(!in_array($element['src'],$images,true))throw new \InvalidArgumentException('Choose an image from the library.');continue;}
            if($kind==='text'&&(!is_string($element['tag']??null)||\App\Service\TextDefinitions::typeForTag($element['tag'])===null))throw new \InvalidArgumentException('Choose a supported text type.');
            if($kind==='button'){self::text($element['href']??null,1000);if(!preg_match('~^(?:/(?!/)|https://|mailto:|tel:|#)[^\x00-\x20<>"\x7f]*$~iD',$element['href']))throw new \InvalidArgumentException('Use a safe button link.');}
            \App\Service\TextDefinitions::validateContent($element['text']??null);
            \App\Service\TextDefinitions::validateStyle($element['style']??null);
        }
    }
    public function validate(array $doc): void {
        self::only($doc,['schema','revision','site','design','pages']);if(($doc['schema']??null)!==1||!is_int($doc['revision']??null))throw new \InvalidArgumentException('Unsupported pilot document.');
        $site=$doc['site']??[];self::only($site,['name','tagline','footer']);foreach(['name','tagline','footer'] as $key)self::text($site[$key]??null,300);
        $d=$doc['design']??[];self::only($d,['primary','background','text','font','spacing','bodySize']);foreach(['primary','background','text'] as $key)if(!preg_match('/^#[a-f0-9]{6}$/iD',$d[$key]??''))throw new \InvalidArgumentException('Use a six-digit colour.');
        self::choice($d['font']??null,['Hanken Grotesk','Georgia','Arial']);self::choice($d['spacing']??null,['compact','comfortable','spacious']);if(!is_int($d['bodySize']??null)||$d['bodySize']<14||$d['bodySize']>22)throw new \InvalidArgumentException('Body text must be 14–22 px.');
        $pages=$doc['pages']??[];if(!is_array($pages)||count($pages)!==2||!array_is_list($pages))throw new \InvalidArgumentException('The pilot contains Home and About.');
        $images=array_keys((new FileMedia($this->store,dirname(__DIR__,2).'/public'))->files(false));$ids=[];
        $content=function(array $item)use($images):void{
            foreach(['title'=>200,'text'=>2500,'alt'=>300,'button'=>100,'href'=>1000,'image'=>1000] as $key=>$max)self::text($item[$key]??null,$max);
            if(!in_array($item['image'],$images,true))throw new \InvalidArgumentException('Choose an image from the library.');
            if(!preg_match('~^(?:/(?!/)|https://|mailto:|tel:|#)[^\x00-\x20<>"\x7f]*$~iD',$item['href']))throw new \InvalidArgumentException('Use a safe link.');
        };
        foreach($pages as $i=>$page){
            self::only($page,['id','title','sections']);if(($page['id']??'')!==['home','about'][$i])throw new \InvalidArgumentException('Unknown page.');self::text($page['title']??null,100);
            if(!is_array($page['sections']??null)||!array_is_list($page['sections'])||count($page['sections'])<1||count($page['sections'])>12)throw new \InvalidArgumentException('Use 1–12 sections.');
            foreach($page['sections'] as $section){
                self::only($section,['id','type','title','text','image','alt','button','href','layout','animation','slides','elements','box','gridBox','contentBox','imageBox','buttonBox','moduleVersion']);
                foreach(['box','gridBox','contentBox','imageBox','buttonBox'] as $key)if(isset($section[$key]))self::box($section[$key]);
                if(isset($section['moduleVersion'])&&$section['moduleVersion']!==1)throw new \InvalidArgumentException('Unsupported module schema.');
                if(isset($section['elements']))self::elements($section['elements'],$images);
                $id=$section['id']??'';if(!preg_match('/^[a-z][a-z0-9-]{0,59}$/D',$id)||isset($ids[$id]))throw new \InvalidArgumentException('Invalid or duplicate section.');$ids[$id]=true;
                self::choice($section['type']??null,['hero','split','slider']);self::choice($section['animation']??null,['none','fade','rise']);
                $layout=$section['layout']??[];self::only($layout,['columns','imageSide','align','spacing']);
                foreach(['columns'=>['equal','wide-text','wide-image','text-only'],'imageSide'=>['left','right'],'align'=>['start','center','end'],'spacing'=>['small','normal','large']] as $key=>$choices)self::choice($layout[$key]??null,$choices);
                if($section['type']==='slider'){
                    self::text($section['title']??null,200);self::text($section['text']??null,2500);
                    $slides=$section['slides']??[];if(!is_array($slides)||!array_is_list($slides)||count($slides)<1||count($slides)>8)throw new \InvalidArgumentException('Use 1–8 slides.');
                    $slideIds=[];foreach($slides as $slide){self::only($slide,['id','title','text','image','alt','button','href','elements','contentBox','imageBox','buttonBox','moduleVersion']);foreach(['contentBox','imageBox','buttonBox'] as $key)if(isset($slide[$key]))self::box($slide[$key]);if(isset($slide['moduleVersion'])&&$slide['moduleVersion']!==1)throw new \InvalidArgumentException('Unsupported module schema.');if(isset($slide['elements']))self::elements($slide['elements'],$images);$sid=$slide['id']??'';if(!preg_match('/^[a-z][a-z0-9-]{0,59}$/D',$sid)||isset($slideIds[$sid]))throw new \InvalidArgumentException('Invalid slide.');$slideIds[$sid]=true;$content($slide);}
                }else{if(isset($section['slides']))throw new \InvalidArgumentException('Only a slider has slides.');$content($section);}
            }
        }
    }
    public function save(array $doc,int $revision,string $role): array {
        $this->validate($doc);
        return $this->locked(function()use($doc,$revision,$role){
            $current=json_decode((string)file_get_contents($this->root().'/draft.json'),true,32,JSON_THROW_ON_ERROR);
            if($revision!==$current['revision'])throw new Conflict('Another session saved changes. Reload before saving again.');
            if($role!=='admin'&&$this->structure($doc)!==$this->structure($current))throw new \InvalidArgumentException('Only an administrator can change the design or layout.');
            $doc['revision']=$revision+1;$this->write('draft.json',json_encode($doc,JSON_THROW_ON_ERROR));return $doc;
        });
    }
    private function structure(array $doc): array {
        $strip=static function(array $part):array{
            foreach(['title','text','image','alt','button','href'] as $key)unset($part[$key]);
            if(isset($part['elements']))foreach($part['elements'] as &$element)unset($element['text'],$element['src'],$element['alt'],$element['href']);unset($element);return $part;
        };
        foreach($doc['pages'] as &$page){unset($page['title']);foreach($page['sections'] as &$section){
            $section=$strip($section);if(isset($section['slides']))foreach($section['slides'] as &$slide)$slide=$strip($slide);unset($slide);
        }unset($section);}unset($page);unset($doc['revision']);return $doc;
    }
    public function publish(int $revision): string {
        $snapshot=$this->state();if($snapshot['revision']!==$revision)throw new Conflict('Save the current draft before publishing.');
        $url=getenv('CARE_STUDIO_RENDERER')?:'';if(!preg_match('~^http://127\.0\.0\.1:[0-9]{4,5}/render$~D',$url))throw new \RuntimeException('The local publishing service is not configured. Your draft is safe.');
        $body=json_encode($snapshot,JSON_THROW_ON_ERROR);$time=(string)time();$signature=hash_hmac('sha256',$time.'.'.$body,trim((string)file_get_contents($this->root().'/renderer-key')));
        $curl=curl_init($url);curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-Care-Time: '.$time,'X-Care-Signature: '.$signature],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>25,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'']);
        $reply=curl_exec($curl);$status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
        if($status!==200||!is_string($reply)||strlen($reply)>2000000)throw new \RuntimeException('Publishing service unavailable. The live pilot is unchanged; your draft is saved.');
        $result=json_decode($reply,true,16,JSON_THROW_ON_ERROR);$pages=$result['pages']??[];
        foreach(['home','about'] as $id)if(!is_string($pages[$id]??null)||!str_starts_with($pages[$id],'<!doctype html>'))throw new \RuntimeException('The renderer did not return a complete website.');
        return $this->locked(function()use($snapshot,$pages,$revision){
            $draft=json_decode((string)file_get_contents($this->root().'/draft.json'),true,32,JSON_THROW_ON_ERROR);if($draft['revision']!==$revision)throw new Conflict('The draft changed during publication. Publish the newer draft instead.');
            $release=gmdate('YmdHis').'-'.bin2hex(random_bytes(8));$fs=new \Symfony\Component\Filesystem\Filesystem();$fs->mkdir($this->root().'/releases/'.$release,0700);
            foreach(['home','about'] as $id)$this->write('releases/'.$release.'/'.$id.'.html',$pages[$id]);
            $this->write('releases/'.$release.'/snapshot.json',json_encode($snapshot,JSON_THROW_ON_ERROR));$this->write('current',$release);return $release;
        });
    }
    public function publishedFile(string $page): ?string {
        $id=@file_get_contents($this->root().'/current');if(!is_string($id)||!preg_match('/^[0-9]{14}-[a-f0-9]{16}$/D',$id))return null;
        $file=$this->root().'/releases/'.$id.'/'.$page.'.html';return is_file($file)?$file:null;
    }
    public function publishedRevision(): ?int {
        $file=$this->publishedFile('home');if(!$file)return null;$doc=json_decode((string)file_get_contents(dirname($file).'/snapshot.json'),true);return $doc['revision']??null;
    }
}
