<?php
namespace App\Security;

final class ImageMemoryBudget
{
    public static function fits(int $width,int $height,int $bytes,int $outputPixels=0): bool
    {
        $limit=trim((string)ini_get('memory_limit'));
        if($limit==='-1')return true;
        $suffix=strtolower(substr($limit,-1));$maximum=(int)$limit*match($suffix){'g'=>1073741824,'m'=>1048576,'k'=>1024,default=>1};
        $estimate=memory_get_usage(true)+$width*$height*8+$outputPixels*4+$bytes*2+16*1024*1024;
        return $maximum>0&&$estimate<$maximum;
    }
}
