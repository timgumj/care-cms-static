<?php
declare(strict_types=1);
namespace CareFile;

/** An administrator downloads an encrypted recovery bundle; no public backup URL is created. */
final class SecureBackup
{
    public static function create(Store $store,string $password): string
    {
        if(strlen($password)<16||strlen($password)>128||str_contains($password,"\0"))throw new \InvalidArgumentException('Use a backup password of at least 16 characters.');
        if(!class_exists(\ZipArchive::class)||!\ZipArchive::isEncryptionMethodSupported(\ZipArchive::EM_AES_256,true))throw new \RuntimeException('Encrypted ZIP backups are not available on this host. Ask your hosting provider to enable ZipArchive with AES support.');
        if(function_exists('set_time_limit'))set_time_limit(180);
        $files=[];$add=function(string $dir,string $prefix)use(&$files):void{
            if(!is_dir($dir)||is_link($dir))return;$base=realpath($dir);
            foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base,\FilesystemIterator::SKIP_DOTS)) as $file){if(!$file->isFile()||$file->isLink())continue;$path=$file->getRealPath();if(!$path||!str_starts_with($path,$base.DIRECTORY_SEPARATOR))continue;$name=$prefix.'/'.str_replace('\\','/',substr($path,strlen($base)+1));$files[$name]=$path;}
        };
        foreach(['session-settings.json','workspace.json','site-package.json','account.json','team.json','profiles.json','access.json','preview-key','security.json','security-key','ai-api.json','ai-audit.log','installed','media.json','media-routes.json','support.json','inquiries.json','views.json','release-retention.json','current'] as $name)if(is_file($store->root.'/'.$name)&&!is_link($store->root.'/'.$name))$files['data/'.$name]=$store->root.'/'.$name;
        foreach(['public-audio','uploads','legacy-files','icons','avatars','media','editor-history'] as $dir)$add($store->root.'/'.$dir,'data/'.$dir);
        $release=$store->current();$add($store->root.'/releases/'.$release,'data/releases/'.$release);
        $theme=getenv('CARE_THEME_MEDIA_ROOT');if($theme)$add($theme,'public/theme');
        $app=dirname(__DIR__,2);foreach(['src','templates','translations','file-mode/src','file-mode/templates','file-mode/public','public/assets'] as $dir)$add($app.'/'.$dir,'app/'.$dir);
        foreach(['composer.json','composer.lock'] as $name)if(is_file($app.'/'.$name))$files['app/'.$name]=$app.'/'.$name;
        foreach(['file-mode/config.php','file-mode/private.htaccess','file-mode/hosting.htaccess'] as $name)if(is_file($app.'/'.$name))$files['app/'.$name]=$app.'/'.$name;
        $files['app/.htaccess']=$app.'/file-mode/private.htaccess';$files['data/.htaccess']=$app.'/file-mode/private.htaccess';$files['public/.htaccess']=$app.'/file-mode/hosting.htaccess';
        $add($app.'/public/assets','public/assets');
        foreach(glob($app.'/file-mode/public/*')?:[] as $file)if(is_file($file)&&in_array(pathinfo($file,PATHINFO_EXTENSION),['js','css'],true))$files['public/assets/'.basename($file)]=$file;
        $size=0;foreach($files as $path)$size+=filesize($path);StoragePolicy::requireDiskSpace($store->root,$size);
        $dir=$store->root.'/backup-temp';if(!is_dir($dir))mkdir($dir,0700,true);$target=tempnam($dir,'care-');if(!$target)throw new \RuntimeException('Backup storage is unavailable.');@chmod($target,0600);
        register_shutdown_function(static fn()=>@unlink($target));
        $zip=new \ZipArchive();
        try{
            if($zip->open($target,\ZipArchive::OVERWRITE)!==true||!$zip->setPassword($password))throw new \RuntimeException('Could not start the encrypted backup.');
            foreach($files as $name=>$path){
                if(!$zip->addFile($path,$name)||!$zip->setEncryptionName($name,\ZipArchive::EM_AES_256))throw new \RuntimeException('Could not protect a backup entry.');
                if(preg_match('/\.(?:webp|png|jpe?g|gif|woff2?|mp4|zip|pdf)$/i',$name))$zip->setCompressionName($name,\ZipArchive::CM_STORE);
            }
            if(!$zip->addFromString('public/index.php',"<?php\nrequire dirname(__DIR__).'/app/file-mode/public/index.php';\n")||!$zip->setEncryptionName('public/index.php',\ZipArchive::EM_AES_256))throw new \RuntimeException('Could not protect the recovery entry point.');
            $manifest=json_encode(['createdAt'=>gmdate(DATE_ATOM),'origin'=>$store->published()['origin'],'release'=>$release,'contains'=>'CMS source, theme, published release, drafts, media, accounts and security keys','dependencies'=>'Keep the matching deployment package alongside this backup. app/vendor is excluded; restore it from that package or composer.lock.','restore'=>'Extract privately using the backup password. Restore data and matching application/theme together; keep app and data outside the public webroot. This backup contains private credentials.'],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
            if(!$zip->addFromString('RECOVERY.json',$manifest)||!$zip->setEncryptionName('RECOVERY.json',\ZipArchive::EM_AES_256)||!$zip->close())throw new \RuntimeException('Could not finish the encrypted backup.');return $target;
        }catch(\Throwable $e){try{$zip->close();}catch(\Throwable){}@unlink($target);throw $e;}
    }
}
