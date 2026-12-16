<?php
declare(strict_types=1);
namespace CareFile;

/** Read-only, key-protected content API for independently built frontends. Content can only be changed in the dashboard. */
final class ContentApi
{
    private const MAX_KEYS = 20;
    private const MAX_ORIGINS = 20;
    private readonly string $file;

    public function __construct(string $root)
    {
        $this->file = $root.'/content-api.json';
    }

    public function config(): array
    {
        $data = is_file($this->file) ? json_decode((string) file_get_contents($this->file), true) : null;
        $data = is_array($data) ? $data : [];
        return ['enabled'=>($data['enabled']??false)===true,'origins'=>array_values(array_filter((array)($data['origins']??[]),'is_string')),'keys'=>is_array($data['keys']??null)?$data['keys']:[]];
    }

    public function enabled(): bool
    {
        return $this->config()['enabled'];
    }

    public function setEnabled(bool $enabled): void
    {
        $this->update(static function (array $config) use ($enabled): array { $config['enabled'] = $enabled; return $config; });
    }

    public function setOrigins(string $text): void
    {
        $origins = [];
        foreach (preg_split('/[\s,]+/', $text, -1, PREG_SPLIT_NO_EMPTY) as $origin) {
            $origin = strtolower(rtrim($origin, '/'));
            if (!preg_match('~^(?:https://[a-z0-9.-]+|http://(?:localhost|127\.0\.0\.1))(?::[0-9]{1,5})?$~D', $origin)) {
                throw new \InvalidArgumentException('Use origins like https://example.com. Plain http is only accepted for localhost.');
            }
            $origins[$origin] = true;
        }
        if (count($origins) > self::MAX_ORIGINS) throw new \InvalidArgumentException('Add up to '.self::MAX_ORIGINS.' origins.');
        $list = array_keys($origins);
        $this->update(static function (array $config) use ($list): array { $config['origins'] = $list; return $config; });
    }

    /** Returns the key once; only its hash is stored. */
    public function createKey(string $name): string
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 60) throw new \InvalidArgumentException('Give the key a name of up to 60 characters.');
        $token = 'cck_'.bin2hex(random_bytes(24));
        $this->update(function (array $config) use ($name, $token): array {
            if (count($config['keys']) >= self::MAX_KEYS) throw new \InvalidArgumentException('Revoke an unused key first.');
            $config['keys'][bin2hex(random_bytes(6))] = ['name'=>$name,'hash'=>hash('sha256', $token),'prefix'=>substr($token, 0, 8),'createdAt'=>gmdate('c'),'lastUsed'=>null];
            return $config;
        });
        return $token;
    }

    public function revokeKey(string $id): void
    {
        $this->update(static function (array $config) use ($id): array { unset($config['keys'][$id]); return $config; });
    }

    private function authenticate(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        $token = preg_match('/^Bearer\s+(cck_[a-f0-9]{48})$/iD', (string) $header, $match) ? $match[1] : ($_SERVER['HTTP_X_API_KEY'] ?? '');
        if (!is_string($token) || !preg_match('/^cck_[a-f0-9]{48}$/D', $token)) return null;
        $hash = hash('sha256', $token);
        foreach ($this->config()['keys'] as $id => $key) {
            if (!is_array($key) || !hash_equals((string) ($key['hash']??''), $hash)) continue;
            if (!isset($key['lastUsed']) || strtotime((string) $key['lastUsed']) < time() - 300) {
                try { $this->update(static function (array $config) use ($id): array { if (isset($config['keys'][$id])) $config['keys'][$id]['lastUsed'] = gmdate('c'); return $config; }); } catch (\Throwable) {}
            }
            return (string) $id;
        }
        return null;
    }

    /** Per-IP fixed-window limit (requests per minute); answers 429 when exceeded. */
    public static function throttle(string $root, string $bucket, int $limit = 120): void
    {
        $dir = rtrim($root, '/\\').DIRECTORY_SEPARATOR.'rate-limit';
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) return;
        $window = intdiv(time(), 60);
        $file = $dir.DIRECTORY_SEPARATOR.hash('sha256', $bucket.'|'.($_SERVER['REMOTE_ADDR'] ?? '')).'.json';
        $handle = @fopen($file, 'c+');
        if (!$handle) return;
        $count = 1;
        if (flock($handle, LOCK_EX)) {
            $saved = json_decode((string) stream_get_contents($handle), true);
            $count = is_array($saved) && ($saved['w']??0) === $window ? (int) $saved['c'] + 1 : 1;
            ftruncate($handle, 0); rewind($handle); fwrite($handle, json_encode(['w'=>$window,'c'=>$count]));
            flock($handle, LOCK_UN);
        }
        fclose($handle);
        if (random_int(1, 200) === 1) foreach (glob($dir.DIRECTORY_SEPARATOR.'*.json') ?: [] as $old) if (filemtime($old) < time() - 300) @unlink($old);
        if ($count > $limit) { header('Retry-After: 60'); \jsonOut(['error'=>'Too many requests. Try again in a minute.'], 429); }
    }

    public static function serve(Store $store, string $method, string $path): never
    {
        self::throttle($store->root, 'v1');
        $api = new self($store->root);
        $config = $api->config();
        $origin = strtolower((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
        $allowed = $origin !== '' && in_array($origin, $config['origins'], true);
        header('X-Robots-Tag: noindex');
        if ($allowed) { header('Access-Control-Allow-Origin: '.$origin); header('Vary: Origin'); }
        if ($method === 'OPTIONS') {
            if ($allowed) { header('Access-Control-Allow-Methods: GET, OPTIONS'); header('Access-Control-Allow-Headers: Authorization, X-Api-Key'); header('Access-Control-Max-Age: 600'); }
            http_response_code($allowed ? 204 : 403);
            exit;
        }
        if (!in_array($method, ['GET','HEAD'], true)) \jsonOut(['error'=>'This API is read-only.'], 405);
        if (!$config['enabled']) \jsonOut(['error'=>'The content API is switched off.'], 404);
        if ($origin !== '' && !$allowed) \jsonOut(['error'=>'This origin is not allowed.'], 403);
        if ($api->authenticate() === null) { header('WWW-Authenticate: Bearer'); \jsonOut(['error'=>'Send a valid API key.'], 401); }
        if (!$store->ready()) \jsonOut(['error'=>'The site is not installed.'], 503);
        $live = Plugins::frontend($store->published());
        if ($path === '/api/v1/schema/') \jsonOut(self::schema($live));
        if ($path === '/api/v1/menus/') \jsonOut(['protocol'=>1]+Navigation::api($live));
        if ($path === '/api/v1/pages/') {
            $requested = $_GET['path'] ?? null;
            if (is_string($requested)) {
                foreach ($live['pages'] as $entry) {
                    if ($entry['path'] !== $requested || isset($entry['trashedAt']) || !Plugins::visible($live,$entry)) continue;
                    \jsonOut(['protocol'=>1,'entry'=>self::entry($entry, $live)]);
                }
                \jsonOut(['error'=>'Content not found.'], 404);
            }
            $locale = is_string($_GET['locale']??null) ? $_GET['locale'] : '';
            $kind = is_string($_GET['kind']??null) ? $_GET['kind'] : '';
            $pages = array_values(array_map([self::class, 'summary'], array_filter($live['pages'], static fn(array $entry): bool => !isset($entry['trashedAt']) && Plugins::visible($live,$entry) && ($locale === '' || $entry['locale'] === $locale) && ($kind === '' || $entry['kind'] === $kind))));
            \jsonOut(['protocol'=>1,'total'=>count($pages),'pages'=>array_slice($pages, 0, 500)]);
        }
        \jsonOut(['error'=>'Unknown endpoint.'], 404);
    }

    private static function summary(array $entry): array
    {
        $out = ['id'=>$entry['id'],'path'=>$entry['path'],'title'=>$entry['title'],'description'=>$entry['description']??'','locale'=>$entry['locale'],'kind'=>$entry['kind'],'template'=>$entry['template']??null,'updatedAt'=>$entry['updatedAt']??null];
        $out['contentModel'] = self::contentModel($entry);
        $out['customValues']=(object)($entry['fields']??[]);
        if ($entry['kind'] === 'article') $out += ['category'=>$entry['category']??null,'fields'=>(object) ($entry['fields']??[]),'featuredImage'=>$entry['featuredImage']??''];
        return $out;
    }

    private static function contentModel(array $entry): string
    {
        if (isset($entry['builderDocument'])) return 'builder';
        if (isset($entry['template'])) return 'template';
        return PageBuilder::supports($entry) ? 'builder' : 'html';
    }

    /** Published data only. Do not copy workspace pages or private site configuration here. */
    private static function entry(array $entry, array $live): array
    {
        $entry=Renderer::homepagePage($entry,$live);
        $out = isset($entry['template']) ? SitePackage::publicEntry($entry, $live) : self::summary($entry);
        $out['contentModel'] = self::contentModel($entry);
        $out['customValues']=(object)($entry['fields']??[]);
        $out['seoTitle'] = $entry['seoTitle'] ?? '';
        $out['mediaMetadata']=(object)array_map(static fn($meta)=>array_intersect_key(MediaLocalization::resolve($meta,$entry['locale'],Languages::primary($live)),\App\Service\MediaMetadata::LIMITS),array_filter($live['mediaMetadata']??[],static fn($src)=>MediaRoutes::publicMedia($src),ARRAY_FILTER_USE_KEY));
        if ($out['contentModel'] !== 'template') {
            // Authored body, not the complete theme shell or generated booking/archive UI.
            $out['contentHtml'] = $entry['content'] ?? '';
        }
        if ($out['contentModel'] === 'builder') {
            $base = PageBuilder::load($entry, $live);
            $out['contentHtml']=PageBuilder::render($base['document'],$base['sources'],['__site'=>$live,'__locale'=>$entry['locale']]+Fields::context($live,$entry['category']??'',$entry['fields']??[]));
            $out['builder'] = [
                'document'=>$base['document'],
                'sources'=>(object)PageBuilder::usedSources($base['document'], $base['sources']),
            ];
        }
        return $out;
    }

    /** Both declared-field themes and visual-builder pages use this shared contract. */
    public static function schema(array $live): array
    {
        $live=Plugins::frontend($live);
        $templates = [];
        foreach ($live['pages'] as $entry) {
            $id = $entry['template'] ?? null;
            if (!is_string($id) || isset($templates[$id])) continue;
            try { $fields = SitePackage::template($id)['fields'] ?? []; } catch (\Throwable) { continue; }
            $templates[$id] = ['fields'=>array_map(static fn($field): array => is_array($field) ? array_intersect_key($field, array_flip(['type','label','min','max'])) : [], $fields)];
        }
        return ['protocol'=>1,'readOnly'=>true,'plugins'=>array_map(static fn($id)=>['id'=>$id,'enabled'=>Plugins::enabled($live,$id),'version'=>Plugins::catalog()[$id]['version']],array_keys(Plugins::catalog())),'locales'=>SiteOptions::languages($live),'kinds'=>array_values(array_unique(array_column($live['pages'], 'kind'))),
            'templates'=>$templates ?: new \stdClass(),
            'websiteLanguages'=>SiteOptions::languages($live),
            'globalLayouts'=>$live['globalLayouts']??new \stdClass(),
            'contentModels'=>[
                'template'=>['data'=>'entry.fields and entry.templateData','description'=>'Declared theme fields and rendering nodes.'],
                'builder'=>['data'=>'entry.builder.document and entry.builder.sources','description'=>'Visual-builder nodes: text, images, links, layout and responsive settings. Source references are immutable theme attributes or locked widgets.'],
                'html'=>['data'=>'entry.contentHtml','description'=>'Authored HTML only; generated booking/archive features remain on the CMS website.'],
            ],
            'pageModels'=>array_values(array_map(static fn(array $p): array => ['id'=>$p['id'],'path'=>$p['path'],'contentModel'=>self::contentModel($p)], array_filter($live['pages'], static fn(array $p): bool => !isset($p['trashedAt']) && Plugins::visible($live,$p)))),
            'builder'=>['version'=>1,'catalog'=>PageBuilder::catalog(),'textControls'=>\App\Service\TextDefinitions::catalog()],
            'categories'=>array_map(static fn(array $row): array => ['slug'=>$row['slug'],'name'=>$row['name'],'parent'=>$row['parent'] ?: null,'description'=>$row['description']], Categories::tree($live)),
            'customFields'=>Fields::schema($live),
            'endpoints'=>['schema'=>'/api/v1/schema/','pages'=>'/api/v1/pages/?locale=&kind=','page'=>'/api/v1/pages/?path=/example/','menus'=>'/api/v1/menus/'],
            'rules'=>['This API reads published content only and cannot write. The separate AI editing API can edit drafts.','Use contentModel: template fields, builder document/sources, or authored contentHtml. Never hard-code editable content.','Custom frontend layouts do not automatically become visual-builder controls. Use the AI editing API and supported builder modules for round-trip visual editing.']];
    }

    /** Ready-to-paste instructions for an AI tool, built from the live site so they always match the current schema. */
    public static function prompt(array $live, string $origin): string
    {
        $schema = self::schema($live);
        $json = json_encode($schema['templates'], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
        $base = $origin !== '' ? $origin : 'https://YOUR-CMS-DOMAIN';
        return "You are building the frontend of a website whose content is managed in Care CMS. Build the design, pages and navigation with any frontend technology, but follow these rules exactly.\n\n"
            ."API (read-only, published JSON). Send the key as \"Authorization: Bearer YOUR_API_KEY\" from server-side code. Keep the key in private environment settings, never browser bundles or source files.\n"
            ."- GET {$base}/api/v1/schema/ - templates, fields and rules\n"
            ."- GET {$base}/api/v1/pages/?locale=&kind= - list of pages\n"
            ."- GET {$base}/api/v1/pages/?path=/example/ - one page with its fields\n"
            ."- GET {$base}/api/v1/menus/ - navigation menus\n\n"
            ."Rules:\n"
            ."1. Every editable text, image and link must come from the API. Never hard-code editable content.\n"
            ."2. First GET /api/v1/schema/ and inspect each page's contentModel. For template pages use entry.fields and templateData. For builder pages (including VITA) use entry.builder.document and entry.builder.sources; they contain the editable body nodes, text, image/link props and responsive settings. Resolve immutable source attributes through each node's source reference. The list endpoint is metadata only: fetch page details by path.\n"
            ."3. This API cannot write and never returns drafts. To change CMS content use the dashboard, or a separately authorised AI editing connection. Do not use the read-only key with editing endpoints.\n"
            ."4. Never call /manage/ routes and never put the API key in source files that are published.\n"
            ."5. Render pages by path and contentModel, and build navigation from the menus endpoint. Use schema.builder.catalog and textControls for the supported builder structure. Builder documents describe the body, not a standalone theme: existing theme assets/styles and locked widgets need compatible rendering. contentHtml is authored body HTML, not complete generated archive/booking features.\n"
            ."6. To keep layout changes editable in Care CMS, use /api/ai/v1/ with a separate AI editing key. Read its /site/ endpoint, reuse the existing defaultHomepage, respect websiteLanguages and use /layouts/{locale}/{header|footer}/ for global layouts instead of repeating them in page bodies. Arbitrary Svelte components, GSAP code and custom layouts need a developer adapter and separate deployment; this read-only connection does not install code or automatically add visual controls. Do not replace the working website while prototyping.\n\n"
            ."Locales: ".implode(', ', $schema['locales'])."\n"
            ."Page kinds: ".implode(', ', $schema['kinds'])."\n\n"
            ."Declared-field templates (JSON; an empty object is normal for VITA builder pages, not an empty website):\n".($schema['templates'] instanceof \stdClass ? '{}' : $json)."\n"
            ."\nPublished pages and content models:\n".json_encode($schema['pageModels'], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)."\n"
            ."\nContent detail definitions and hierarchical article categories. All entries expose `customValues`; articles also retain the legacy `fields` object. Detail panels contain objects, repeatable items contain ordered object arrays, and connected content stores IDs. Resolve content:ID references against published content in the requested language. Use only declared keys:\n"
            .json_encode(['categories'=>$schema['categories'],'customFields'=>$schema['customFields']], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)."\n";
    }

    /** Static scan of a frontend source ZIP against the contract. Returns ['errors'=>[], 'files'=>int]. */
    public static function check(string $zipPath, array $live): array
    {
        $errors = [];
        $schema = self::schema($live);
        $fieldIds = [];
        if (!$schema['templates'] instanceof \stdClass) foreach ($schema['templates'] as $template) foreach (array_keys($template['fields']) as $id) $fieldIds[$id] = true;
        $zip = new \ZipArchive();
        if ($zip->open($zipPath) !== true) return ['errors'=>['This is not a valid ZIP file.'],'files'=>0];
        $scanned = 0;
        $count = min($zip->numFiles, 2000);
        for ($i = 0; $i < $count; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (str_contains($name, '..') || preg_match('~(^|/)(node_modules|\.git|dist|build)/~', $name) || !preg_match('~\.(?:js|mjs|cjs|ts|tsx|jsx|svelte|vue|astro|html|php)$~i', $name)) continue;
            $stat = $zip->statIndex($i);
            if (!$stat || $stat['size'] > 524288) continue;
            $text = (string) $zip->getFromIndex($i);
            $scanned++;
            if (str_ends_with(strtolower($name), '.php')) $errors[] = "$name: PHP files are not allowed in a frontend.";
            if (str_contains($text, '/manage/')) $errors[] = "$name: calls the dashboard (/manage/). Frontends may only use /api/v1/.";
            if (preg_match('/(?:cck_[a-f0-9]{48}|cak_[a-f0-9]{64})/', $text)) $errors[] = "$name: contains an API key. Keep keys in server-side environment settings.";
            if (str_contains($text, '/api/v1/') && preg_match('/method\s*:\s*[\'"](?:POST|PUT|PATCH|DELETE)[\'"]/i', $text)) $errors[] = "$name: sends a write request to the CMS. The API is read-only.";
            if (preg_match_all('~/api/v1/([a-z-]+)~', $text, $endpoints)) foreach (array_unique($endpoints[1]) as $endpoint) if (!in_array($endpoint, ['schema','pages','menus'], true)) $errors[] = "$name: unknown endpoint /api/v1/$endpoint/.";
            if ($fieldIds && preg_match_all('/\bfields(?:\.([A-Za-z_][\w-]*)|\[[\'"]([^\'"]+)[\'"]\])/', $text, $uses)) {
                foreach (array_unique(array_filter(array_merge($uses[1], $uses[2]))) as $id) if (!isset($fieldIds[$id])) $errors[] = "$name: uses field \"$id\", which is not in the schema.";
            }
        }
        $zip->close();
        if ($scanned === 0) $errors[] = 'No frontend source files found in the ZIP.';
        return ['errors'=>array_values(array_unique($errors)),'files'=>$scanned];
    }

    private function update(callable $change): void
    {
        $lock = fopen($this->file.'.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new \RuntimeException('The API settings are busy. Try again.');
        try {
            $config = $this->config();
            $config = $change($config);
            $temporary = $this->file.'.'.bin2hex(random_bytes(4)).'.tmp';
            if (file_put_contents($temporary, json_encode($config, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)) === false) throw new \RuntimeException('Cannot save the API settings.');
            @chmod($temporary, 0600);
            rename($temporary, $this->file);
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }
}
