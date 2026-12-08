<?php
declare(strict_types=1);
namespace CareFile;

/** Derived routing index; image requests never load the full content snapshot. */
final class MediaRoutes
{
    public static function normalize(string $value): string
    {
        $path=parse_url(trim($value),PHP_URL_PATH);
        if(!is_string($path)||!str_starts_with($path,'/')||str_starts_with($path,'//')||strlen($path)>1200)throw new \InvalidArgumentException('Use a valid media address.');
        $decoded=rawurldecode($path);
        if(preg_match('~[\\\\\x00-\x1f\x7f]~',$decoded)||preg_match('~(?:^|/)\.\.?(/|$)~',$decoded))throw new \InvalidArgumentException('Invalid media address.');
        return implode('/',array_map('rawurlencode',explode('/',$decoded)));
    }
    public static function publicMedia(string $path): bool
    {
        return (bool)preg_match('~^/(?:assets/uploads/[a-f0-9]{32}\.(?:jpg|png|webp|gif)|assets/starters/[a-zA-Z0-9_.-]+\.webp|assets/legacy/[a-f0-9]{32}\.(?:svg|mp4|woff2)|theme/(?:images|migrated|fonts)/[a-zA-Z0-9_.-]+\.(?:jpe?g|png|webp|gif|svg|woff2))$~D',$path);
    }
    public static function legacy(string $path): bool
    {
        return (bool)preg_match('~^/wp-content/uploads/(?:[a-zA-Z0-9_%.-]+/)*[a-zA-Z0-9_%.-]+\.(?:jpe?g|png|webp|gif|svg|mp4|woff2)$~iD',$path);
    }
    public static function flatten(array $aliases,array $replacements): array
    {
        $map=array_replace($aliases,$replacements);$out=[];
        foreach($map as $from=>$target){
            if(!self::legacy($from)&&!self::publicMedia($from))throw new \InvalidArgumentException('Only public media links can be mapped.');
            $seen=[$from=>true];
            while(is_string($target)&&array_key_exists($target,$map)){
                if(isset($seen[$target]))throw new \InvalidArgumentException('This replacement would create an image-link loop.');
                $seen[$target]=true;$target=$map[$target];
            }
            if($target!==null&&(!is_string($target)||!self::publicMedia($target)||$target===$from))throw new \InvalidArgumentException('Choose a public media file.');
            $out[$from]=$target;
        }return $out;
    }
    public static function resolve(string $path,array $routes): ?array
    {
        $width=null;
        if(preg_match('~^/assets/optimized/(.+)/(320|640|960|1920|2560|3840)\.webp$~D',$path,$m)){$path='/'.$m[1];$width=(int)$m[2];}
        try{$path=self::normalize($path);}catch(\InvalidArgumentException){return null;}
        if(!array_key_exists($path,$routes))return null;
        $target=$routes[$path];if($target===null)return ['status'=>410,'target'=>null];
        if(!is_string($target)||!self::publicMedia($target))return null;
        if($width)$target=ImageDelivery::url($target,$width);
        return ['status'=>301,'target'=>$target];
    }
    public static function tryServe(): void
    {
        if(!in_array($_SERVER['REQUEST_METHOD']??'',['GET','HEAD'],true))return;
        $path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
        if(!is_string($path)||!preg_match('~^/(?:wp-content/uploads/|assets/(?:uploads|starters|legacy|optimized)/|theme/(?:images|migrated|fonts)/)~',$path))return;
        $configFile=getenv('CARE_CONFIG_FILE')?:dirname(__DIR__).'/config.php';$config=is_file($configFile)?require $configFile:[];
        if($config&&($_SERVER['HTTPS']??'off')!=='on')return;
        $root=$config['dataRoot']??(getenv('CARE_FILE_ROOT')?:dirname(__DIR__).'/var');$file=$root.'/media-routes.json';if(!is_file($file))return;
        $routes=json_decode((string)file_get_contents($file),true);if(!is_array($routes)||!($route=self::resolve($path,$routes)))return;
        http_response_code($route['status']);header('Cache-Control: public, max-age=300, must-revalidate');header('X-Content-Type-Options: nosniff');
        if($route['target'])header('Location: '.$route['target']);else{header('Content-Type: text/plain; charset=UTF-8');if(($_SERVER['REQUEST_METHOD']??'')!=='HEAD')echo 'This media file has been retired.';}
        exit;
    }
}
