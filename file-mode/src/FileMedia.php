<?php
declare(strict_types=1);

namespace CareFile;

use App\Service\{MediaLibrary,UploadedImage};
use App\Security\ImageMemoryBudget;
use Symfony\Component\Filesystem\Filesystem;

final class FileMedia
{
    public function __construct(private Store $store,private string $public) {}

    private const THEME_TYPES = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png',
        'webp'=>'image/webp','gif'=>'image/gif','svg'=>'image/svg+xml'];

    public static function themeImage(string $src): ?array
    {
        if (!preg_match('~^/theme/(images|migrated)/([a-z0-9_.-]+\.(jpe?g|png|webp|gif|svg))$~iD',$src,$parts)) return null;
        $root = getenv('CARE_THEME_MEDIA_ROOT');
        if (!$root || !($directory=realpath($root.'/'.$parts[1]))) return null;
        $file = realpath($directory.'/'.$parts[2]);
        if (!$file || dirname($file)!==$directory || !is_file($file)) return null;
        return ['path'=>$file,'mime'=>self::THEME_TYPES[strtolower($parts[3])]];
    }

    public function files(bool $includePrivate=true,bool $includeLegacy=false): array
    {
        $list = [];
        $metadata = $this->store->mediaMetadata();
        $original = new MediaLibrary(dirname($this->public));
        foreach (glob($this->public.'/assets/starters/*.webp') ?: [] as $file) {
            $src = '/assets/starters/'.basename($file);
            if ($entry = $original->find($src)) $list[$src] = $entry+['path'=>$file];
        }
        if ($root=getenv('CARE_THEME_MEDIA_ROOT')) foreach (['images','migrated'] as $directory) {
            foreach (glob($root.'/'.$directory.'/*') ?: [] as $file) {
                $src = '/theme/'.$directory.'/'.basename($file);
                if (!$asset=self::themeImage($src)) continue;
                $size = $asset['mime']==='image/svg+xml' ? [] : (@getimagesize($asset['path']) ?: []);
                $list[$src] = $asset+['src'=>$src,'name'=>basename($file),'type'=>'image',
                    'width'=>$size[0]??null,'height'=>$size[1]??null,'bytes'=>filesize($file),'date'=>filemtime($file),'removable'=>false];
            }
        }
        // Keep private attachments outside the document root. MediaLibrary validates their names and MIME types.
        $privateLibrary = new MediaLibrary($this->store->root.'/media');
        if ($includePrivate) foreach ($privateLibrary->files() as $entry) {
            if ($entry['type']!=='image') $list[$entry['src']] = $entry+['path'=>$privateLibrary->path($entry)];
        }
        foreach (glob($this->store->root.'/uploads/*') ?: [] as $file) {
            if (is_link($file) || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|gif)$/D',basename($file))) continue;
            $size = @getimagesize($file);
            if (!$size) continue;
            $src = '/assets/uploads/'.basename($file);
            $list[$src] = ['src'=>$src,'path'=>$file,'name'=>($metadata[$src]['title']??'') ?: basename($file),'type'=>'image','mime'=>$size['mime'],
                'width'=>$size[0],'height'=>$size[1],'bytes'=>filesize($file),'date'=>filemtime($file),'removable'=>true];
        }
        foreach ($list as $src=>&$entry) $entry['metadata'] = $metadata[$src]??[];
        unset($entry);
        $known=array_fill_keys(array_keys($list),true);
        foreach($list as $src=>$entry){$replacement=$metadata[$src]['replacedBy']??$metadata[$src]['optimizedTo']??null;if(($replacement&&isset($known[$replacement]))||(!$includeLegacy&&!empty($metadata[$src]['legacyOnly'])))unset($list[$src]);}
        uasort($list,static fn(array $a,array $b):int=>($b['date']<=>$a['date']) ?: strnatcasecmp($a['name'],$b['name']));
        return $list;
    }

    public static function publicEntry(array $entry): array
    {
        unset($entry['path']);
        if($entry['type']==='image')$entry['thumbnail']=ImageDelivery::url($entry['src'],320);
        return $entry;
    }

    public function upload(array $input,bool $allowFiles): array
    {
        return StoragePolicy::withMediaLock($this->store->root,fn()=>$this->uploadFiles($input,$allowFiles));
    }

    private function uploadFiles(array $input,bool $allowFiles): array
    {
        $names = $input['tmp_name']??[];
        if (!is_array($names)) $input = array_map(static fn(mixed $value):array=>[$value],$input);
        $names = $input['tmp_name']??[];
        if (!$names || count($names)>10) throw new \InvalidArgumentException('Choose 1 to 10 files.');
        $files = [];
        $metadata = [];
        $sources = [];
        $totalBytes = 0;
        $fs = new Filesystem();
        try {
            foreach ($names as $index=>$tmp) {
                if (!is_string($tmp) || ($input['error'][$index]??null)!==UPLOAD_ERR_OK || !is_uploaded_file($tmp)) throw new \InvalidArgumentException('The server could not accept the upload.');
                $name = (string)($input['name'][$index]??'file');
                $bytes = filesize($tmp);
                StoragePolicy::requireMediaSpace($this->store->root,(int)$bytes);
                $totalBytes += $bytes;
                if ($totalBytes>100*1024*1024) throw new \InvalidArgumentException('Keep each file under 25 MB and the total upload under 100 MB.');
                $size = @getimagesize($tmp);
                $ext = match($size[2]??null) {IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp',IMAGETYPE_GIF=>'gif',default=>null};
                if ($ext) {
                    $scale=min(1,UploadedImage::MAX_EDGE/max($size[0],$size[1]));$targetPixels=(int)ceil($size[0]*$size[1]*$scale*$scale);
                    if ($bytes>\App\Service\UploadedImage::MAX_FILE_SIZE || !ImageMemoryBudget::fits($size[0],$size[1],$bytes,$targetPixels)) throw new \InvalidArgumentException('Choose an image under 25 MB that can be safely processed.');
                    if (!extension_loaded('gd')) throw new \RuntimeException('PHP GD is required to upload images.');
                    $filename = bin2hex(random_bytes(16)).'.'.$ext;
                    $directory = $this->store->root.'/uploads';
                    $source = '/assets/uploads/'.$filename;
                    $fs->mkdir($directory,0700);
                    $files[] = $target = $directory.'/'.$filename;
                    (new UploadedImage())->save($tmp,$target,$ext);
                } else {
                    $mime = $allowFiles && $bytes<=\App\Service\UploadedImage::MAX_FILE_SIZE && class_exists(\finfo::class) ? (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) : false;
                    $filename = $mime ? MediaLibrary::privateUploadName($name,$mime,$tmp) : null;
                    if (!$filename) throw new \InvalidArgumentException('Choose a supported media file within the upload limits.');
                    $directory = $this->store->root.'/media/var/media-files';
                    $source = MediaLibrary::PRIVATE_PREFIX.$filename;
                    $fs->mkdir($directory,0700);
                    $files[] = $target = $directory.'/'.$filename;
                    if (!move_uploaded_file($tmp,$target)) throw new \RuntimeException('Could not store the file.');
                }
                $sources[] = $source;
                $metadata[$source] = ['title'=>mb_substr(pathinfo($name,PATHINFO_FILENAME),0,200)];
            }
            $this->store->mergeMediaMetadata($metadata);
        } catch (\Throwable $error) {
            $fs->remove($files);
            throw $error;
        }
        $entries = $this->files($allowFiles);
        return array_map(static fn(string $source):array=>self::publicEntry($entries[$source]),$sources);
    }

    public function optimize(array $entry,int $width,string $ratio,string $position,int $quality): array
    {
        return StoragePolicy::withMediaLock($this->store->root,fn()=>$this->optimizeFile($entry,$width,$ratio,$position,$quality));
    }

    private function optimizeFile(array $entry,int $width,string $ratio,string $position,int $quality): array
    {
        if(in_array($entry['mime'],['image/svg+xml','image/gif'],true))throw new \InvalidArgumentException('Keep SVG and animated GIF files in their original format.');
        StoragePolicy::requireMediaSpace($this->store->root,5*1024*1024);
        if ($entry['type']!=='image' || $width<160 || $width>2560 || $quality<50 || $quality>90 || !in_array($ratio,['auto','1/1','4/3','3/2','16/9'],true) || !in_array($position,['center','top','bottom','left','right'],true)) throw new \InvalidArgumentException('Choose a valid image, width, crop, position and quality.');
        if (!ImageMemoryBudget::fits($entry['width'],$entry['height'],$entry['bytes'],2560*2560) || !function_exists('imagewebp')) throw new \InvalidArgumentException('This image cannot be optimized on this server.');
        $input = @imagecreatefromstring((string)file_get_contents($entry['path']));
        if (!$input) throw new \InvalidArgumentException('Could not decode this image.');
        $sw = imagesx($input);
        $sh = imagesy($input);
        $r = $sw/$sh;
        if ($ratio!=='auto') { [$a,$b] = array_map('intval',explode('/',$ratio)); $r = $a/$b; }
        $cw = min($sw,$sh*$r);
        $ch = $cw/$r;
        $x = match($position) {'left'=>0,'right'=>$sw-$cw,default=>($sw-$cw)/2};
        $y = match($position) {'top'=>0,'bottom'=>$sh-$ch,default=>($sh-$ch)/2};
        $w = max(1,(int)floor(min($width,$cw,2560*$r)));
        $h = max(1,(int)round($w/$r));
        $output = imagecreatetruecolor($w,$h);
        imagealphablending($output,false);
        imagesavealpha($output,true);
        imagefill($output,0,0,imagecolorallocatealpha($output,0,0,0,127));
        imagecopyresampled($output,$input,0,0,(int)round($x),(int)round($y),$w,$h,(int)round($cw),(int)round($ch));
        $filename = bin2hex(random_bytes(16)).'.webp';
        $src = '/assets/uploads/'.$filename;
        $directory = $this->store->root.'/uploads';
        $fs = new Filesystem();
        $fs->mkdir($directory,0700);
        $target = $directory.'/'.$filename;
        try {
            if (!imagewebp($output,$target,$quality) || !is_file($target) || filesize($target)>5*1024*1024) throw new \RuntimeException('Could not save the WebP copy.');
            $this->store->mergeMediaMetadata([$src=>array_replace($entry['metadata'],['title'=>mb_substr(pathinfo($entry['name'],PATHINFO_FILENAME),0,180).' · WebP'])]);
        } catch (\Throwable $error) { $fs->remove($target); throw $error; }
        return self::publicEntry($this->files(false)[$src]);
    }

    public function delete(array $entry): void
    {
        if (!$entry['removable']) throw new \InvalidArgumentException('Bundled images are shared by the theme.');
        $this->store->deleteMedia($entry['src'],$entry['path']);
    }
}
