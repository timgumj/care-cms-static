<?php
declare(strict_types=1);

namespace CareFile;

use App\Security\EditorContentSanitizer;
use Symfony\Component\Filesystem\Filesystem;

final class Conflict extends \RuntimeException {}

final class Store
{
    private static array $readCache=[];
    private ?array $loginReservation=null;
    public function __construct(public readonly string $root, private readonly Renderer $renderer = new Renderer())
    {
    }

    public function ready(): bool
    {
        return is_file($this->root.'/current') && is_file($this->root.'/workspace.json');
    }

    public function workspace(): array
    {
        return $this->read($this->root.'/workspace.json');
    }

    public function current(): string
    {
        $release = trim((string) file_get_contents($this->root.'/current'));
        $this->releasePath($release);
        return $release;
    }

    public function published(?string $release = null): array
    {
        return $this->read($this->releasePath($release ?? $this->current()).'/snapshot.json');
    }

    public function releases(): array
    {
        $history = [];
        foreach (glob($this->root.'/releases/*/snapshot.json') ?: [] as $file) {
            $id = basename(dirname($file));
            if (preg_match('/^[0-9]{14}-[a-f0-9]{16}$/D', $id)) $history[] = $id;
        }
        rsort($history, SORT_STRING);
        return $history;
    }

    public function staticFile(string $path, string $release): ?string
    {
        if ($path === '/sitemap.xml' || $path === '/robots.txt') {
            $relative = substr($path, 1);
        } elseif (self::isPagePath($path)) {
            $relative = ltrim($path, '/').'index.html';
        } else {
            return null;
        }
        $file = $this->releasePath($release).'/site/'.$relative;
        return is_file($file) ? $file : null;
    }

    public function alias(string $path, string $release): ?string
    {
        return $this->published($release)['aliases'][$path] ?? null;
    }

    public static function isPagePath(string $path): bool
    {
        if ($path === '/') return true;
        if (strlen($path)>255 || !preg_match('~^/(?:[a-z0-9][a-z0-9-]*/)+$~D', $path)) return false;
        foreach (['manage','assets','uploads','file-mode','theme','api','preview'] as $reserved) {
            if (str_starts_with($path,'/'.$reserved.'/')) return false;
        }
        return true;
    }

    public static function bookingUrl(string $url): string
    {
        if ($url === '') return '';
        $parts = parse_url($url);
        if (strlen($url)>1024 || !filter_var($url, FILTER_VALIDATE_URL) || ($parts['scheme']??'')!=='https'
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            throw new \InvalidArgumentException('Enter an HTTPS booking link from the practice’s provider.');
        }
        return $url;
    }

    public function initialize(array $site): void
    {
        $this->locked(function () use ($site) {
            if ($this->ready()) throw new Conflict('This pilot already has content.');
            $site['configVersion'] = 1;
            $site=Fields::withVitaDetails(LayoutSets::withVitaDefaults($site));
            $live = $site;
            $live['pages'] = array_filter($site['pages'], static fn(array $page) => $page['wasPublished']);
            $release = $this->build($live);
            $this->write($this->root.'/workspace.json', $site);
            $this->activate($release);
        });
    }

    /** Installations made before the starter switch existed carry the VITA template instead of a flag. */
    public static function starterOf(array $site): string
    {
        return $site['starter'] ?? (($site['siteTemplate']??'')==='vita' ? 'vita' : 'blank');
    }

    /** Add the VITA example site ($on) or remove it again, leaving a clean site with one home page. */
    public function switchStarter(array $vita, array $blank, bool $on): void
    {
        $this->locked(function () use ($vita,$blank,$on) {
            $site = $this->workspace();
            $live = $this->published();
            $isStarter = static fn(string $id): bool => str_starts_with($id,'vita-');
            if ($on) {
                if (self::starterOf($site)==='vita') throw new Conflict('The VITA starter pack is already on.');
                foreach ([&$site,&$live] as &$target) $target['pages'] = array_filter($target['pages'], static fn(array $page): bool => empty($page['blankStarter']));
                unset($target);
                $paths = array_column($site['pages'],'id','path');
                foreach ($vita['pages'] as $id=>$page) if (isset($paths[$page['path']])) throw new \InvalidArgumentException('Your page at '.$page['path'].' uses a path the starter pack needs. Rename or trash it first.');
                foreach ($vita['pages'] as $id=>$page) { $site['pages'][$id] = $page; $live['pages'][$id] = $page; }
                foreach ([&$site,&$live] as &$target) {
                    foreach (['name','site_title','siteTemplate','language','sharedFooters'] as $key) $target[$key] = $vita[$key];
                    $target['starter'] = 'vita';unset($target['vitaLayoutSetsVersion']);$target=Fields::withVitaDetails(LayoutSets::withVitaDefaults($target));
                    $target['configVersion'] = ($target['configVersion']??1) + 1;
                }
                unset($target);
            } else {
                if (self::starterOf($site)!=='vita') throw new Conflict('The VITA starter pack is already off.');
                foreach ([&$site,&$live] as &$target) {
                    $target['pages'] = array_filter($target['pages'], static fn(array $page): bool => !$isStarter($page['id']));
                    unset($target['siteTemplate'],$target['sharedFooters'],$target['vitaLayoutSetsVersion'],$target['vitaDetailsVersion']);$target['customFields']=array_values(array_filter($target['customFields']??[],fn($f)=>empty($f['starterDetail'])));$target['layoutSets']=array_filter($target['layoutSets']??[],static fn($set)=>empty($set['starterRole']));
                    $target['name'] = $target['site_title'] = $blank['name'];
                    $target['language'] = $blank['language'];
                    $target['starter'] = 'blank';
                    $target['configVersion'] = ($target['configVersion']??1) + 1;
                }
                unset($target);
                if (!in_array('/',array_column($site['pages'],'path'),true)) { $site['pages']['home'] = $blank['pages']['home']; $live['pages']['home'] = $blank['pages']['home']; }
            }
            $release = $this->build($live);
            $this->write($this->root.'/workspace.json',$site);
            $this->activate($release);
        });
    }

    /** Assign a converted source package once, retaining a complete workspace copy. */
    public function installSitePackage(array $package): void
    {
        $this->locked(function()use($package){
            $site=$this->workspace();
            $packageVersion=$package['id'].':'.$package['version'].':'.($package['revision']??1);
            if (($site['packageVersion']??'')===$packageVersion) return;
            $this->write($this->root.'/conversion-backups/'.gmdate('YmdHis').'.json',$site);
            $live=$this->published();
            foreach ($package['templates'] as $template) {
                if($template['creationOnly']??false)continue;
                $id=null;
                foreach($site['pages'] as $candidateId=>$candidate)if($candidate['path']===$template['path']){$id=$candidateId;break;}
                $id??='theme-'.$template['id'];
                $defaults=['id'=>$id,'path'=>$template['path'],'title'=>$template['title'],'seoTitle'=>$template['seoTitle']??$template['title'],
                    'description'=>mb_substr($template['description'],0,500),'kind'=>$template['kind'],'locale'=>'de-CH','content'=>'','footer'=>'','translationKey'=>null,
                    'version'=>1,'wasPublished'=>true,'updatedAt'=>gmdate('c'),'publishedAt'=>$template['date']?:gmdate('c')];
                foreach([&$site,&$live] as &$target){
                    if($target===null)continue;
                    // Existing unpublished drafts stay private during an upgrade.
                    if(!isset($target['pages'][$id])&&isset($site['pages'][$id])&&$target!==$site)continue;
                    $page=$target['pages'][$id]??$defaults;
                    $values=array_map(static fn($f)=>$f['value'],$template['fields']);
                    foreach(array_intersect_key($page['themeFields']??[],$template['fields']) as $fieldId=>$value){
                        if(!isset($package['previousDefaults'][$template['id']][$fieldId])||$value!==$package['previousDefaults'][$template['id']][$fieldId])$values[$fieldId]=$value;
                    }
                    $page['template']=$template['id'];$page['themeFields']=$values;
                    $page['publishedAt']??=$defaults['publishedAt'];$page['version']++;
                    $target['pages'][$id]=$page;
                    foreach($template['fields'] as $fieldId=>$field)if(isset($field['sharedKey'])){
                        $sharedKey=substr($page['locale'],0,2).':'.$field['sharedKey'];
                        if(!isset($target['themeSharedFields'][$sharedKey]))$target['themeSharedFields'][$sharedKey]=$target['themeSharedFields'][$field['sharedKey']]??$values[$fieldId];
                    }
                }unset($target);
                // Newly imported theme entries are published in the initial source migration.
                if(!isset($live['pages'][$id])&&$site['pages'][$id]['wasPublished'])$live['pages'][$id]=$site['pages'][$id];
            }
            $site['themeSharedVersion']??=1;$live['themeSharedVersion']??=1;
            $site['packageVersion']=$packageVersion;
            $live['packageVersion']=$packageVersion;
            $live['pages']=array_filter($live['pages'],static fn($p)=>!isset($p['trashedAt'])&&$p['wasPublished']);
            $release=$this->build($live);
            $this->write($this->root.'/workspace.json',$site);
            $this->activate($release);
        });
    }

    public function updatePage(string $id, int $version, array $input, bool $publish,string $author='owner'): string
    {
        return $this->locked(function () use ($id,$version,$input,$publish,$author) {
            $site = $this->workspace();
            $page = $site['pages'][$id] ?? throw new \OutOfBoundsException('Page not found.');
            $account = $this->accessAccount($author);
            if (!Access::enabled($account,Access::contentFeature($page))) throw new \InvalidArgumentException('This content type is locked.');
            Plugins::requirePage($site,$page);
            if (isset($page['trashedAt'])) throw new Conflict('Restore this item from Trash before editing it.');
            if ($page['version'] !== $version) throw new Conflict('This draft was saved in another session. Reopen it before making further changes.');
            if (in_array($page['kind'],['booking','archive'],true)) throw new \InvalidArgumentException('Edit bookings in the booking settings.');
            if(!empty($page['autoDraft'])&&!Access::canCreate($account,$site,Access::contentFeature($page)))throw new \InvalidArgumentException('Creating this content type is locked.');
            $previous = $page;
            $page = $this->applyValues($page, $input);
            $caps=EditorAccess::resolve($account);
            if(!empty($previous['autoDraft']))$caps['settings']=true;
            if(!empty($previous['autoDraft'])){
                if($page['path']===$previous['path']){
                $slug=self::slugFromTitle($page['title']);if($slug==='')$slug='page';
                $prefix=Languages::prefix($site,$page['locale']).($page['kind']==='article'?(Plugins::isEvent($page)?'events/':(Languages::code($page['locale'])==='de'?'artikel/':'articles/')):'');
                $taken=array_flip(array_column($site['pages'],'path'))+array_flip(array_column($this->published()['pages'],'path'))+array_fill_keys(array_keys($site['aliases']??[]),true);
                $candidate=$prefix.$slug.'/';$suffix=2;while(isset($taken[$candidate])||!self::isPagePath($candidate))$candidate=$prefix.$slug.'-'.$suffix++.'/';
                $page['path']=$candidate;
                }
                unset($page['autoDraft']);
            }
            if($page['path']!==$previous['path']){
                foreach($site['pages'] as $otherId=>$other)if($otherId!==$id&&$other['path']===$page['path'])throw new Conflict('Another page already uses this address.');
                $livePages=$this->published()['pages'];foreach($livePages as $otherId=>$other)if($otherId!==$id&&$other['path']===$page['path'])throw new Conflict('Another published page uses this address.');
                if(isset($site['aliases'][$page['path']])&&!in_array($site['aliases'][$page['path']],[$previous['path'],$livePages[$id]['path']??''],true))throw new Conflict('This address is reserved for another redirect.');
            }
            $sharedChanges=[];
            if(isset($page['template'],$input['themeFields'])){
                foreach(SitePackage::template($page['template'])['fields'] as $fieldId=>$definition){
                    if(!isset($definition['sharedKey']))continue;
                    $key=substr($page['locale'],0,2).':'.$definition['sharedKey'];$value=$page['themeFields'][$fieldId];
                    if(($site['themeSharedFields'][$key]??$site['themeSharedFields'][$definition['sharedKey']]??$definition['value'])!==$value)$sharedChanges[$key]=$value;
                }
                if($sharedChanges&&(int)($input['sharedVersion']??0)!==($site['themeSharedVersion']??1))throw new Conflict('The shared header or footer changed in another session. Reload this page before saving.');
                if($publish){
                    if($sharedChanges){$site['themeSharedFields']=array_replace($site['themeSharedFields']??[],$sharedChanges);$site['themeSharedVersion']=($site['themeSharedVersion']??1)+1;}
                    unset($page['themeSharedDraft']);
                }else $page['themeSharedDraft']=$sharedChanges;
            }
            if($publish)$page['wasPublished']=true;
            if ($page['kind']==='article' && array_key_exists('category',$input)) {
                $category = self::field($input,'category',60,true);
                if (!isset(SiteOptions::defaults($site)['categories'][$category])) throw new \InvalidArgumentException('Choose an existing article category.');
                if(Plugins::isEvent($previous)!==str_starts_with($category,'event-'))throw new \InvalidArgumentException('Choose a category for this content type. Events and articles stay separate.');
                $page['category'] = $category;
                Plugins::requirePage($site,$page);
            }
            if (in_array($page['kind'],['page','article'],true) && ($publish || array_key_exists('fields',$input))) {
                $page['fields'] = Fields::clean($site,$page['category']??SiteOptions::defaults($site)['default_category'],array_key_exists('fields',$input)?$input['fields']:[],$page['fields']??[],$publish,$page['kind']);
            }
            if($publish&&!Access::enabled($account,'workspace:publishing'))throw new \InvalidArgumentException('Publishing is locked for this account.');
            EditorAccess::assertPage($previous,$page,$caps,$publish);
            Workspace::assertPage($previous,$page,!empty($previous['autoDraft'])?array_replace(Workspace::rules($account),['metadata'=>true]):Workspace::rules($account));
            if(isset($input['builderDocument'])) Access::assertModules($account,$page['builderDocument'],$previous['builderDocument']??PageBuilder::load($previous,$site)['document']);
            $page['version']++;
            $page['updatedAt'] = gmdate('c');
            $site['pages'][$id] = $page;
            Fields::syncShared($site,$page);
            $release = $this->current();
            if ($publish) {
                $live = $this->published($release);
                if(isset($live['pages'][$id])&&$live['pages'][$id]['path']!==$page['path']){
                    $old=$live['pages'][$id]['path'];$new=$page['path'];
                    foreach(['site','live'] as $name){
                        $target=&${$name};unset($target['aliases'][$new]);foreach($target['aliases'] as &$destination)if($destination===$old)$destination=$new;unset($destination);$target['aliases'][$old]=$new;
                        if(!isset($target['navigationMenus']))$target=array_replace($target,Navigation::settings(Navigation::state($target),$target));
                        foreach(['menus','footerMenus'] as $slot)foreach($target[$slot]??[] as $lang=>$items)foreach($items as $i=>$item)if(($item['url']??'')===$old)$target[$slot][$lang][$i]['url']=$new;foreach($target['navigationMenus']??[] as $menuId=>$menu)foreach($menu['items'] as $i=>$item)if($item['url']===$old)$target['navigationMenus'][$menuId]['items'][$i]['url']=$new;unset($target);
                    }
                    $site['configVersion']++;$live['configVersion']=$site['configVersion'];
                }
                $live['pages'][$id] = $page;
                Fields::syncShared($live,$page);
                if(isset($page['template'])){$live['themeSharedFields']=$site['themeSharedFields']??[];$live['themeSharedVersion']=$site['themeSharedVersion']??1;}
                $release = $this->build($live);
            }
            $history = $this->editorHistory($id);
            $history['revisions'][(string)$version] = ['id'=>$version,'base_version'=>$version,'saved_at'=>time(),'data'=>$previous];
            $history['revisions'] = array_slice($history['revisions'],-15,null,true);
            unset($history['drafts'][$author]);
            $this->write($this->root.'/editor-history/'.$id.'.json',$history);
            $this->write($this->root.'/workspace.json', $site);
            if ($publish) $this->activate($release);
            return $release;
        });
    }

    public function editorHistory(string $id): array
    {
        $file = $this->root.'/editor-history/'.$id.'.json';
        return is_file($file)?$this->read($file):['revisions'=>[],'drafts'=>[]];
    }

    public function serverDraft(string $id,string $author,?array $input): void
    {
        $this->locked(function()use($id,$author,$input) {
            $account = $this->accessAccount($author);
            $site = $this->workspace();
            $page = $site['pages'][$id]??throw new \OutOfBoundsException('Page not found.');
            if (!Access::enabled($account,Access::contentFeature($page)) || !Access::enabled($account,'workspace:history')) throw new \InvalidArgumentException('Editing history is locked.');
            $history = $this->editorHistory($id);
            if ($input===null) unset($history['drafts'][$author]);
            else {
                if (isset($page['trashedAt']) || ($input['version']??null)!==$page['version']) throw new Conflict('The page changed in another session.');
                $data = $input['data']??null;
                if (!is_array($data)) throw new \InvalidArgumentException('Invalid draft.');
                $saved = $this->applyValues($page,$data);
                if ($page['kind']==='article' && isset($data['category'])) $saved['category']=self::field($data,'category',60);
                EditorAccess::assertPage($page,$saved,EditorAccess::resolve($account));
                Workspace::assertPage($page,$saved,Workspace::rules($account));
                if(isset($data['builderDocument'])) Access::assertModules($account,$saved['builderDocument'],$page['builderDocument']??PageBuilder::load($page,$site)['document']);
                $history['drafts'][$author] = ['version'=>$page['version'],'data'=>$saved];
            }
            $this->write($this->root.'/editor-history/'.$id.'.json',$history);
        });
    }

    public function applyValues(array $page, array $input): array
    {
        if(array_key_exists('path',$input)){
            $path=self::field($input,'path',255,true);
            if(!self::isPagePath($path))throw new \InvalidArgumentException('Use a local URL path with lowercase words, hyphens and a trailing slash.');
            if(Languages::isHome($this->workspace(),$page['path'])&&$path!==$page['path'])throw new \InvalidArgumentException('The homepage address is fixed.');
            if(Plugins::enabled($this->workspace(),'multilingual')&&!Languages::same(Languages::atPath($this->workspace(),$path),$page['locale']))throw new \InvalidArgumentException('Keep the URL inside this page’s language.');
            $page['path']=$path;
        }
        $page['title'] = self::field($input,'title',255,true);
        $page['description'] = self::field($input,'description',500);
        if (isset($input['seoTitle'])) $page['seoTitle'] = self::field($input,'seoTitle',255);
        $html = $input['content'] ?? null;
        if (!is_string($html) || !mb_check_encoding($html,'UTF-8')) {
            throw new \InvalidArgumentException('Page content must be text.');
        }
        if(array_key_exists('builderDocument',$input)){
            if(!is_array($input['builderDocument']))throw new \InvalidArgumentException('Invalid visual page.');
            $site=$this->workspace();$base=PageBuilder::load($page,$site);
            $sources=PageBuilder::sources($base['sources'],$site);
            $images=array_keys((new FileMedia($this,dirname(__DIR__,2).'/public'))->files(false));
            PageBuilder::validate($input['builderDocument'],$sources,($page['layoutSlot']??'')==='body',$images,($page['layoutSlot']??'')==='body');
            $page['builderDocument']=$input['builderDocument'];$page['builderSources']=$base['sources']+PageBuilder::usedSources($page['builderDocument'],$sources);if(strlen(json_encode($page['builderSources'],JSON_THROW_ON_ERROR))>4000000)throw new \InvalidArgumentException('This page contains too many original components.');
            $page['content']=PageBuilder::render($page['builderDocument'],$page['builderSources']);
        }else{
            if(isset($page['builderDocument'])&&$html!==$page['content'])throw new \InvalidArgumentException('Use the visual builder to edit this page.');
            $page['content'] = isset($page['builderDocument'])?$html:(new EditorContentSanitizer())->sanitize($html);
        }
        foreach(['featuredImage'=>1200,'featuredAlt'=>300] as $key=>$max)if(array_key_exists($key,$input)){
            $value=self::field($input,$key,$max);if($key==='featuredImage'&&$value!==''&&!in_array($value,array_keys((new FileMedia($this,dirname(__DIR__,2).'/public'))->files(false)),true))throw new \InvalidArgumentException('Choose a featured image from the library.');$page[$key]=$value;
        }
        if (isset($page['template']) && array_key_exists('themeFields',$input)) {
            if (!is_array($input['themeFields'])) throw new \InvalidArgumentException('Invalid content fields.');
            $page['themeFields'] = SitePackage::validate($page,$input['themeFields']);
        }
        if (isset($page['template']) && array_key_exists('themeImageSettings',$input)) {
            $page['themeImageSettings'] = SitePackage::validateImageSettings($page,$input['themeImageSettings']);
        }
        if(isset($page['template'])&&array_key_exists('themeHiddenSections',$input))$page['themeHiddenSections']=Sections::validate($page,$input['themeHiddenSections']);
        if(array_key_exists('fields',$input))$page['fields']=Fields::clean($this->workspace(),$input['category']??$page['category']??'', $input['fields'],$page['fields']??[],false,$page['kind']);
        return $page;
    }

    public static function field(array $input, string $key, int $max, bool $required = false): string
    {
        $value = $input[$key] ?? '';
        if (!is_string($value) || !mb_check_encoding($value,'UTF-8') || str_contains($value,"\0")
            || mb_strlen($value)>$max || ($required && trim($value)==='')) {
            throw new \InvalidArgumentException('Check the '.$key.' field.');
        }
        return trim($value);
    }

    public static function slugFromTitle(string $title): string
    {
        $text=strtr(mb_strtolower($title),['ä'=>'ae','ö'=>'oe','ü'=>'ue','ß'=>'ss']);
        if(function_exists('iconv')){$converted=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$text);if($converted!==false)$text=$converted;}
        return trim(substr(preg_replace('/[^a-z0-9]+/','-',strtolower($text)),0,100),'-');
    }

    public function createEntry(array $input,string $actor='owner'): string
    {
        return $this->initializeEntry($input,$actor)['id'];
    }

    /** Private working entry opened directly in the editor; hidden from lists until saved. */
    public function createAutoDraft(string $kind,bool $event,string $actor,string $pattern=''): array
    {
        $site=$this->workspace();$category=SiteOptions::defaults($site)['default_category'];
        if($event){if(!Plugins::enabled($site,'events'))throw new \InvalidArgumentException('Activate the Events plugin first.');foreach(array_keys($site['categories']) as $key)if(str_starts_with($key,'event-')){$category=$key;break;}}
        return $this->initializeEntry(['title'=>'New entry','slug'=>'draft-'.bin2hex(random_bytes(8)),'kind'=>$kind,'locale'=>Languages::primary($site),'category'=>$category,'builderPattern'=>$pattern],$actor,null,'draft',true);
    }

    public function composeArticle(array $input,string $actor,string $intent): array
    {
        if (!in_array($intent,['draft','preview','publish'],true) || !is_array($input['document']??null)) {
            throw new \InvalidArgumentException('Choose an article action and supply its content.');
        }
        $fields = array_intersect_key($input,array_flip(['title','slug','locale','category','description','seoTitle','featuredImage','featuredAlt','fields']));
        return $this->initializeEntry(['kind'=>'article']+$fields,$actor,$input['document'],$intent);
    }

    private function initializeEntry(array $input,string $actor,?array $document=null,string $intent='draft',bool $autoDraft=false): array
    {
        $title = self::field($input,'title',255,true);
        $slug = strtolower(self::field($input,'slug',100));
        if($slug==='')$slug=self::slugFromTitle($title);
        $locale = self::field($input,'locale',10,true);
        $kind = self::field($input,'kind',10,true);
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)
            || (!isset(Languages::CHOICES[$locale])||((isset($this->workspace()['contentLanguages'])||isset($this->workspace()['plugins']['multilingual']))&&!Languages::enabled($this->workspace(),$locale))) || !in_array($kind,['page','article'],true)) {
            throw new \InvalidArgumentException('Use a valid type and language and a URL slug such as opening-hours.');
        }
        $prefix = Languages::prefix($this->workspace(),$locale);
        $path = $prefix.($kind==='article'?(Languages::code($locale)==='de'?'artikel/':'articles/'):'').$slug.'/';
        if (!self::isPagePath($path)) throw new \InvalidArgumentException('That URL is reserved.');

        $templateId=isset($input['template'])?self::field($input,'template',100):'';
        return $this->locked(function () use ($title,$locale,$kind,$path,$templateId,$input,$slug,$actor,$document,$intent,$autoDraft) {
            $site = $this->workspace();
            if ($document!==null && (!PageBuilder::enabled() || isset($site['packageVersion']))) {
                throw new \InvalidArgumentException('Use the editor for this website’s article template.');
            }
            $options=SiteOptions::defaults($site);
            $category=isset($input['category'])?self::field($input,'category',60,true):null;
            if($category!==null&&!isset($options['categories'][$category]))throw new \InvalidArgumentException('Choose an existing category.');
            $newCategory=$kind==='article'&&$category!==null?$category:$options['default_category'];
            if ($document!==null && str_starts_with($newCategory,'event-')) throw new \InvalidArgumentException('Choose an article category.');
            $account = $this->accessAccount($actor);
            $article = $kind==='article';
            $feature = $article ? (str_starts_with($newCategory,'event-')?'events':'articles') : 'pages';
            $designer = Access::enabled($account,'editor:design');
            if (!Access::canCreate($account,$site,$feature)) throw new \InvalidArgumentException('Creating this content type is locked.');
            if($kind==='article'&&str_starts_with($newCategory,'event-')){
                if(!Plugins::enabled($site,'events'))throw new \InvalidArgumentException('Activate the Events plugin first.');
                $path=rtrim(Languages::prefix($site,$locale),'/').'/events/'.$slug.'/';
            }
            foreach ($site['pages'] as $page) {
                if ($page['path']===$path) throw new Conflict('A page already uses this URL.');
            }
            if (in_array($path,array_column($this->published()['pages'],'path'),true)) throw new Conflict('A published page already uses this URL.');
            if (isset($site['aliases'][$path])) throw new Conflict('That URL is reserved for a redirect.');
            $patternId=self::field($input,'builderPattern',100);$pattern=null;
            if($patternId!==''){
                if (!Access::enabled($account,'workspace:layouts')) throw new \InvalidArgumentException('Reusable layouts are locked.');
                $pattern=$site['builderLibrary'][$patternId]??throw new \InvalidArgumentException('Layout no longer exists.');
                if($pattern['kind']!==($kind==='article'?'post':'page'))throw new \InvalidArgumentException('Choose a layout for this content type.');
                if (!$designer) PageBuilder::validateAuthorDocument($pattern['document'],$pattern['sources']);
                Access::assertModules($account,$pattern['document']);
                if(!empty($pattern['themeTemplate']))$templateId=$pattern['themeTemplate'];
            }
            $id = bin2hex(random_bytes(12));
            $footer = '';
            foreach ($site['pages'] as $page) {
                if ($page['locale']===$locale && $page['footer']!=='') { $footer=$page['footer']; break; }
            }
            $site['pages'][$id] = [
                'id'=>$id,'path'=>$path,'kind'=>$kind,'locale'=>$locale,'title'=>$title,'seoTitle'=>'',
                'description'=>'','content'=>$kind==='page'?'<main id="main" class="file-article vh-wrap"></main>':'',
                'footer'=>$footer,'translationKey'=>null,'version'=>1,'wasPublished'=>false,'updatedAt'=>gmdate('c'),
            ];
            if ($kind==='article'){$site['pages'][$id]['category'] = $newCategory;if(str_starts_with($newCategory,'event-'))$site['pages'][$id]['carePlugin']='events';}
            if($kind==='article'&&str_starts_with($newCategory,'event-'))$site['pages'][$id]['fields']=Fields::clean($site,$newCategory,$input['fields']??[],[],false);
            if(isset($site['packageVersion'])){
                if($templateId===''){
                    $package=json_decode((string)file_get_contents($this->root.'/site-package.json'),true,128,JSON_THROW_ON_ERROR);
                    $templateId=$package['creationTemplates'][$kind]??'';
                    if($autoDraft&&$templateId==='')foreach($package['templates'] as $candidate)if($candidate['kind']===$kind&&empty($candidate['reviewOnly'])){$templateId=$candidate['id'];break;}
                }
                if($templateId==='')throw new \InvalidArgumentException('Choose a page template.');
                $template=SitePackage::template($templateId);
                if($template['kind']!==$kind)throw new \InvalidArgumentException('Choose a template for this content type.');
                if (!$designer&&!empty($template['reviewOnly'])) throw new \InvalidArgumentException('Choose an approved article layout.');
                $site['pages'][$id]['template']=$templateId;
                $site['pages'][$id]['themeFields']=array_map(static fn($f)=>$f['value'],$template['fields']);
                if($template['titleField'])$site['pages'][$id]['themeFields'][$template['titleField']]=Renderer::escape($title);
                $site['pages'][$id]['publishedAt']=gmdate('c');
            }
            if($pattern!==null){
                $site['pages'][$id]['builderDocument']=$pattern['document'];$site['pages'][$id]['builderSources']=$pattern['sources'];
                $site['pages'][$id]['content']=PageBuilder::render($pattern['document'],$pattern['sources']);
            }
            if($document!==null){
                $baseline=$site['pages'][$id];
                $baseline['builderDocument']=['version'=>1,'nodes'=>[['id'=>'post-paragraph','type'=>'element','module'=>'paragraph','tag'=>'p','props'=>[],'children'=>[]]]];
                $baseline['builderSources']=[];
                $baseline['fields']=[];
                $values=array_intersect_key($input,array_flip(['description','seoTitle','featuredImage','featuredAlt']));
                $entry=$this->applyValues($baseline,$values+['title'=>$title,'content'=>'','builderDocument'=>$document]);
                PageBuilder::validateAuthorDocument($document,$entry['builderSources']);
                $publishing=$intent==='publish';
                $entry['fields']=Fields::clean($site,$newCategory,$input['fields']??[],[],$publishing);
                $caps=EditorAccess::resolve($account);
                if ($publishing && !Access::enabled($account,'workspace:publishing')) throw new \InvalidArgumentException('Publishing is locked for this account.');
                EditorAccess::assertPage($baseline,$entry,$caps,$publishing);
                Workspace::assertPage($baseline,$entry,Workspace::rules($account));
                Access::assertModules($account,$document,$baseline['builderDocument']);
                if ($intent==='preview') return $entry;
                if ($publishing) {
                    $entry['wasPublished']=true;
                    $entry['publishedAt']=gmdate('c');
                    $live=$this->published();
                    $live['pages'][$id]=$entry;
                    $release=$this->build($live);
                }
                $site['pages'][$id]=$entry;
                $this->write($this->root.'/workspace.json',$site);
                if ($publishing) $this->activate($release);
                return $entry;
            }
            if($kind==='article'&&PageBuilder::enabled()&&!isset($site['pages'][$id]['template'])&&!isset($site['pages'][$id]['builderDocument'])){
                $site['pages'][$id]['builderDocument']=['version'=>1,'nodes'=>[['id'=>'post-paragraph','type'=>'element','module'=>'paragraph','tag'=>'p','props'=>[],'children'=>$autoDraft?[]:[['id'=>'post-text','type'=>'text','text'=>'Write your article here.']]]]];
                $site['pages'][$id]['builderSources']=[];$site['pages'][$id]['content']=PageBuilder::render($site['pages'][$id]['builderDocument'],[]);
            }
            if($autoDraft){$site['pages'][$id]['autoDraft']=true;$site['pages'][$id]['title']='';}
            $this->write($this->root.'/workspace.json',$site);
            return $site['pages'][$id];
        });
    }

    public function updateBuilderLibrary(array $input,string $author): array
    {
        return $this->locked(function()use($input,$author){
            $account=$this->accessAccount($author);
            $caps=EditorAccess::resolve($account);
            $caps['publish']=$caps['publish']&&Access::enabled($account,'workspace:publishing');
            if(!$caps['design']||!Access::enabled($account,'workspace:layouts'))throw new \InvalidArgumentException('Pattern editing requires layout access.');
            $site=$this->workspace();$version=$site['builderLibraryVersion']??1;
            if(($input['version']??null)!==$version)throw new Conflict('Patterns changed in another session. Reload before saving.');
            $operation=$input['operation']??'save';$id=self::field($input,'id',100);
            if($operation==='default'){
                if(!$caps['shared']||!$caps['publish'])throw new \InvalidArgumentException('Shared template publishing is locked.');
                if($id!==''&&($site['builderLibrary'][$id]['kind']??'')!=='template')throw new \InvalidArgumentException('Choose a blog template.');
                $live=$this->published();if($id!==''&&!isset($live['builderLibrary'][$id]))throw new \InvalidArgumentException('Publish this template before selecting it as the default.');
                foreach($live['pages'] as $p)if($id!==''&&$p['kind']==='article'&&isset($p['template']))throw new \InvalidArgumentException('Existing custom-theme articles need an article-content adapter before enabling a shared blog layout.');
                $site['builderArticleTemplate']=$id?:null;$live['builderArticleTemplate']=$id?:null;
            }elseif($operation==='delete'){
                if(!isset($site['builderLibrary'][$id]))throw new \OutOfBoundsException('Pattern not found.');
                $live=$this->published();if(($site['builderArticleTemplate']??null)===$id||($live['builderArticleTemplate']??null)===$id||Categories::usesTemplate($site,$id)||Categories::usesTemplate($live,$id))throw new \InvalidArgumentException('Choose another blog template before deleting this one.');
                if(($site['builderLibrary'][$id]['kind']??'')==='template'&&!$caps['shared'])throw new \InvalidArgumentException('Shared templates are locked.');
                unset($site['builderLibrary'][$id]);
                if(isset($live['builderLibrary'][$id])){if(!$caps['publish'])throw new \InvalidArgumentException('Template publishing is locked.');unset($live['builderLibrary'][$id]);}else $live=null;
            }elseif($operation==='save'){
                if($id==='')$id=bin2hex(random_bytes(12));elseif(!preg_match('/^[a-z0-9-]{1,100}$/D',$id))throw new \InvalidArgumentException('Invalid pattern identity.');
                $kind=self::field($input,'kind',20,true);if(!in_array($kind,['page','post','section','template'],true))throw new \InvalidArgumentException('Choose a pattern type.');
                if(isset($site['builderLibrary'][$id])&&$site['builderLibrary'][$id]['kind']!==$kind)throw new \InvalidArgumentException('A saved pattern cannot change its type.');
                if($kind==='template'&&!$caps['shared'])throw new \InvalidArgumentException('Shared templates are locked.');
                if(count($site['builderLibrary']??[])>=PageBuilder::catalog()['limits']['patterns']&&!isset($site['builderLibrary'][$id]))throw new \InvalidArgumentException('The pattern library is full.');
                $name=self::field($input,'name',100,true);$document=$input['document']??null;if(!is_array($document))throw new \InvalidArgumentException('Missing pattern modules.');
                $sources=PageBuilder::sources([],$site);$pageId=self::field($input,'pageId',100);
                if($pageId!==''&&isset($site['pages'][$pageId])){
                    if (!Access::enabled($account,Access::contentFeature($site['pages'][$pageId]))) throw new \InvalidArgumentException('This content type is locked.');
                    $sources+=PageBuilder::load($site['pages'][$pageId],$site)['sources'];
                }
                PageBuilder::validate($document,$sources,$kind==='template',array_keys((new FileMedia($this,dirname(__DIR__,2).'/public'))->files(false)));
                Access::assertModules($account,$document,$site['builderLibrary'][$id]['document']??[]);
                $site['builderLibrary'][$id]=['id'=>$id,'name'=>$name,'kind'=>$kind,'document'=>$document,'sources'=>PageBuilder::usedSources($document,$sources),'updatedAt'=>gmdate('c')];
                if(in_array($kind,['page','post'],true)&&$pageId!==''&&isset($site['pages'][$pageId]['template']))$site['builderLibrary'][$id]['themeTemplate']=$site['pages'][$pageId]['template'];
                $live=null;if(($input['publish']??false)===true){if($kind!=='template'||!$caps['publish'])throw new \InvalidArgumentException('Only shared blog templates can be published here.');$live=$this->published();$live['builderLibrary'][$id]=$site['builderLibrary'][$id];}
            }else throw new \InvalidArgumentException('Unknown pattern action.');
            if(strlen(json_encode($site['builderLibrary']??[],JSON_THROW_ON_ERROR))>8000000)throw new \InvalidArgumentException('The pattern library is too large.');
            $site['builderLibraryVersion']=$version+1;$release=$live!==null?$this->build($live):null;
            $this->write($this->root.'/workspace.json',$site);if($release!==null)$this->activate($release);
            return ['id'=>$id,'version'=>$version+1,'library'=>PageBuilder::library($site),'default'=>$site['builderArticleTemplate']??null];
        });
    }

    public function configureDeployment(string $origin,bool $discourageIndexing=true): void
    {
        if(!preg_match('~^(?:https://[a-z0-9.-]+(?::[0-9]{2,5})?|http://127\.0\.0\.1:[0-9]{4,5})$~iD',$origin))throw new \InvalidArgumentException('Use a website origin without a path.');
        $this->locked(function()use($origin,$discourageIndexing){
            $site=$this->workspace();$live=$this->published();
            $site['origin']=$live['origin']=$origin;$site['discourage_indexing']=$live['discourage_indexing']=$discourageIndexing;
            $release=$this->build($live);$this->write($this->root.'/workspace.json',$site);$this->activate($release);
        });
    }

    /** Move the canonical domain to the serving host, keeping the installation's indexing policy. */
    public function adoptOrigin(string $origin): void
    {
        $this->configureDeployment($origin,(bool)($this->published()['discourage_indexing']??true));
    }

    public function updateBooking(string $url, int $version): void
    {
        $url = self::bookingUrl($url);
        $this->locked(function () use ($url,$version) {
            $site = $this->workspace();
            if ($site['configVersion']!==$version) throw new Conflict('Booking settings changed. Reload the dashboard.');
            $site['bookingUrl'] = $url;
            $site['configVersion']++;
            $live = $this->published();
            $live['bookingUrl'] = $url;
            $release = $this->build($live);
            $this->write($this->root.'/workspace.json',$site);
            $this->activate($release);
        });
    }

    public function restore(string $release): void
    {
        $this->locked(function () use ($release) {
            $live = $this->published($release);
            $site = $this->workspace();
            $hidden = array_filter($site['pages'], static fn(array $page): bool => isset($page['trashedAt']));
            $pages = array_diff_key($live['pages'], $hidden, $site['purgedPages'] ?? []);
            $first=reset($pages);$sharedChrome=$first&&isset($first['template'])&&!empty(SitePackage::template($first['template'])['sharedChromeTemplate']);
            if ($sharedChrome || $pages !== $live['pages'] || ($live['presentationVersion']??0)!==Renderer::PRESENTATION_VERSION) {
                $live['pages'] = $pages;
                $release = $this->build($live);
            }
            $site['configVersion']++;
            $this->write($this->root.'/workspace.json',$site);
            $this->activate($release);
        });
    }

    public function refreshPresentation(): void
    {
        $this->locked(function () {
            $live = $this->published();
            if (($live['presentationVersion']??0)!==Renderer::PRESENTATION_VERSION) $this->activate($this->build($live));
        });
    }

    public function rebuildPublished(): void
    {
        $this->locked(fn()=>$this->activate($this->build($this->published())));
    }

    public function setPublication(string $id,bool $published,string $actor='owner'): void
    {
        $this->locked(function () use ($id,$published,$actor) {
            $page = $this->workspace()['pages'][$id]??null;
            if (!$page || !empty($page['autoDraft']) || isset($page['trashedAt']) || (!$published&&Languages::isHome($this->workspace(),$page['path']))) throw new \InvalidArgumentException('This publication cannot be changed here.');
            $account = $this->accessAccount($actor);
            foreach ([Access::contentFeature($page),'publishFromList','editor:publish','workspace:publishing'] as $feature) {
                if (!Access::enabled($account,$feature)) throw new \InvalidArgumentException('Publishing is locked for this account.');
            }
            if($published)Plugins::requirePage($this->workspace(),$page);
            $live = $this->published();
            if ($published && !isset($live['pages'][$id])) {
                if (in_array($page['kind'],['page','article'],true)) $page['fields']=Fields::clean($this->workspace(),$page['category']??SiteOptions::defaults($this->workspace())['default_category'],[],$page['fields']??[],true,$page['kind']);
                $live['pages'][$id]=$page;
            }
            elseif (!$published) unset($live['pages'][$id]);
            $this->activate($this->build($live));
        });
    }

    public function recordPageView(string $path): void
    {
        // Optional counters must never wait behind publishing or another visitor.
        $lock=@fopen($this->root.'/views.lock','c');if(!$lock)return;
        try {
            if(!flock($lock,LOCK_EX|LOCK_NB))return;
            $file = $this->root.'/views.json';
            unset(self::$readCache[$file]);
            $views = is_file($file)?$this->read($file):[];
            $today = gmdate('Y-m-d');
            $limit = gmdate('Y-m-d',strtotime('-29 days'));
            $views = array_filter($views,static fn(string $day):bool=>$day>=$limit,ARRAY_FILTER_USE_KEY);
            $views[$today][$path] = ($views[$today][$path]??0)+1;
            $this->write($file,$views);
        } finally {fclose($lock);}
    }

    public function pageViews(): array
    {
        $file = $this->root.'/views.json';
        $views = is_file($file)?$this->read($file):[];
        $limit = gmdate('Y-m-d',strtotime('-29 days'));
        $views = array_filter($views,static fn(string $day):bool=>$day>=$limit,ARRAY_FILTER_USE_KEY);
        $total = 0;
        $pages = [];
        foreach ($views as $day) {
            $total += array_sum($day);
            $pages += $day;
        }
        return [$total,count($views),count($pages),$total/30,array_sum($views[gmdate('Y-m-d')]??[])];
    }

    public function changeTrash(string $id, string $action): void
    {
        $this->locked(function () use ($id,$action) {
            $site = $this->workspace();
            $page = $site['pages'][$id] ?? throw new \OutOfBoundsException('Content not found.');
            if (!in_array($page['kind'],['page','article'],true) || Languages::isHome($site,$page['path'])) {
                throw new \InvalidArgumentException('This page is required for the website.');
            }
            $live = $this->published();
            $previous = $live;
            if ($action === 'trash' && !isset($page['trashedAt'])) {
                $page['trashedAt'] = gmdate('c');
                $page['previousPublication'] = $live['pages'][$id] ?? null;
                unset($live['pages'][$id]);
            } elseif ($action === 'restore' && isset($page['trashedAt'])) {
                if (isset($page['previousPublication'])) $live['pages'][$id] = $page['previousPublication'];
                unset($page['trashedAt'],$page['previousPublication']);
            } elseif ($action === 'purge' && isset($page['trashedAt'])) {
                unset($site['pages'][$id]);
                $site['purgedPages'][$id] = true;
            } else {
                throw new Conflict('The content status has already changed.');
            }
            if ($action !== 'purge') {
                $page['version']++;
                $page['updatedAt'] = gmdate('c');
                if ($action === 'restore' && isset($live['pages'][$id]) && $live['pages'][$id]['version'] === $page['version'] - 2) {
                    $live['pages'][$id]['version'] = $page['version'];
                }
                $site['pages'][$id] = $page;
            }
            $release = $live !== $previous ? $this->build($live) : null;
            $this->write($this->root.'/workspace.json',$site);
            if ($release !== null) $this->activate($release);
        });
    }

    /** Apply a category change to the working copy and the live site, then publish. The callback gets each site by reference. */
    public function changeCategories(callable $change): mixed
    {
        return $this->locked(function () use ($change) {
            $site = $this->workspace();
            $live = $this->published();
            $result = $change($site);
            $change($live);
            $site['configVersion'] = ($site['configVersion'] ?? 1) + 1;
            $release = $this->build($live);
            $this->write($this->root.'/workspace.json',$site);
            $this->activate($release);
            return $result;
        });
    }

    public function updateGlobalLayout(string $locale,string $slot,array $input,string $author='owner'): array
    {
        return $this->locked(function()use($locale,$slot,$input,$author){
            if(array_diff(array_keys($input),['version','document','publish','enabled'])||!is_int($input['version']??null)||!is_bool($input['publish']??null)||!is_array($input['document']??null)||isset($input['enabled'])&&!is_bool($input['enabled']))throw new \InvalidArgumentException('Provide layout version, document and publish.');
            $site=$this->workspace();$base=SiteLayout::load($site,$locale,$slot);
            if($base['version']!==$input['version'])throw new Conflict('The global layout changed. Read it again before saving.');
            $account=$this->accessAccount($author);$caps=EditorAccess::resolve($account);
            if(!$caps['design']||!$caps['shared']||!Access::enabled($account,'workspace:globalStyles')||($input['publish']&&!$caps['publish']))throw new \InvalidArgumentException('Global layout editing is locked for this account.');
            if($input['publish']&&!(Workspace::rules($account)['publishing']??true))throw new \InvalidArgumentException('Publishing is locked for this account.');
            $sources=PageBuilder::sources($base['sources'],$site);
            PageBuilder::validate($input['document'],$sources,false,array_keys((new FileMedia($this,dirname(__DIR__,2).'/public'))->files(false)));
            Access::assertModules($account,$input['document'],$base['document']);
            if(count($input['document']['nodes'])!==1||($input['document']['nodes'][0]['tag']??'')!==$slot)throw new \InvalidArgumentException('A global layout needs one matching header or footer root.');
            $before=SiteLayout::page($site,$locale,$slot);$after=$before;$after['builderDocument']=$input['document'];
            Workspace::assertPage($before,$after,Workspace::rules($account));
            $part=['version'=>$base['version']+1,'updatedAt'=>gmdate('c'),'enabled'=>$input['enabled']??true,'document'=>$input['document'],'sources'=>PageBuilder::usedSources($input['document'],$sources)];
            $site['globalLayouts'][$locale][$slot]=$part;unset($site['layoutSets']['default']['parts'][$locale][$slot]);
            if($input['publish']){$live=$this->published();$live['globalLayouts'][$locale][$slot]=$part;unset($live['layoutSets']['default']['parts'][$locale][$slot]);$release=$this->build($live);}
            $this->write($this->root.'/workspace.json',$site);if(isset($release))$this->activate($release);
            return ['layout'=>$part,'page'=>SiteLayout::page($site,$locale,$slot),'published'=>$input['publish']];
        });
    }

    public function ensureVitaDetails(): void {
        $site=$this->workspace();if(self::starterOf($site)!=='vita'||!empty($site['vitaDetailsVersion']))return;
        $this->locked(function(){
            $site=$this->workspace();if(!empty($site['vitaDetailsVersion']))return;
            $this->write($this->root.'/backups/before-content-details-'.gmdate('YmdHis').'.json',$site);
            $next=Fields::withVitaDetails($site);$live=Fields::withVitaDetails($this->published());
            $release=$this->build($live);$this->write($this->root.'/workspace.json',$next);$this->activate($release);
        });
    }

    public function ensureVitaLayouts(): void
    {
        if(Store::starterOf($this->workspace())!=='vita'||!empty($this->workspace()['vitaLayoutSetsVersion']))return;
        $this->locked(function(){
            $site=$this->workspace();if(!empty($site['vitaLayoutSetsVersion']))return;
            $site=LayoutSets::withVitaDefaults($site);$live=LayoutSets::withVitaDefaults($this->published());
            $release=$this->build($live);$this->write($this->root.'/workspace.json',$site);$this->activate($release);
        });
    }

    /** Save presentation rules without publishing page drafts. */
    public function updateLayoutSets(array $input,string $author='owner'): array
    {
        return $this->locked(function()use($input,$author){
            $site=$this->workspace();if(($input['version']??null)!==($site['layoutSetsVersion']??1))throw new Conflict('Site layouts changed. Reload this screen.');
            $account=$this->accessAccount($author);$caps=EditorAccess::resolve($account);
            if(!$caps['design']||!$caps['shared']||!Access::enabled($account,'siteDesign')||!Access::enabled($account,'workspace:globalStyles'))throw new \InvalidArgumentException('Shared layout editing is locked for this account.');
            if(($input['operation']??'')==='publish'&&(!$caps['publish']||!Access::enabled($account,'workspace:publishing')))throw new \InvalidArgumentException('Publishing is locked for this account.');
            if(($input['operation']??'')==='paste-area'){
                $base=LayoutSets::load($site,$input['id']??'',$input['locale']??'',$input['slot']??'');$source=LayoutSets::load($site,$input['sourceId']??'',$input['sourceLocale']??'',$input['slot']??'');
                PageBuilder::validate($source['document'],$source['sources'],($input['slot']??'')==='body',array_keys((new FileMedia($this,dirname(__DIR__,2).'/public'))->files(false)),($input['slot']??'')==='body');Access::assertModules($account,$source['document'],$base['document']);
            }
            $site=LayoutSets::change($site,$input);$site['layoutSetsVersion']=($site['layoutSetsVersion']??1)+1;
            if(($input['operation']??'')==='publish'){
                $live=$this->published();foreach(['layoutSets','layoutSetsVersion','layoutSetLibrary','globalLayouts'] as $key)if(isset($site[$key]))$live[$key]=$site[$key];
                $release=$this->build($live);
            }
            $this->write($this->root.'/workspace.json',$site);if(isset($release))$this->activate($release);
            return ['sets'=>LayoutSets::all($site),'library'=>$site['layoutSetLibrary']??[],'version'=>$site['layoutSetsVersion']];
        });
    }

    public function updateLayoutPart(string $setId,string $locale,string $slot,array $input,string $author='owner'): array
    {
        return $this->locked(function()use($setId,$locale,$slot,$input,$author){
            $site=$this->workspace();$base=LayoutSets::load($site,$setId,$locale,$slot);
            if(($input['version']??null)!==$base['version'])throw new Conflict('This layout area changed. Reload the editor.');
            $account=$this->accessAccount($author);$caps=EditorAccess::resolve($account);$publish=($input['publish']??false)===true;
            if(!$caps['design']||!$caps['shared']||!Access::enabled($account,'siteDesign')||!Access::enabled($account,'workspace:globalStyles'))throw new \InvalidArgumentException('Shared layout editing is locked for this account.');
            if($publish&&(!$caps['publish']||!Access::enabled($account,'workspace:publishing')))throw new \InvalidArgumentException('Publishing is locked for this account.');
            $sources=PageBuilder::sources($base['sources'],$site);$document=$input['document']??[];
            PageBuilder::validate($document,$sources,$slot==='body',array_keys((new FileMedia($this,dirname(__DIR__,2).'/public'))->files(false)),$slot==='body');
            Access::assertModules($account,$document,$base['document']);
            if(count($document['nodes'])!==1||($document['nodes'][0]['tag']??'')!==($slot==='body'?'main':$slot))throw new \InvalidArgumentException('Keep one matching root in this layout area.');
            $before=LayoutSets::page($site,$setId,$locale,$slot);$after=$before;$after['builderDocument']=$document;Workspace::assertPage($before,$after,Workspace::rules($account));
            $part=['version'=>$base['version']+1,'mode'=>'custom','preserveBody'=>!empty($base['preserveBody'])&&!str_contains(json_encode($document),'"binding":"title"'),'updatedAt'=>gmdate('c'),'document'=>$document,'sources'=>PageBuilder::usedSources($document,$sources)];
            $sets=LayoutSets::all($site);$sets[$setId]['parts'][$locale][$slot]=$part;$site['layoutSets']=$sets;$site['layoutSetsVersion']=($site['layoutSetsVersion']??1)+1;
            if($publish){$live=$this->published();$liveSets=LayoutSets::all($live);if(!isset($liveSets[$setId]))throw new \InvalidArgumentException('Apply the layout assignments before publishing this area.');$liveSets[$setId]['parts'][$locale][$slot]=$part;$live['layoutSets']=$liveSets;$release=$this->build($live);}
            $this->write($this->root.'/workspace.json',$site);if(isset($release))$this->activate($release);
            return ['layout'=>$part,'page'=>LayoutSets::page($site,$setId,$locale,$slot),'published'=>$publish];
        });
    }

    /** Versioned activation migrations update live configuration without publishing dirty drafts. */
    public function setPlugins(array $enabled,int $version): void
    {
        $this->updatePlugins($version, static fn(array $site): array => Plugins::configure($site,$enabled));
    }

    public function setPlugin(string $id, bool $enabled, int $version): void
    {
        $this->updatePlugins($version, static fn(array $site): array => Plugins::set($site,$id,$enabled));
    }

    private function updatePlugins(int $version, callable $update): void
    {
        $this->locked(function()use($update,$version){
            $site=$this->workspace();if($site['configVersion']!==$version)throw new Conflict('Plugin settings changed. Reload this screen.');
            $site=$update($site);$site['configVersion']++;
            $live=$update($this->published());$live['configVersion']=$site['configVersion'];
            $release=$this->build($live);$this->write($this->root.'/workspace.json',$site);$this->activate($release);
        });
    }

    public function configureLanguages(array $locales,array $homes,int $version): void
    {
        $this->locked(function()use($locales,$homes,$version){
            $site=$this->workspace();if($site['configVersion']!==$version)throw new Conflict('Settings changed in another session. Reload this screen.');
            $live=$this->published();$next=Languages::rebase($site,$locales,$homes);
            $liveHomes=[];foreach($homes as $code=>$id)if(isset($live['pages'][$id]))$liveHomes[$code]=$id;
            if(!Languages::same($locales[0],Languages::primary($site))&&!isset($live['pages'][Languages::homeId($next,$locales[0])]))throw new \InvalidArgumentException('Create and publish a homepage in the new default language first.');
            $published=Languages::rebase($live,$locales,$liveHomes);
            $next=Plugins::set($next,'multilingual',count($locales)>1);$published=Plugins::set($published,'multilingual',count($locales)>1);
            $next['configVersion']++;$published['configVersion']=$next['configVersion'];
            $release=$this->build($published);$this->write($this->root.'/workspace.json',$next);$this->activate($release);
        });
    }

    public function createTranslation(string $sourceId,string $locale,string $actor): string
    {
        $site=$this->workspace();$source=$site['pages'][$sourceId]??throw new \OutOfBoundsException('Content not found.');
        if(!Plugins::enabled($site,'multilingual')||!Languages::enabled($site,$locale)||Languages::same($source['locale'],$locale))throw new \InvalidArgumentException('Choose an enabled translation language.');
        $account=$this->accessAccount($actor);if(!Access::enabled($account,Access::contentFeature($source)))throw new \InvalidArgumentException('This content is locked.');
        $group=($source['translationKey']??'')?:'translation-'.bin2hex(random_bytes(8));
        foreach($site['pages'] as $p)if(($p['translationKey']??null)===$group&&Languages::same($p['locale'],$locale))throw new \InvalidArgumentException('A translation already exists, possibly in Trash.');
        if($source['path']===Languages::prefix($site,$source['locale']))foreach($site['pages'] as $p)if($p['path']===Languages::prefix($site,$locale))throw new Conflict('A page already uses this URL.');
        $slug=basename(trim($source['path'],'/'))?:'home';
        $id=$this->createEntry(['title'=>$source['title'],'slug'=>$slug,'locale'=>$locale,'kind'=>$source['kind'],'category'=>$source['category']??SiteOptions::defaults($site)['default_category']],$actor);
        $this->locked(function()use($id,$sourceId,$source,$locale,$group){
            $site=$this->workspace();$created=$site['pages'][$id];
            foreach(['content','footer','builderDocument','builderSources','template','themeFields','themeImageSettings','themeHiddenSections','featuredImage','featuredAlt','fields','contactForm','seoTitle','description'] as $key)if(isset($source[$key]))$created[$key]=$source[$key];
            if($source['path']===Languages::prefix($site,$source['locale'])){
                $path=Languages::prefix($site,$locale);foreach($site['pages'] as $p)if($p['id']!==$id&&$p['path']===$path)throw new Conflict('A page already uses this URL.');$created['path']=$path;
            }
            $created['translationKey']=$group;$site['pages'][$id]=$created;$site['pages'][$sourceId]['translationKey']=$group;$site['pages'][$sourceId]['version']++;
            $live=$this->published();if(isset($live['pages'][$sourceId]))$live['pages'][$sourceId]['translationKey']=$group;
            $release=$this->build($live);$this->write($this->root.'/workspace.json',$site);$this->activate($release);
        });
        return $id;
    }

    public function updateSiteSettings(array $settings, int $version): void
    {
        $this->locked(function () use ($settings,$version) {
            $site = $this->workspace();
            if ($site['configVersion'] !== $version) throw new Conflict('Settings changed in another session. Reload this screen.');
            if(isset($settings['language'])&&!Languages::same($settings['language'],Languages::primary($site)))throw new \InvalidArgumentException('Change the default website language in Languages setup.');
            if (isset($settings['categories'])) {
                foreach ($site['pages'] as $page) {
                    if (isset($page['category']) && !isset($settings['categories'][$page['category']])) throw new \InvalidArgumentException('Reassign articles before removing a category they use.');
                }
            }
            if(isset($settings['builderDesign']))$settings['builderDesign']=PageBuilder::designInput($settings['builderDesign']);
            $site = array_replace($site,$settings);
            $site['configVersion']++;
            $release = $this->build(array_replace($this->published(),$settings));
            $this->write($this->root.'/workspace.json',$site);
            $this->activate($release);
        });
    }

    public function tickets(): array
    {
        $file = $this->root.'/support.json';
        return is_file($file) ? $this->read($file) : [];
    }

    public function inquiries(): array
    {
        $file = $this->root.'/inquiries.json';
        return is_file($file) ? $this->read($file) : [];
    }

    /** Resolve the submission's source from the published site before adding it to the private inbox. */
    public function addInquiry(array $input): array
    {
        return $this->locked(function () use ($input) {
            $site = $this->published();
            if (!Plugins::enabled($site,'forms')) throw new \InvalidArgumentException('This form is not available.');
            $contact = array_key_exists('page', $input);
            $post = $site['pages'][self::field($input, $contact ? 'page' : 'post', 80, true)] ?? null;
            if (!$post || isset($post['trashedAt']) || empty($post['wasPublished']) || !Plugins::visible($site, $post)
                || ($contact ? ($post['kind'] !== 'page' || empty($post['contactForm'])) : $post['kind'] !== 'article')) {
                throw new \InvalidArgumentException($contact ? 'This contact form is not available.' : 'This post is not available.');
            }
            $email = self::field($input,'email',254,true);
            if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new \InvalidArgumentException('Enter a valid email address.');
            $items = $this->inquiries();
            if (count($items) >= 1000) throw new \InvalidArgumentException('The inbox is full. Please contact us directly.');
            $id = bin2hex(random_bytes(12));
            $items[$id] = ['id'=>$id,'createdAt'=>gmdate('c'),'name'=>self::field($input,'name',120,true),'email'=>$email,'phone'=>self::field($input,'phone',40),
                'message'=>self::field($input,'message',4000,true),'postId'=>$post['id'],'postTitle'=>$post['title'],'postPath'=>$post['path'],
                'category'=>$post['category']??'','fields'=>$post['fields']??[],'read'=>false,'contact'=>$contact];
            $this->write($this->root.'/inquiries.json',$items);
            return $items[$id];
        });
    }

    public function changeInquiry(string $action, array $ids): void
    {
        $this->locked(function () use ($action,$ids) {
            $items = $this->inquiries();
            foreach ($ids as $id) {
                if (!isset($items[$id])) continue;
                if ($action==='delete') unset($items[$id]);
                else $items[$id]['read'] = $action==='read';
            }
            $this->write($this->root.'/inquiries.json',$items);
        });
    }

    public function mediaMetadata(): array
    {
        $file = $this->root.'/media.json';
        return is_file($file) ? $this->read($file) : [];
    }

    public function replaceMediaSources(array $replacements,string $reason='optimization'): void
    {
        if(!$replacements)return;
        $this->locked(function()use($replacements,$reason){
            foreach($replacements as $old=>$new)if(!MediaRoutes::publicMedia($old)||!MediaRoutes::publicMedia($new))throw new \InvalidArgumentException('Choose public media files.');
            MediaRoutes::flatten($this->workspace()['mediaAliases']??[],array_replace($this->workspace()['mediaReplacements']??[],$replacements));
            $replace=function(mixed $value)use(&$replace,$replacements):mixed{
                if(is_string($value))return strtr($value,$replacements);
                if(is_array($value))foreach($value as &$item)$item=$replace($item);
                return $value;
            };
            $site=$this->workspace();$live=$this->published();
            foreach([&$site,&$live] as &$target){
                foreach($target['pages'] as &$page){$updated=$replace($page);if($updated!==$page){$updated['version']++;$updated['updatedAt']=gmdate('c');}$page=$updated;}unset($page);
                foreach(['themeSharedFields','sharedFooters','menus','footerMenus'] as $key)if(isset($target[$key]))$target[$key]=$replace($target[$key]);
                $target['mediaReplacements']=MediaRoutes::flatten([],array_replace($target['mediaReplacements']??[],$replacements));
                $target['themeSharedVersion']=($target['themeSharedVersion']??1)+1;
            }unset($target);
            $release=$this->build($live);
            $metadata=$this->mediaMetadata();
            foreach($replacements as $old=>$new){$metadata[$old][$reason==='replacement'?'replacedBy':'optimizedTo']=$new;$metadata[$new]['replaces']=$old;}
            $this->write($this->root.'/media.json',$metadata);$this->write($this->root.'/workspace.json',$site);$this->activate($release);
        });
    }

    public function setMediaAliases(array $changes): void
    {
        $this->locked(function()use($changes){
            $site=$this->workspace();$live=$this->published();$aliases=$site['mediaAliases']??[];
            foreach($changes as $old=>$target){
                $old=MediaRoutes::normalize($old);
                if(!MediaRoutes::legacy($old))throw new \InvalidArgumentException('Enter an old WordPress upload address.');
                if($target!==null){$target=MediaRoutes::normalize($target);if(!MediaRoutes::publicMedia($target))throw new \InvalidArgumentException('Choose a public media file.');
                    foreach(['mp4','woff2'] as $extension)if(str_ends_with(strtolower($old),'.'.$extension)!==str_ends_with(strtolower($target),'.'.$extension))throw new \InvalidArgumentException('Keep the same kind of media.');
                }
                $aliases[$old]=$target;
            }
            MediaRoutes::flatten($aliases,$site['mediaReplacements']??[]);
            $site['mediaAliases']=$live['mediaAliases']=$aliases;
            $release=$this->build($live);$this->write($this->root.'/workspace.json',$site);$this->activate($release);
        });
    }

    public function updateMediaMetadata(string $source, array $input): array
    {
        return $this->locked(function()use($source,$input){
            $site=$this->workspace();$locale=Languages::locale(self::field($input,'locale',10)?:Languages::primary($site));
            if(!Languages::enabled($site,$locale))throw new \InvalidArgumentException('Choose an enabled website language.');
            $values=[];foreach(\App\Service\MediaMetadata::LIMITS as $field=>$limit)$values[$field]=self::field($input,$field,$limit);
            $before=$this->mediaMetadata();$metadata=$before;$current=$metadata[$source]??[];
            $current['translations'][$locale]=$values;if(Languages::same($locale,Languages::primary($site)))$current=array_replace($current,$values);
            $metadata[$source]=$current;$this->write($this->root.'/media.json',$metadata);
            try{$live=$this->published();$live['mediaMetadata']=$metadata;$release=$this->build($live);$this->activate($release);}catch(\Throwable $error){$this->write($this->root.'/media.json',$before);throw $error;}
            return MediaLocalization::resolve($current,$locale);
        });
    }

    public function updateMediaAlt(string $source,array $input): array
    {
        $locale=$input['locale']??Languages::primary($this->workspace());$current=MediaLocalization::resolve($this->mediaMetadata()[$source]??[],$locale);
        return $this->updateMediaMetadata($source,array_replace($current,['locale'=>$locale,'alt_text'=>$input['alt_text']??'']));
    }

    public function mergeMediaMetadata(array $details): void
    {
        $this->locked(fn() => $this->write($this->root.'/media.json',array_replace($this->mediaMetadata(),$details)));
    }

    public function deleteMedia(string $source,string $path): void
    {
        $this->locked(function () use ($source,$path) {
            if(in_array($source,array_values(json_decode((string)@file_get_contents($this->root.'/media-routes.json'),true)?:[]),true))throw new \InvalidArgumentException('Old media links still point to this file. Replace or retire those links before deleting it.');
            foreach (array_merge([$this->root.'/workspace.json'],glob($this->root.'/releases/*/snapshot.json') ?: [],glob($this->root.'/editor-history/*.json') ?: []) as $snapshot) {
                if (str_contains((string)file_get_contents($snapshot),$source)) throw new \InvalidArgumentException('This file is used by a page, draft or saved release.');
            }
            (new Filesystem())->remove($path);
            $metadata = $this->mediaMetadata();
            unset($metadata[$source]);
            $this->write($this->root.'/media.json',$metadata);
        });
    }

    public function updateTicket(string $action, string $id, array $input, string $author): array
    {
        return $this->locked(function () use ($action,$id,$input,$author) {
            $tickets = $this->tickets();
            if ($action === 'open') {
                foreach ($tickets as $ticket) {
                    if ($ticket['closedAt'] === null) throw new Conflict('Add your message to the existing open support ticket.');
                }
                $site = $this->workspace();
                $pageId = self::field($input,'page',40);
                $page = $site['pages'][$pageId] ?? null;
                $id = bin2hex(random_bytes(16));
                $ticket = ['id'=>$id,'title'=>self::field($input,'title',140,true),'path'=>$page['path'] ?? null,
                    'contact'=>self::field($input,'contact',254,true),'createdAt'=>gmdate('c'),'closedAt'=>null,'messages'=>[]];
                if (!filter_var($ticket['contact'],FILTER_VALIDATE_EMAIL)) throw new \InvalidArgumentException('Enter a valid reply email address.');
            } else {
                $ticket = $tickets[$id] ?? throw new \OutOfBoundsException('Support ticket not found.');
                if ($ticket['closedAt'] !== null) throw new Conflict('This support ticket is closed.');
            }
            if ($action === 'close') $ticket['closedAt'] = gmdate('c');
            else $ticket['messages'][] = ['author'=>$author,'body'=>self::field($input,'body',4000,true),'at'=>gmdate('c')];
            $tickets[$id] = $ticket;
            $this->write($this->root.'/support.json',$tickets);
            return $ticket;
        });
    }

    public function export(string $target, string $assets): void
    {
        $release = $this->current();
        $site = $this->published($release);
        if (file_exists($target)) throw new Conflict('Choose a new export filename.');
        $zip = new \ZipArchive();
        if ($zip->open($target,\ZipArchive::CREATE|\ZipArchive::EXCL)!==true) throw new \RuntimeException('Cannot create export.');
        $public = $this->releasePath($release).'/site';
        $uploads = [];
        foreach ([''=>$public,'assets/'=>$assets] as $prefix=>$directory) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory,\FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (!$file->isFile() || $file->isLink()) continue;
                $relative = str_replace('\\','/',substr($file->getPathname(),strlen($directory)+1));
                if ($prefix!=='' && !in_array($relative,['care-embeds.css','announcements.css','admin-icons.svg'],true)
                    && !preg_match('~^(?:vita|starters|fonts)/[a-z0-9_.-]+\.(?:css|webp|png|jpe?g|svg|woff2?|ttf|ico|gif)$~iD',$relative)) continue;
                if (!$zip->addFile($file->getPathname(),$prefix.$relative)) throw new \RuntimeException('Cannot add '.$relative);
                if ($prefix==='' && str_ends_with($relative,'.html')) {
                    preg_match_all('~/assets/uploads/([a-f0-9]{32}\.(?:jpg|png|webp|gif))~', (string)file_get_contents($file->getPathname()), $matches);
                    foreach ($matches[1] as $name) $uploads[$name] = true;
                }
            }
        }
        foreach ($uploads as $name=>$_) {
            $source = $this->root.'/uploads/'.$name;
            if (is_file($source) && !$zip->addFile($source,'assets/uploads/'.$name)) throw new \RuntimeException('Cannot add published media.');
        }
        foreach($site['faviconSet']??[] as $url){
            if(!preg_match('~^/assets/icons/([a-f0-9]{32}(?:-(?:16|32|48|96|180|512)\.png|\.ico))$~D',$url,$match))continue;
            $file=$this->root.'/icons/'.$match[1];
            if(!is_file($file)||!$zip->addFile($file,ltrim($url,'/')))throw new \RuntimeException('Cannot add the website icon.');
            if(str_ends_with($url,'.ico')&&!$zip->addFile($file,'favicon.ico'))throw new \RuntimeException('Cannot add the browser icon.');
        }
        if (!$zip->addFile(dirname(__DIR__).'/public/file-site.css','assets/file-site.css')) throw new \RuntimeException('Cannot add the site stylesheet.');
        if (!$zip->addFile(dirname(__DIR__).'/public/file-announcements.js','assets/file-announcements.js')) throw new \RuntimeException('Cannot add the announcement script.');
        if (!$zip->addFromString('404.html',$this->renderer->notFound($site,'/404/'))) throw new \RuntimeException('Cannot add the 404 page.');
        $redirects = "ErrorDocument 404 /404.html\n";
        foreach ($site['aliases'] as $from=>$to) {
            $redirects .= 'RedirectMatch 301 ^'.preg_quote($from,'~').'$ '.$to."\n";
        }
        if (!$zip->addFromString('.htaccess',$redirects)) throw new \RuntimeException('Cannot add the Apache routing configuration.');
        if (!$zip->close()) throw new \RuntimeException('Cannot finish export.');
    }

    public function writeAccount(string $username, string $hash): void
    {
        $this->locked(fn() => $this->write($this->root.'/account.json',['username'=>$username,'hash'=>$hash]));
    }

    public function account(): array
    {
        return $this->read($this->root.'/account.json');
    }

    public function accounts(): array
    {
        $file = $this->root.'/team.json';
        return ['owner'=>$this->account()+['role'=>'admin','enabled'=>true,'name'=>'','email'=>'']] + (is_file($file)?$this->read($file):[]);
    }

    public function accessState(): array
    {
        $file = $this->root.'/access.json';
        return (is_file($file)?$this->read($file):[])+['version'=>1,'roles'=>[],'accounts'=>[]];
    }

    public function accessAccount(string $id): array
    {
        $account = $this->accounts()[$id]??throw new \OutOfBoundsException('Account not found.');
        $settings = $this->accessState();
        $overrides = $settings['accounts'][$id]??Access::overrides($account);
        unset($account['editorPermissions'],$account['workspaceRules']);
        $account['accessPolicy'] = $overrides+($settings['roles'][$account['role']]??[]);
        $account['accessOwner'] = $id==='owner';
        return $account;
    }

    public function saveAccess(string $actor,string $scope,string $target,string $role,array $input,bool $reset,int $version): void
    {
        $this->locked(function () use ($actor,$scope,$target,$role,$input,$reset,$version) {
            $manager = $this->accessAccount($actor);
            if (!Access::canEditAccess($manager,$role)) throw new \InvalidArgumentException('Your account cannot change access for this role.');
            if (!isset(Access::ROLES[$role])||!in_array($scope,['roles','accounts'],true)) throw new \InvalidArgumentException('Choose a role or account.');
            $state = $this->accessState();
            if ($state['version']!==$version) throw new Conflict('Team access changed in another session. Reload the page.');
            if ($scope==='roles') $target = $role;
            elseif (($this->accounts()[$target]['role']??null)!==$role) throw new Conflict('This account or its role changed. Reload the page.');

            $inherited = $scope==='accounts'?($state['roles'][$role]??[]):[];
            $baseline = Access::values(['role'=>$role,'accessOwner'=>$scope==='accounts'&&$target==='owner','accessPolicy'=>$inherited]);
            $changes = [];
            $before = $scope==='accounts'?$this->accessAccount($target):['role'=>$role,'accessPolicy'=>$state['roles'][$role]??[]];
            if (!$reset) {
                if (array_diff_key($input,$baseline)||array_diff_key($baseline,$input)) throw new \InvalidArgumentException('Submit the permission switches shown on this page.');
                foreach (['trashContent','restoreContent','publishFromList'] as $key) {
                    if (!array_key_exists($key,$inherited)) $baseline[$key]=$input['editor:design']==='1';
                }
                foreach ($baseline as $key=>$default) {
                    if (!in_array($input[$key],['0','1'],true)) throw new \InvalidArgumentException('Invalid permission switch.');
                    $value = $input[$key]==='1';
                    if ($scope==='accounts'&&$target==='owner'&&in_array($key,Access::PROTECTED,true)) continue;
                    if ($value!==$default) $changes[$key]=$value;
                }
            }
            if ($actor!=='owner') {
                $after=['role'=>$role,'accessPolicy'=>$changes+($scope==='accounts'?($state['roles'][$role]??[]):[])];
                foreach (Access::values($after) as $key=>$enabled) {
                    if ($enabled&&!Access::enabled($before,$key)&&!Access::enabled($manager,$key)) {
                        throw new \InvalidArgumentException('You can only grant permissions you have.');
                    }
                }
            }
            $state[$scope][$target]=$changes;
            $state['version']++;
            $this->write($this->root.'/access.json',$state);
        });
    }

    public function profile(string $id): array
    {
        $file = $this->root.'/profiles.json';
        return is_file($file)?($this->read($file)[$id]??[]):[];
    }

    public function showWelcomeGuideOnce(string $id): bool
    {
        return $this->locked(function()use($id):bool {
            if(!isset($this->accounts()[$id]))return false;
            $file=$this->root.'/profiles.json';
            $profiles=is_file($file)?$this->read($file):[];
            if(!empty($profiles[$id]['welcomeGuideShownAt']))return false;
            $profiles[$id]['welcomeGuideShownAt']=gmdate('c');
            $this->write($file,$profiles);
            return true;
        });
    }

    public function saveWorkspacePreferences(string $id,array $input,int $version): array
    {
        $options=Workspace::input($input);
        return $this->locked(function()use($id,$options,$version){
            if(!isset($this->accounts()[$id]))throw new \InvalidArgumentException('Unknown account.');
            $file=$this->root.'/profiles.json';$profiles=is_file($file)?$this->read($file):[];
            $current=$profiles[$id]['workspaceVersion']??1;
            if($current!==$version)throw new Conflict('Workspace preferences changed in another session. Reopen Workspace.');
            $profiles[$id]['workspace']=$options;$profiles[$id]['workspaceVersion']=$current+1;$this->write($file,$profiles);
            return ['preferences'=>$options,'version'=>$current+1];
        });
    }
    public function saveWorkspaceAccess(string $actor,string $id,array $input,int $version): array
    {
        $rules=Workspace::input($input);
        return $this->locked(function()use($actor,$id,$rules,$version){
            $accounts=$this->accounts();
            if(!Access::canEditAccess($this->accessAccount($actor),$accounts[$id]['role']??''))throw new \InvalidArgumentException('Only administrators can change client access.');
            if(!in_array($accounts[$id]['role']??'',['editor','author','collaborator'],true))throw new \InvalidArgumentException('Choose an existing client account.');
            $current=$accounts[$id]['workspaceVersion']??1;
            if($current!==$version)throw new Conflict('Client access changed in another session. Reopen Workspace.');
            $accounts[$id]['workspaceRules']=$rules;$accounts[$id]['workspaceVersion']=$current+1;unset($accounts['owner']);
            $state=$this->accessState();
            if (isset($state['accounts'][$id])) {
                foreach ($rules as $key=>$value) $state['accounts'][$id]['workspace:'.$key]=$value;
            }
            $state['version']++;
            $this->write($this->root.'/access.json',$state);
            $this->write($this->root.'/team.json',$accounts);return ['rules'=>$rules,'version'=>$current+1];
        });
    }

    public function setProfileLanguage(string $id,string $language): void
    {
        if ($language!=='' && !\App\Service\AdminTranslations::supported($language)) throw new \InvalidArgumentException('Unsupported dashboard language.');
        $this->locked(function()use($id,$language) {
            $file = $this->root.'/profiles.json';
            $profiles = is_file($file)?$this->read($file):[];
            if ($language==='') unset($profiles[$id]['language']);
            else $profiles[$id]['language'] = $language;
            $this->write($file,$profiles);
        });
    }

    public function saveTeamMember(?string $id, array $input,bool $invite=false,string $actor='owner'): ?array
    {
        $name = self::field($input,'name',120);
        $email = strtolower(self::field($input,'email',254));
        $role = self::field($input,'role',20,true);
        $editorPermissions=isset($input['editorPermissionsPresent'])?EditorAccess::input($input['editorPermissions']??[]):null;
        $password = $input['password'] ?? '';
        $enabled = $invite || ($input['enabled']??'')==='1';
        if (($id===null&&!filter_var($email,FILTER_VALIDATE_EMAIL)) || !isset(Access::ROLES[$role])) {
            throw new \InvalidArgumentException('Enter a valid email and team role.');
        }
        if (!$invite && (!is_string($password) || (($id===null || $password!=='') && (strlen($password)<12 || strlen($password)>72 || str_contains($password,"\0"))))) {
            throw new \InvalidArgumentException('Use a password between 12 and 72 bytes.');
        }
        return $this->locked(function () use ($id,$name,$email,$role,$password,$enabled,$invite,$editorPermissions,$actor) {
            $users = $this->accounts();
            if ($id==='owner' || ($id!==null && !isset($users[$id]))) throw new \OutOfBoundsException('Team account not found.');
            $manager = $this->accessAccount($actor);
            $target = $id!==null?$this->accessAccount($id):['role'=>$role,'accessPolicy'=>$this->accessState()['roles'][$role]??[]];
            if (!Access::canManageAccount($manager,$target)) throw new \InvalidArgumentException('You cannot manage this account.');
            if ($target['role']!==$role) {
                $state = $this->accessState();
                $target['role'] = $role;
                $target['accessPolicy'] = ($state['accounts'][$id]??Access::overrides($users[$id]))+($state['roles'][$role]??[]);
                if (!Access::canManageAccount($manager,$target)) throw new \InvalidArgumentException('You cannot assign this role to the account.');
            }
            if ($editorPermissions!==null&&!Access::canEditAccess($manager,$role)) throw new \InvalidArgumentException('You cannot change editing permissions.');
            if ($id!==null) $email = $users[$id]['email'];
            $login = $id!==null?$users[$id]['username']:$email;
            foreach ($users as $key=>$user) {
                if ($key!==$id && strcasecmp($user['username'],$login)===0) throw new Conflict('An account already uses this email.');
            }
            unset($users['owner']);
            $key = $id??bin2hex(random_bytes(12));
            $invitation = null;
            $hasher = new \Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher();
            $hash = $invite ? $hasher->hash(bin2hex(random_bytes(32))) : ($password!==''?$hasher->hash($password):$users[$id]['hash']);
            $users[$key] = ['name'=>$name,'email'=>$email,'username'=>$login,'hash'=>$hash,'enabled'=>$enabled,'role'=>$role]+($users[$key]??[]);
            if($editorPermissions!==null)$users[$key]['editorPermissions']=$editorPermissions;
            if ($invite) {
                $invitation = bin2hex(random_bytes(32));
                $users[$key]['inviteHash'] = hash('sha256',$invitation);
                $users[$key]['inviteExpires'] = time()+172800;
                $users[$key]['inviteVersion'] = 2;
            } elseif ($password!=='') unset($users[$key]['inviteHash'],$users[$key]['inviteExpires']);
            $this->write($this->root.'/team.json',$users);
            return $invitation===null?null:[$key,$invitation];
        });
    }

    public function renameProfile(string $target, string $actor, array $input): void
    {
        $name = self::field($input,'name',120);
        $this->locked(function () use ($target,$actor,$name) {
            if ($actor!==$target&&!Access::canManageAccount($this->accessAccount($actor),$this->accessAccount($target))) {
                throw new \InvalidArgumentException('You cannot manage this account.');
            }
            if ($target==='owner') {
                $account = $this->account();
                $account['name'] = $name;
                $this->write($this->root.'/account.json',$account);
                return;
            }
            $users = $this->accounts();
            if (!isset($users[$target])) throw new \OutOfBoundsException('Team account not found.');
            unset($users['owner']);
            $users[$target]['name'] = $name;
            $this->write($this->root.'/team.json',$users);
        });
    }

    public function acceptInvitation(string $id,string $code,string $password): void
    {
        $this->locked(function()use($id,$code,$password) {
            $users = $this->accounts();
            unset($users['owner']);
            $user = $users[$id]??[];
            if (empty($user['enabled']) || ($user['inviteVersion']??0)<2 || ($user['inviteExpires']??0)<time() || !hash_equals($user['inviteHash']??'',hash('sha256',$code))) throw new \InvalidArgumentException('This invitation is invalid or expired. Ask your administrator to send a new invitation.');
            if (strlen($password)<12 || strlen($password)>72 || str_contains($password,"\0")) throw new \InvalidArgumentException('Choose a password between 12 and 72 bytes.');
            $users[$id]['hash'] = (new \Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher())->hash($password);
            unset($users[$id]['inviteHash'],$users[$id]['inviteExpires'],$users[$id]['inviteVersion']);
            $this->write($this->root.'/team.json',$users);
        });
    }

    public function allowLoginAttempt(string $username='',?string $address=null): bool
    {
        return $this->locked(function () use($username,$address) {
            $file = $this->root.'/login-attempts.json';
            $now=time();$state=is_file($file)?$this->read($file):[];
            $buckets=($state['version']??null)===2?($state['buckets']??[]):[];
            foreach($buckets as $key=>$entries){$buckets[$key]=array_filter($entries,static fn($t)=>is_int($t)&&$t>$now-300);if(!$buckets[$key])unset($buckets[$key]);}
            // REMOTE_ADDR is supplied by the server. Never trust client-supplied forwarding headers.
            $address=$address??($_SERVER['REMOTE_ADDR']??'local');
            $ip='ip:'.hash('sha256',$address);$pair='pair:'.hash('sha256',mb_strtolower(trim($username))."\0".$address);
            if(count($buckets[$pair]??[])>=5||count($buckets[$ip]??[])>=30||(!isset($buckets[$pair])&&count($buckets)>=4096))return false;
            $token=bin2hex(random_bytes(12));$buckets[$ip][$token]=$buckets[$pair][$token]=$now;
            $this->loginReservation=[$ip,$pair];
            $this->write($file,['version'=>2,'buckets'=>$buckets]);
            return true;
        });
    }

    /** Successful authentication clears this account/source pair, not other users' protection. */
    public function clearLoginAttempt(): void
    {
        if(!$this->loginReservation)return;
        [$ip,$pair]=$this->loginReservation;
        $this->locked(function()use($ip,$pair){$file=$this->root.'/login-attempts.json';$state=$this->read($file);$tokens=$state['buckets'][$pair]??[];unset($state['buckets'][$pair]);foreach($tokens as $token=>$_)unset($state['buckets'][$ip][$token]);if(empty($state['buckets'][$ip]))unset($state['buckets'][$ip]);$this->write($file,$state);});
        $this->loginReservation=null;
    }

    public function encryptedBackup(string $password): string
    {
        return $this->locked(fn()=>SecureBackup::create($this,$password));
    }

    public function cleanArchivedReleases(): void
    {
        $this->locked(function(){
            (new Filesystem())->dumpFile($this->root.'/release-retention.json',json_encode(['protected'=>[]],JSON_THROW_ON_ERROR));
            StoragePolicy::retainReleases($this->root,$this->current());
        });
    }

    private function build(array $site): string
    {
        StoragePolicy::requireDiskSpace($this->root);
        $site['pages']=array_filter($site['pages'],static fn($page)=>empty($page['autoDraft']));
        $site['presentationVersion'] = Renderer::PRESENTATION_VERSION;
        $previous=$this->ready()?$this->published():null;
        $previousBase=$previous?$this->releasePath($this->current()).'/site/':null;
        $site['mediaMetadata']=$site['mediaMetadata']??$this->mediaMetadata();
        $globals=array_diff_key($site,['pages'=>true,'renderFingerprints'=>true]);
        if(($site['homepage']??'theme')==='static')$globals['homepageContent']=array_intersect_key($site['pages'],array_flip(array_filter(array_map(fn($l)=>Languages::homeId($site,$l),Languages::active($site)))));
        $globals['pageIndex']=array_map(static fn(array $p):array=>array_intersect_key($p,array_flip(['id','path','title','kind','locale','wasPublished','trashedAt'])),$site['pages']);
        $globals['articles']=array_filter($site['pages'],static fn(array $p):bool=>$p['kind']==='article');
        $code='';foreach(['Store.php','PageBuilder.php','BuilderAdvanced.php','SitePublisher.php','SitePackage.php','SharedChrome.php','SiteLayout.php','Renderer.php','EmbedPolicy.php','Consent.php','Seo.php','SiteIcon.php','MediaRoutes.php','ImageDelivery.php','SiteOptions.php','Languages.php','MediaLocalization.php','Navigation.php','Sections.php','Assets.php','Newsletter.php','CareOptions.php','Categories.php','Fields.php','Plugins.php'] as $source)$code.=hash_file('sha256',__DIR__.'/'.$source);
        $code.=hash_file('sha256',dirname(__DIR__,2).'/plugins/events/Plugin.php').hash_file('sha256',dirname(__DIR__,2).'/plugins/announcements/Plugin.php');
        $globalKey=hash('sha256',json_encode($globals,JSON_THROW_ON_ERROR).$code.Assets::siteVersion($site));
        $fingerprints=[];
        $id = gmdate('YmdHis').'-'.bin2hex(random_bytes(8));
        $base = $this->root.'/releases/'.$id;
        if(isset($site['careOptions']))$this->dump($base.'/site/assets/care-site-options.js',CareOptions::script($site));
        $paths = [];
        $urls = [];
        foreach ($site['pages'] as $page) {
            if(!Plugins::visible($site,$page))continue;
            $path = $page['path'];
            if (!self::isPagePath($path) || isset($paths[$path])) throw new \RuntimeException('A release has an invalid or duplicate URL.');
            $paths[$path] = true;
            $target=$base.'/site/'.ltrim($path,'/').'index.html';
            $key=isset($page['template'])?hash('sha256',$globalKey.json_encode([$page,SitePackage::template($page['template'])],JSON_THROW_ON_ERROR)):null;
            $old=$previousBase?($previousBase.ltrim($path,'/').'index.html'):null;
            if($key!==null&&($previous['renderFingerprints'][$page['id']]??null)===$key&&is_file($old)){
                if(!is_dir(dirname($target)))(new Filesystem())->mkdir(dirname($target),0700);
                if(!@link($old,$target)&&!copy($old,$target))throw new \RuntimeException('Cannot reuse a published page.');
            }else $this->dump($target,isset($page['template'])?SitePublisher::page($page,$site):$this->renderer->page($page,$site));
            if($key!==null)$fingerprints[$page['id']]=$key;
            $template=isset($page['template'])?SitePackage::template($page['template']):null;
            if(Seo::indexable($page,$template)){
                $lastmod='';if(!empty($page['updatedAt']))try{$lastmod='<lastmod>'.(new \DateTimeImmutable($page['updatedAt']))->format(DATE_ATOM).'</lastmod>';}catch(\Exception){}
                $urls[] = '<url><loc>'.htmlspecialchars($site['origin'].$path,ENT_XML1|ENT_QUOTES,'UTF-8').'</loc>'.$lastmod.'</url>';
            }
        }
        if(Plugins::enabled($site,'events'))foreach($site['pages'] as $eventListing){
            if(empty($eventListing['eventArchive'])||!Plugins::visible($site,$eventListing))continue;
            foreach(SiteOptions::defaults($site)['categories'] as $slug=>$name){if(!str_starts_with($slug,'event-'))continue;
                $path=Navigation::categoryUrl($site,$eventListing['locale'],$slug,true);if(isset($paths[$path]))continue;
                $copy=$eventListing;$copy['path']=$path;$copy['eventCategory']=$slug;$copy['title']=is_array($name)?($name['name']??$slug):$name;$copy['translationKey']=null;
                $this->dump($base.'/site/'.ltrim($path,'/').'index.html',$this->renderer->page($copy,$site));$paths[$path]=true;
            }
        }
        foreach ($site['pages'] as $page) {
            if ($page['kind']!=='archive'||!Plugins::visible($site,$page)) continue;
            $last = (int)ceil(count(Renderer::articles($site,$page['locale']))/($site['posts_per_page']??9));
            for ($number = 2; $number <= $last; $number++) {
                $path = Renderer::archiveNumberPath($page['locale'],$number,$site);
                if (isset($paths[$path])) continue;
                $copy = $page;
                $copy['path'] = $path;
                $copy['archiveNumber'] = $number;
                $copy['translationKey'] = null;
                $this->dump($base.'/site/'.ltrim($path,'/').'index.html',$this->renderer->page($copy,$site));
            }
            foreach (array_keys(SiteOptions::defaults($site)['categories']) as $slug) {
                $path = Renderer::archivePath($page['locale'],$site).'category/'.$slug.'/';
                if (isset($paths[$path])) continue;
                $copy = $page;
                $copy['path'] = $path;
                $copy['archiveCategory'] = $slug;
                $copy['archiveNumber'] = 1;
                $copy['translationKey'] = null;
                $this->dump($base.'/site/'.ltrim($path,'/').'index.html',$this->renderer->page($copy,$site));
            }
        }
        // A category picked for navigation also works on starters without a dedicated blog page.
        foreach($site['navigationMenus']??[] as $menu){
            if(!Languages::enabled($site,$menu['locale']))continue;
            foreach($menu['items'] as $item){
                if($item['type']!=='category'||!isset(SiteOptions::defaults($site)['categories'][$item['ref']??'']))continue;
                $path=Navigation::categoryUrl($site,$menu['locale'],$item['ref']);if(isset($paths[$path]))continue;
                $home=$site['pages'][Languages::homeId($site,$menu['locale'])]??null;if(!$home)foreach($site['pages'] as $candidate)if(Languages::same($candidate['locale'],$menu['locale'])&&$candidate['path']===Languages::prefix($site,$menu['locale'])){$home=$candidate;break;}if(!$home)continue;
                $copy=$home;unset($copy['template'],$copy['builderDocument'],$copy['builderSources'],$copy['builderPreviewHtml']);
                $copy['path']=$path;$copy['kind']='archive';$copy['archiveCategory']=$item['ref'];$copy['archiveNumber']=1;$copy['translationKey']=null;
                $copy['title']='Blog';$copy['seoTitle']='';$copy['description']='';
                $this->dump($base.'/site/'.ltrim($path,'/').'index.html',$this->renderer->page($copy,$site));$paths[$path]=true;
            }
        }
        if (!isset($paths['/'])) throw new \RuntimeException('A release must contain a homepage.');
        $this->dump($base.'/site/sitemap.xml','<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.implode('',$urls).'</urlset>');
        $this->dump($base.'/site/robots.txt',($site['discourage_indexing']??true)?"User-agent: *\nDisallow: /\n":"User-agent: *\nAllow: /\nSitemap: {$site['origin']}/sitemap.xml\n");
        $site['renderFingerprints']=$fingerprints;
        $this->write($base.'/media-routes.json',MediaRoutes::flatten($site['mediaAliases']??[],$site['mediaReplacements']??[]));
        $this->write($base.'/snapshot.json',$site);
        return $id;
    }

    private function activate(string $release): void
    {
        $routes=$this->releasePath($release).'/media-routes.json';
        $this->write($this->root.'/media-routes.json',is_file($routes)?$this->read($routes):MediaRoutes::flatten($this->published($release)['mediaAliases']??[],$this->published($release)['mediaReplacements']??[]));
        $this->dump($this->root.'/current',$release."\n");
        // Cleanup failure must never invalidate an already activated, complete release.
        try{StoragePolicy::retainReleases($this->root,$release);}catch(\Throwable $e){error_log('Care CMS release retention failed: '.$e->getMessage());}
    }

    private function releasePath(string $id): string
    {
        if (!preg_match('/^[0-9]{14}-[a-f0-9]{16}$/D',$id) || !is_file($this->root.'/releases/'.$id.'/snapshot.json')) {
            throw new \OutOfBoundsException('Release not found.');
        }
        return $this->root.'/releases/'.$id;
    }

    private function read(string $file): array
    {
        if(isset(self::$readCache[$file]))return self::$readCache[$file];
        $json = file_get_contents($file);
        if ($json===false) throw new \RuntimeException('Cannot read the content store.');
        $data=json_decode($json,true,512,JSON_THROW_ON_ERROR);
        if(count(self::$readCache)<8)self::$readCache[$file]=$data;
        return $data;
    }

    private function write(string $file, array $data): void
    {
        $this->dump($file,json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n");
    }

    private function dump(string $file, string $contents): void
    {
        (new Filesystem())->dumpFile($file,$contents);
        unset(self::$readCache[$file]);
    }

    private function locked(callable $operation): mixed
    {
        if (!is_dir($this->root)) (new Filesystem())->mkdir($this->root,0700);
        $lock = fopen($this->root.'/write.lock','c');
        if ($lock===false) throw new \RuntimeException('Content storage is unavailable.');
        try {
            if (!flock($lock,LOCK_EX)) throw new \RuntimeException('Cannot lock the content store.');
            self::$readCache=[];
            return $operation();
        } finally {
            fclose($lock);
        }
    }
}



