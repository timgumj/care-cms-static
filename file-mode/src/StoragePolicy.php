<?php
declare(strict_types=1);
namespace CareFile;

/** Bound website growth without deleting client uploads or historic pre-upgrade releases. */
final class StoragePolicy
{
    public static function quota(): int
    {
        return max(1048576,(int)(Hosting::$config['mediaQuotaBytes']??getenv('CARE_MEDIA_QUOTA_BYTES')?:1073741824));
    }

    public static function mediaBytes(string $root): int
    {
        $bytes=0;
        foreach(['public-audio','uploads','media','legacy-files','icons','avatars','image-cache'] as $name){
            $dir=$root.'/'.$name;if(!is_dir($dir)||is_link($dir))continue;
            foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir,\FilesystemIterator::SKIP_DOTS)) as $file)if($file->isFile()&&!$file->isLink())$bytes+=$file->getSize();
        }return $bytes;
    }

    public static function requireMediaSpace(string $root,int $incoming): void
    {
        if($incoming<0||self::mediaBytes($root)+$incoming>self::quota())throw new \InvalidArgumentException('Website media storage is full. Remove unused media or contact your administrator.');
        self::requireDiskSpace($root,$incoming);
    }

    public static function requireDiskSpace(string $root,int $incoming=8388608): void
    {
        $free=@disk_free_space($root);
        if($free!==false&&$free<max(0,$incoming)+67108864)throw new \RuntimeException('Not enough free website storage. Contact your administrator before uploading or publishing.');
    }

    public static function withMediaLock(string $root,callable $operation): mixed
    {
        $lock=fopen($root.'/media-quota.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new \RuntimeException('Media storage is busy. Try again.');
        try{return $operation();}finally{fclose($lock);}
    }

    public static function retainReleases(string $root,string $current): void
    {
        $directory=realpath($root.'/releases');if(!$directory)return;
        $names=[];foreach(glob($directory.'/*/snapshot.json')?:[] as $file){$name=basename(dirname($file));if(preg_match('/^[0-9]{14}-[a-f0-9]{16}$/D',$name))$names[]=$name;}
        rsort($names,SORT_STRING);
        $policy=$root.'/release-retention.json';
        if(!is_file($policy)){
            // Older backups belong to the customer. Grandfather them once, rather than silently deleting them.
            (new \Symfony\Component\Filesystem\Filesystem())->dumpFile($policy,json_encode(['protected'=>array_values(array_diff($names,[$current]))],JSON_THROW_ON_ERROR));
        }
        $saved=json_decode((string)file_get_contents($policy),true);$protected=array_fill_keys($saved['protected']??[],true);
        $keep=max(3,min(100,(int)(Hosting::$config['retainedReleases']??getenv('CARE_RETAINED_RELEASES')?:10)));
        $candidates=array_values(array_filter($names,static fn($n)=>$n!==$current&&!isset($protected[$n])));
        $recent=array_fill_keys(array_slice([$current,...$candidates],0,$keep),true);
        foreach($names as $name){
            if($name===$current||isset($protected[$name])||isset($recent[$name]))continue;
            $path=realpath($directory.'/'.$name);
            // Resolve and check the complete absolute target before any recursive removal (also on Windows).
            if(!$path||is_link($directory.'/'.$name)||dirname($path)!==$directory||basename($path)!==$name)continue;
            (new \Symfony\Component\Filesystem\Filesystem())->remove($path);
        }
    }
}
