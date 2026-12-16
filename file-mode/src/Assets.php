<?php
declare(strict_types=1);
namespace CareFile;

/** Give changed assets a new URL so browsers cannot retain an older release. */
final class Assets
{
    private static array $versions=[];

    /** Vite can extract shared component styles into imported chunks. */
    public static function studioCss(array $manifest, string $entry): array
    {
        $seen=[];$styles=[];
        $visit=static function(string $key) use (&$visit,&$seen,&$styles,$manifest):void {
            if(isset($seen[$key]))return;$seen[$key]=true;
            foreach($manifest[$key]['imports']??[] as $import)$visit($import);
            foreach($manifest[$key]['css']??[] as $css)$styles[$css]=true;
        };
        $visit($entry);return array_keys($styles);
    }

    /** Start shared editor chunks together rather than discovering a chain of imports. */
    public static function studioPreloads(array $manifest,string $entry): array
    {
        $seen=[];$files=[];$visit=static function(string $key)use(&$visit,&$seen,&$files,$manifest):void{
            if(isset($seen[$key]))return;$seen[$key]=true;
            foreach($manifest[$key]['imports']??[] as $import){if(isset($manifest[$import]['file']))$files[$manifest[$import]['file']]=true;$visit($import);}
        };$visit($entry);return array_keys($files);
    }

    public static function siteVersion(array $site): string
    {
        $urls=['/assets/site-runtime.js'];if(isset($site['navigationMenus']))$urls=[...$urls,'/assets/care-navigation.css','/assets/care-navigation.js'];$seen=[];
        foreach($site['pages'] as $page){
            $id=$page['template']??null;
            if($id===null||isset($seen[$id]))continue;
            $seen[$id]=true;
            $template=SitePackage::resolvedTemplate($page,$site);
            $urls=[...$urls,...$template['styles'],...$template['scripts'],...($template['fontPreloads']??[])];
        }
        $urls=array_values(array_unique($urls));sort($urls);
        return hash('sha256',implode("\n",array_map(self::url(...),$urls)));
    }

    public static function url(string $url): string
    {
        $parts=parse_url($url);
        if($parts===false||isset($parts['host'])||isset($parts['scheme']))return $url;
        $path=$parts['path']??'';
        if(!preg_match('~^/(theme|assets)/[a-zA-Z0-9_./-]+$~D',$path)||str_contains($path,'..'))return $url;
        if(str_starts_with($path,'/theme/')){
            $root=getenv('CARE_THEME_MEDIA_ROOT');
            $file=$root?rtrim($root,'/\\').substr($path,6):'';
        }else{
            $relative=substr($path,8);
            $file=in_array($relative,['file-admin.css','file-site.css','file-announcements.js'],true)
                ? dirname(__DIR__).'/public/'.$relative
                : dirname(__DIR__,2).'/public/assets/'.$relative;
            if(!is_file($file)&&!str_contains($relative,'/'))$file=dirname(__DIR__).'/public/'.$relative;
        }
        if($file===''||!is_file($file))return $url;
        self::$versions[$file]??=substr(hash_file('sha256',$file),0,16);
        parse_str($parts['query']??'',$query);
        $query['v']=self::$versions[$file];
        return $path.'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986)
            .(isset($parts['fragment'])?'#'.$parts['fragment']:'');
    }
}
