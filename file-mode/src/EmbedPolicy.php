<?php
declare(strict_types=1);
namespace CareFile;

/** Allow recognised provider players, rather than arbitrary third-party frames. */
final class EmbedPolicy
{
    public const SOURCES=['https://open.spotify.com/embed/','https://www.youtube.com/embed/','https://www.youtube-nocookie.com/embed/','https://platform.thinkific.com/videoproxy/','https://www.google.com/maps','https://maps.google.com/maps'];

    public static function source(string $url): ?string
    {
        $parts=parse_url(html_entity_decode($url,ENT_QUOTES|ENT_HTML5,'UTF-8'));
        if(!$parts||($parts['scheme']??'')!=='https'||isset($parts['user'])||isset($parts['pass'])||isset($parts['port']))return null;
        $host=strtolower($parts['host']??'');$path=$parts['path']??'';
        if($host==='open.spotify.com'&&preg_match('~^/embed/(?:episode|show|track|album|playlist|artist)/[a-zA-Z0-9]+/?$~D',$path))return self::SOURCES[0];
        if(in_array($host,['www.youtube.com','www.youtube-nocookie.com'],true)&&preg_match('~^/embed/[a-zA-Z0-9_-]+/?$~D',$path))return 'https://'.$host.'/embed/';
        if($host==='platform.thinkific.com'&&preg_match('~^/videoproxy/v1/play/[a-zA-Z0-9_-]+/?$~D',$path))return self::SOURCES[3];
        if(in_array($host,['www.google.com','maps.google.com'],true)&&preg_match('~^/maps(?:/embed)?/?$~D',$path))return 'https://'.$host.'/maps';
        return null;
    }

    public static function prepare(array $nodes): array
    {
        foreach($nodes as &$node){
            if(($node['tag']??'')==='iframe'&&$source=self::source($node['attrs']['src']??'')){
                $spotify=$source===self::SOURCES[0];$attrs=$node['attrs'];
                $attrs['loading']??='lazy';$attrs['title']??=$spotify?'Spotify audio player':(str_contains($source,'google.com/maps')?'Map':'Video player');
                // YouTube requires an origin Referer: https://developers.google.com/youtube/terms/required-minimum-functionality#api-client-identity-and-credentials
                $attrs['referrerpolicy']='strict-origin-when-cross-origin';
                $attrs['allow']='autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture';
                $attrs['allowfullscreen']=true;
                $defaults='width:100%;border:0;'.($spotify?'height:352px;min-height:0':'aspect-ratio:16 / 9;height:auto;min-height:200px');
                $attrs['style']=$defaults.(!empty($attrs['style'])?';'.$attrs['style']:'');
                $node['attrs']=$attrs;
            }
            if(isset($node['children']))$node['children']=self::prepare($node['children']);
        }unset($node);return $nodes;
    }

    public static function fromNodes(array $nodes): array
    {
        $sources=[];
        foreach($nodes as $node){
            if(($node['tag']??'')==='iframe'&&$source=self::source($node['attrs']['data-care-embed-src']??$node['attrs']['src']??''))$sources[]=$source;
            if(isset($node['children']))$sources=[...$sources,...self::fromNodes($node['children'])];
        }
        return array_values(array_unique($sources));
    }

    public static function fromHtml(string $html): array
    {
        preg_match_all('~<iframe\b[^>]*\s(?:data-care-embed-src|src)\s*=\s*(["\x27])([^"\x27]+)\1~i',$html,$matches);
        return array_values(array_unique(array_filter(array_map(self::source(...),$matches[2]))));
    }
}
