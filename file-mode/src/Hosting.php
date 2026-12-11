<?php
declare(strict_types=1);
namespace CareFile;

/** Trusted installation configuration, kept outside the web document root. */
final class Hosting
{
    /** Packages prepared without a fixed domain carry this placeholder until the first request adopts the serving host. */
    public const UNCONFIGURED='https://unconfigured.invalid';
    public static array $config=[];

    /** Only the configured host and its www equivalent may redirect to this origin. */
    public static function canonicalRedirect(string $host,string $uri,bool $https): ?string
    {
        if(!self::$config||!empty(self::$config['autoOrigin']))return null;
        $origin=self::$config['origin'];$preferred=strtolower((string)parse_url($origin,PHP_URL_HOST));
        $incoming=strtolower((string)parse_url('https://'.$host,PHP_URL_HOST));
        if($incoming!==$preferred&&preg_replace('/^www\./','',$incoming)!==preg_replace('/^www\./','',$preferred))return null;
        if(!$https||$incoming!==$preferred)return rtrim($origin,'/').(str_starts_with($uri,'/')?$uri:'/');
        return null;
    }
    public static function load(): void
    {
        $file=getenv('CARE_CONFIG_FILE')?:dirname(__DIR__).'/config.php';
        if(!is_file($file))return;
        $config=require $file;
        if(!is_array($config)||!isset($config['origin'],$config['dataRoot'],$config['themeRoot']))throw new \RuntimeException('Invalid installation configuration.');
        $origin=rtrim($config['origin'],'/');
        if($origin==='auto'){
            // Domain-agnostic installation: the HTTPS origin follows the host this request was served on.
            $config['autoOrigin']=true;
            $host=self::requestHost();
            $origin=$host===''?'':'https://'.$host;
        }elseif(!preg_match('~^https://[a-z0-9.-]+(?::[0-9]{2,5})?$~iD',$origin)){
            throw new \RuntimeException("Configure the HTTPS website origin, or 'auto' to adopt the serving domain.");
        }
        $config['origin']=$origin;
        self::$config=$config;
        if(!empty($config['publicDemo']))putenv('CARE_PUBLIC_DEMO=1');
        if(($_SERVER['HTTPS']??'off')==='on')header('Strict-Transport-Security: max-age=31536000');
        if(!is_dir($config['dataRoot'].'/log'))mkdir($config['dataRoot'].'/log',0700,true);
        ini_set('display_errors','0');ini_set('log_errors','1');ini_set('error_log',$config['dataRoot'].'/log/php.log');
        foreach(['CARE_FILE_ROOT'=>$config['dataRoot'],'CARE_THEME_MEDIA_ROOT'=>$config['themeRoot'],
            'CARE_STATIC_PUBLISH'=>'1','CARE_ALLOW_INDEXING'=>empty($config['discourageIndexing'])?'1':'0'] as $key=>$value)putenv($key.'='.$value);
        if($origin!=='')putenv('CARE_FRONTEND_ORIGIN='.$origin);
        foreach(['MAILER_DSN','CARE_ACCOUNT_MAILER_DSN','CARE_SUPPORT_EMAIL','LOGIN_MAIL_FROM'] as $key)if(isset($config[$key]))putenv($key.'='.$config[$key]);
    }

    /** Never build security-sensitive links from an untrusted request Host in production. */
    public static function origin(): string
    {
        if(!empty(self::$config['origin']))return self::$config['origin'];
        $host=$_SERVER['HTTP_HOST']??'';$port=$_SERVER['SERVER_PORT']??'';
        if(PHP_SAPI==='cli-server'&&ctype_digit((string)$port)&&in_array($host,['127.0.0.1:'.$port,'localhost:'.$port],true))return 'http://'.$host;
        return SitePackage::frontend();
    }

    /** Hostname of the current request when it is usable for links; '' outside a valid web request. */
    public static function requestHost(): string
    {
        $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
        return preg_match('~^[a-z0-9][a-z0-9.-]*(?::[0-9]{2,5})?$~D',$host)?$host:'';
    }
}
