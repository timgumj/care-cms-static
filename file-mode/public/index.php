<?php
declare(strict_types=1);

use CareFile\Access;
use CareFile\Conflict;
use CareFile\Plugins;
use CareFile\Renderer;
use CareFile\Store;
use Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher;

require_once dirname(__DIR__).'/src/ImageDelivery.php';
require_once dirname(__DIR__).'/src/MediaRoutes.php';
\CareFile\MediaRoutes::tryServe();
\CareFile\ImageDelivery::tryServe();
require dirname(__DIR__).'/src/bootstrap.php';

function fail(int $status,string $message): never
{
    if (str_starts_with($_SERVER['REQUEST_URI']??'','/manage/')) $message=\App\Service\AdminTranslations::text($message,'',$_SESSION['language']??'en');
    if ($_SERVER['REQUEST_METHOD']==='POST' && str_contains($_SERVER['HTTP_ACCEPT']??'','application/json')) jsonOut(['error'=>$message],$status);
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    echo $message;
    exit;
}

function redirectTo(string $path,int $status=303): never
{
    header('Location: '.$path,true,$status);
    exit;
}

function renderAdmin(string $view,array $variables=[]): never
{
    $language = \App\Service\AdminTranslations::normalize($_SESSION['language'] ?? 'en');
    $t = static fn(string $english,string $german): string => \App\Service\AdminTranslations::text($english,$german,$language);
    $languageQuery = array_intersect_key($_GET,array_flip(['kind','status','layout_locale','menu_locale','menu_location','menu','tab','limit','page','file','q','sort','direction','locale','published','role','account']));
    $accessAccount = isset($_SESSION['accountId']) ? careFileStore()->accessAccount($_SESSION['accountId']) : ['role'=>'editor'];
    $can = static fn(string $feature): bool => Access::enabled($accessAccount,$feature);
    $editingPermissions=\CareFile\EditorAccess::resolve($accessAccount);
    $editingPermissions['publish'] = $editingPermissions['publish']&&$can('workspace:publishing');
    $editingPermissions['settings'] = $editingPermissions['settings']&&$can('workspace:metadata');
    if (isset($variables['error']) && is_string($variables['error'])) $variables['error']=\App\Service\AdminTranslations::text($variables['error'],'',$language);
    extract($variables,EXTR_SKIP);
    require dirname(__DIR__).'/templates/'.$view.'.php';
    exit;
}

function requireAccess(array $account, string $feature): void
{
    if (!Access::enabled($account,$feature)) fail(403,'This feature is locked for your account.');
}

function studioIcon(string $name): string
{
    if (preg_match('/^(chevron|arrow)-(up|down|left|right)$/D',$name,$icon)) {
        return '<span class="studio-icon care-'.$icon[1].' care-'.$icon[1].'--'.$icon[2].'" aria-hidden="true"></span>';
    }
    return '<svg class="studio-icon" aria-hidden="true" width="18" height="18"><use href="'.Renderer::escape(\CareFile\Assets::url('/assets/admin-icons.svg')).'#'
        .Renderer::escape($name).'"></use></svg>';
}

function pilotImages(string $public, Store $store): array
{
    return array_map(\CareFile\FileMedia::publicEntry(...),(new \CareFile\FileMedia($store,$public))->files(false));
}

function jsonInput(): array
{
    $input = json_decode((string)file_get_contents('php://input',false,null,0,2000000),true,128);
    if (!is_array($input)) throw new InvalidArgumentException('Invalid request.');
    return $input;
}

function jsonOut(array $data,int $status=200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data,JSON_THROW_ON_ERROR);
    exit;
}

function finishEditorSave(string $id,int $version,bool $publish): never
{
    $status = $publish?'published':'saved';
    if (str_contains($_SERVER['HTTP_ACCEPT']??'','application/json')) jsonOut(['version'=>$version+1,'status'=>$status,'sharedVersion'=>careFileStore()->workspace()['themeSharedVersion']??1]);
    redirectTo('/manage/edit/'.$id.'/?status='.$status);
}

function serveFile(string $file,string $type): never
{
    header('Content-Type: '.$type);
    if(str_starts_with($type,'text/html')){
        $html=\CareFile\ImageDelivery::markup((string)file_get_contents($file));
        header('Content-Length: '.strlen($html));
        if($_SERVER['REQUEST_METHOD']!=='HEAD')echo $html;
        exit;
    }
    header('Content-Length: '.filesize($file));
    if ($_SERVER['REQUEST_METHOD']!=='HEAD') readfile($file);
    exit;
}

function contentSecurityPolicy(array $providers=[],array $consent=[],bool $newsletter=false,array $options=[]): void
{
    $frontend=getenv('CARE_FRONTEND_ORIGIN')?' '.\CareFile\SitePackage::frontend():'';
    $providers=array_values(array_intersect($providers,\CareFile\EmbedPolicy::SOURCES));
    $frames=$providers?' '.implode(' ',$providers):'';
    ['origins'=>$cmp,'scripts'=>$cmpHashes]=\CareFile\Consent::csp($consent);
    $fontStyle=(!empty($options['googleFonts'])||!empty($options['maps']))?' https://fonts.googleapis.com':'';$fontSource=(!empty($options['googleFonts'])||!empty($options['maps']))?' https://fonts.gstatic.com':'';
    $maps=!empty($options['maps'])?' https://maps.googleapis.com https://maps.gstatic.com':'';
    $connect=$newsletter?' https://app.kit.com':'';
    header("Content-Security-Policy: default-src 'none'; script-src 'self'$cmp$maps$cmpHashes; style-src 'self' 'unsafe-inline'$cmp$fontStyle; img-src 'self'$frontend$cmp$maps data: blob:; media-src 'self'; font-src 'self' data:$cmp$fontSource; connect-src 'self'$cmp$connect$maps; frame-src 'self'$frontend$frames$cmp about: blob:; form-action 'self'; base-uri 'self'; frame-ancestors 'self'");
}

function requireToken(): void
{
    $post = $_POST['_token'] ?? $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!is_string($post) || !hash_equals($_SESSION['csrf'],$post)) fail(403,'Invalid form token.');
}

function cmsFormFields(): array
{
    if (!isset($_POST['Entry']) || !is_array($_POST['Entry'])) throw new InvalidArgumentException('Missing page fields.');
    return $_POST['Entry'];
}

function startCareSession(Store $store): void
{
    if (!is_dir($store->root.'/sessions')) (new \Symfony\Component\Filesystem\Filesystem())->mkdir($store->root.'/sessions',0700);
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    ini_set('session.gc_maxlifetime',(string)((new \CareFile\SessionPolicy($store->root))->read()['maximum_hours']*3600));
    session_save_path($store->root.'/sessions');
    session_name(careSessionName());
    session_set_cookie_params(['httponly'=>true,'secure'=>str_starts_with(getenv('CARE_FRONTEND_ORIGIN')?:'','https://'),'samesite'=>'Lax','path'=>'/']);
    session_start();
}

function careSessionName(): string
{
    return 'care_static_'.substr(hash('sha256',getenv('CARE_FILE_ROOT')?:dirname(__DIR__).'/var'),0,12);
}

function accountStamp(array $account,string $id): string
{
    return hash('sha256',$account['hash'].':'.$account['role'].':'.(new \CareFile\AccountSecurity(careFileStore()))->epoch($id));
}

function signedInAccount(Store $store): ?array
{
    $id = $_SESSION['accountId'] ?? '';
    if ($id==='' || !(new \CareFile\SessionPolicy($store->root))->active($_SESSION)) return null;
    $account = $store->accounts()[$id] ?? null;
    if (!$account || !$account['enabled'] || !hash_equals(accountStamp($account,$id),$_SESSION['accountStamp']??'')) return null;
    $_SESSION['lastActivity']=time();
    return $account;
}

function finishCareSignIn(Store $store,string $id,array $account): never
{
    $store->clearLoginAttempt();session_regenerate_id(true);
    $_SESSION=['signedIn'=>time(),'lastActivity'=>time(),'showGuide'=>true,'accountId'=>$id,'accountStamp'=>accountStamp($account,$id),'csrf'=>bin2hex(random_bytes(32)),'languageExplicit'=>$_SESSION['languageExplicit']??false,'language'=>(!empty($_SESSION['languageExplicit']) ? $_SESSION['language'] : ($store->profile($id)['language']??$store->workspace()['admin_language']??'en'))];
    $hosting=\CareFile\Hosting::$config;
    if($hosting&&($hosting['autoOrigin']??false)&&rtrim((string)($store->published()['origin']??''),'/')!==$hosting['origin'])$store->adoptOrigin($hosting['origin']);
    redirectTo('/manage/');
}

function notifyInquiry(array $item, array $site): bool
{
    $recipient = (string)($site['inquiryEmail']??'');
    $origin = $site['origin'] ?? \CareFile\Hosting::origin();
    $title = str_replace(["\r", "\n"], ' ', $item['postTitle']);
    $subject = (!empty($item['contact']) ? 'Contact form | ' : 'Inquiry | ').$title;
    $text = "Page: $title\nLink: ".rtrim($origin, '/')."{$item['postPath']}\n\nName: {$item['name']}\nEmail: {$item['email']}\nPhone: {$item['phone']}\n\n{$item['message']}";
    return \CareFile\InquiryForm::send($recipient, $origin, $subject, $text, $item['email']);
}

function notifySupport(array $ticket, string $origin): bool
{
    $dsn = getenv('CARE_ACCOUNT_MAILER_DSN');
    $recipient = getenv('CARE_SUPPORT_EMAIL');
    $sender = getenv('LOGIN_MAIL_FROM');
    if (!$dsn || !preg_match('~^smtps?://~i',$dsn) || !$recipient || !$sender) return false;
    $message = end($ticket['messages']);
    try {
        $mail = (new \Symfony\Component\Mime\Email())->from($sender)->to($recipient)->replyTo($ticket['contact'])
            ->subject('Care CMS support | '.str_replace(["\r","\n"],' ',$ticket['title']))
            ->text("Website: $origin\nTicket: {$ticket['id']}\nAffected page: {$ticket['path']}\n\n{$message['body']}");
        (new \Symfony\Component\Mailer\Mailer(\Symfony\Component\Mailer\Transport::fromDsn($dsn)))->send($mail);
        return true;
    } catch (Throwable) {
        return false;
    }
}

$host = $_SERVER['HTTP_HOST'] ?? '';
$port = $_SERVER['SERVER_PORT'] ?? '8031';
$hosting=\CareFile\Hosting::$config;
if($hosting){
    if(($hosting['origin']??'')==='')fail(400,'Unrecognized website host.');
    if($canonical=\CareFile\Hosting::canonicalRedirect($host,$_SERVER['REQUEST_URI']??'/',($_SERVER['HTTPS']??'off')==='on'))redirectTo($canonical,301);
    if(!($hosting['autoOrigin']??false)&&strtolower($host)!==strtolower((string)parse_url($hosting['origin'],PHP_URL_HOST)))fail(400,'Unrecognized website host.');
    if(($_SERVER['HTTPS']??'off')!=='on')redirectTo(rtrim($hosting['origin'],'/').($_SERVER['REQUEST_URI']??'/'),301);
}elseif (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1'
    || !in_array($host,['127.0.0.1:'.$port,'localhost:'.$port],true)) {
    fail(403,'The file-based prototype is designed for local testing.');
}
if(getenv('CARE_ALLOW_INDEXING')!=='1'||preg_match('~^/(?:manage|preview|api)/~',$_SERVER['REQUEST_URI']??'/'))header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
contentSecurityPolicy();
header('Cache-Control: no-store');

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH);
if (!is_string($path)) fail(404,'Not found.');
$method = $_SERVER['REQUEST_METHOD'];
$public = dirname(__DIR__,2).'/public';
$store = \CareFile\PublicDemo::select(careFileStore(),$path,$method);
if($store->ready()&&str_starts_with($path,'/manage/'))contentSecurityPolicy([],[],false,array_intersect_key(\CareFile\CareOptions::frontendSettings($store->published()),['googleFonts'=>true]));
if($hosting&&($hosting['autoOrigin']??false)&&$store->ready()){
    $publishedOrigin=rtrim((string)($store->published()['origin']??''),'/');
    if($publishedOrigin!==$hosting['origin']){
        // A fresh installation adopts the serving domain on its first request and republishes its URLs.
        if($publishedOrigin===''||$publishedOrigin===\CareFile\Hosting::UNCONFIGURED)$store->adoptOrigin($hosting['origin']);
        // Afterwards only a dashboard sign-in moves the canonical domain; other hosts redirect to it.
        elseif(!str_starts_with($path,'/manage/'))redirectTo($publishedOrigin.($_SERVER['REQUEST_URI']??'/'),301);
    }
}

try {
    if ($method==='GET' && preg_match('~^/preview/([a-zA-Z0-9-]+)/$~D',$path,$previewMatch)) {
        if(!\CareFile\SitePackage::authorizedDraft($store,$_GET)||($_GET['draft']??'')!==$previewMatch[1])fail(403,'Preview link has expired or is invalid.');
        $previewSite=$store->workspace();$entry=$previewSite['pages'][$previewMatch[1]]??null;
        if(!$entry||isset($entry['trashedAt'])||!isset($entry['template']))fail(404,'Page not found.');
        $previewHtml=\CareFile\SitePublisher::page($entry,$previewSite,true);
        contentSecurityPolicy(\CareFile\EmbedPolicy::fromHtml($previewHtml));
        header('Content-Type: text/html; charset=UTF-8');echo $previewHtml;exit;
    }
    if ($method==='GET' && $path==='/api/studio-context/') {
        if (!isset($_COOKIE[careSessionName()])) jsonOut([]);
        startCareSession($store);$person=signedInAccount($store);
        if (!$person) jsonOut([]);
        $person = $store->accessAccount($_SESSION['accountId']);
        foreach($store->workspace()['pages'] as $entry) {
            if($entry['path']!==($_GET['path']??'/')||isset($entry['trashedAt'])||!Access::enabled($person,Access::contentFeature($entry)))continue;
            jsonOut(['name'=>$person['name']??$person['username'],'edit'=>'/manage/edit/'.$entry['id'].'/']);
        }
        jsonOut([]);
    }
    if (str_starts_with($path,'/api/ai/v1/') || str_starts_with($path,'/api/v1/') || $path==='/api/content/') {
        if ($store->ready() && !Plugins::enabled($store->published(),'connect')) jsonOut(['error'=>'The connection plugin is inactive.'],404);
        if (str_starts_with($path,'/api/ai/v1/')) (new \CareFile\AiApi($store))->serve($method,$path);
        if (str_starts_with($path,'/api/v1/')) \CareFile\ContentApi::serve($store,$method,$path);
    }
    if ($path==='/inquiry/') {
        if (!$store->ready() || !Plugins::enabled($store->published(),'forms')) fail(404,'Form not available.');
        if ($method!=='POST') fail(405,'Method not allowed.');
        \CareFile\ContentApi::throttle($store->root,'inquiry',10);
        $origin=$_SERVER['HTTP_ORIGIN']??'';
        if ($origin!=='' && strtolower((string)parse_url($origin,PHP_URL_HOST))!==strtolower(explode(':',$host)[0])) fail(403,'Cross-site inquiries are not accepted.');
        $copy=['en'=>['Thank you','We received your message.','Back'],'de'=>['Danke','Wir haben Ihre Nachricht erhalten.','Zurück']];
        $lang=$_POST['language']??null;
        if (!in_array($lang,['de','en'],true)) $lang=str_starts_with($_SERVER['HTTP_ACCEPT_LANGUAGE']??'','de')?'de':'en';
        $back='/';$ok=true;$message=$copy[$lang][1];
        try {
            if (($_POST['website']??'')==='') {
                $item=$store->addInquiry($_POST);$back=$item['postPath'];
                notifyInquiry($item,$store->published());
            } else $back='/';
        } catch (InvalidArgumentException $e) { $ok=false;$message=$e->getMessage();http_response_code(422); }
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'");
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.htmlspecialchars($ok?$copy[$lang][0]:'Error').'</title><style>body{font:18px/1.5 Inter, Arial, sans-serif;max-width:560px;margin:15vh auto;padding:0 24px}a{color:inherit}</style><h1>'.htmlspecialchars($ok?$copy[$lang][0]:'Error').'</h1><p>'.htmlspecialchars($message).'</p><p><a href="'.htmlspecialchars($back).'">'.htmlspecialchars($copy[$lang][2]).'</a></p>';
        exit;
    }
    if ($method==='GET' && $path==='/api/content/') {
        \CareFile\ContentApi::throttle($store->root,'legacy',300);
        $draft = isset($_GET['draft']);
        if ($draft && !\CareFile\SitePackage::authorizedDraft($store,$_GET)) fail(403,'Preview link has expired or is invalid.');
        $content = $draft?$store->workspace():$store->published();
        $requested = $_GET['path']??'/';
        foreach ($content['pages'] as $entry) {
            if (($entry['path']!==$requested && !($draft && $requested==='/preview/'.$entry['id'].'/')) || isset($entry['trashedAt']) || !isset($entry['template'])) continue;
            if ($draft && $entry['id']!==$_GET['draft']) fail(403,'Preview is for a different page.');
            jsonOut(['protocol'=>1,'preview'=>$draft,'entry'=>\CareFile\SitePackage::publicEntry($entry,$content,$draft)]);
        }
        fail(404,'Content not found.');
    }
    if (!str_starts_with($path,'/manage/')) {
        if (!in_array($method,['GET','HEAD'],true)) fail(405,'Method not allowed.');
        if(\CareFile\VisualPilot::enabled()&&$path==='/assets/studio-pilot/preview.html'){
            header('X-Robots-Tag: noindex, nofollow');serveFile($public.'/assets/studio-pilot/preview.html','text/html; charset=UTF-8');
        }
        if(\CareFile\VisualPilot::enabled()&&in_array($path,['/pilot-site/','/pilot-site/about/'],true)){
            header('X-Robots-Tag: noindex, nofollow');header('Cache-Control: no-store');
            $file=(new \CareFile\VisualPilot($store))->publishedFile($path==='/pilot-site/'?'home':'about');
            if(!$file)fail(404,'Publish the visual pilot draft first.');serveFile($file,'text/html; charset=UTF-8');
        }
        if($path==='/favicon.ico'){
            $icon=$store->ready()?($store->published()['faviconSet']['ico']??''):'';
            if(!preg_match('~^/assets/icons/([a-f0-9]{32}\.ico)$~D',$icon,$iconMatch)||!is_file($store->root.'/icons/'.$iconMatch[1]))fail(404,'Website icon not set.');
            header('Cache-Control: public, max-age=300, must-revalidate');serveFile($store->root.'/icons/'.$iconMatch[1],'image/x-icon');
        }
        if(preg_match('~^/theme/(?:[a-z0-9_-]+/)*[a-z0-9_.-]+\.(css|js|json|woff2?|ttf|jpe?g|png|webp|gif|svg|mp3|mp4|pdf)$~iD',$path,$themeFile)){
            $assetRoot=realpath(getenv('CARE_THEME_MEDIA_ROOT')?:'');$asset=$assetRoot?realpath($assetRoot.substr($path,6)):false;
            if(!$assetRoot||!$asset||!str_starts_with($asset,$assetRoot.DIRECTORY_SEPARATOR)||!is_file($asset))fail(404,'Theme asset not found.');
            $types=['css'=>'text/css','js'=>'text/javascript','json'=>'application/json','woff'=>'font/woff','woff2'=>'font/woff2','ttf'=>'font/ttf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif','svg'=>'image/svg+xml','mp3'=>'audio/mpeg','mp4'=>'video/mp4','pdf'=>'application/pdf'];
            serveFile($asset,$types[strtolower($themeFile[1])]);
        }
        if ($themeImage=\CareFile\FileMedia::themeImage($path)) serveFile($themeImage['path'],$themeImage['mime']);
        if($path==='/assets/care-site-options.js'){header('Content-Type: text/javascript; charset=UTF-8');header('Cache-Control: no-store');if($method!=='HEAD')echo \CareFile\CareOptions::script($store->published());exit;}
        if (preg_match('~^/assets/(?:[a-z0-9_-]+/)*[a-z0-9_.-]+\.(css|js|json|webp|png|jpe?g|svg|woff2?|ttf|ico|mp4|pdf|gif)$~iD',$path,$match)) {
            $mime = ['css'=>'text/css; charset=UTF-8','js'=>'text/javascript; charset=UTF-8','json'=>'application/json',
                'jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','svg'=>'image/svg+xml','webp'=>'image/webp',
                'woff'=>'font/woff','woff2'=>'font/woff2','ttf'=>'font/ttf','ico'=>'image/x-icon','mp4'=>'video/mp4',
                'pdf'=>'application/pdf','gif'=>'image/gif'];
            $file = $path==='/assets/file-site.css' || $path==='/assets/file-admin.css'
                || in_array($path,['/assets/file-announcements.js','/assets/file-media-links.js','/assets/file-media-links.css','/assets/file-site-icon.js','/assets/file-site-icon.css','/assets/file-bulk.js','/assets/file-connect.js','/assets/file-categories.js','/assets/file-fields.js','/assets/file-admin-controls.js'],true) ? dirname(__DIR__).'/public/'.basename($path) : $public.$path;
            if (preg_match('~^/assets/uploads/([a-f0-9]{32}\.(?:jpg|png|webp|gif))$~D',$path,$upload)) $file = $store->root.'/uploads/'.$upload[1];
            if (preg_match('~^/assets/legacy/([a-f0-9]{32}\.(?:svg|mp4|woff2))$~D',$path,$legacyFile)) $file = $store->root.'/legacy-files/'.$legacyFile[1];
            if (preg_match('~^/assets/icons/([a-f0-9]{32}(?:-(?:16|32|48|96|180|512)\.png|\.ico))$~D',$path,$iconFile)) {
                $file=$store->root.'/icons/'.$iconFile[1];header('Cache-Control: public, max-age=31536000, immutable');
            }
            if (!is_file($file)) fail(404,'Asset not found.');
            serveFile($file,$mime[strtolower($match[1])]);
        }
        if(preg_match('~^/audio/([^/]+)$~D',$path,$audioPath)){if(!in_array($method,['GET','HEAD'],true))fail(405,'Method not allowed.');\CareFile\PublicAudio::serve($store->root,$audioPath[1]);}
        if (!$store->ready()) fail(503,'Install a site package before starting the CMS.');
        $release = $store->current();
        $file = $store->staticFile($path,$release);
        $dynamicHtml=null;$livePlugins=$store->published($release);
        if(\CareFile\Plugins::enabled($livePlugins,'events'))foreach($livePlugins['pages'] as $candidate)if($candidate['path']===$path&&!empty($candidate['eventArchive'])){$dynamicHtml=(new Renderer())->page($candidate,$livePlugins);break;}

        if ($file!==null) {
            if(\CareFile\PublicDemo::enabled()&&Store::isPagePath($path))$dynamicHtml=\CareFile\PublicDemo::decorate($dynamicHtml??(string)file_get_contents($file));
            if(Store::isPagePath($path)){
                $pageHtml=$dynamicHtml??(string)file_get_contents($file);
                contentSecurityPolicy(\CareFile\EmbedPolicy::fromHtml($pageHtml),Plugins::enabled($livePlugins,'cookie-consent')?\CareFile\SitePackage::consentSettings($livePlugins):[],str_contains($pageHtml,'id="care-newsletter-config"'),\CareFile\CareOptions::frontendSettings($livePlugins));
            }
            if($dynamicHtml===null&&!isset($_COOKIE[careSessionName()])){
                $etag='"'.$release.'-'.substr(hash('sha256',$path),0,12).'-images1"';
                header('Cache-Control: public, max-age=0, must-revalidate');header('ETag: '.$etag);
                if(($_SERVER['HTTP_IF_NONE_MATCH']??'')===$etag){http_response_code(304);exit;}
            }
            if ($method==='GET' && Store::isPagePath($path) && isset($_COOKIE[careSessionName()])) {
                startCareSession($store);
                if ($account = signedInAccount($store)) {
                    $accessAccount = $store->accessAccount($_SESSION['accountId']);
                    $can = static fn(string $feature): bool => Access::enabled($accessAccount,$feature);
                    $edit = null;
                    $live = $store->published($release);
                    $workspace = $store->workspace();
                    foreach ($live['pages'] as $id=>$page) {
                        if ($page['path'] !== $path) continue;
                        $page = Renderer::homepagePage($page, $live);
                        $id = $page['id'];
                        $english = $page['locale'] === 'en-AT';
                        if (isset($workspace['pages'][$id]) && !isset($workspace['pages'][$id]['trashedAt']) && in_array($page['kind'],['page','article'],true)&&$can(Access::contentFeature($page))) $edit = '/manage/edit/'.$id.'/';
                        break;
                    }
                    $t = static fn(string $en,string $de): string => ($english ?? true) ? $en : $de;
                    $token = $_SESSION['csrf'];
                    session_write_close();
                    ob_start();
                    require dirname(__DIR__).'/templates/site-toolbar.php';
                    $toolbar = ob_get_clean();
                    $html = $dynamicHtml??(string) file_get_contents($file);
                    $html = \CareFile\ImageDelivery::markup($html);
                    $toolbarStyles = ['/assets/cms-toolbar.css','/assets/care-ui.css'];
                    $links = implode('',array_map(static fn(string $asset): string => '<link rel="stylesheet" href="'.Renderer::escape(\CareFile\Assets::url($asset)).'">',$toolbarStyles));
                    $html = str_replace('</head>',$links.'</head>',$html);
                    $html = preg_replace_callback('/<body\b[^>]*>/',static fn(array $match): string => str_replace('class="','class="cms-has-toolbar ',$match[0]).$toolbar,$html,1);
                    header('Content-Type: text/html; charset=UTF-8');
                    echo $html;
                    exit;
                }
                session_write_close();
            }
            if ($method==='GET' && Store::isPagePath($path) && empty($_COOKIE[careSessionName()])) {
                try { $store->recordPageView($path); } catch (Throwable) { /* Analytics cannot prevent a public page from loading. */ }
            }
            $type = match ($path) { '/sitemap.xml'=>'application/xml', '/robots.txt'=>'text/plain', default=>'text/html' };
            if($dynamicHtml!==null){header('Cache-Control: no-store');header('Content-Type: text/html; charset=UTF-8');if($method!=='HEAD')echo $dynamicHtml;exit;}
            serveFile($file,$type.'; charset=UTF-8');
        }
        $legacy = match ($path) {
            '/booking','/booking/' => ($_GET['lang']??'')==='en'?'/en/planner/':'/planner/',
            '/en/articles/' => '/en/blog/',
            '/artikel/' => '/blog/',
            default => null,
        };
        if ($legacy !== null && $store->staticFile($legacy,$release)!==null) redirectTo($legacy,301);
        if (!str_starts_with($path,'/assets/') && ($alias = $store->alias($path,$release))) redirectTo($alias,301);
        if (!str_ends_with($path,'/') && $store->staticFile($path.'/',$release)!==null) redirectTo($path.'/',301);
        if (preg_match('~^/(?:api|assets|theme|audio|preview|app|data)(?:/|$)~',$path)) fail(404,'Page not found.');
        $html = (new Renderer())->notFound($livePlugins,$path);
        http_response_code(404);
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Robots-Tag: noindex, nofollow');
        contentSecurityPolicy(\CareFile\EmbedPolicy::fromHtml($html),[],false,\CareFile\CareOptions::frontendSettings($livePlugins));
        if ($method==='GET') echo $html;
        exit;
    }

    if (!$store->ready()) fail(503,'Install a site package before starting the CMS.');
    startCareSession($store);
    if (empty($_SESSION['languageExplicit'])) {
        $preferred=isset($_SESSION['accountId'])?($store->profile($_SESSION['accountId'])['language']??null):null;
        $_SESSION['language']=\App\Service\AdminTranslations::normalize($preferred??$store->workspace()['admin_language']??'en');
    }
    if ($method === 'GET' && \App\Service\AdminTranslations::supported($_GET['_locale'] ?? null)) {
        $_SESSION['language'] = $_GET['_locale'];
        $_SESSION['languageExplicit'] = true;
    }
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    $token = $_SESSION['csrf'];

    if (preg_match('~^/manage/invite/([a-f0-9]{24})/$~D',$path,$inviteRoute)) {
        $code = $method==='POST'?($_POST['code']??''):($_GET['code']??'');
        if (!is_string($code)||!preg_match('/^[a-f0-9]{64}$/D',$code)) fail(404,'Invitation not found.');
        if ($method==='POST') {
            requireToken();
            $password = $_POST['password']??'';
            if (!is_string($password)||$password!==($_POST['confirm']??null)) fail(422,'The passwords must match.');
            $store->acceptInvitation($inviteRoute[1],$code,$password);
            redirectTo('/manage/login/');
        }
        if ($method==='GET') renderAdmin('invite',['token'=>$token,'code'=>$code]);
        fail(405,'Method not allowed.');
    }

    if ($path==='/manage/login/') {
        if ($method==='GET') {
            if (signedInAccount($store)) redirectTo('/manage/');
            renderAdmin('login',['token'=>$token]);
        }
        if ($method!=='POST') fail(405,'Method not allowed.');
        requireToken();
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        if (!$store->allowLoginAttempt(is_string($username)?$username:'')) {header('Retry-After: 300');fail(429,'Too many tries from this connection. Wait five minutes and try again.');}
        $accounts = $store->accounts();
        $id = null;
        if (is_string($username)) foreach ($accounts as $key=>$candidate) {
            if (strcasecmp($candidate['username'],trim($username))===0) { $id=$key; break; }
        }
        $account = $accounts[$id] ?? $accounts['owner'];
        if (!is_string($password) || strlen($password)>128 || str_contains($password,"\0")
            || !(new NativePasswordHasher())->verify($account['hash'],$password) || $id===null || !$account['enabled'] || isset($account['inviteHash'])) {
            http_response_code(401);
            renderAdmin('login',['token'=>$token,'error'=>'Sign-in details are incorrect.']);
        }
        $store->clearLoginAttempt();
        if((new \CareFile\AccountSecurity($store))->enabled($id)){
            session_regenerate_id(true);
            $_SESSION=['mfaPending'=>['id'=>$id,'stamp'=>accountStamp($account,$id),'expires'=>time()+300],'csrf'=>bin2hex(random_bytes(32)),'language'=>$_SESSION['language']??'en','languageExplicit'=>$_SESSION['languageExplicit']??false];
            redirectTo('/manage/two-factor/');
        }
        finishCareSignIn($store,$id,$account);
    }

    if($path==='/manage/two-factor/'){
        $pending=$_SESSION['mfaPending']??[];$id=$pending['id']??'';$person=$store->accounts()[$id]??null;
        if(!$person||!$person['enabled']||($pending['expires']??0)<time()||!hash_equals(accountStamp($person,$id),$pending['stamp']??'')){unset($_SESSION['mfaPending']);redirectTo('/manage/login/');}
        $error='';
        if($method==='POST'){
            requireToken();if(!$store->allowLoginAttempt('mfa:'.$id)){header('Retry-After: 300');fail(429,'Too many verification attempts. Wait five minutes.');}
            if((new \CareFile\AccountSecurity($store))->verify($id,Store::field($_POST,'code',32,true)))finishCareSignIn($store,$id,$person);
            $error='invalid';
        }elseif($method!=='GET')fail(405,'Method not allowed.');
        renderAdmin('two-factor',['token'=>$token,'error'=>$error]);
    }

    $account = signedInAccount($store);
    if (!$account) redirectTo('/manage/login/');
    $_SESSION['userRole'] = $account['role'];
    $_SESSION['displayName'] = $account['name'] ?: $account['username'];
    $site = $store->workspace();
    $currentId = $_SESSION['accountId'];
    $account = $store->accessAccount($currentId);
    $feature = Access::route($path);
    if ($feature!==null&&!($path==='/manage/plugins/'&&$method==='GET'&&Access::canOpenPlugins($account))) requireAccess($account,$feature);
    if ($method==='POST' || $method==='DELETE') requireToken();
    $oldPluginPaths = [
        '/manage/integrations/'=>$method==='POST'?'/manage/plugins/google-sheets/':'/manage/plugins/',
        '/manage/integrations/consent/'=>'/manage/plugins/cookie-consent/',
        '/manage/integrations/newsletter/'=>'/manage/plugins/newsletter/',
        '/manage/inquiries/'=>'/manage/plugins/forms/',
        '/manage/booking/'=>'/manage/plugins/booking/',
        '/manage/connect/'=>'/manage/plugins/connect/',
        '/manage/email/'=>'/manage/plugins/support-email/',
    ];
    if (isset($oldPluginPaths[$path])) {
        $path = $oldPluginPaths[$path];
        requireAccess($account,Access::route($path)??'plugins');
        if (in_array($method,['GET','HEAD'],true)) redirectTo($path.($_GET?'?'.http_build_query($_GET):''),302);
    }
    $pluginScreen = null;
    if (preg_match('~^/manage/plugins/([a-z-]+)/$~D',$path,$match) || $path==='/manage/integrations/google/callback') {
        $pluginScreen = $path==='/manage/integrations/google/callback' ? 'google-sheets' : $match[1];
        if (isset(Plugins::catalog()[$pluginScreen]) && !Plugins::enabled($site,$pluginScreen)) {
            if ($method==='GET' && $path!=='/manage/integrations/google/callback') redirectTo('/manage/plugins/#plugin-'.$pluginScreen,302);
            fail(403,'Activate this plugin in Plugins before using it.');
        }
    }
    $eventScreen=in_array($path,['/manage/events/','/manage/events/new/'],true);
    if($eventScreen){
        if(!\CareFile\Plugins::enabled($site,'events'))fail(404,'The Events plugin is inactive. Activate it under Plugins.');
        if($path==='/manage/events/new/'){$path='/manage/new/';$_GET['kind']=$_POST['kind']='article';}else $path='/manage/articles/';
    }
    if($path==='/manage/announcements/'&&!\CareFile\Plugins::enabled($site,'announcements'))fail(404,'The Announcements plugin is inactive. Activate it under Plugins.');
    if (preg_match('~^/manage/(?:edit|builder|quick-edit|preview|content-view|content-frame|history|publication|content)/([a-zA-Z0-9-]+)(?:/|$)~D',$path,$target)
        && isset($site['pages'][$target[1]])) {
        $targetPage = $site['pages'][$target[1]];
        requireAccess($account,Access::contentFeature($targetPage));
        if (!Plugins::visible($site,$targetPage) && !str_starts_with($path,'/manage/content/')) fail(404,'Activate the Events plugin to edit this content.');
    }

    $editorCaps=\CareFile\EditorAccess::resolve($account);
    $workspaceRules=\CareFile\Workspace::rules($account);
    if((!$editorCaps['settings']||!$workspaceRules['metadata'])&&str_starts_with($path,'/manage/quick-edit/'))fail(403,'Page settings are locked for this account.');
    if((!$editorCaps['publish']||!Access::enabled($account,'publishFromList')||!$workspaceRules['publishing'])&&str_starts_with($path,'/manage/publication/'))fail(403,'Publishing is not enabled for this account.');
    if ($path==='/manage/new/') {
        $article = ($method==='GET'?($_GET['kind']??''):($_POST['kind']??''))==='article';
        $feature = $eventScreen?'events':($article?'articles':'pages');
        if (!Access::canCreate($account,$site,$feature)) fail(403,'Creating this content type is locked.');
    }
    if($path==='/manage/workspace/'){
        if($method==='GET'){
            $profile=$store->profile($currentId);$clients=[];
            $manageAccess = Access::enabled($account,'access');
            if($manageAccess)foreach($store->accounts() as $key=>$client)if($client['role']!=='admin'){
                $effective=$store->accessAccount($key);
                $clients[]=['id'=>$key,'name'=>$client['name']?:$client['username'],'rules'=>\CareFile\Workspace::rules($effective),'permissions'=>\CareFile\Workspace::permissions($effective),'version'=>$client['workspaceVersion']??1];
            }
            jsonOut(['preferences'=>$profile['workspace']??array_fill_keys(\CareFile\Workspace::KEYS,true),'version'=>$profile['workspaceVersion']??1,'rules'=>\CareFile\Workspace::permissions($account),'admin'=>$manageAccess,'clients'=>$clients]);
        }
        if($method==='POST'){
            $input=jsonInput();if(!is_array($input['options']??null))fail(422,'Workspace options must be an object.');
            if(($input['scope']??'')==='client')jsonOut($store->saveWorkspaceAccess($currentId,(string)($input['id']??''),$input['options']??[],(int)($input['version']??0)));
            if(($input['scope']??'')!=='personal')fail(400,'Choose a Workspace scope.');
            jsonOut($store->saveWorkspacePreferences($currentId,$input['options']??[],(int)($input['version']??0)));
        }
        fail(405,'Method not allowed.');
    }
    if(!$workspaceRules['layouts']&&in_array($path,['/manage/layouts/','/manage/builder-library/'],true))fail(403,'Reusable layouts are locked for this account.');
    if($method==='POST'&&$path==='/manage/new/'&&!$workspaceRules['layouts']&&!empty($_POST['builderPattern']))fail(403,'Reusable layouts are locked for this account.');
    if($path==='/manage/plugins/'){
        $error='';
        if($method==='POST'){
            try{
                $plugin=Store::field($_POST,'plugin',40,true);
                requireAccess($account,'plugin:'.$plugin);
                $enabled=$_POST['enabled']??'';
                if (!in_array($enabled,['0','1'],true)) throw new InvalidArgumentException('Choose whether to activate or deactivate this plugin.');
                $store->setPlugin($plugin,$enabled==='1',(int)($_POST['version']??0));
                if ($plugin==='google-sheets' && $enabled==='0') unset($_SESSION['sheetsOAuth']);
                redirectTo('/manage/plugins/?status=saved#plugin-'.$plugin);
            }catch(InvalidArgumentException|Conflict $e){$error=$e->getMessage();}
        }elseif($method!=='GET')fail(405,'Method not allowed.');
        $site = $store->workspace();
        $setup = [
            'booking'=>!empty($site['bookingUrl']), 'newsletter'=>!empty($site['newsletter']['formId'])&&!empty($site['newsletter']['enabled']),
            'cookie-consent'=>\CareFile\Consent::enabled(['consent'=>\CareFile\SitePackage::consentSettings($site)]),
            'google-maps'=>!empty($site['careOptions']['mapsKey']),
            'google-sheets'=>is_file($store->root.'/google-sheets.enc'),
            'connect'=>(bool)(new \CareFile\AiApi($store))->keys()||(new \CareFile\ContentApi($store->root))->enabled(),
            'support-email'=>(bool)(getenv('CARE_SUPPORT_EMAIL')&&getenv('LOGIN_MAIL_FROM')&&getenv('CARE_ACCOUNT_MAILER_DSN')),
        ];
        renderAdmin('plugins',['token'=>$token,'site'=>$site,'setup'=>$setup,'error'=>$error,'status'=>$_GET['status']??'']);
    }
    if($path==='/manage/care-options/'){
        $error='';$live=$store->published();$values=array_replace(\CareFile\CareOptions::defaults(),$live['careOptions']??[]);$dateFormat=$live['date_format']??'d.m.Y';
        if($method==='POST'){
            try{
                $protected = ['googleFonts','font','maps','mapsKey'];
                if (!Access::enabled($account,'siteCode')) $protected = [...$protected,'css','js','cssEnabled','jsEnabled'];
                $protected = array_flip($protected);
                $values=array_replace(\CareFile\CareOptions::input(['font'=>$values['font']]+array_diff_key($_POST,$protected)),array_intersect_key($values,$protected));
                $dateFormat=Store::field($_POST,'date_format',30,true);
                if(!in_array($dateFormat,\App\Service\SiteSettings::DATE_FORMATS,true))throw new InvalidArgumentException('Choose a date format.');
                $store->updateSiteSettings(['careOptions'=>$values,'date_format'=>$dateFormat],(int)($_POST['version']??0));redirectTo('/manage/care-options/?status=saved');
            }
            catch(DomainException|InvalidArgumentException $e){$error=$e->getMessage();}
        }
        if($method!=='GET'&&$method!=='POST')fail(405,'Method not allowed.');
        renderAdmin('care-options',['token'=>$token,'site'=>$site,'values'=>$values,'dateFormat'=>$dateFormat,'error'=>$error,'status'=>$_GET['status']??'']);
    }
    if($path==='/manage/layouts/'){
        if(!\CareFile\PageBuilder::enabled())fail(404,'The local page builder is disabled.');
        if(!$editorCaps['design']&&!($editorCaps['posts']??false))fail(403,'Layout access is locked for this account.');
        if($method==='POST'){
            $layoutId=(string)($_POST['id']??'');
            if(!in_array($site['builderLibrary'][$layoutId]['kind']??'',['page','post'],true))fail(400,'Choose a saved page layout.');
            $store->updateBuilderLibrary(['operation'=>'delete','id'=>$layoutId,'version'=>(int)($_POST['version']??0)],$currentId);
            redirectTo('/manage/layouts/');
        }
        if($method!=='GET')fail(405,'Method not allowed.');
        $layouts=array_filter($site['builderLibrary']??[],static fn($layout)=>in_array($layout['kind'],['page','post'],true)&&($editorCaps['design']||$layout['kind']==='post'));
        renderAdmin('layouts',['token'=>$token,'site'=>$site,'layouts'=>$layouts]);
    }
    if($path==='/manage/builder-design/'){
        if(!\CareFile\PageBuilder::enabled())fail(404,'The page builder is disabled.');
        if(!$editorCaps['shared']||!$editorCaps['design']||!$workspaceRules['design']||!$workspaceRules['globalStyles'])fail(403,'Global styles are locked for this account.');
        if($method==='GET')jsonOut(['design'=>\CareFile\PageBuilder::designInput($site['builderDesign']??[]),'version'=>$site['configVersion']]);
        if($method==='POST'){
            if(!$editorCaps['publish']||!$workspaceRules['publishing'])fail(403,'Publishing global styles is locked for this account.');
            try{
                $input=jsonInput();if(!is_array($input['design']??null))fail(422,'Shared styles must be an object.');
                $store->updateSiteSettings(['builderDesign'=>\CareFile\PageBuilder::designInput($input['design'])],(int)($input['version']??0));
                $updated=$store->workspace();jsonOut(['design'=>\CareFile\PageBuilder::designInput($updated['builderDesign']),'version'=>$updated['configVersion']]);
            }catch(Conflict $error){jsonOut(['error'=>$error->getMessage()],409);}catch(InvalidArgumentException $error){jsonOut(['error'=>$error->getMessage()],422);}
        }
        fail(405,'Method not allowed.');
    }
    if($path==='/manage/builder-library/'){
        if(!\CareFile\PageBuilder::enabled())fail(404,'The local page builder is disabled.');
        if($method==='GET')jsonOut(['library'=>\CareFile\PageBuilder::library($site),'version'=>$site['builderLibraryVersion']??1,'default'=>$site['builderArticleTemplate']??null]);
        if($method==='POST')jsonOut($store->updateBuilderLibrary(jsonInput(),$currentId));
        fail(405,'Method not allowed.');
    }
    if($path==='/manage/site-layouts/'){
        if(!\CareFile\PageBuilder::enabled())fail(404,'The visual editor is disabled.');
        if(!$editorCaps['design']||!$editorCaps['shared']||!$workspaceRules['globalStyles'])fail(403,'Shared layout editing is locked for this account.');
        if($method==='POST')jsonOut($store->updateLayoutSets(jsonInput(),$currentId));
        if($method==='GET'){$store->ensureVitaLayouts();renderAdmin('site-layouts',['token'=>$token,'site'=>$store->workspace()]);}
        fail(405,'Method not allowed.');
    }
    if(preg_match('~^/manage/builder/([a-zA-Z0-9-]+)/(state/|save/|preview/)?$~D',$path,$builderMatch)){
        if(!\CareFile\PageBuilder::enabled())fail(404,'The local page builder is disabled.');
        $id=$builderMatch[1];$globalTarget=\CareFile\SiteLayout::target($id);
        if(isset($globalTarget['set']))requireAccess($account,'siteDesign');
        if($globalTarget&&(!$editorCaps['design']||!$editorCaps['shared']||!$workspaceRules['globalStyles']))fail(403,'Global layout editing is locked.');
        $page=$globalTarget?(isset($globalTarget['set'])?\CareFile\LayoutSets::page($site,$globalTarget['set'],$globalTarget['locale'],$globalTarget['slot']):\CareFile\SiteLayout::page($site,$globalTarget['locale'],$globalTarget['slot'])):($site['pages'][$id]??throw new OutOfBoundsException('Page not found.'));
        if(isset($page['trashedAt'])||!in_array($page['kind'],['page','article'],true))fail(404,'This item is not an editable page.');
        if(!empty($page['autoDraft'])&&!Access::canCreate($account,$site,Access::contentFeature($page)))fail(403,'Creating this content type is locked.');
        $action=$builderMatch[2]??'';$base=\CareFile\PageBuilder::load($page,$site);$sources=\CareFile\PageBuilder::sources($base['sources'],$site);
        if($method==='GET'&&in_array($action,['','state/'],true)){
            $builderState=['document'=>$base['document'],'sources'=>$sources,'page'=>$page,'origin'=>$site['origin'],'pathLocked'=>\CareFile\Languages::isHome($site,$page['path']),'pathPrefix'=>\CareFile\Languages::prefix($site,$page['locale']).($page['kind']==='article'?(\CareFile\Plugins::isEvent($page)?'events/':(\CareFile\Languages::code($page['locale'])==='de'?'artikel/':'articles/')):''),'permissions'=>!empty($page['autoDraft'])?array_replace($editorCaps,['settings'=>true]):$editorCaps,'workspaceRules'=>\CareFile\Workspace::permissions($account),'workspacePreferences'=>$store->profile($currentId)['workspace']??array_fill_keys(\CareFile\Workspace::KEYS,true),'moduleAccess'=>Access::modules($account),'mediaAccess'=>Access::enabled($account,'media'),'authoring'=>$page['kind']==='article'&&($editorCaps['posts']??false)&&\CareFile\PageBuilder::authorable($base['document']),'token'=>$token,'language'=>$_SESSION['language']??'en','library'=>$workspaceRules['layouts']?\CareFile\PageBuilder::library($site):array_intersect_key(\CareFile\PageBuilder::library($site),['builtin-hero'=>true]),'libraryVersion'=>$site['builderLibraryVersion']??1,'defaultTemplate'=>$site['builderArticleTemplate']??null,'modules'=>array_replace(\CareFile\PageBuilder::catalog(),['categories'=>\CareFile\Categories::options($site)],['bindings'=>array_merge(\CareFile\PageBuilder::catalog()['bindings'],\CareFile\Fields::bindings($site))],['fieldOptions'=>\CareFile\Fields::editorOptions($site,$_SESSION['language']??'en'),'fieldDefs'=>array_map(static fn(array $f):array=>$f+['scope'=>$f['categories']?array_values(array_unique(array_merge($f['categories'],...array_map(static fn(string $c):array=>\CareFile\Categories::descendants($site,$c),$f['categories'])))):[]],\CareFile\Fields::all($site))])];
            if($action==='state/')jsonOut($builderState);
            renderAdmin('page-builder',['token'=>$token,'page'=>$page,'builderState'=>$builderState]);
        }
        if($method==='POST'&&in_array($action,['save/','preview/'],true)){
            $input=jsonInput();if(!is_array($input['document']??null))throw new InvalidArgumentException('Missing page modules.');
            $isTemplate=($input['template']??false)===true;if($isTemplate&&!($editorCaps['design']&&$editorCaps['shared']&&$workspaceRules['layouts']))fail(403,'Shared templates are locked.');
            \CareFile\PageBuilder::validate($input['document'],$sources,$isTemplate||($globalTarget['slot']??'')==='body',array_keys((new \CareFile\FileMedia($store,$public))->files(false)),($globalTarget['slot']??'')==='body');
            if (!$isTemplate) Access::assertModules($account,$input['document'],$base['document']);
            $values=array_replace(array_intersect_key($page,array_flip(['title','seoTitle','description','content','category','featuredImage','featuredAlt','path'])),array_intersect_key($input['fields']??[],array_flip(['title','seoTitle','description','category','featuredImage','featuredAlt','path'])));            $values['builderDocument']=$input['document'];if(array_key_exists('fields',$input['fields']??[]))$values['fields']=$input['fields']['fields'];
            if($method==='POST'&&$action==='save/'){
                if(($input['publish']??false)===true&&!($workspaceRules['publishing']??true))throw new InvalidArgumentException('Publishing is locked for this account.');
                if($isTemplate)throw new InvalidArgumentException('Save templates in the pattern library.');
                if(isset($globalTarget['set']))jsonOut($store->updateLayoutPart($globalTarget['set'],$globalTarget['locale'],$globalTarget['slot'],['version'=>(int)($input['version']??0),'document'=>$input['document'],'publish'=>($input['publish']??false)===true],$currentId));
                if($globalTarget)jsonOut($store->updateGlobalLayout($globalTarget['locale'],$globalTarget['slot'],['version'=>(int)($input['version']??0),'document'=>$input['document'],'publish'=>($input['publish']??false)===true],$currentId));
                $publish=($input['publish']??false)===true;$store->updatePage($id,(int)($input['version']??0),$values,$publish,$currentId);jsonOut(['page'=>$store->workspace()['pages'][$id],'published'=>$publish]);
            }
            if(!empty($page['autoDraft'])&&trim($values['title'])==='')$values['title']='New entry';
            $preview=$isTemplate?$page:$store->applyValues($page,$values);
            if(!$isTemplate){\CareFile\EditorAccess::assertPage($page,$preview,!empty($page['autoDraft'])?array_replace($editorCaps,['settings'=>true]):$editorCaps);\CareFile\Workspace::assertPage($page,$preview,!empty($page['autoDraft'])?array_replace($workspaceRules,['metadata'=>true]):$workspaceRules);}
            $context=['__site'=>$store->published(),'__locale'=>$page['locale'],'title'=>$values['title'],'description'=>$values['description'],'category'=>$values['category']??'','date'=>\CareFile\SiteOptions::formatDate($site,$page['publishedAt']??$page['updatedAt']),'content'=>$page['kind']==='article'?$page['content']:'<p>Article content appears here.</p>','featuredImage'=>$values['featuredImage']??'',            'featuredAlt'=>$values['featuredAlt']??'']+\CareFile\Fields::context($site,(string)($values['category']??''),$values['fields']??($page['fields']??[]));
            $layoutSample=!empty($page['globalLayout'])?\CareFile\LayoutSets::editorSample($site,$page):null;
            if($layoutSample){$samplePage=$layoutSample['page'];$context=array_replace($context,\CareFile\Fields::context($site,$samplePage['category']??'',$samplePage['fields']??[]),['title'=>$samplePage['title'],'description'=>$samplePage['description'],'date'=>\CareFile\SiteOptions::formatDate($site,$samplePage['publishedAt']??$samplePage['updatedAt']),'content'=>!empty($page['layoutPreserveBody'])?$layoutSample['body']:$samplePage['content'],'featuredImage'=>$samplePage['featuredImage']??'','featuredAlt'=>$samplePage['featuredAlt']??'']);}
            $markup=\CareFile\PageBuilder::render($input['document'],$sources,$context,($input['readOnly']??false)!==true);
            if($isTemplate){$preview['kind']='page';$preview['content']='<main id="main" class="file-article vh-wrap">'.$markup.'</main>';unset($preview['template']);}
            else $preview['content']=$markup;
            $preview['builderPreviewHtml']=true;
            $html=isset($preview['template'])?\CareFile\SitePublisher::page($preview,$site,true):(new Renderer())->page($preview,$site,true);
            if($layoutSample)$html=\CareFile\LayoutSets::editorPreview($layoutSample,$globalTarget['slot'],$markup);
            $html=str_replace('</head>','<style>[data-care-builder-text]{display:inline}[data-care-builder-node]{cursor:pointer}[data-care-builder-locked]{outline:1px dashed #aaa;min-height:20px}[data-care-builder-selected]{outline:2px solid #E2F755!important;outline-offset:3px}[data-care-builder-text][contenteditable]:focus{outline:1px solid #111}html{scroll-behavior:auto!important}html,body{overflow-x:clip!important}body{animation:none!important}.motion-ready,.reveal{opacity:1!important;transform:none!important}</style></head>',$html);
            // The editing canvas is inert: retain widgets in storage, never execute their scripts here.
            $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$dom=$parser->loadHTML($html);$xpath=new \DOMXPath($dom);
            foreach(iterator_to_array($xpath->query('//script|//iframe|//object|//embed')) as $node)$node->parentNode->removeChild($node);
            $elements=$xpath->query('//*');
            if($elements===false)throw new RuntimeException('Could not inspect preview markup.');
            foreach($elements as $node){
                if(!$node instanceof DOMElement)continue;
                foreach(iterator_to_array($node->attributes) as $attr)if(str_starts_with(strtolower($attr->name),'on'))$node->removeAttribute($attr->name);
            }
            jsonOut(['html'=>$parser->saveHTML($dom)]);
        }
        fail(405,'Method not allowed.');
    }
    if(str_starts_with($path,'/manage/visual-pilot/')){
        if(!\CareFile\VisualPilot::enabled())fail(404,'Local pilot is disabled.');
        if(in_array(false,$editorCaps,true))fail(403,'Use Pages to edit the website. The experimental studio requires full designer access.');
        $pilot=new \CareFile\VisualPilot($store);$state=$pilot->state();
        if($method==='GET'&&$path==='/manage/visual-pilot/')renderAdmin('visual-pilot',['token'=>$token]);
        if($method==='GET'&&$path==='/manage/visual-pilot/state/')jsonOut(['document'=>$state,'publishedRevision'=>$pilot->publishedRevision(),'token'=>$token,'role'=>$editorCaps['design']?'admin':'editor','language'=>$_SESSION['language']??'en']);
        if($method==='POST'&&$path==='/manage/visual-pilot/save/'){$input=jsonInput();if(!is_array($input['document']??null)||!is_int($input['revision']??null))throw new InvalidArgumentException('Missing draft.');jsonOut(['document'=>$pilot->save($input['document'],$input['revision'],$editorCaps['design']?'admin':'editor')]);}
        if($method==='POST'&&$path==='/manage/visual-pilot/publish/'){requireAccess($account,'workspace:publishing');$input=jsonInput();if(!is_int($input['revision']??null))throw new InvalidArgumentException('Save the draft first.');$release=$pilot->publish($input['revision']);jsonOut(['release'=>$release,'revision'=>$input['revision'],'url'=>'/pilot-site/']);}
        fail(405,'Unsupported pilot operation.');
    }
    if($path==='/manage/media/audio/'){
        $error='';
        if($method==='POST')try{
            if(($_POST['public']??'')!=='1')throw new InvalidArgumentException('Confirm that the file may be shared publicly.');
            \CareFile\PublicAudio::upload($_FILES['audio']??[],$store->root);redirectTo('/manage/media/audio/');
        }catch(InvalidArgumentException|RuntimeException $exception){$error=$exception->getMessage();}
        elseif($method!=='GET')fail(405,'Method not allowed.');
        renderAdmin('audio',['token'=>$token,'site'=>$site,'files'=>\CareFile\PublicAudio::files($store->root),'error'=>$error]);
    }
    if($path==='/manage/plugins/cookie-consent/'){
        $error='';
        $values=array_replace(\CareFile\Consent::defaults(),\CareFile\SitePackage::consentSettings($store->published()));
        if($method==='POST')try{
            $input = $_POST;
            if (!Access::enabled($account,'siteCode')) {
                if (($input['provider']??'iubenda')==='custom') fail(403,'Publishing a custom banner requires custom code access.');
                $input['embed']=$values['embed'];
                $input['allowedOrigins']=$values['allowedOrigins'];
            }
            $updated=\CareFile\Consent::input(['enabled'=>'1']+$input);
            $store->updateSiteSettings(['consent'=>$updated],(int)($_POST['version']??0));
            redirectTo('/manage/plugins/cookie-consent/?status=saved');
        }catch(InvalidArgumentException|RuntimeException $exception){
            $error=$exception->getMessage();
            $values=array_replace($values,array_filter(array_intersect_key($_POST,$values),'is_string'));
        }
        elseif($method!=='GET')fail(405,'Method not allowed.');
        renderAdmin('consent',['token'=>$token,'site'=>$site,'values'=>$values,'error'=>$error,'status'=>$_GET['status']??'']);
    }
    if ($path==='/manage/plugins/google-maps/') {
        $options = $store->published()['careOptions']??[];
        $error = '';
        if ($method==='POST') {
            try {
                $validated = \CareFile\CareOptions::input(['maps'=>'1','font'=>\CareFile\CareOptions::FONTS[0]]+$_POST);
                $options = array_replace($options,array_intersect_key($validated,['maps'=>true,'mapsKey'=>true]));
                $store->updateSiteSettings(['careOptions'=>$options],(int)($_POST['version']??0));
                redirectTo('/manage/plugins/google-maps/?status=saved');
            } catch (InvalidArgumentException|Conflict $e) { $error = $e->getMessage(); }
        } elseif ($method!=='GET') fail(405,'Method not allowed.');
        renderAdmin('google-maps',['token'=>$token,'site'=>$site,'mapsKey'=>$options['mapsKey']??'','error'=>$error,'status'=>$_GET['status']??'']);
    }
    if($path==='/manage/plugins/newsletter/'){
        $error='';
        if($method==='POST')try{
            $values=\CareFile\Newsletter::input(['enabled'=>'1']+$_POST,$store->published());
            $store->updateSiteSettings(['newsletter'=>$values],(int)($_POST['version']??0));
            redirectTo('/manage/plugins/newsletter/?status=saved');
        }catch(InvalidArgumentException|RuntimeException $exception){$error=$exception->getMessage();}
        elseif($method!=='GET')fail(405,'Method not allowed.');
        renderAdmin('newsletter',['token'=>$token,'site'=>$site,'values'=>$store->published()['newsletter']??\CareFile\Newsletter::defaults($site),'error'=>$error,'status'=>$_GET['status']??'']);
    }
    if($path==='/manage/settings/sessions/'){
        $policy=new \CareFile\SessionPolicy($store->root);$error='';
        if($method==='POST')try{
            if(!$store->allowLoginAttempt('session-settings:'.$currentId))fail(429,'Too many verification attempts. Wait five minutes.');
            if(!(new NativePasswordHasher())->verify($account['hash'],Store::field($_POST,'password',128,true)))throw new InvalidArgumentException('The current password is incorrect.');
            $idle=filter_var($_POST['idle_minutes']??null,FILTER_VALIDATE_INT);$hours=filter_var($_POST['maximum_hours']??null,FILTER_VALIDATE_INT);
            $policy->save(['idle_minutes'=>$idle,'maximum_hours'=>$hours],(int)($_POST['revision']??0));
            redirectTo('/manage/settings/sessions/?status=saved');
        }catch(InvalidArgumentException|RuntimeException $exception){$error=$exception->getMessage();}
        elseif($method!=='GET')fail(405,'Method not allowed.');
        renderAdmin('sessions',['token'=>$token,'site'=>$site,'values'=>$policy->read(),'error'=>$error,'status'=>$_GET['status']??'']);
    }
    if($path==='/manage/security/'){
        $security=new \CareFile\AccountSecurity($store);$error='';
        if($method==='POST')try{
            $operation=Store::field($_POST,'operation',30,true);
            if(in_array($operation,['backup','cleanup'],true))requireAccess($account,'backups');
            if($operation==='cancel'){unset($_SESSION['mfaSetup']);redirectTo('/manage/security/');}
            if(!$store->allowLoginAttempt('security:'.$currentId)){header('Retry-After: 300');fail(429,'Too many verification attempts. Wait five minutes.');}
            if($operation==='confirm'){
                $pending=$_SESSION['mfaSetup']??[];
                if(($pending['expires']??0)<time()||!hash_equals(accountStamp($account,$currentId),$pending['stamp']??''))throw new InvalidArgumentException('Setup expired. Start again.');
                $_SESSION['mfaRecoveryCodes']=$security->enable($currentId,$pending['secret'],Store::field($_POST,'code',6,true));unset($_SESSION['mfaSetup']);
            }else{
                $password=$_POST['password']??'';
                if(!is_string($password)||$password===''||strlen($password)>128||str_contains($password,"\0"))throw new InvalidArgumentException('Enter your current password.');
                if(!(new NativePasswordHasher())->verify($account['hash'],$password))throw new InvalidArgumentException('The password is incorrect.');
                if($operation==='setup'){
                    if($security->enabled($currentId))throw new InvalidArgumentException('Two-factor sign-in is already enabled.');
                    $_SESSION['mfaSetup']=['secret'=>\CareFile\AccountSecurity::newSecret(),'expires'=>time()+300,'stamp'=>accountStamp($account,$currentId)];
                }else{
                    if($security->enabled($currentId)&&!$security->verify($currentId,Store::field($_POST,'code',32,true)))throw new InvalidArgumentException('The verification or recovery code is incorrect or has already been used.');
                    if($operation==='disable')$security->disable($currentId);
                    elseif($operation==='recovery')$_SESSION['mfaRecoveryCodes']=$security->rotateRecovery($currentId);
                    elseif($operation==='backup'){
                        $backupPassword=$_POST['backupPassword']??'';
                        if(!is_string($backupPassword)||strlen($backupPassword)<16||strlen($backupPassword)>128||str_contains($backupPassword,"\0")||$backupPassword!==($_POST['backupConfirm']??''))throw new InvalidArgumentException('Use a matching backup password of at least 16 characters.');
                        $target=$store->encryptedBackup($backupPassword);$store->clearLoginAttempt();
                        register_shutdown_function(static fn()=>@unlink($target));header('Cache-Control: private, no-store');header('Content-Disposition: attachment; filename="care-cms-secure-backup-'.gmdate('Y-m-d').'.zip"');serveFile($target,'application/zip');
                    }elseif($operation==='cleanup'){
                        if(($_POST['confirmed']??'')!=='1')throw new InvalidArgumentException('Confirm that you have downloaded a backup first.');
                        $store->cleanArchivedReleases();
                    }else throw new InvalidArgumentException('Choose a valid security action.');
                }
            }
            $store->clearLoginAttempt();$_SESSION['accountStamp']=accountStamp($account,$currentId);redirectTo('/manage/security/?status=saved');
        }catch(InvalidArgumentException|RuntimeException $e){$error=$e->getMessage();}
        elseif($method!=='GET')fail(405,'Method not allowed.');
        $codes=$_SESSION['mfaRecoveryCodes']??[];unset($_SESSION['mfaRecoveryCodes']);
        $setup=$_SESSION['mfaSetup']??null;if($setup&&$setup['expires']<time()){unset($_SESSION['mfaSetup']);$setup=null;}
        renderAdmin('security',['token'=>$token,'site'=>$site,'enabled'=>$security->enabled($currentId),'recoveryCount'=>$security->recoveryCount($currentId),'codes'=>$codes,'setup'=>$setup,'person'=>$account,'checks'=>$account['role']==='admin'||Access::enabled($account,'backups')?\CareFile\SecurityStatus::checks($store):[],'status'=>$_GET['status']??'','error'=>$error]);
    }
    // These routes do not mutate session state. Do not serialize media and editor requests behind a slow publish/upload.
    if(preg_match('~^/manage/(?:media/|edit/|preview/|canvas/|avatar/)~',$path))session_write_close();
    if (preg_match('~^/manage/(profile|avatar)/(owner|[a-f0-9]{24})/$~D',$path,$profileRoute)) {
        $personId = $profileRoute[2];
        if ($personId!==$currentId&&!Access::enabled($account,'accounts')&&!Access::enabled($account,'access')) fail(403,'This profile is private.');
        $person = $store->accounts()[$personId]??throw new OutOfBoundsException('Account not found.');
        $avatar = $store->root.'/avatars/'.$personId.'.webp';
        if ($method==='GET' && $profileRoute[1]==='avatar') {
            if (is_file($avatar)) serveFile($avatar,'image/webp');
            $letter = Renderer::escape(mb_strtoupper(mb_substr($person['name']?:$person['username'],0,1)));
            header('Content-Type: image/svg+xml');
            echo '<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96"><rect width="96" height="96" fill="#e8e8e8"/><text x="48" y="60" text-anchor="middle" font-size="36" font-family="Inter, Arial, sans-serif" fill="#222">'.$letter.'</text></svg>'; exit;
        }
        if ($profileRoute[1]==='profile') {
            if ($personId!==$currentId&&!Access::canManageAccount($account,$store->accessAccount($personId))) fail(403,'You cannot manage this profile.');
            $returnToAccount = ($_POST['return']??'')==='account'&&$personId!=='owner'&&Access::enabled($account,'accounts');
            $error = null;
            if ($method==='POST') {
                try {
                    $action = $_POST['action']??'';
                    if ($action==='locale' && $personId===$currentId && (($_POST['language']??null)==='' || \App\Service\AdminTranslations::supported($_POST['language']??null))) {
                        $store->setProfileLanguage($personId,$_POST['language']);
                        unset($_SESSION['languageExplicit']);
                        $_SESSION['language']=$_POST['language']!==''?$_POST['language']:\App\Service\AdminTranslations::normalize($store->workspace()['admin_language']??'en');
                    } elseif ($action==='name') $store->renameProfile($personId,$currentId,$_POST);
                    elseif ($action==='remove') (new \Symfony\Component\Filesystem\Filesystem())->remove($avatar);
                    elseif ($action==='upload') {
                        $file = $_FILES['avatar']??[];
                        $tmp = $file['tmp_name']??null;
                        if (!is_string($tmp)||!is_uploaded_file($tmp)||($file['error']??null)!==UPLOAD_ERR_OK||filesize($tmp)>2*1024*1024) throw new InvalidArgumentException('Choose a photo up to 2 MB.');
                        $info = @getimagesize($tmp);
                        \CareFile\StoragePolicy::requireMediaSpace($store->root,2097152);
                        if (!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true) || !\App\Security\ImageMemoryBudget::fits($info[0],$info[1],filesize($tmp),256*256) || !function_exists('imagewebp')) throw new InvalidArgumentException('Choose a JPEG, PNG or WebP within the server image limits.');
                        $photo = @imagecreatefromstring((string)file_get_contents($tmp));
                        if (!$photo) throw new InvalidArgumentException('Could not read the photo.');
                        $size = min(imagesx($photo),imagesy($photo));
                        $small = imagecreatetruecolor(256,256);
                        imagecopyresampled($small,$photo,0,0,(int)((imagesx($photo)-$size)/2),(int)((imagesy($photo)-$size)/2),256,256,$size,$size);
                        ob_start(); $encoded = imagewebp($small,null,85); $contents = ob_get_clean();
                        if (!$encoded || !$contents) throw new RuntimeException('Could not create the profile photo.');
                        (new \Symfony\Component\Filesystem\Filesystem())->dumpFile($avatar,$contents);
                    } else throw new InvalidArgumentException('Choose a profile action.');
                    if ($returnToAccount) redirectTo('/manage/accounts/'.$personId.'/?status=profile-saved');
                    redirectTo('/manage/profile/'.$personId.'/?status=saved');
                } catch (InvalidArgumentException $exception) { $error = $exception->getMessage(); }
            }
            if ($method==='GET'||$error) renderAdmin('profile',['token'=>$token,'person'=>$person,'personId'=>$personId,'own'=>$personId===$currentId,
                'preferred'=>$store->profile($personId)['language']??'','hasAvatar'=>is_file($avatar),'status'=>$_GET['status']??'','error'=>$error]);
        }
    }
    if (preg_match('~^/manage/history/([a-zA-Z0-9-]+)/$~D',$path,$historyRoute)) {
        requireAccess($account,'workspace:history');
        $id = $historyRoute[1];
        if (!isset($site['pages'][$id])||isset($site['pages'][$id]['trashedAt'])) jsonOut(['error'=>'Content not found.'],404);
        try {
            if ($method==='POST') { $store->serverDraft($id,$currentId,jsonInput()); jsonOut(['saved'=>true]); }
            if ($method==='DELETE') { $store->serverDraft($id,$currentId,null); jsonOut(['saved'=>true]); }
            $history = $store->editorHistory($id);
            if (isset($_GET['revision'])) {
                $revision = $_GET['revision'];
                if (!is_string($revision)||!isset($history['revisions'][$revision])) jsonOut(['error'=>'Revision not found.'],404);
                jsonOut(['data'=>$history['revisions'][$revision]['data']]);
            }
            $revisions = array_map(static function(array $revision):array { unset($revision['data']); return $revision; },array_reverse($history['revisions']));
            jsonOut(['draft'=>$history['drafts'][$currentId]??null,'revisions'=>array_values($revisions)]);
        } catch (Conflict $exception) { jsonOut(['error'=>$exception->getMessage()],409); }
        catch (InvalidArgumentException $exception) { jsonOut(['error'=>$exception->getMessage()],422); }
    }
    if ($path==='/manage/compose/' && $method==='POST') {
        try { jsonOut(['html'=>(new \App\Service\ModuleCatalog())->renderDocument(jsonInput())]); }
        catch (DomainException|InvalidArgumentException $exception) { jsonOut(['error'=>$exception->getMessage()],422); }
    }

    if ($path==='/manage/team-access/') {
        $members = $account['role']==='admin'?$store->accounts():[$currentId=>$account];
        $policy = $store->accessState();
        $targetId = $account['role']==='admin'?(is_string($_GET['account']??null)?$_GET['account']:''):$currentId;
        if ($targetId!==''&&!isset($members[$targetId])) fail(404,'Team account not found.');
        $role = $targetId!==''?$members[$targetId]['role']:($_GET['role']??'editor');
        if (!is_string($role)||!isset(Access::ROLES[$role])) fail(404,'Team role not found.');
        $targetAccess = $targetId!==''?$store->accessAccount($targetId):['role'=>$role,'accessPolicy'=>$policy['roles'][$role]??[]];
        $selection = $targetId!==''?['account'=>$targetId]:['role'=>$role];
        if ($method==='POST') {
            if (!Access::canEditAccess($account,$role)) fail(403,'Your account cannot change access for this role.');
            if (($_POST['role']??null)!==$role) fail(409,'This account’s role changed. Reload the page.');
            $store->saveAccess($currentId,$targetId!==''?'accounts':'roles',$targetId,$role,is_array($_POST['permissions']??null)?$_POST['permissions']:[],
                ($_POST['action']??'')==='reset',(int)($_POST['version']??0));
            redirectTo('/manage/team-access/?'.http_build_query($selection+['status'=>'saved']));
        }
        if ($method!=='GET') fail(405,'Method not allowed.');
        renderAdmin('team-access',[
            'token'=>$token,'members'=>$members,'targetId'=>$targetId,'role'=>$role,'policy'=>$policy,'permissions'=>Access::values($targetAccess),
            'overrides'=>$targetId!==''?($policy['accounts'][$targetId]??Access::overrides($members[$targetId])):[],
            'editable'=>Access::canEditAccess($account,$role),'showRoleTabs'=>$account['role']==='admin','status'=>$_GET['status']??'','selection'=>$selection,
        ]);
    }

    if ($method==='GET' && $path==='/manage/accounts/owner/') redirectTo('/manage/profile/owner/');
    if (preg_match('~^/manage/accounts/(?:([a-f0-9]{24})/(invite/)?)?$~D',$path,$teamMatch)) {
        $id = $teamMatch[1] ?? null;
        $members = $store->accounts();
        $member = $id===null ? null : ($members[$id]??throw new OutOfBoundsException('Team account not found.'));
        if ($id!==null&&!Access::canManageAccount($account,$store->accessAccount($id))) fail(403,'You cannot manage this account.');
        if ($method==='GET') {
            $invitation = $_SESSION['accountInvitation']??'';
            unset($_SESSION['accountInvitation']);
            $manageable = [];
            foreach ($members as $key=>$_) $manageable[$key] = Access::canManageAccount($account,$store->accessAccount($key));
            $availableRoles = [];
            foreach (Access::ROLES as $key=>$label) {
                if (Access::canManageAccount($account,['role'=>$key,'accessPolicy'=>$store->accessState()['roles'][$key]??[]])) $availableRoles[$key]=$label;
            }
            if ($member) $availableRoles[$member['role']] = Access::ROLES[$member['role']];
            renderAdmin('accounts',['token'=>$token,'members'=>$members,'member'=>$member,'id'=>$id,'status'=>$_GET['status']??'','invitation'=>$invitation,
                'manageable'=>$manageable,'availableRoles'=>$availableRoles,'hasAvatar'=>$id!==null&&is_file($store->root.'/avatars/'.$id.'.webp')]);
        }
        if ($method==='POST') {
            if ($id!==null&&$id===$currentId&&!isset($teamMatch[2])&&(($_POST['role']??'')!==$account['role']||($_POST['enabled']??'')!=='1')) fail(422,'Keep your own role and sign-in enabled.');
            if ($id===null || isset($teamMatch[2])) {
                $role = strtolower(substr((string)($_POST['accessRole']??'ROLE_EDITOR'),5));
                $details = $id===null?['name'=>$_POST['displayName']??'','email'=>$_POST['email']??'','role'=>$role]:$member;
                if ($id!==null && (!isset($member['inviteHash']) || !$member['enabled'])) fail(422,'Only a pending invitation can be resent.');
                [$memberId,$code] = $store->saveTeamMember($id,$details,true,$currentId);
                $invite = \CareFile\Hosting::origin().'/manage/invite/'.$memberId.'/?code='.$code;
                $dsn = getenv('CARE_ACCOUNT_MAILER_DSN')?:'';
                $sender = getenv('LOGIN_MAIL_FROM')?:'';
                $sent = false;
                if (preg_match('~^smtps?://~i',$dsn)&&$sender) try {
                    $message = (new \Symfony\Component\Mime\Email())->from($sender)->to($details['email'])->subject('Care CMS account invitation')->text("Choose your Care CMS password within 48 hours:\n$invite");
                    (new \Symfony\Component\Mailer\Mailer(\Symfony\Component\Mailer\Transport::fromDsn($dsn)))->send($message);
                    $sent = true;
                } catch (Throwable) { /* The administrator receives the one-time local link instead. */ }
                if (!$sent) $_SESSION['accountInvitation'] = $invite;
                redirectTo('/manage/accounts/?status='.($sent?'invited':'saved'));
            }
            if (!Access::enabled($account,'access')) unset($_POST['editorPermissionsPresent'],$_POST['editorPermissions']);
            $store->saveTeamMember($id,$_POST,false,$currentId);
            redirectTo('/manage/accounts/?status=saved');
        }
    }

    if ($method==='GET' && $path==='/manage/') {
        $live = $store->published();
        renderAdmin('dashboard',['token'=>$token,'site'=>$site,'live'=>$live,'analytics'=>$store->pageViews()]);
    }
    if ($method==='GET' && $path==='/manage/plugins/booking/') renderAdmin('booking',['token'=>$token,'site'=>$site,'live'=>$store->published(),'status'=>$_GET['status']??'']);
    if ($path==='/manage/settings/add-ons/') {
        if ($method==='POST') {
            requireAccess($account,'plugin:booking');
            $store->setPlugin('booking',($_POST['booking_visible']??'')==='1',(int)($_POST['version']??0));
            redirectTo('/manage/plugins/?status=saved#plugin-booking');
        }
        if ($method==='GET' || $method==='HEAD') redirectTo('/manage/plugins/',302);
    }
    if ($method==='GET' && $path==='/manage/releases/') renderAdmin('releases',['token'=>$token,'current'=>$store->current(),'releases'=>$store->releases(),'status'=>$_GET['status']??'']);
    if ($path==='/manage/categories/' || preg_match('~^/manage/categories/([a-z0-9-]+)/$~D',$path,$categoryMatch)) {
        $error='';$editing=$categoryMatch[1]??null;
        if ($editing!==null && !isset(\CareFile\SiteOptions::defaults($site)['categories'][$editing])) fail(404,'Category not found.');
        if ($method==='POST') {
            try {
                $action = $_POST['action']??'';
                $input = static fn(string $key,int $max):string=>Store::field($_POST,$key,$max);
                if ($action==='add'||$action==='update') {
                    $current = $action==='update' ? $input('current',60) : null;
                    $store->changeCategories(static function(array &$s) use ($current,$input):string {
                        return \CareFile\Categories::save($s,$current,$input('name',100),$input('slug',60),$input('parent',60),$input('description',1000),$input('template',100));
                    });
                    redirectTo('/manage/categories/?status='.($action==='add'?'added':'updated'));
                }
                if ($action==='delete'||$action==='bulk') {
                    $slugs = $action==='delete' ? [$input('current',60)] : array_filter(array_map('strval',(array)($_POST['ids']??[])));
                    $apply = $_POST['apply']??'top';
                    if ($action==='bulk' && (($_POST['bulk_'.$apply]??'')!=='delete'||!$slugs)) redirectTo('/manage/categories/?status=none');
                    $count = $store->changeCategories(static fn(array &$s):int=>\CareFile\Categories::remove($s,$slugs));
                    redirectTo('/manage/categories/?status=deleted&count='.$count);
                }
                fail(422,'Choose a valid action.');
            } catch (InvalidArgumentException|Conflict $e) { $error = $e->getMessage(); }
        }
        $needle = Store::field($_GET,'q',160);
        $rows = array_values(array_filter(\CareFile\Categories::tree($site),static fn(array $row):bool=>$needle===''||mb_stripos($row['name'].' '.$row['slug'],$needle)!==false));
        $options = \CareFile\SiteOptions::defaults($site);
        renderAdmin('categories',['token'=>$token,'site'=>$site,'templates'=>array_map(static fn(array $l):string=>(string)($l['name']??''),array_filter(\CareFile\PageBuilder::library($store->published()),static fn($l)=>($l['kind']??'')==='template')),'rows'=>$rows,'counts'=>\CareFile\Categories::counts($site),'default'=>$options['default_category'],'query'=>$needle,
            'editing'=>$editing,'error'=>$error,'status'=>$_GET['status']??'','listOptions'=>[]]);
    }
    if ($path==='/manage/plugins/forms/') {
        $error='';
        if ($method==='POST') {
            try {
                $action=$_POST['action']??'';
                if ($action==='recipient') {
                    $email=Store::field($_POST,'email',254);
                    if ($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid email address.');
                    $store->changeCategories(static function(array &$s)use($email):void{if($email==='')unset($s['inquiryEmail']);else $s['inquiryEmail']=$email;});
                    redirectTo('/manage/plugins/forms/?status=saved');
                }
                if ($action === 'test-email') {
                    $published = $store->published();
                    $recipient = (string)($published['inquiryEmail'] ?? '');
                    if ($recipient === '') throw new InvalidArgumentException('Save a recipient before sending a test email.');
                    \CareFile\ContentApi::throttle($store->root, 'inquiry-test-email', 3);
                    $origin = $published['origin'] ?? \CareFile\Hosting::origin();
                    $accepted = \CareFile\InquiryForm::send($recipient, $origin, 'Care CMS form email test', "Care CMS sent this test from $origin.");
                    redirectTo('/manage/plugins/forms/?status='.($accepted ? 'test-accepted' : 'test-failed'));
                }
                if (!in_array($action,['read','unread','delete'],true)) fail(422,'Choose a valid action.');
                $store->changeInquiry($action,array_map('strval',(array)($_POST['ids']??[])));
                redirectTo('/manage/plugins/forms/?status=updated');
            } catch (InvalidArgumentException $e) { $error=$e->getMessage(); }
        }
        $items=array_reverse($store->inquiries());
        renderAdmin('inquiries',['token'=>$token,'site'=>$site,'items'=>$items,'error'=>$error,'status'=>$_GET['status']??'','listOptions'=>[]]);
    }
    if ($path==='/manage/fields/') {
        $store->ensureVitaDetails();$site=$store->workspace();
        $error='';$editing=is_string($_GET['edit']??null)&&\CareFile\Fields::find($site,$_GET['edit'])?$_GET['edit']:null;
        if ($method==='POST') {
            try {
                $action=$_POST['action']??'';
                $input=static fn(string $key,int $max):string=>Store::field($_POST,$key,$max);
                if ($action==='save') {
                    $current=$input('current',40)?:null;
                    $store->changeCategories(static fn(array &$s):string=>\CareFile\Fields::save($s,$current,$input('label',80),$input('key',40),$input('type',20),$input('options',3000),array_map('strval',(array)($_POST['categories']??[])),isset($_POST['required']),$input('help',200),\CareFile\Fields::configuration($input('settings',24000))));
                    redirectTo('/manage/fields/?status='.($current===null?'added':'updated'));
                }
                if ($action==='delete') {
                    $store->changeCategories(static fn(array &$s):int=>\CareFile\Fields::remove($s,[$input('current',40)]));
                    redirectTo('/manage/fields/?status=deleted');
                }
                fail(422,'Choose a valid action.');
            } catch (InvalidArgumentException|Conflict|JsonException $e) { $error=$e->getMessage(); $editing=is_string($_POST['current']??null)&&$_POST['current']!==''?$_POST['current']:null; }
        }
        renderAdmin('fields',['token'=>$token,'site'=>$site,'fields'=>\CareFile\Fields::all($site),'categories'=>\CareFile\Categories::options($site),'editing'=>$editing,'error'=>$error,'status'=>$_GET['status']??'','listOptions'=>[]]);
    }
    if ($method==='GET' && in_array($path,['/manage/pages/','/manage/articles/'],true)) {
        $kind = $path==='/manage/articles/' ? 'article' : 'page';
        $live = $store->published();
        $query = Store::field($_GET,'q',160);
        $locale = Store::field($_GET+['locale'=>\CareFile\Languages::primary($site)],'locale',10);
        $publication = Store::field($_GET,'published',3);
        $sort = $_GET['sort']??'title';
        if (!in_array($sort,['title','path','published','locale','updatedAt'],true)) $sort='title';
        $direction = ($_GET['direction']??'')==='desc'?'desc':'asc';
        $entries = array_filter($site['pages'],static fn(array $page):bool=>($page['kind']===$kind || ($kind==='page' && $page['kind']==='booking'))
            && !isset($page['trashedAt']) && empty($page['autoDraft']) && \CareFile\Plugins::visible($site,$page) && ($kind!=='article'||\CareFile\Plugins::isEvent($page)===$eventScreen) && ($query==='' || mb_stripos($page['title'].' '.$page['path'],$query)!==false)
            && ($locale==='' || $locale===$page['locale']) && ($publication==='' || isset($live['pages'][$page['id']])===($publication==='yes')));
        $homepageOrder=[];
        if ($kind==='page') {
            foreach (array_map(static fn($language)=>\CareFile\Languages::prefix($site,$language),\CareFile\Languages::active($site)) as $homePath) {
                foreach ($site['pages'] as $home) {
                    if ($home['path']!==$homePath) continue;
                    $resolved=Renderer::homepagePage($home,$site);
                    if (!isset($homepageOrder[$resolved['id']])) $homepageOrder[$resolved['id']]=count($homepageOrder);
                }
            }
            foreach (array_map(static fn($language)=>\CareFile\Languages::prefix($site,$language),\CareFile\Languages::active($site)) as $homePath) {
                foreach ($site['pages'] as $home) {
                    if ($home['path']===$homePath && !isset($homepageOrder[$home['id']])) $homepageOrder[$home['id']]=count($homepageOrder);
                }
            }
        }
        uasort($entries,static function(array $a,array $b)use($live,$sort,$direction,$homepageOrder):int {
            $homeComparison=($homepageOrder[$a['id']]??PHP_INT_MAX)<=>($homepageOrder[$b['id']]??PHP_INT_MAX);
            if ($homeComparison!==0) return $homeComparison;
            $result = $sort==='published' ? (isset($live['pages'][$a['id']])<=>isset($live['pages'][$b['id']])) : strnatcasecmp($a[$sort],$b[$sort]);
            return ($direction==='desc'?-1:1)*($result ?: strnatcasecmp($a['title'],$b['title']));
        });
        $limit = (int) ($_GET['limit']??20);
        if (!in_array($limit,[10,20,30,40,50],true)) $limit = 20;
        $last = max(1,(int) ceil(count($entries)/$limit));
        $number = max(1,min($last,(int) ($_GET['page']??1)));
        renderAdmin('entries',['eventScreen'=>$eventScreen,'token'=>$token,'kind'=>$kind,'site'=>$site,'entries'=>array_slice($entries,($number-1)*$limit,$limit),
            'number'=>$number,'last'=>$last,'limit'=>$limit,'total'=>count($entries),'live'=>$live,'status'=>$_GET['status']??'',
            'listOptions'=>['q'=>$query,'locale'=>$locale,'published'=>$publication,'sort'=>$sort,'direction'=>$direction,'limit'=>$limit]]);
    }
    if ($path==='/manage/cache/') {
        if ($method==='POST') { $store->rebuildPublished(); redirectTo('/manage/cache/?status=saved'); }
        if ($method==='GET') renderAdmin('cache',['token'=>$token,'status'=>$_GET['status']??'']);
    }
    if ($method==='POST' && preg_match('~^/manage/publication/([a-zA-Z0-9-]+)/$~D',$path,$publicationMatch)) {
        $store->setPublication($publicationMatch[1],($_POST['published']??'')==='1',$currentId);
        redirectTo(($_POST['kind']??'')==='article'?'/manage/articles/':'/manage/pages/');
    }
    if ($path==='/manage/articles/compose/') {
        if ($method!=='POST') fail(405,'Method not allowed.');
        if (!Access::canCreate($account,$site,'articles')) fail(403,'Creating articles is locked.');
        $input=jsonInput();
        $intent=(string)($input['intent']??'draft');
        $entry=$store->composeArticle($input,$currentId,$intent);
        if ($intent==='preview') jsonOut(['html'=>(new Renderer())->page($entry,$site,true)]);
        jsonOut(['page'=>$entry],201);
    }
    if ($method==='GET' && $path==='/manage/new/') {
        $kind = ($_GET['kind']??'')==='article' ? 'article' : 'page';
        if ($kind==='article' && !$eventScreen && \CareFile\PageBuilder::enabled() && !isset($site['packageVersion']) && !isset($_GET['pattern']) && ($_GET['mode']??'')!=='design') {
            renderAdmin('article-editor',['token'=>$token,'site'=>$site,'workspaceRules'=>$workspaceRules]);
        }
        $pattern=Store::field($_GET,'pattern',100);
        if($pattern!==''&&!$workspaceRules['layouts'])fail(403,'Reusable layouts are locked for this account.');
        $draftKey=$currentId.':'.\CareFile\Languages::primary($site).':'.($eventScreen?'event':$kind).':'.$pattern;
        $pending=$_SESSION['newEditorDrafts'][$draftKey]??'';$working=$site['pages'][$pending]??null;
        if(!$working||empty($working['autoDraft'])||isset($working['trashedAt'])){
            $working=$store->createAutoDraft($kind,$eventScreen,$currentId,$pattern);
            $_SESSION['newEditorDrafts'][$draftKey]=$working['id'];
        }
        redirectTo('/manage/'.(\CareFile\PageBuilder::enabled()&&\CareFile\PageBuilder::supports($working)?'builder':'edit').'/'.$working['id'].'/');
    }
    if($method==='GET'&&preg_match('~^/manage/content-frame/([a-zA-Z0-9-]+)/$~D',$path,$frameMatch)){
        $entry=$site['pages'][$frameMatch[1]]??throw new OutOfBoundsException('Page not found.');if(isset($entry['trashedAt'])||isset($entry['template']))fail(404,'Page not available.');
        $map=\CareFile\ContentMap::build($entry['content']);$entry['content']=$map['html'];$config=['preview'=>true,'origin'=>\CareFile\Hosting::origin(),'schema'=>$map['fields'],'scripts'=>[],'design'=>[]];
        $extra='<style>[data-care-field]{cursor:text}[data-care-field][data-care-selected]{outline:1px solid #111;outline-offset:3px}[data-care-inline]:focus{outline:2px solid #111;outline-offset:3px}</style><script type="application/json" id="care-site-config">'.json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR).'</script><script src="'.Renderer::escape(\CareFile\Assets::url('/assets/site-runtime.js')).'" defer></script>';
        header('Content-Type: text/html; charset=UTF-8');echo str_replace('</body>',$extra.'</body>',(new Renderer())->page($entry,$site,true));exit;
    }
    if ($method==='GET' && $path==='/manage/library/') renderAdmin('media',['token'=>$token,'site'=>$site]);
    if($path==='/manage/media/links/'){
        $library=new \CareFile\FileMedia($store,$public);$all=$library->files(false,true);$active=$library->files(false);$error='';
        if($method==='POST')try{
            $operation=$_POST['operation']??'';$target=Store::field($_POST,'target',1200);
            if($operation==='replace'){
                $source=\CareFile\MediaRoutes::normalize(Store::field($_POST,'source',1200,true));
                if(!isset($all[$source],$active[$target])||$all[$source]['type']!=='image'||$active[$target]['type']!=='image'||$source===$target)throw new InvalidArgumentException('Select two different images.');
                $store->replaceMediaSources([$source=>$target],'replacement');
            }elseif(in_array($operation,['map','retire'],true)){
                $old=Store::field($_POST,'old',1200,true);
                if($operation==='map'&&!isset($active[$target]))throw new InvalidArgumentException('Select an existing image from the library.');
                $store->setMediaAliases([$old=>$operation==='retire'?null:$target]);
            }else throw new InvalidArgumentException('Choose a valid media action.');
            redirectTo('/manage/media/links/?status=saved');
        }catch(InvalidArgumentException $e){$error=$e->getMessage();}
        renderAdmin('media-links',['token'=>$token,'allFiles'=>$all,'activeFiles'=>$active,'routes'=>json_decode((string)@file_get_contents($store->root.'/media-routes.json'),true)?:[],'error'=>$error]);
    }
    if (preg_match('~^/manage/media/(files|details|download|upload|editor-upload|variant|bulk)/$~D',$path,$operation)) {
        $media = new \CareFile\FileMedia($store,$public);
        try {
            $action = $operation[1];
            $mediaFeature = ['upload'=>'uploadMedia','editor-upload'=>'uploadMedia','download'=>'downloadMedia','details'=>'editMedia','variant'=>'optimizeMedia'][$action]??null;
            if ($mediaFeature!==null) requireAccess($account,$mediaFeature);
            if ($method==='POST' && in_array($action,['upload','editor-upload'],true)) {
                jsonOut(['data'=>$media->upload($_FILES['files']??$_FILES['file']??[], $action==='upload')],201);
            }
            $files = $media->files();
            $mediaLocale=\CareFile\Languages::locale(is_string($_GET['locale']??null)?$_GET['locale']:\CareFile\Languages::primary($site));
            foreach($files as &$entry)$entry['metadata']=\CareFile\MediaLocalization::resolve($entry['metadata'],$mediaLocale,\CareFile\Languages::primary($site));unset($entry);
            $find = static function(mixed $src) use ($files): array {
                if (!is_string($src) || !isset($files[$src])) throw new OutOfBoundsException('Media file not found.');
                return $files[$src];
            };
            if ($method==='GET' && $action==='files') jsonOut(['data'=>array_values(array_map(\CareFile\FileMedia::publicEntry(...),$files))]);
            if (in_array($method,['GET','HEAD'],true) && $action==='download') {
                $file = $find($_GET['src']??'');
                $inline = ($file['type']==='video' && ($_GET['preview']??'')==='1');
                $response = new \Symfony\Component\HttpFoundation\BinaryFileResponse($file['path'],200,['Content-Type'=>$file['mime'],'Cache-Control'=>'private, no-store']);
                $response->setContentDisposition($inline?'inline':'attachment',basename($file['path']));
                $response->prepare(\Symfony\Component\HttpFoundation\Request::createFromGlobals())->send();
                exit;
            }
            if ($method==='POST' && $action==='details') {
                $input = jsonInput();
                $file = $find($input['src']??'');
                if (($input['operation']??'')==='alt') {
                    if ($file['type']!=='image') throw new InvalidArgumentException('Select an image to edit alternative text.');
                    jsonOut(['data'=>$store->updateMediaAlt($file['src'],$input)]);
                }
                jsonOut(['data'=>$store->updateMediaMetadata($file['src'],$input)]);
            }
            if ($method==='POST' && $action==='variant') {
                $input = jsonInput();
                jsonOut(['data'=>$media->optimize($find($input['source']??''),(int)($input['width']??0),Store::field($input,'ratio',5),Store::field($input,'position',8),(int)($input['quality']??0))],201);
            }
            if ($method==='POST' && $action==='bulk') {
                $task = $_POST['operation']??'';
                $sources = $_POST['sources']??[];
                if (!in_array($task,['download','optimize','delete'],true) || !is_array($sources) || !$sources || count($sources)>($task==='optimize'?10:50)) throw new InvalidArgumentException('Select a valid operation and the files to process.');
                requireAccess($account,['delete'=>'deleteMedia','download'=>'downloadMedia','optimize'=>'optimizeMedia'][$task]);
                if ($task==='download') {
                    $entries = array_map($find,$sources);
                    $archive = tempnam(sys_get_temp_dir(),'care-media-');
                    $zip = new ZipArchive();
                    if (!$archive || $zip->open($archive,ZipArchive::OVERWRITE)!==true) throw new RuntimeException('Could not create download.');
                    foreach ($entries as $i=>$entry) $zip->addFile($entry['path'],($i+1).'-'.basename($entry['path']));
                    $zip->close();
                    register_shutdown_function(static fn()=>unlink($archive));
                    header('Content-Disposition: attachment; filename="care-media.zip"');
                    serveFile($archive,'application/zip');
                }
                $results = [];$replacements=[];
                foreach ($sources as $src) {
                    try {
                        $entry = $find($src);
                        if ($task==='delete') $media->delete($entry);
                        else {
                            if(in_array($entry['mime'],['image/webp','image/svg+xml','image/gif'],true)){$results[]=['ok'=>true,'skipped'=>true];continue;}
                            $optimized=$media->optimize($entry,1920,'auto','center',78);
                            $replacements[$entry['src']]=$optimized['src'];
                        }
                        $results[] = ['ok'=>true];
                    } catch (InvalidArgumentException|OutOfBoundsException $error) { $results[] = ['ok'=>false,'error'=>$error->getMessage()]; }
                }
                if($replacements)$store->replaceMediaSources($replacements);
                jsonOut(['results'=>$results]);
            }
            jsonOut(['error'=>'Method not allowed.'],405);
        } catch (InvalidArgumentException|OutOfBoundsException $error) { jsonOut(['error'=>$error->getMessage()],422); }
        catch (Throwable $error) { error_log($error->__toString()); jsonOut(['error'=>'The media operation could not be completed.'],500); }
    }
    if ($method==='GET' && $path==='/manage/trash/') {
        renderAdmin('trash',['token'=>$token,'site'=>$site,'entries'=>array_filter($site['pages'],static fn(array $page): bool => isset($page['trashedAt'])&&Access::enabled($account,Access::contentFeature($page))),'status'=>$_GET['status']??'']);
    }
    if ($method==='POST' && preg_match('~^/manage/content/([a-zA-Z0-9-]+)/(trash|restore|purge)/$~D',$path,$actions)) {
        requireAccess($account,['trash'=>'trashContent','restore'=>'restoreContent','purge'=>'purgeContent'][$actions[2]]);
        if ($actions[2]==='purge' && ($_POST['confirmed']??'')!=='1') fail(422,'Confirm permanent removal.');
        $store->changeTrash($actions[1],$actions[2]);
        redirectTo('/manage/trash/?status='.$actions[2]);
    }
    if ($method==='POST' && $path==='/manage/bulk/') {
        $source = ($_POST['source']??'')==='trash' ? 'trash' : (($_POST['source']??'')==='events'?'events':(($_POST['kind']??'')==='article' ? 'articles' : 'pages'));
        $apply = ($_POST['apply']??'')==='bottom' ? 'bottom' : 'top';
        $action = is_string($_POST['bulk_'.$apply]??null) ? $_POST['bulk_'.$apply] : '';
        if(\CareFile\PublicDemo::enabled()&&$action==='purge')\CareFile\PublicDemo::page('Admin Only','<p>Permanent deletion is disabled in this demo.</p><a href="/manage/">Back to dashboard</a>',403);
        $ids = array_values(array_unique(array_filter((array) ($_POST['ids']??[]),static fn($id):bool=>is_string($id) && preg_match('~^[a-zA-Z0-9-]+$~D',$id)===1)));
        $back = '/manage/'.$source.'/';
        if (!in_array($action,$source==='trash'?['restore','purge']:['trash','publish','unpublish'],true) || !$ids) redirectTo($back.'?status=bulk-none');
        requireAccess($account,$source);
        $bulkFeature = ['trash'=>'trashContent','restore'=>'restoreContent','purge'=>'purgeContent','publish'=>'workspace:publishing','unpublish'=>'workspace:publishing'][$action];
        requireAccess($account,$bulkFeature);
        if ($action==='purge' && ($_POST['confirmed']??'')!=='1') fail(422,'Confirm permanent removal.');
        if (in_array($action,['publish','unpublish'],true) && (!$editorCaps['publish']||!Access::enabled($account,'publishFromList'))) fail(403,'Publishing is not enabled for this account.');
        foreach ($ids as $id) {
            if (isset($site['pages'][$id])) requireAccess($account,Access::contentFeature($site['pages'][$id]));
        }
        $done = 0;
        foreach ($ids as $id) {
            try {
                if (in_array($action,['publish','unpublish'],true)) $store->setPublication($id,$action==='publish',$currentId);
                else $store->changeTrash($id,$action);
                $done++;
            } catch (InvalidArgumentException|OutOfBoundsException|Conflict) {}
        }
        redirectTo($back.'?status=bulk&count='.$done);
    }
    if (preg_match('~^/manage/(quick-edit|content-view)/([a-zA-Z0-9-]+)/$~D',$path,$entryMatch)) {
        $id = $entryMatch[2];
        $globalTarget=\CareFile\SiteLayout::target($id);
        if(isset($globalTarget['set']))requireAccess($account,'siteDesign');
        if($globalTarget&&(!$editorCaps['design']||!$editorCaps['shared']||!$workspaceRules['globalStyles']||$entryMatch[1]!=='content-view'))fail(403,'Global layout editing is locked.');
        $page = $globalTarget?(isset($globalTarget['set'])?\CareFile\LayoutSets::page($site,$globalTarget['set'],$globalTarget['locale'],$globalTarget['slot']):\CareFile\SiteLayout::page($site,$globalTarget['locale'],$globalTarget['slot'])):($site['pages'][$id] ?? throw new OutOfBoundsException('Content not found.'));
        if (isset($page['trashedAt'])) fail(404,'Content not found.');
        $kind = $page['kind']==='article'?'articles':'pages';
        if ($method==='GET' && $entryMatch[1]==='quick-edit') renderAdmin('quick-edit',['token'=>$token,'page'=>$page,'kind'=>$kind]);
        if ($method==='GET' && $entryMatch[1]==='content-view') {
            if(isset($page['template'])&&isset($page['builderDocument'])){header('Content-Type: text/html; charset=UTF-8');echo \CareFile\SitePublisher::page($page,$site,true);exit;}
            if (isset($page['template'])) redirectTo(\CareFile\SitePackage::draftUrl($store,$page));
            header('Content-Type: text/html; charset=UTF-8'); echo (new Renderer())->page($page,$site,true); exit;
        }
        if ($method==='POST' && $entryMatch[1]==='quick-edit') {
            $store->updatePage($id,(int) ($_POST['version']??0),array_replace($page,array_intersect_key($_POST,['title'=>true,'description'=>true])),false,$currentId);
            redirectTo('/manage/'.$kind.'/?status=saved');
        }
    }
    if ($path==='/manage/announcements/') {
        $settings = new \App\Service\AnnouncementSettings(dirname(__DIR__,2));
        $notices = $store->published()['announcements'] ?? $settings->defaults();
        foreach(\CareFile\Languages::active($site) as $language){$code=\CareFile\Languages::code($language);$notices[$code]??=$settings->defaults()['en'];}
        if ($method==='POST') {
            $limits = ['title'=>80,'text'=>300,'link_label'=>80,'mode'=>10,'target'=>500,'popup_text'=>5000];
            foreach (array_map([\CareFile\Languages::class,'code'],\CareFile\Languages::active($site)) as $locale) {
                $input = $_POST[$locale] ?? [];
                if (!is_array($input)) fail(422,'Invalid announcement.');
                $notices[$locale] = ['enabled'=>($input['enabled']??'')==='1','auto_open'=>($input['auto_open']??'')==='1'];
                foreach ($limits as $key=>$max) $notices[$locale][$key] = Store::field($input,$key,$max);
            }
            if (!$settings->valid($notices)) fail(422,'Check the announcement text and its link or pop-up details.');
            $store->updateSiteSettings(['announcements'=>$notices],(int) ($_POST['version']??0));
            redirectTo('/manage/announcements/?status=saved');
        }
        if ($method==='GET') renderAdmin('announcements',['token'=>$token,'site'=>$site,'notices'=>$notices,'status'=>$_GET['status']??'']);
    }
    if ($path==='/manage/languages/'||$path==='/manage/plugins/multilingual/') {
        requireAccess($account,'siteSettings');
        if(!Plugins::enabled($site,'multilingual'))redirectTo('/manage/plugins/#plugin-multilingual');
        $error='';
        if($method==='POST')try{
            $primary=Store::field($_POST,'primary',10,true);$secondary=Store::field($_POST,'secondary',10);
            $locales=\CareFile\Languages::input($secondary===''?[$primary]:[$primary,$secondary]);
            $homes=$_POST['homes']??[];if(!is_array($homes))throw new InvalidArgumentException('Choose valid homepages.');
            $store->configureLanguages($locales,$homes,(int)($_POST['version']??0));
            redirectTo(count($locales)>1?'/manage/languages/?status=saved':'/manage/plugins/?status=saved#plugin-multilingual');
        }catch(InvalidArgumentException|Conflict $e){$error=$e->getMessage();}
        renderAdmin('languages',['token'=>$token,'site'=>$store->workspace(),'error'=>$error,'status'=>$_GET['status']??'']);
    }
    if($method==='POST'&&preg_match('~^/manage/translations/([a-zA-Z0-9-]+)/$~D',$path,$translation)){
        $id=$store->createTranslation($translation[1],Store::field($_POST,'locale',10,true),$currentId);
        redirectTo('/manage/edit/'.$id.'/');
    }
    if ($path==='/manage/menus/') {
        $navigation=\CareFile\Navigation::state($site);$error='';
        if($method==='POST')try{
            $menuInput=$_POST;if(isset($menuInput['items_json'])){if(!is_string($menuInput['items_json'])||strlen($menuInput['items_json'])>500000)throw new InvalidArgumentException('Check the menu items.');try{$menuInput['items']=json_decode($menuInput['items_json'],true,16,JSON_THROW_ON_ERROR);}catch(JsonException){throw new InvalidArgumentException('Check the menu items.');}}
            $result=\CareFile\Navigation::save($site,$menuInput);$store->updateSiteSettings(\CareFile\Navigation::settings($result['state'],$site),(int)($_POST['version']??0));
            $url='/manage/menus/?'.http_build_query(['menu'=>$result['id'],'tab'=>($_POST['operation']??'')==='locations'?'locations':'edit','page'=>$_POST['page']??'','status'=>'saved']);
            if(str_contains($_SERVER['HTTP_ACCEPT']??'','application/json'))jsonOut(['url'=>$url,'version'=>$store->workspace()['configVersion'],'id'=>$result['id']]);
            redirectTo($url);
        }catch(InvalidArgumentException|Conflict $e){if(str_contains($_SERVER['HTTP_ACCEPT']??'','application/json'))jsonOut(['error'=>\App\Service\AdminTranslations::text($e->getMessage(),'',$_SESSION['language']??'en')],$e instanceof Conflict?409:422);$error=$e->getMessage();}
        $menuLocale=\CareFile\Languages::locale((string)($_GET['menu_locale']??\CareFile\Languages::primary($site)));if(!\CareFile\Languages::enabled($site,$menuLocale))$menuLocale=\CareFile\Languages::primary($site);
        $selectedId=Store::field($_GET,'menu',80);$selected=$navigation['menus'][$selectedId]??null;
        if(!$selected||!\CareFile\Languages::enabled($site,$selected['locale'])){$legacySlot=in_array($_GET['menu_location']??'',['mobile','footer'],true)?$_GET['menu_location']:'header';$selectedId=$navigation['assignments'][$menuLocale][$legacySlot]??'';$selected=$navigation['menus'][$selectedId]??null;}
        if($selected)$menuLocale=$selected['locale'];
        $pages=array_filter($site['pages'],static fn($p)=>!isset($p['trashedAt'])&&empty($p['autoDraft'])&&\CareFile\Plugins::visible($site,$p));
        renderAdmin('menus',['token'=>$token,'site'=>$site,'navigation'=>$navigation,'selected'=>$selected,'selectedId'=>$selectedId,'menuLocale'=>$menuLocale,'pages'=>$pages,'error'=>$error,'status'=>$_GET['status']??'','menuTab'=>($_GET['tab']??'')==='locations'?'locations':'edit']);
    }
    if (in_array($path,['/manage/plugins/google-sheets/','/manage/integrations/google/callback'],true)) {
        $sheets = new \CareFile\GoogleSheets($store->root,\CareFile\Hosting::origin());
        $status = $_GET['status']??'';
        $error = '';
        try {
            if ($method==='GET' && $path==='/manage/integrations/google/callback') {
                $pending = $_SESSION['sheetsOAuth']??null;
                unset($_SESSION['sheetsOAuth']);
                $state = $_GET['state']??'';
                $code = $_GET['code']??'';
                if (!$pending || $pending['expires']<time() || !is_string($state) || !hash_equals($pending['state'],$state)) fail(403,'Invalid or expired Google authorization request.');
                if (!is_string($code) || $code==='' || strlen($code)>2048) redirectTo('/manage/plugins/google-sheets/?status=cancelled');
                $sheets->oauth->exchange('google-sheets',$code,$pending['verifier']);
                redirectTo('/manage/plugins/google-sheets/?status=connected');
            }
            if ($method==='POST' && $path==='/manage/plugins/google-sheets/') {
                $action = $_POST['action']??'';
                if ($action==='connect') {
                    $state = bin2hex(random_bytes(32));
                    $verifier = rtrim(strtr(base64_encode(random_bytes(48)),'+/','-_'),'=');
                    $url = $sheets->oauth->authorization('google-sheets',$state,$verifier);
                    $_SESSION['sheetsOAuth'] = ['state'=>$state,'verifier'=>$verifier,'expires'=>time()+600];
                    redirectTo($url);
                }
                if ($action==='disconnect') {
                    $sheets->disconnect();
                    redirectTo('/manage/plugins/google-sheets/?status=disconnected');
                }
                if ($action==='export' && ($_POST['confirmed']??'')==='1') {
                    $sheets->export(Store::field($_POST,'spreadsheet',200,true),$store->published()['pages']);
                    redirectTo('/manage/plugins/google-sheets/?status=exported');
                }
                fail(422,'Choose an integration action and confirm the export range when applicable.');
            }
        } catch (RuntimeException|InvalidArgumentException $e) {
            $error = 'Google Sheets could not complete the request. Check the connection and destination, then try again.';
        }
        if ($method==='GET' || $error!=='') renderAdmin('integrations',['token'=>$token,'configured'=>$sheets->oauth->configured(),
            'connected'=>$sheets->connected(),'callback'=>$sheets->oauth->redirectUri(),'status'=>$status,'error'=>$error]);
    }
    if ($path==='/manage/starter/') {
        $error='';
        if ($method==='POST') {
            try {
                $action = $_POST['action']??'';
                if (!in_array($action,['on','off'],true)) fail(422,'Choose a valid action.');
                if ($action==='off'&&($_POST['confirmed']??'')!=='1') throw new InvalidArgumentException('Confirm that you want to remove the starter pages.');
                $origin = rtrim((string)($store->published()['origin']??''),'/');
                $load = static fn(string $name): array => (static function(string $origin) use ($name): array { return require dirname(__DIR__,2).'/examples/'.$name.'/site.php'; })($origin);
                $store->switchStarter($load('vita'),$load('blank'),$action==='on');
                redirectTo('/manage/starter/?status=saved');
            } catch (InvalidArgumentException|Conflict $e) { $error = $e->getMessage(); }
        }
        renderAdmin('starter',['token'=>$token,'starter'=>Store::starterOf($store->workspace()),'error'=>$error,'status'=>$_GET['status']??'']);
    }
    if ($path==='/manage/plugins/connect/') {
        $api = new \CareFile\ContentApi($store->root);$ai = new \CareFile\AiApi($store);$newKey='';$newAiKey='';$error='';$check=null;$advancedRequest=($_GET['advanced']??'')==='1';
        if ($method==='GET' && isset($_SESSION['newAiKey'])) {$newAiKey=$_SESSION['newAiKey'];unset($_SESSION['newAiKey']);}
        if ($method==='GET' && isset($_SESSION['newContentKey'])) {$newKey=$_SESSION['newContentKey'];unset($_SESSION['newContentKey']);$advancedRequest=true;}
        if ($method==='POST') {
            try {
                $action = $_POST['action']??'';
                $advancedRequest = !in_array($action,['ai-create','ai-revoke','ai-permissions'],true);
                if ($action==='check') {
                    $upload = $_FILES['frontend']??null;
                    if (!is_array($upload)||($upload['error']??1)!==UPLOAD_ERR_OK||!is_uploaded_file((string)$upload['tmp_name'])||$upload['size']>10485760) throw new InvalidArgumentException('Choose a ZIP file up to 10 MB.');
                    $check = \CareFile\ContentApi::check((string)$upload['tmp_name'],$store->published());
                }
                elseif ($action==='enable'||$action==='disable') $api->setEnabled($action==='enable');
                elseif ($action==='origins') $api->setOrigins(Store::field($_POST,'origins',2000));
                elseif ($action==='create') {$_SESSION['newContentKey']=$api->createKey(Store::field($_POST,'name',60));redirectTo('/manage/plugins/connect/?advanced=1#care-connect-advanced');}
                elseif ($action==='revoke') $api->revokeKey(Store::field($_POST,'id',20));
                elseif ($action==='ai-create') {$_SESSION['newAiKey']=$ai->createKey(Store::field($_POST,'name',60),($_POST['can_publish']??'')==='1');redirectTo('/manage/plugins/connect/');}
                elseif ($action==='ai-permissions') $ai->setPublishing(Store::field($_POST,'id',32),($_POST['can_publish']??'')==='1');
                elseif ($action==='ai-revoke') $ai->revokeKey(Store::field($_POST,'id',32));
                else fail(422,'Choose a valid action.');
                if ($newKey===''&&$newAiKey===''&&$check===null) redirectTo($advancedRequest?'/manage/plugins/connect/?status=saved&advanced=1#care-connect-advanced':'/manage/plugins/connect/?status=saved');
            } catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
        }
        renderAdmin('connect',['token'=>$token,'config'=>$api->config(),'aiKeys'=>$ai->keys(),'origin'=>rtrim((string)($store->published()['origin']??''),'/'),'newKey'=>$newKey,'newAiKey'=>$newAiKey,'error'=>$error,'status'=>$_GET['status']??'','advancedRequest'=>$advancedRequest,'check'=>$check,'prompt'=>\CareFile\ContentApi::prompt($store->published(),rtrim((string)($store->published()['origin']??''),'/'))]);
    }
    if ($path==='/manage/design/') {
        $layout = $store->published();
        $locale=\CareFile\Languages::code(\CareFile\Languages::locale($_GET['menu_locale']??$site['language']));
        $languages=\CareFile\SiteOptions::languages($layout);
        if (!\CareFile\Languages::enabled($site,$locale)) $locale=substr($languages[0],0,2);
        $footer = $layout['sharedFooters'][$locale] ?? '';
        if ($footer==='') {
            foreach ($layout['pages'] as $entry) {
                if (\CareFile\Languages::same($entry['locale'],$locale) && $entry['path']===\CareFile\Languages::prefix($site,$locale)) {
                    $footer = $entry['footer'];
                    break;
                }
            }
        }
        $parser = new \Masterminds\HTML5(['disable_html_ns'=>true]);
        $fragment = $parser->loadHTMLFragment($footer);
        $xpath = new DOMXPath($fragment->ownerDocument);
        $nodes = [];
        $textNodes=$xpath->query('.//text()[not(ancestor::script or ancestor::style or ancestor::svg or ancestor::template)]',$fragment);
        if($textNodes===false)throw new RuntimeException('Could not inspect footer text.');
        foreach($textNodes as $node){
            if(!$node instanceof DOMText)continue;
            if(trim($node->data)!==''&&!str_contains($node->data,'[care:')&&mb_strlen(trim($node->data))<=500)$nodes[]=$node;
        }
        if ($method==='POST') {
            $desktopMenu = $_POST['desktopMenu']??'';
            if (!in_array($desktopMenu,['inline','hamburger'],true)) fail(422,'Choose a navigation style.');
            $headerNames = $layout['headerNames'] ?? [];
            $headerNames[$locale] = Store::field($_POST,'headerName',120);
            $footers = $layout['sharedFooters'] ?? [];
            $values = $_POST['footer']??[];
            if (!is_array($values) || array_keys($values)!==array_keys($nodes)) fail(422,'Reload the layout before editing it.');
            $changed = false;
            foreach ($nodes as $index=>$node) {
                $value = Store::field($values,(string)$index,500,true);
                if ($value!==trim($node->data)) {
                    $node->data = preg_replace_callback('/^(\s*)(.*?)(\s*)$/us',static fn(array $parts): string=>$parts[1].$value.$parts[3],$node->data);
                    $changed = true;
                }
            }
            if ($changed) $footers[$locale] = $parser->saveHTML($fragment);
            $designSettings=['desktopMenu'=>$desktopMenu,'headerNames'=>$headerNames,'sharedFooters'=>$footers];if(\CareFile\PageBuilder::enabled()&&isset($_POST['builderDesign']))$designSettings['builderDesign']=\CareFile\PageBuilder::designInput($_POST['builderDesign']);
            $store->updateSiteSettings($designSettings,(int) ($_POST['version']??0));
            redirectTo('/manage/design/?menu_locale='.$locale.'&status=saved');
        }
        if ($method==='GET') renderAdmin('design',['token'=>$token,'site'=>$site,'layout'=>$layout,'locale'=>$locale,
            'footerText'=>array_map(static fn(DOMText $node):string=>trim($node->data),$nodes),'status'=>$_GET['status']??'']);
    }
    if($path==='/manage/settings/icon/'){
        if($method==='POST')try{
            if(($_POST['action']??'')==='remove')$set=[];
            else $set=\CareFile\SiteIcon::upload($_FILES['icon']??[],$store->root);
            $store->updateSiteSettings(['faviconSet'=>$set,'favicon'=>$set[512]??''],(int)($_POST['version']??0));
            jsonOut(['saved'=>true]);
        }catch(InvalidArgumentException $error){jsonOut(['error'=>$error->getMessage()],422);}
        if($method==='GET')renderAdmin('site-icon',['token'=>$token,'site'=>$site,'status'=>$_GET['status']??'']);
        fail(405,'Method not allowed.');
    }
    if (preg_match('~^/manage/settings/(?:(general|writing|reading)/)?$~D',$path,$settingMatch)) {
        $section = $settingMatch[1] ?? 'general';
        if ($path==='/manage/settings/' && $method==='GET') redirectTo('/manage/settings/general/');
        $live = $store->published();
        $images = $section==='general'?pilotImages($public,$store):[];
        $error = '';
        if ($method==='POST') {
            try {
                $input=$_POST;
                if ($section==='general') $input['favicon']=$live['favicon']??'';
                $values = \CareFile\SiteOptions::readInput($section,$input,$live,$images);
                $store->updateSiteSettings($values,(int)($_POST['version']??0));
                redirectTo('/manage/settings/'.$section.'/?status=saved');
            } catch (DomainException|InvalidArgumentException $exception) { $error = $exception->getMessage(); }
        }
        if ($method==='GET' || $error!=='') renderAdmin('settings',['token'=>$token,'site'=>$site,'values'=>\CareFile\SiteOptions::defaults($live),
            'section'=>$section,'images'=>$images,'status'=>$_GET['status']??'','error'=>$error]);
    }
    if (preg_match('~^/manage/support/(?:([a-f0-9]{32})/)?$~D',$path,$supportMatch)) {
        $id = $supportMatch[1] ?? '';
        if ($method==='POST') {
            $action = $_POST['action'] ?? '';
            if (!in_array($action,$id===''?['open']:['reply','close'],true)) fail(422,'Unknown support action.');
            $ticket = $store->updateTicket($action,$id,$_POST,$account['name'] ?: $account['username']);
            if ($action==='close') redirectTo('/manage/support/?status=closed');
            $sent = Plugins::enabled($site,'support-email') && notifySupport($ticket,\CareFile\Hosting::origin());
            redirectTo('/manage/support/'.$ticket['id'].'/?status='.($sent?'sent':'saved'));
        }
        if ($method==='GET') {
            $tickets = array_filter($store->tickets(),static fn(array $ticket): bool => $ticket['closedAt']===null);
            $ticket = $id===''?null:($tickets[$id]??throw new OutOfBoundsException('Open support ticket not found.'));
            $content = array_filter($site['pages'],static fn(array $page): bool => !isset($page['trashedAt']));
            renderAdmin('support',['token'=>$token,'tickets'=>$tickets,'ticket'=>$ticket,'content'=>$content,'status'=>$_GET['status']??'']);
        }
    }
    if ($method==='GET' && $path==='/manage/plugins/support-email/') {
        renderAdmin('email',['token'=>$token,'recipient'=>getenv('CARE_SUPPORT_EMAIL') ?: '',
            'sender'=>getenv('LOGIN_MAIL_FROM') ?: '', 'mailerConfigured'=>(bool)preg_match('~^smtps?://~i',getenv('CARE_ACCOUNT_MAILER_DSN') ?: '')]);
    }
    if ($method==='POST' && $path==='/manage/logout/') {
        $_SESSION = [];
        session_destroy();
        setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);
        redirectTo('/manage/login/');
    }
    if ($method==='POST' && $path==='/manage/new/') {
        if($eventScreen&&!str_starts_with((string)($_POST['category']??''),'event-'))throw new InvalidArgumentException('Choose an event category.');
        $id = $store->createEntry($_POST,$currentId);
        if (\CareFile\PageBuilder::enabled()&&($_POST['kind']??'')==='article'&&!$eventScreen&&(!empty($_POST['builderPattern'])||($_POST['editor']??'')==='design')&&\CareFile\PageBuilder::supports($store->workspace()['pages'][$id])) redirectTo('/manage/builder/'.$id.'/');
        redirectTo('/manage/edit/'.$id.'/');
    }
    if ($method==='POST' && $path==='/manage/plugins/booking/') {
        $url = Store::bookingUrl(Store::field($_POST,'bookingUrl',1024));
        $provider = $_POST['provider'] ?? 'external';
        if (!in_array($provider,['external','google','clickdoc'],true)) fail(422,'Choose a booking provider.');
        if ($provider==='google' && $url!=='' && !in_array(strtolower((string)parse_url($url,PHP_URL_HOST)),['calendar.app.google','calendar.google.com'],true)) fail(422,'Use the public appointment schedule link from Google Calendar.');
        $store->updateSiteSettings(['bookingUrl'=>$url,'bookingProvider'=>$provider],(int) ($_POST['version']??0));
        redirectTo('/manage/plugins/booking/?status=saved');
    }
    if ($method==='POST' && $path==='/manage/restore/') {
        $store->restore(Store::field($_POST,'release',40,true));
        redirectTo('/manage/releases/?status=restored');
    }
    if ($method==='GET' && $path==='/manage/media/') {
        jsonOut(['data'=>array_values(pilotImages($public,$store))]);
    }
    if ($method==='GET' && $path==='/manage/canvas/') {
        $english = ($_GET['lang']??'')==='en-AT';
        $catalog = new \App\Service\ModuleCatalog();
        $modules = [];
        foreach ($catalog->definitions() as $id=>$definition) {
            if (!in_array($id,['hero','hero-intro','team','notice','hours','faq','service','contact','video-embed'],true)) continue;
            $label = $definition['label'][$english?'en':'de'];
            $fields = ['heading'=>$label];
            if (isset($definition['fields']['text'])) $fields['text']=$english?'Edit this text.':'Diesen Text bearbeiten.';
            if (isset($definition['fields']['image'])) $fields['image']='/assets/starters/team.webp';
            $modules[]=['id'=>'care-'.$id,'label'=>$label,'content'=>$catalog->renderDocument(['version'=>1,'modules'=>[['type'=>$id,'fields'=>$fields]]])];
        }
        jsonOut(['styles'=>Renderer::SHEETS,'modules'=>$modules,'bodyClass'=>'pack-vita care-pack-vita']);
    }
    if (preg_match('~^/manage/(edit|preview)/([a-zA-Z0-9-]+)/$~D',$path,$match)) {
        $id=$match[2];
        $page = $site['pages'][$id]??throw new OutOfBoundsException('Page not found.');
        if (isset($page['trashedAt'])) fail(404,'This item is in Trash. Restore it before editing.');
        $pageCaps=\CareFile\EditorAccess::resolve($account);
        if($method==='GET'&&$match[1]==='edit'&&\CareFile\PageBuilder::enabled()&&\CareFile\PageBuilder::supports($page)){
            if ($page['kind']==='article' && !Plugins::isEvent($page) && !isset($page['template']) && ($_GET['mode']??'')!=='design'
                && ($pageCaps['posts']||$pageCaps['design'])) {
                $body=\CareFile\PageBuilder::load($page,$site);
                if (\CareFile\PageBuilder::authorable($body['document'])) {
                    renderAdmin('article-editor',['token'=>$token,'site'=>$site,'page'=>$page,'body'=>$body,'workspaceRules'=>$workspaceRules]);
                }
            }
            redirectTo('/manage/builder/'.$id.'/');
        }
        if(!isset($page['template'])&&$match[1]==='edit'&&in_array($page['kind'],['page','article'],true)&&(!$pageCaps['design']||($_GET['mode']??'')==='content'||(\CareFile\VisualPilot::enabled()&&($_GET['mode']??'')!=='design'))){
            $contentMap=\CareFile\ContentMap::build($page['content']);
            if($method==='GET')renderAdmin('connected-edit',['token'=>$token,'page'=>$page,'site'=>$site,'template'=>$contentMap,'contentMap'=>$contentMap,'draftUrl'=>'/manage/content-frame/'.$id.'/','status'=>$_GET['status']??'']);
        }
        if(!isset($page['template'])&&$match[1]==='edit'&&$method==='POST'&&isset($_POST['contentFields'])){
            $values=json_decode(Store::field($_POST,'contentFields',1500000,true),true,32,JSON_THROW_ON_ERROR);if(!is_array($values))throw new InvalidArgumentException('Invalid content fields.');
            $fields=array_replace($page,cmsFormFields());$fields['content']=\CareFile\ContentMap::build($page['content'],$values,$pageCaps)['html'];$publish=($_POST['intent']??'')==='publish';
            $store->updatePage($id,(int)($_POST['version']??0),$fields,$publish,$currentId);finishEditorSave($id,(int)($_POST['version']??0),$publish);
        }
        if (isset($page['template']) && $match[1]==='edit') {
            $template = \CareFile\SitePackage::resolvedTemplate($page,$site);
            if ($method==='GET') renderAdmin('connected-edit',['token'=>$token,'page'=>$page,'site'=>$site,'template'=>$template,
                'fields'=>\CareFile\SitePackage::values($page),'draftUrl'=>\CareFile\SitePackage::draftUrl($store,$page),'status'=>$_GET['status']??'']);
            if ($method==='POST') {
                $fields=cmsFormFields();$fields['content']=$page['content'];
                $fields['themeFields']=json_decode(Store::field($_POST,'themeFields',1500000,true),true,32,JSON_THROW_ON_ERROR);
                $fields['themeImageSettings']=json_decode(Store::field($_POST,'themeImageSettings',1500000),true,32,JSON_THROW_ON_ERROR);
                if(isset($_POST['themeHiddenSections']))$fields['themeHiddenSections']=json_decode(Store::field($_POST,'themeHiddenSections',20000),true,32,JSON_THROW_ON_ERROR);
                $publish=($_POST['intent']??'')==='publish';
                $store->updatePage($id,(int)($_POST['version']??0),$fields,$publish,$currentId);
                finishEditorSave($id,(int)($_POST['version']??0),$publish);
            }
        }
        if ($method==='GET' && $match[1]==='edit') {
            if (in_array($page['kind'],['booking','archive'],true)) redirectTo($page['kind']==='booking'?'/manage/plugins/booking/':'/manage/settings/reading/');
            renderAdmin('edit',['token'=>$token,'page'=>$page,'published'=>isset($store->published()['pages'][$id]),'site'=>\CareFile\SiteOptions::defaults($site),'status'=>$_GET['status']??'']);
        }
        if ($method==='POST' && $match[1]==='preview') {
            header('Content-Type: text/html; charset=UTF-8');
            $preview=$store->applyValues($page,$_POST);
            \CareFile\EditorAccess::assertPage($page,$preview,$editorCaps);
            \CareFile\Workspace::assertPage($page,$preview,$workspaceRules);
            echo (new Renderer())->page($preview,$site,true);
            exit;
        }
        if ($method==='POST' && $match[1]==='edit') {
            $publish = ($_POST['intent']??'')==='publish';
            $store->updatePage($id,(int) ($_POST['version']??0),cmsFormFields(),$publish,$currentId);
            finishEditorSave($id,(int)($_POST['version']??0),$publish);
        }
    }
    fail(404,'Page not found.');
} catch (Conflict $error) {
    fail(409,$error->getMessage());
} catch (InvalidArgumentException $error) {
    fail(422,$error->getMessage());
} catch (OutOfBoundsException $error) {
    fail(404,$error->getMessage());
} catch (Throwable $error) {
    error_log($error->__toString());
    fail(500,'The operation could not be completed. Check the local PHP server log.');
}


