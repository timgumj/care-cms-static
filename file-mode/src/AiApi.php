<?php
declare(strict_types=1);
namespace CareFile;

/** Separate credentials and endpoints for direct CMS editing. */
final class AiApi
{
    private string $file;

    public static function prompt(string $origin): string
    {
        $base = $origin !== '' ? $origin : 'https://YOUR-CMS-DOMAIN';
        return "Connect to this Care CMS website using its AI editing API, not the read-only Content API. Keep the AI editing key in private tool/environment settings and send it only in an Authorization: Bearer header over HTTPS. Never paste it into frontend code or logs.\n\n"
            ."1. GET {$base}/api/ai/v1/ and GET {$base}/api/ai/v1/site/. Edit the existing defaultHomepage at / when asked to build a homepage; do not create an alternative homepage unless requested. GET /api/ai/v1/pages/{id}/ for its current version, document and immutable sources. Existing pages, including VITA, already have builder documents; do not turn off VITA or replace its content with hard-coded HTML.\n"
            ."2. Modify the returned document using supported nodes and existing source references. Preserve unrelated nodes, source references and locked widgets. Text is stored in text nodes; image/link changes use supported props; typography, image focus, spacing and responsive layout must follow the catalog. For new modules use supported element nodes or the patterns in GET /api/ai/v1/library/.\n"
            ."3. POST /api/ai/v1/pages/{id}/ with the current version, fields object, document and publish=false to save a draft. Read it again to verify. When the user asks to go live, check permissions.publish from the API root. If true, save the completed page with publish=true and its current version. If false, ask the administrator to enable Allow publishing for this key in Connect AI. On 409, reread and reconcile changes; never blindly overwrite. Changes saved through this API remain in the same visual builder used by the dashboard.\n"
            ."4. Read the site settings and use the existing languages; do not generate translations automatically. Only a person using Care CMS can change site settings. Use GET/POST /api/ai/v1/layouts/{locale}/{header|footer}/ for shared header/footer changes. Use publish=false while building, and publish=true only when the user requests publication and permissions.publish is true. Do not duplicate shared layouts inside each page body. Read existing source references before editing. For assigned site layouts, discover GET /api/ai/v1/site-layouts/ and prepare its rules and area drafts. If publishing is allowed and requested, apply the current layout drafts with operation=publish and the latest layout version. This applies layout assignments and saved areas, not page drafts. Content layouts require exactly one content binding.\n"
            ."5. Prototype on a draft first. This connection edits CMS content and global builder layouts; it does not deploy arbitrary Svelte/GSAP code or upload media. Use existing media. Arbitrary framework layouts need an adapter and separate deployment to remain editable. Do not promise automatic conversion or deployment.\n";
    }

    public function __construct(private readonly Store $store)
    {
        $this->file = $store->root.'/ai-api.json';
    }

    public function keys(): array
    {
        if (!is_file($this->file)) return [];
        $data = json_decode((string)file_get_contents($this->file), true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($data) || !isset($data['keys']) || !is_array($data['keys'])) throw new \RuntimeException('AI connection settings are invalid.');
        return $data['keys'];
    }

    private function change(callable $change): void
    {
        $lock = fopen($this->file.'.lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) throw new \RuntimeException('AI connection settings are busy.');
        try {
            $keys = $change($this->keys());
            $temp = $this->file.'.'.bin2hex(random_bytes(8)).'.tmp';
            $json = json_encode(['keys'=>$keys], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
            if (file_put_contents($temp, $json, LOCK_EX) === false) throw new \RuntimeException('Cannot write AI connection settings.');
            if (!chmod($temp, 0600) || !rename($temp, $this->file)) {
                if (is_file($temp)) unlink($temp);
                throw new \RuntimeException('Cannot protect AI connection settings.');
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function createKey(string $name, bool $canPublish = false): string
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 60) throw new \InvalidArgumentException('Enter an AI key name of up to 60 characters.');
        $token = 'cak_'.bin2hex(random_bytes(32));
        $this->change(static function (array $keys) use ($name, $token, $canPublish): array {
            if (count($keys) >= 10) throw new \InvalidArgumentException('Revoke an unused AI key first.');
            $keys[bin2hex(random_bytes(8))] = ['name'=>$name, 'hash'=>hash('sha256', $token), 'prefix'=>substr($token, 0, 10), 'createdAt'=>gmdate('c'),'canPublish'=>$canPublish];
            return $keys;
        });
        return $token;
    }

    /** Only the authenticated dashboard can change a connection's access. */
    public function setPublishing(string $id,bool $allowed): void
    {
        $this->change(function(array $keys)use($id,$allowed):array{
            if(!isset($keys[$id]))throw new \InvalidArgumentException('AI key not found.');
            $this->audit($id,'ACCESS','/manage/plugins/connect/');
            $keys[$id]['canPublish']=$allowed;$keys[$id]['accessUpdatedAt']=gmdate('c');return $keys;
        });
    }

    private static function requirePublishing(bool $allowed): void
    {
        if(!$allowed)\jsonOut(['error'=>'Publishing is not enabled for this AI key. Enable Allow publishing in Connect AI.'],403);
    }

    public function revokeKey(string $id): void
    {
        $this->change(static function (array $keys) use ($id): array {
            if (!isset($keys[$id])) throw new \InvalidArgumentException('AI key not found.');
            unset($keys[$id]);
            return $keys;
        });
    }

    private function authenticate(): string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!is_string($header) || !preg_match('/^Bearer (cak_[a-f0-9]{64})$/D', $header, $match)) throw new \DomainException('A valid AI key is required.');
        $hash = hash('sha256', $match[1]);
        foreach ($this->keys() as $id=>$key) {
            if (is_array($key) && is_string($key['hash'] ?? null) && hash_equals($key['hash'], $hash)) return (string)$id;
        }
        throw new \DomainException('A valid AI key is required.');
    }

    private function limit(): void
    {
        $directory = $this->store->root.'/ai-rate-limit';
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) throw new \RuntimeException('AI request protection is unavailable.');
        $file = $directory.'/'.hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')).'.json';
        $handle = fopen($file, 'c+');
        if ($handle === false || !flock($handle, LOCK_EX)) throw new \RuntimeException('AI request protection is unavailable.');
        try {
            $raw = stream_get_contents($handle);
            $data = $raw === '' ? [] : json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
            if (!is_array($data)) throw new \RuntimeException('AI request protection is invalid.');
            $window = intdiv(time(), 60);
            if (($data['window'] ?? null) !== $window) $data = ['window'=>$window, 'count'=>0];
            $data['count']++;
            rewind($handle);
            if (!ftruncate($handle, 0) || fwrite($handle, json_encode($data, JSON_THROW_ON_ERROR)) === false || !fflush($handle)) throw new \RuntimeException('Cannot update AI request protection.');
            if ($data['count'] > 120) throw new \OverflowException('Too many AI requests. Try again in a minute.');
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function audit(string $id, string $method, string $path): void
    {
        $line = json_encode(['at'=>gmdate('c'), 'key'=>$id, 'method'=>$method, 'path'=>$path], JSON_THROW_ON_ERROR)."\n";
        $file = $this->store->root.'/ai-audit.log';
        if (is_link($file)) throw new \RuntimeException('AI audit log is unavailable.');
        $handle = fopen($file, 'ab');
        if ($handle === false) throw new \RuntimeException('AI audit log is unavailable.');
        try {
            if (!chmod($file, 0600) || !flock($handle, LOCK_EX)) throw new \RuntimeException('AI audit log is unavailable.');
            if (fwrite($handle, $line) !== strlen($line) || !fflush($handle)) throw new \RuntimeException('Cannot write the AI audit log.');
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private static function input(): array
    {
        $type = strtolower(trim(explode(';', (string)($_SERVER['CONTENT_TYPE'] ?? ''))[0]));
        if ($type !== 'application/json') throw new \InvalidArgumentException('Send application/json.');
        $body = file_get_contents('php://input', false, null, 0, 2000001);
        if ($body === false || strlen($body) > 2000000) throw new \InvalidArgumentException('Request is too large.');
        try { $value = json_decode($body, true, 128, JSON_THROW_ON_ERROR); }
        catch (\JsonException) { throw new \InvalidArgumentException('Invalid JSON.'); }
        if (!is_array($value) || array_is_list($value)) throw new \InvalidArgumentException('Send a JSON object.');
        return $value;
    }

    private static function only(array $value, array $allowed): void
    {
        if (array_diff(array_keys($value), $allowed)) throw new \InvalidArgumentException('The request contains unsupported fields.');
    }

    public function serve(string $method, string $path): never
    {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        try {
            $local = PHP_SAPI === 'cli-server' && ($_SERVER['REMOTE_ADDR'] ?? '') === '127.0.0.1'
                && preg_match('~^(?:127\.0\.0\.1|localhost):[0-9]+$~D', $_SERVER['HTTP_HOST'] ?? '');
            if (($_SERVER['HTTPS'] ?? '') !== 'on' && !$local) \jsonOut(['error'=>'HTTPS is required.'], 403);
            if (isset($_SERVER['HTTP_ORIGIN'])) \jsonOut(['error'=>'Browser-origin requests are not supported.'], 403);
            $this->limit();
            $id = $this->authenticate();
            $canPublish=($this->keys()[$id]['canPublish']??false)===true;
            if (!$this->store->ready()) \jsonOut(['error'=>'The website is not installed.'], 503);
            if (!in_array($method, ['GET', 'POST'], true)) \jsonOut(['error'=>'Method not allowed.'], 405);
            $site = $this->store->workspace();
            if ($method === 'GET' && $path === '/api/ai/v1/') {
                \jsonOut([
                    'protocol'=>1,
                    'permissions'=>['saveDrafts'=>true,'publish'=>$canPublish,'applyLayouts'=>$canPublish,'manageKeys'=>false,'changeSiteSettings'=>false],
                    'instructions'=>[
                        'Use this API only from a trusted server-side tool. Do not put the editing key in browser code.',
                        $canPublish?'Save with publish=false while building. When the user asks to go live, this key may save with publish=true.':'Save with publish=false. Publishing is disabled for this key; an administrator may enable Allow publishing in Connect AI.',
                        'Read a page before editing and send its current version. A 409 means it changed; read it again.',
                        'Builder nodes use the catalog and the document returned by the page endpoint. Existing source references must come from that page or its library.',
                        'Only CMS content and builder designs are supported. This API does not deploy arbitrary code or upload media.',
                        'Element nodes may use advanced settings from catalog.advanced: classes, safe attributes, module-scoped CSS declarations per device and independent desktop/tablet/mobile visibility. Preserve theme source references. Respect permissions.publish when choosing draft or live saves.',
                    ],
                    'operations'=>array_merge([
                        'readSite'=>['method'=>'GET','path'=>'/api/ai/v1/site/'],
                        'readSiteLayouts'=>['method'=>'GET','path'=>'/api/ai/v1/site-layouts/'],
                        'saveLayoutRules'=>['method'=>'POST','path'=>'/api/ai/v1/site-layouts/','body'=>['version'=>1,'operation'=>'settings','id'=>'layout-id','include'=>['kind:post'],'exclude'=>[]]],
                        'readLayoutArea'=>['method'=>'GET','path'=>'/api/ai/v1/site-layouts/{id}/{locale}/{header|body|footer}/'],
                        'saveLayoutArea'=>['method'=>'POST','path'=>'/api/ai/v1/site-layouts/{id}/{locale}/{header|body|footer}/','body'=>['version'=>1,'document'=>['version'=>1,'nodes'=>[]],'publish'=>false]],
                        'readGlobalLayout'=>['method'=>'GET','path'=>'/api/ai/v1/layouts/{locale}/{header|footer}/'],
                        'saveGlobalLayout'=>['method'=>'POST','path'=>'/api/ai/v1/layouts/{locale}/{header|footer}/','body'=>['version'=>1,'document'=>['version'=>1,'nodes'=>[]],'publish'=>false]],
                        'listPages'=>['method'=>'GET','path'=>'/api/ai/v1/pages/'],
                        'createPage'=>['method'=>'POST','path'=>'/api/ai/v1/pages/','body'=>['title'=>'Title','slug'=>'optional-slug','locale'=>Languages::primary($site),'kind'=>'page']],
                        'readPage'=>['method'=>'GET','path'=>'/api/ai/v1/pages/{id}/'],
                        'savePage'=>['method'=>'POST','path'=>'/api/ai/v1/pages/{id}/','body'=>['version'=>1,'fields'=>['title'=>'Title'],'document'=>['version'=>1,'nodes'=>[]],'publish'=>false]],
                        'readLibrary'=>['method'=>'GET','path'=>'/api/ai/v1/library/'],
                        'saveTemplate'=>['method'=>'POST','path'=>'/api/ai/v1/library/','body'=>['version'=>1,'operation'=>'save','kind'=>'template','name'=>'Blog design','document'=>['version'=>1,'nodes'=>[['id'=>'title','type'=>'binding','binding'=>'title'],['id'=>'body','type'=>'binding','binding'=>'content']]],'publish'=>false]],
                    ],$canPublish?[
                        'applySiteLayouts'=>['method'=>'POST','path'=>'/api/ai/v1/site-layouts/','body'=>['version'=>1,'operation'=>'publish'],'description'=>'Apply current layout assignments and saved area drafts. Does not publish page drafts.'],
                        'assignBlogTemplate'=>['method'=>'POST','path'=>'/api/ai/v1/library/','body'=>['version'=>1,'operation'=>'default','id'=>'published-template-id']],
                    ]:[]),
                    'catalog'=>PageBuilder::catalog(), 'textControls'=>\App\Service\TextDefinitions::catalog(), 'categories'=>Categories::options($site), 'customFields'=>Fields::schema($site),'fieldOptions'=>Fields::editorOptions($site),
                    'fieldRules'=>['Custom values go in fields.fields using declared keys only.','details is an object; items is an ordered array of objects. related stores content IDs; link accepts content:ID or a URL.','Hidden values are preserved. shared=true synchronizes linked translations; other details stay local.','Save with publish=false unless the user asks to publish and permissions.publish is true.'],
                ]);
            }
            if($path==='/api/ai/v1/site/'){
                if($method==='GET'){
                    $default=null;foreach($site['pages'] as $candidate)if($candidate['path']==='/'&&!isset($candidate['trashedAt'])){$default=array_intersect_key($candidate,array_flip(['id','path','title','locale','version']));break;}
                    \jsonOut(['version'=>$site['configVersion'],'defaultHomepage'=>$default,'languages'=>SiteOptions::languages($site),'homepages'=>array_combine(SiteOptions::languages($site),array_map(static fn($locale)=>Languages::homeId($site,$locale),SiteOptions::languages($site))),'homepage'=>$site['homepage']??'theme','home_de'=>$site['home_de']??'','home_en'=>$site['home_en']??'','name'=>$site['name'],'tagline'=>$site['tagline']??'','design'=>$site['builderDesign']??new \stdClass(),'globalLayouts'=>['read'=>'/api/ai/v1/layouts/{locale}/{header|footer}/','editor'=>'/manage/builder/care-global-{'.implode('|',array_map([Languages::class,'code'],SiteOptions::languages($site))).'}-{header|footer}/']]);
                }
                \jsonOut(['error'=>'Site settings can only be changed in Care CMS.'],403);
            }
            if($path==='/api/ai/v1/site-layouts/'){
                if($method==='GET')\jsonOut(['sets'=>LayoutSets::all($site),'version'=>$site['layoutSetsVersion']??1,'choices'=>LayoutSets::choices($site),'languages'=>SiteOptions::languages($site)]);
                $input=self::input();if(($input['operation']??'')==='publish')self::requirePublishing($canPublish);
                if(!in_array($input['operation']??'',['create','settings','duplicate','reorder','publish'],true)||isset($input['publish']))\jsonOut(['error'=>'Choose a supported layout action. Applying layouts uses operation=publish.'],403);
                $this->audit($id,$method,$path);\jsonOut($this->store->updateLayoutSets($input,'owner'));
            }
            if(preg_match('~^/api/ai/v1/site-layouts/(default|set-[a-f0-9]{12})/(de-AT|en-AT|es|fr|ar|zh-Hans)/(header|body|footer)/$~D',$path,$partMatch)){
                if($method==='GET')\jsonOut(LayoutSets::load($site,$partMatch[1],$partMatch[2],$partMatch[3]));
                $input=self::input();self::only($input,['version','document','publish']);if(!is_bool($input['publish']??null))throw new \InvalidArgumentException('Provide publish as true or false.');if($input['publish'])self::requirePublishing($canPublish);
                $this->audit($id,$method,$path);\jsonOut($this->store->updateLayoutPart($partMatch[1],$partMatch[2],$partMatch[3],$input,'owner'));
            }
            if(preg_match('~^/api/ai/v1/layouts/(de-AT|en-AT|es|fr|ar|zh-Hans)/(header|footer)/$~D',$path,$layoutMatch)){
                if($method==='GET')\jsonOut(SiteLayout::load($site,$layoutMatch[1],$layoutMatch[2]));
                $input=self::input();
                if(($input['publish']??null)===true)self::requirePublishing($canPublish);
                $this->audit($id,$method,$path);
                \jsonOut($this->store->updateGlobalLayout($layoutMatch[1],$layoutMatch[2],$input,'owner'));
            }
            if ($method === 'GET' && $path === '/api/ai/v1/pages/') {
                $pages = array_values(array_map(static fn(array $p): array => array_intersect_key($p, array_flip(['id','title','path','kind','locale','version','wasPublished','category'])) + ['builderSupported'=>PageBuilder::supports($p)], array_filter($site['pages'], static fn(array $p): bool => !isset($p['trashedAt']) && Plugins::visible($site,$p) && in_array($p['kind'], ['page','article'], true))));
                \jsonOut(['pages'=>$pages]);
            }
            if ($method === 'POST' && $path === '/api/ai/v1/pages/') {
                $input = self::input();
                self::only($input, ['title','slug','locale','kind','category']);
                $this->audit($id, $method, $path);
                $pageId = $this->store->createEntry($input);
                \jsonOut(['page'=>$this->store->workspace()['pages'][$pageId]], 201);
            }
            if (preg_match('~^/api/ai/v1/pages/([a-zA-Z0-9-]+)/$~D', $path, $match)) {
                $page = $site['pages'][$match[1]] ?? throw new \OutOfBoundsException('Page not found.');
                if (isset($page['trashedAt']) || !Plugins::visible($site,$page) || !in_array($page['kind'], ['page','article'], true)) throw new \OutOfBoundsException('Page not found.');
                if ($method === 'GET') {
                    $base = PageBuilder::load($page, $site);
                    \jsonOut(['page'=>$page, 'document'=>$base['document'], 'sources'=>PageBuilder::sources($base['sources'], $site)]);
                }
                $input = self::input();
                self::only($input, ['version','fields','document','publish']);
                if (!is_int($input['version'] ?? null) || !is_array($input['fields'] ?? null) || !is_bool($input['publish'] ?? null)) throw new \InvalidArgumentException('Provide version, fields and publish.');
                if ($input['publish']) self::requirePublishing($canPublish);
                self::only($input['fields'], ['title','seoTitle','description','category','featuredImage','featuredAlt','path','fields']);
                $values = array_replace(array_intersect_key($page, array_flip(['title','seoTitle','description','content','category','featuredImage','featuredAlt','path'])), $input['fields']);
                if (array_key_exists('document', $input)) {
                    if (!is_array($input['document'])) throw new \InvalidArgumentException('Invalid page document.');
                    $values['builderDocument'] = $input['document'];
                }
                $this->audit($id, $method, $path);
                $release = $this->store->updatePage($match[1], $input['version'], $values, $input['publish'], 'owner');
                \jsonOut(['page'=>$this->store->workspace()['pages'][$match[1]], 'published'=>$input['publish'], 'release'=>$release]);
            }
            if ($method === 'GET' && $path === '/api/ai/v1/library/') \jsonOut(['version'=>$site['builderLibraryVersion']??1, 'library'=>PageBuilder::library($site), 'default'=>$site['builderArticleTemplate']??null]);
            if ($method === 'POST' && $path === '/api/ai/v1/library/') {
                $input = self::input();
                self::only($input, ['version','operation','id','name','kind','document','pageId','publish']);
                if (!is_int($input['version'] ?? null)) throw new \InvalidArgumentException('Provide the library version.');
                if(isset($input['publish'])&&!is_bool($input['publish']))throw new \InvalidArgumentException('Provide publish as true or false.');
                $operation=$input['operation']??'save';
                if($operation==='default'||($input['publish']??false))self::requirePublishing($canPublish);
                if(!in_array($operation,['save','default'],true))\jsonOut(['error'=>'Deleting saved layouts is only available in Care CMS.'],403);
                $this->audit($id, $method, $path);
                \jsonOut($this->store->updateBuilderLibrary($input, 'owner'));
            }
            \jsonOut(['error'=>'Unknown endpoint.'], 404);
        } catch (\DomainException $error) {
            header('WWW-Authenticate: Bearer');
            \jsonOut(['error'=>$error->getMessage()], 401);
        } catch (\OverflowException $error) {
            header('Retry-After: 60');
            \jsonOut(['error'=>$error->getMessage()], 429);
        } catch (Conflict $error) {
            \jsonOut(['error'=>$error->getMessage()], 409);
        } catch (\InvalidArgumentException $error) {
            \jsonOut(['error'=>$error->getMessage()], 422);
        } catch (\OutOfBoundsException $error) {
            \jsonOut(['error'=>$error->getMessage()], 404);
        }
    }
}
