<?php
declare(strict_types=1);
namespace CareFile;

/** Explicitly public media, stored privately and streamed without an account. */
final class PublicAudio
{
    public const MAX_BYTES=67108864;
    public static function filename(string $name): bool {return (bool)preg_match('/^[a-f0-9]{32}-[a-z0-9-]{1,80}\.(?:m4a|mp3)$/D',$name);}
    public static function files(string $root): array
    {
        $out=[];foreach(glob($root.'/public-audio/*')?:[] as $file)if(is_file($file)&&!is_link($file)&&self::filename(basename($file)))$out[]=['name'=>substr(basename($file),33),'url'=>'/audio/'.basename($file),'bytes'=>filesize($file)];return $out;
    }
    public static function upload(array $upload,string $root): string
    {
        $tmp=$upload['tmp_name']??'';
        if(($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_string($tmp)||!is_uploaded_file($tmp))throw new \InvalidArgumentException('Choose an M4A or MP3 upload.');
        $bytes=filesize($tmp);$extension=strtolower(pathinfo((string)($upload['name']??''),PATHINFO_EXTENSION));
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $valid=$extension==='mp3'&&in_array($mime,['audio/mpeg','audio/mp3'],true)
            ||$extension==='m4a'&&in_array($mime,['audio/mp4','audio/x-m4a','video/mp4'],true);
        if(!$valid||$bytes<16||$bytes>self::MAX_BYTES)throw new \InvalidArgumentException('Use a valid M4A or MP3 file up to 64 MB.');
        if($extension==='m4a'){
            $handle=fopen($tmp,'rb');$header=fread($handle,32);fclose($handle);
            if(substr($header,4,4)!=='ftyp')throw new \InvalidArgumentException('Invalid M4A container.');
        }
        $slug=trim(preg_replace('/[^a-z0-9]+/','-',strtolower(pathinfo((string)$upload['name'],PATHINFO_FILENAME))),'-');$slug=substr($slug,0,80)?:'audio';
        return StoragePolicy::withMediaLock($root,static function()use($root,$tmp,$bytes,$slug,$extension){
            StoragePolicy::requireMediaSpace($root,$bytes);$dir=$root.'/public-audio';
            if(is_link($dir))throw new \RuntimeException('Linked media directories are forbidden.');
            if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new \RuntimeException('Cannot create audio storage.');
            $name=bin2hex(random_bytes(16)).'-'.$slug.'.'.$extension;
            if(!move_uploaded_file($tmp,$dir.'/'.$name))throw new \RuntimeException('Audio could not be saved.');
            chmod($dir.'/'.$name,0600);return '/audio/'.$name;
        });
    }
    /** A single HTTP byte range; reject multi-range and out-of-bounds requests. */
    public static function range(string $header,int $size): array
    {
        if(!preg_match('/^bytes=([0-9]*)-([0-9]*)$/D',$header,$m)||($m[1]===''&&$m[2]==='')||$size<1)throw new \InvalidArgumentException('Invalid range.');
        if($m[1]===''){$length=(int)$m[2];if($length<1)throw new \InvalidArgumentException('Invalid suffix range.');return [max(0,$size-$length),$size-1];}
        $start=(int)$m[1];$end=$m[2]===''?$size-1:min((int)$m[2],$size-1);
        if($start>=$size||$end<$start)throw new \InvalidArgumentException('Unsatisfied range.');return [$start,$end];
    }
    public static function serve(string $root,string $name): never
    {
        $dir=realpath($root.'/public-audio');$path=$dir?realpath($dir.'/'.$name):false;
        if(!self::filename($name)||!$dir||!$path||dirname($path)!==$dir||is_link($root.'/public-audio')||is_link($dir.'/'.$name)||!is_file($path)){http_response_code(404);exit;}
        $size=filesize($path);$etag='"'.hash('sha256',$name.':'.$size.':'.filemtime($path)).'"';
        header('Content-Type: '.(str_ends_with($name,'.m4a')?'audio/mp4':'audio/mpeg'));header('Accept-Ranges: bytes');header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex');header('Cache-Control: public, max-age=86400');header('ETag: '.$etag);header('Content-Disposition: inline; filename="'.substr($name,33).'"');
        $start=0;$end=$size-1;$range=$_SERVER['HTTP_RANGE']??'';
        if($range!==''&&(!isset($_SERVER['HTTP_IF_RANGE'])||$_SERVER['HTTP_IF_RANGE']===$etag)){
            try{[$start,$end]=self::range($range,$size);}catch(\InvalidArgumentException){http_response_code(416);header('Content-Range: bytes */'.$size);header('Content-Length: 0');exit;}
            http_response_code(206);header('Content-Range: bytes '.$start.'-'.$end.'/'.$size);
        }elseif(($_SERVER['HTTP_IF_NONE_MATCH']??'')===$etag){http_response_code(304);exit;}
        header('Content-Length: '.($end-$start+1));
        if(($_SERVER['REQUEST_METHOD']??'GET')==='HEAD')exit;
        $handle=fopen($path,'rb');fseek($handle,$start);$remaining=$end-$start+1;
        while($remaining>0&&!feof($handle)&&!connection_aborted()){$chunk=fread($handle,min(65536,$remaining));if($chunk===false||$chunk==='')break;echo $chunk;$remaining-=strlen($chunk);}
        fclose($handle);exit;
    }
}
