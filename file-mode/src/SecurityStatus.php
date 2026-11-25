<?php
declare(strict_types=1);
namespace CareFile;

final class SecurityStatus
{
    public static function currentPhp(?string $version=null): bool
    {
        $version??=PHP_VERSION;$branch=implode('.',array_slice(explode('.',$version),0,2));
        $minimum=['8.2'=>'8.2.36','8.3'=>'8.3.37','8.4'=>'8.4.28','8.5'=>'8.5.13','8.6'=>'8.6.0'];
        if($branch==='8.2'&&gmdate('Y-m-d')>'2026-12-31')return false;
        return isset($minimum[$branch])?version_compare($version,$minimum[$branch],'>='):version_compare($version,'8.6.0','>');
    }
    public static function checks(Store $store): array
    {
        $keyFile=$store->root.'/preview-key';$key=is_file($keyFile)&&!is_link($keyFile)?trim((string)@file_get_contents($keyFile)):'';
        $public=realpath($_SERVER['DOCUMENT_ROOT']??'');$app=realpath(dirname(__DIR__,2));$data=realpath($store->root);
        $inside=static fn($path)=>$public&&$path&&($path===$public||str_starts_with($path,$public.DIRECTORY_SEPARATOR));
        return ['php'=>self::currentPhp(),'previewKey'=>(bool)preg_match('/^[a-f0-9]{64}$/iD',$key),'privateStorage'=>$public&&!$inside($data)&&!$inside($app),'https'=>($_SERVER['HTTPS']??'off')==='on','mediaBytes'=>StoragePolicy::mediaBytes($store->root),'mediaQuota'=>StoragePolicy::quota(),'phpVersion'=>PHP_VERSION,'baseline'=>'2026-11-25'];
    }
}
