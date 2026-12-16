<?php
declare(strict_types=1);
namespace CareFile;

final class MediaLocalization
{
    public static function resolve(array $metadata,string $locale,?string $default=null): array {
        $translated=$metadata['translations'][Languages::locale($locale)]??[];
        $fallback=$default?($metadata['translations'][Languages::locale($default)]??[]):[];
        return array_replace($metadata,$fallback,$translated);
    }
    public static function markup(string $html,array $site,string $locale): string {
        if(empty($site['mediaMetadata']))return $html;
        $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$dom=$parser->loadHTML($html);
        foreach($dom->getElementsByTagName('img') as $image){
            $src=parse_url($image->getAttribute('src'),PHP_URL_PATH);$metadata=$site['mediaMetadata'][$src]??null;if(!$metadata)continue;
            $data=self::resolve($metadata,$locale,Languages::primary($site));
            if(array_key_exists('alt_text',$data))$image->setAttribute('alt',$data['alt_text']);
            if(array_key_exists('title',$data))$image->setAttribute('title',$data['title']);
            foreach(['caption','description'] as $key)if(isset($data[$key]))$image->setAttribute('data-care-'.$key,$data[$key]);
            if($image->parentNode instanceof \DOMElement&&$image->parentNode->tagName==='figure'&&isset($data['caption']))foreach($image->parentNode->getElementsByTagName('figcaption') as $caption)$caption->textContent=$data['caption'];
        }
        return $parser->saveHTML($dom);
    }
}
