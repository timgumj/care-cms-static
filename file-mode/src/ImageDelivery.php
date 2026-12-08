<?php
declare(strict_types=1);
namespace CareFile;

/** Public image delivery without loading accounts, sessions, snapshots or Composer. */
final class ImageDelivery
{
    public const VARIANT_VERSION=2;
    public static function url(string $source,int $width=640): string
    {
        if(!in_array($width,[320,640,960,1920,2560,3840],true))return $source;
        if(!preg_match('~^/(assets/uploads/[a-f0-9]{32}\.(?:jpg|png|webp|gif)|theme/(?:images|migrated)/[a-z0-9_.-]+\.(?:jpe?g|png|webp))$~iD',$source,$match))return $source;
        if(str_ends_with(strtolower($source),'.gif'))return $source;
        return '/assets/optimized/'.$match[1].'/'.$width.'.webp?v='.self::VARIANT_VERSION;
    }

    public static function tryServe(): void
    {
        $method=$_SERVER['REQUEST_METHOD']??'';
        if(!in_array($method,['GET','HEAD'],true))return;
        $path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
        if(!is_string($path))return;
        $optimized=preg_match('~^/assets/optimized/(assets/uploads/[a-f0-9]{32}\.(?:jpg|png|webp)|theme/(?:images|migrated)/[a-z0-9_.-]+\.(?:jpe?g|png|webp))/(320|640|960|1920|2560|3840)\.webp$~iD',$path,$parts);
        $upload=preg_match('~^/assets/uploads/([a-f0-9]{32}\.(?:jpg|png|webp|gif))$~D',$path,$raw);
        $themeImage=preg_match('~^/theme/(images|migrated)/([a-z0-9_.-]+\.(?:jpe?g|png|webp|gif|svg))$~iD',$path,$themeParts);
        $starter=preg_match('~^/assets/starters/([a-z0-9_.-]+\.webp)$~iD',$path,$starterParts);
        if(!$optimized&&!$upload&&!$themeImage&&!$starter)return;
        $configFile=getenv('CARE_CONFIG_FILE')?:dirname(__DIR__).'/config.php';
        $config=is_file($configFile)?require $configFile:[];
        if($config&&($_SERVER['HTTPS']??'off')!=='on')return;
        $root=$config['dataRoot']??(getenv('CARE_FILE_ROOT')?:dirname(__DIR__).'/var');
        $theme=$config['themeRoot']??getenv('CARE_THEME_MEDIA_ROOT');
        $source=$optimized?'/'.$parts[1]:$path;
        if($starter){$directory=dirname(__DIR__,2).'/public/assets/starters';$name=$starterParts[1];}
        elseif(str_starts_with($source,'/assets/uploads/')){$directory=$root.'/uploads';$name=basename($source);}
        else{$directory=rtrim((string)$theme,'/').'/'.explode('/',$source)[2];$name=basename($source);}
        $base=realpath($directory);$file=$base?realpath($base.'/'.$name):false;
        if(!$file||dirname($file)!==$base||!is_file($file))return;
        $mime=match(strtolower(pathinfo($file,PATHINFO_EXTENSION))){'jpg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif','svg'=>'image/svg+xml'};
        if($optimized){
            $cache=$root.'/image-cache';
            $key=hash('sha256',$source.':'.filemtime($file).':'.filesize($file).':'.$parts[2].':webp-'.self::VARIANT_VERSION);
            $target=$cache.'/'.$key.'.webp';
            if(is_file($target)||self::createVariant($file,$target,(int)$parts[2],(int)($config['imageCacheQuotaBytes']??268435456),(int)($config['mediaQuotaBytes']??1073741824))){$file=$target;$mime='image/webp';}
        }
        $immutable=str_starts_with($source,'/assets/uploads/');
        header('Content-Type: '.$mime);header('X-Content-Type-Options: nosniff');
        if(($config['discourageIndexing']??true))header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: public, max-age='.($immutable?'31536000, immutable':'86400'));
        $etag='"'.hash('sha256',basename($file).':'.filemtime($file).':'.filesize($file)).'"';
        header('ETag: '.$etag);header('Last-Modified: '.gmdate('D, d M Y H:i:s',filemtime($file)).' GMT');
        if(trim($_SERVER['HTTP_IF_NONE_MATCH']??'')===$etag){http_response_code(304);exit;}
        header('Content-Length: '.filesize($file));
        if($method!=='HEAD')readfile($file);
        exit;
    }

    private static function createVariant(string $source,string $target,int $width,int $quota,int $mediaQuota): bool
    {
        if(!function_exists('imagewebp'))return false;
        $info=@getimagesize($source);if(!$info)return false;
        [$sw,$sh]=$info;$pixels=$sw*$sh;
        if($sw<1||$sh<1||$pixels>16000000||filesize($source)>25*1024*1024)return false;
        $limit=ini_get('memory_limit');$budget=(int)$limit;
        if(preg_match('/([KMG])$/i',$limit,$unit))$budget*=1024**(stripos('KMG',$unit[1])+1);
        if($budget>0&&memory_get_usage(true)+$pixels*9+24*1024*1024>$budget)return false;
        // Preserve the orientation of legacy photos if EXIF rotation has not been baked in.
        if(($info[2]??0)===IMAGETYPE_JPEG&&function_exists('exif_read_data')){
            $exif=@exif_read_data($source);if(($exif['Orientation']??1)!==1)return false;
        }
        $folder=dirname($target);if(!is_dir($folder)&&!@mkdir($folder,0700,true)&&!is_dir($folder))return false;
        $free=@disk_free_space($folder);if($free!==false&&$free<75497472)return false;
        $used=0;foreach(glob($folder.'/*.webp')?:[] as $cached)$used+=filesize($cached);
        if($used+8388608>max(8388608,$quota))return false;
        $lock=@fopen($folder.'/cache-write.lock','c');if(!$lock)return false;
        try{
            if(!flock($lock,LOCK_EX|LOCK_NB))return false;
            if(is_file($target))return true;
            $free=@disk_free_space($folder);if($free!==false&&$free<80*1024*1024)return false;
            $bytes=0;foreach(glob($folder.'/*.webp')?:[] as $entry)$bytes+=filesize($entry);if($bytes+8*1024*1024>max(0,$quota))return false;
            require_once __DIR__.'/StoragePolicy.php';
            if(StoragePolicy::mediaBytes(dirname($folder))+8*1024*1024>$mediaQuota)return false;
            $input=@imagecreatefromstring((string)file_get_contents($source));if(!$input)return false;
            $w=min($width,$sw);$h=max(1,(int)round($sh*$w/$sw));
            if($w>16383||$h>16383){imagedestroy($input);return false;}
            $out=imagecreatetruecolor($w,$h);imagealphablending($out,false);imagesavealpha($out,true);
            imagefill($out,0,0,imagecolorallocatealpha($out,0,0,0,127));
            imagecopyresampled($out,$input,0,0,0,0,$w,$h,$sw,$sh);
            $tmp=$target.'.'.bin2hex(random_bytes(6)).'.tmp';
            $ok=imagewebp($out,$tmp,$width>=1920?90:82);imagedestroy($input);imagedestroy($out);
            if(!$ok||!@rename($tmp,$target)){@unlink($tmp);return false;}
            @chmod($target,0600);return true;
        }finally{fclose($lock);}
    }

    private static function dimensions(string $source): ?array
    {
        static $sizes=[];
        if(array_key_exists($source,$sizes))return $sizes[$source];
        if(!preg_match('~^/(assets/uploads/[a-f0-9]{32}\.(?:jpg|png|webp)|theme/(?:images|migrated)/[a-z0-9_.-]+\.(?:jpe?g|png|webp))$~iD',$source))return null;
        $configFile=getenv('CARE_CONFIG_FILE')?:dirname(__DIR__).'/config.php';
        $config=is_file($configFile)?require $configFile:[];
        $file=str_starts_with($source,'/assets/uploads/')
            ?($config['dataRoot']??getenv('CARE_FILE_ROOT')).'/uploads/'.basename($source)
            :rtrim((string)($config['themeRoot']??getenv('CARE_THEME_MEDIA_ROOT')),'/').substr($source,6);
        $size=@getimagesize($file);
        return $sizes[$source]=$size?[$size[0],$size[1]]:null;
    }

    public static function markup(string $html,bool $preview=false): string
    {
        $first=true;
        return preg_replace_callback('~<img\b[^>]*>~i',static function(array $match)use(&$first,$preview):string{
            $tag=$match[0];
            if(!preg_match('~\bsrc="([^"]+)"~i',$tag,$src))return $tag;
            $source=html_entity_decode($src[1],ENT_QUOTES|ENT_HTML5,'UTF-8');
            if(str_ends_with(strtolower(parse_url($source,PHP_URL_PATH)??''),'.svg'))return $tag;
            if(!preg_match('~^(?:/assets/uploads/|/theme/(?:images|migrated)/)~',$source))return $tag;
            $explicit=str_contains($tag,'fetchpriority="high"')||str_contains($tag,'loading="eager"');
            $small=preg_match('~\bwidth="([0-9]+)"~',$tag,$widthMatch)&&((int)$widthMatch[1])<240;
            $hero=$explicit||($first&&!$small);if(!$small)$first=false;
            $tag=preg_replace('~\s(?:loading|decoding|fetchpriority)="[^"]*"~i','',$tag);
            $extra=' loading="'.($hero?'eager':'lazy').'" decoding="async"'.($hero?' fetchpriority="high"':'');
            if(!$preview){
                // Refresh old published srcsets too; keep custom external sources intact.
                $raw=preg_replace('~^/assets/optimized/(.+)/(?:320|640|960|1920|2560|3840)\.webp(?:\?.*)?$~','/$1',$source);
                $dimensions=self::dimensions($raw);
                $variants=[];
                foreach($hero?[320,640,960,1920,2560,3840]:[320,640,960,1920] as $width){
                    $url=self::url($raw,$width);
                    $actual=$dimensions?min($width,$dimensions[0]):$width;
                    if($url!==$raw&&!isset($variants[$actual]))$variants[$actual]=$url.' '.$actual.'w';
                }
                if($variants){
                    $tag=preg_replace('~\s(?:srcset|sizes)="[^"]*"~i','',$tag);
                    $extra.=' srcset="'.implode(', ',$variants).'" sizes="'.($hero?'100vw':'(max-width: 620px) 100vw, 50vw').'"';
                }
            }
            return preg_replace('~\s*/?>$~',$extra.'>',$tag);
        },$html)??$html;
    }
}
