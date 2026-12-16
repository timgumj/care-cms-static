<?php
declare(strict_types=1);
namespace CareFile;

/** Fictional, per-visitor VITA workspaces. Never enable on a client installation. */
final class PublicDemo
{
    private const COOKIE='care_vita_demo';
    private const TTL=7200;
    public static function enabled(): bool {return getenv('CARE_PUBLIC_DEMO')==='1';}
    public static function blocked(string $path,string $method='GET'): bool
    {
        if(!self::enabled())return false;
        if(str_starts_with($path,'/api/')||str_starts_with($path,'/preview/'))return true;
        if(preg_match('~^/manage/(?:booking|accounts|profile|settings|security|integrations|connect|starter|care-options|design|menus|email|releases|restore|cache|support|inquiries|categories|fields|plugins|announcements|newsletter|audio|two-factor|invite)(?:/|$)~',$path))return true;
        if(preg_match('~^/manage/content/[a-zA-Z0-9-]+/purge/$~',$path))return true;
        if(in_array($method,['GET','HEAD'],true)){
            if(!str_starts_with($path,'/manage/'))return false;
            return !preg_match('~^/manage/(?:$|(?:pages|articles|events|events/new|new|trash|layouts|builder-library|workspace|library)/$|media/files/$|(?:avatar|edit|quick-edit|content-view)/[a-zA-Z0-9-]+/$|builder/[a-zA-Z0-9-]+/(?:state/|preview/|save/)?$)~D',$path);
        }
        return !preg_match('~^/manage/(?:builder/[a-zA-Z0-9-]+/(?:preview|save)/|builder-library/|articles/compose/|new/|events/new/|quick-edit/[a-zA-Z0-9-]+/|publication/[a-zA-Z0-9-]+/|content/[a-zA-Z0-9-]+/(?:trash|restore)/|bulk/|workspace/|logout/)$~D',$path);
    }
    public static function page(string $title,string $body,int $status=200): never
    {
        http_response_code($status);header('Content-Type: text/html; charset=UTF-8');header('Cache-Control: no-store');header('X-Robots-Tag: noindex, nofollow');
        echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.Renderer::escape($title).' · Care CMS</title><style>body{font:16px/1.5 Inter, Arial, sans-serif;color:#111;background:#f6f6f1;margin:0;padding:8vh 20px}main{max-width:640px;margin:auto;background:#fff;border:1px solid #111;padding:32px}h1{font-size:30px;line-height:1.2}button,a{color:#111}button,.button{display:inline-block;background:#e2f755;border:1px solid #111;padding:12px 18px;font:inherit;text-decoration:none;cursor:pointer}form{margin:20px 0}small{display:block;color:#555}</style><main><p>CARE CMS · VITA PLAYGROUND</p><h1>'.Renderer::escape($title).'</h1>'.$body.'</main></html>';exit;
    }
    public static function decorate(string $html): string
    {
        if(!self::enabled())return $html;
        $banner='<aside class="care-demo-banner" aria-label="Care CMS demo"><span>VITA demo · Fictional content. Edits are isolated to your browser workspace.</span><a href="/manage/">Open editor</a><a href="/demo/">Start / reset demo</a></aside>';
        return str_replace('</head>','<link rel="stylesheet" href="'.Assets::url('/assets/public-demo.css').'"></head>',str_replace('</body>',$banner.'</body>',$html));
    }
    private static function workspace(string $base): ?string
    {
        $id=$_COOKIE[self::COOKIE]??'';if(!is_string($id)||!preg_match('/^[a-f0-9]{48}$/D',$id))return null;
        $path=$base.'/demo-visitors/'.$id;if(is_link($path)||!is_file($path.'/.demo-workspace'))return null;
        $meta=json_decode((string)file_get_contents($path.'/.demo-workspace'),true);
        return is_array($meta)&&($meta['expires']??0)>time()&&realpath(dirname($path))===realpath($base.'/demo-visitors')?$path:null;
    }
    /** Expire only directories created by this feature, never installation/client storage. */
    private static function cleanup(string $root): void
    {
        if(!is_dir($root))return;$resolved=realpath($root);
        foreach(new \FilesystemIterator($root,\FilesystemIterator::SKIP_DOTS) as $entry){
            if(!$entry->isDir()||$entry->isLink()||!preg_match('/^[a-f0-9]{48}$/D',$entry->getFilename()))continue;
            $path=$entry->getPathname();$marker=$path.'/.demo-workspace';if(!is_file($marker))continue;
            $meta=json_decode((string)file_get_contents($marker),true);
            if(is_array($meta)&&($meta['expires']??PHP_INT_MAX)<time()&&dirname(realpath($path))===$resolved)(new \Symfony\Component\Filesystem\Filesystem())->remove($path);
        }
    }
    private static function countWrite(string $workspace): void
    {
        $file=fopen($workspace.'/.demo-writes','c+');
        if($file===false||!flock($file,LOCK_EX))self::page('Demo temporarily unavailable','<a href="/demo/">Start again</a>',503);
        $count=(int)stream_get_contents($file);
        if($count>=80){flock($file,LOCK_UN);fclose($file);self::page('Workspace limit reached','<p>Start a new demo workspace to continue.</p><a class="button" href="/demo/">Start again</a>',429);}
        rewind($file);ftruncate($file,0);fwrite($file,(string)($count+1));fflush($file);flock($file,LOCK_UN);fclose($file);
    }
    public static function select(Store $base,string $path,string $method): Store
    {
        if(!self::enabled())return $base;
        foreach(['CARE_ACCOUNT_MAILER_DSN','MAILER_DSN','LOGIN_MAIL_FROM','CARE_SUPPORT_EMAIL'] as $name)putenv($name.'=');
        $root=$base->root;$workspace=self::workspace($root);
        if($path==='/demo/'||$path==='/manage/login/'){
            if($method!=='GET')self::page('Enter the demo','<p>Use the demo entry screen to start your isolated workspace.</p><a class="button" href="/demo/">Open demo</a>',403);
            $entry=bin2hex(random_bytes(32));setcookie('care_demo_entry',$entry,['expires'=>time()+600,'path'=>'/demo/','httponly'=>true,'secure'=>str_starts_with(getenv('CARE_FRONTEND_ORIGIN')?:'','https://'),'samesite'=>'Strict']);
            self::page('Try the VITA editor','<p>Edit fictional pages, images, articles and events using the current Care CMS. Your changes are visible only in this browser workspace and expire after two hours.</p><form method="post" action="/demo/start/"><input type="hidden" name="entry" value="'.$entry.'"><button>Enter demo</button></form><p>Accounts, integrations, exports and configuration are <strong>Admin Only</strong>. Outgoing email and file uploads are disabled.</p><small>No personal data or production credentials are needed. Do not enter real client information.</small>');
        }
        if($path==='/demo/start/'){
            if($method!=='POST')self::page('Enter the demo','<a class="button" href="/demo/">Open demo</a>',405);
            $origin=$_SERVER['HTTP_ORIGIN']??'';$expected=rtrim(getenv('CARE_FRONTEND_ORIGIN')?:'','/');
            $entry=$_POST['entry']??'';$cookie=$_COOKIE['care_demo_entry']??'';
            if(!is_string($entry)||!is_string($cookie)||!preg_match('/^[a-f0-9]{64}$/D',$entry)||!hash_equals($cookie,$entry)||($_SERVER['HTTP_SEC_FETCH_SITE']??'')==='cross-site'||($origin!==''&&$origin!=='null'&&$origin!==$expected))self::page('Request rejected','<a href="/demo/">Return to the demo</a>',403);
            ContentApi::throttle($root,'public-demo-start',10);$visitors=$root.'/demo-visitors';
            (new \Symfony\Component\Filesystem\Filesystem())->mkdir($visitors,0700);self::cleanup($visitors);
            if(iterator_count(new \FilesystemIterator($visitors,\FilesystemIterator::SKIP_DOTS))>=20)self::page('The demo is busy','<p>Please try again later.</p>',503);
            $id=bin2hex(random_bytes(24));$workspace=$visitors.'/'.$id;(new \Symfony\Component\Filesystem\Filesystem())->mkdir($workspace,0700);
            file_put_contents($workspace.'/.demo-workspace',json_encode(['expires'=>time()+self::TTL],JSON_THROW_ON_ERROR));
            putenv('CARE_FILE_ROOT='.$workspace);$store=new Store($workspace);
            $seed=(static function(string $origin):array{return require dirname(__DIR__,2).'/examples/vita/site.php';})($expected);
            $seed=Plugins::configure($seed,['events','announcements']);$seed['newsletter']=['enabled'=>false];$seed['inquiryEmail']='';$seed['discourage_indexing']=true;
            $store->initialize($seed);$store->writeAccount('private-demo-owner@example.invalid',(new \Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher())->hash(bin2hex(random_bytes(32))));
            $caps=array_fill_keys(EditorAccess::KEYS,'1');$caps['shared']='0';
            $store->saveTeamMember(null,['email'=>'visitor@example.invalid','name'=>'VITA Demo','role'=>'editor','enabled'=>'1','password'=>bin2hex(random_bytes(24)),'editorPermissionsPresent'=>'1','editorPermissions'=>$caps]);
            setcookie(self::COOKIE,$id,['expires'=>time()+self::TTL,'path'=>'/','httponly'=>true,'secure'=>str_starts_with($expected,'https://'),'samesite'=>'Lax']);
            \startCareSession($store);foreach($store->accounts() as $key=>$account)if($account['username']==='visitor@example.invalid')\finishCareSignIn($store,$key,$account);
            throw new \RuntimeException('Cannot start demo session.');
        }
        if($workspace!==null){putenv('CARE_FILE_ROOT='.$workspace);$base=new Store($workspace);}
        if(self::blocked($path,$method))self::page('Admin Only','<p>This section is unavailable in the public demo. You can still edit the fictional content and try the visual builder.</p><a class="button" href="/manage/">Back to dashboard</a>',403);
        if(str_starts_with($path,'/manage/')&&$workspace===null)\redirectTo('/demo/');
        if(!in_array($method,['GET','HEAD'],true)&&$workspace!==null){
            if((int)($_SERVER['CONTENT_LENGTH']??0)>1048576)self::page('Demo limit reached','<p>Keep demo requests below 1 MB.</p>',413);
            if(!str_ends_with($path,'/preview/')){ContentApi::throttle($workspace,'demo-write',30);self::countWrite($workspace);}
        }
        return $base;
    }
}
