<?php
declare(strict_types=1);
namespace CareFile;

final class SiteIcon
{
    public static function upload(array $file,string $root): array
    {
        $tmp=$file['tmp_name']??'';
        if(!is_string($tmp)||($file['error']??-1)!==UPLOAD_ERR_OK||!is_uploaded_file($tmp)||filesize($tmp)>2097152)throw new \InvalidArgumentException('Choose and crop an image first (maximum 2 MB after cropping).');
        if(!function_exists('imagecreatefrompng'))throw new \InvalidArgumentException('Image processing is unavailable on this server.');
        $size=@getimagesize($tmp);
        if(!$size||$size[0]!==512||$size[1]!==512||$size[2]!==IMAGETYPE_PNG)throw new \InvalidArgumentException('Crop the icon to a 512 × 512 PNG first.');
        $source=@imagecreatefrompng($tmp);if(!$source)throw new \InvalidArgumentException('The cropped image could not be read.');
        StoragePolicy::requireMediaSpace($root,2097152);
        try{
            $id=substr(hash_file('sha256',$tmp),0,32);$fs=new \Symfony\Component\Filesystem\Filesystem();$fs->mkdir($root.'/icons',0700);$set=[];$buffers=[];
            foreach([16,32,48,96,180,512] as $px){
                $image=imagecreatetruecolor($px,$px);imagealphablending($image,false);imagesavealpha($image,true);
                imagefill($image,0,0,imagecolorallocatealpha($image,0,0,0,127));imagecopyresampled($image,$source,0,0,0,0,$px,$px,512,512);
                ob_start();imagepng($image,null,9);$bytes=ob_get_clean();imagedestroy($image);
                $fs->dumpFile($root.'/icons/'.$id.'-'.$px.'.png',$bytes);$buffers[$px]=$bytes;$set[(string)$px]='/assets/icons/'.$id.'-'.$px.'.png';
            }
            $offset=6+16*2;$ico=pack('vvv',0,1,2);foreach([16,32] as $px){$ico.=pack('CCCCvvVV',$px,$px,0,0,1,32,strlen($buffers[$px]),$offset);$offset+=strlen($buffers[$px]);}
            $ico.=$buffers[16].$buffers[32];$fs->dumpFile($root.'/icons/'.$id.'.ico',$ico);$set['ico']='/assets/icons/'.$id.'.ico';return $set;
        }finally{imagedestroy($source);}
    }

    public static function head(array $site): string
    {
        $set=$site['faviconSet']??[];$escape=Renderer::escape(...);$html='';
        if($set){foreach([16,32,48,96,512] as $px)if(isset($set[$px]))$html.='<link rel="icon" type="image/png" sizes="'.$px.'x'.$px.'" href="'.$escape($set[$px]).'">';
            if(isset($set['ico']))$html.='<link rel="shortcut icon" href="'.$escape($set['ico']).'">';
            if(isset($set[180]))$html.='<link rel="apple-touch-icon" sizes="180x180" href="'.$escape($set[180]).'">';
        }elseif(!empty($site['favicon']))$html='<link rel="icon" href="'.$escape($site['favicon']).'">';
        return $html;
    }
}
