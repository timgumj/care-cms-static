<?php
declare(strict_types=1);
namespace CareFile;
/** Account-scoped page editing capabilities; stored with the existing file-based account. */
final class EditorAccess {
    public const KEYS=['text','images','links','design','settings','shared','publish','posts'];
    public static function resolve(array $account): array {
        $caps=[];
        foreach (self::KEYS as $key) $caps[$key]=Access::enabled($account,'editor:'.$key);
        return $caps;
    }
    public static function input(array $input): array {
        if(array_diff(array_keys($input),self::KEYS))throw new \InvalidArgumentException('Unknown editing permission.');
        $caps=[];foreach(self::KEYS as $key){$v=$input[$key]??false;if(!in_array($v,[true,false,'1','0'],true))throw new \InvalidArgumentException('Invalid editing permission.');$caps[$key]=$v===true||$v==='1';}return $caps;
    }
    private static function signature(string $html,array $caps): array {
        $fragment=(new \Masterminds\HTML5(['disable_html_ns'=>true]))->loadHTMLFragment((new \App\Security\EditorContentSanitizer())->sanitize($html));
        $walk=function($node)use(&$walk,$caps){
            if($node instanceof \DOMText)return ($caps['text']&&!in_array(strtolower($node->parentNode->nodeName),['style','script'],true))?null:['text'=>$node->data];
            if(!$node instanceof \DOMElement){$children=[];foreach($node->childNodes as $child){$v=$walk($child);if($v!==null)$children[]=$v;}return $children;}
            $tag=strtolower($node->tagName);$attrs=[];foreach($node->attributes as $a){
                if($caps['images']&&(($tag==='img'&&in_array($a->name,['src','srcset','alt'],true))||($tag==='source'&&$a->name==='srcset')))continue;
                if($caps['links']&&$tag==='a'&&in_array($a->name,['href','target','rel','title'],true))continue;
                $attrs[$a->name]=$a->value;
            }ksort($attrs);$children=[];foreach($node->childNodes as $child){$v=$walk($child);if($v!==null)$children[]=$v;}return [$tag,$attrs,$children];
        };return $walk($fragment);
    }
    public static function allowedFields(array $schema,array $caps): array {
        $alts=[];foreach($schema as $field)if(isset($field['altField']))$alts[$field['altField']]=true;
        $out=[];foreach($schema as $id=>$field){$type=$field['type'];$allowed=match($type){'image'=>$caps['images'],'link'=>$caps['links'],'count'=>$caps['design'],default=>isset($alts[$id])?$caps['images']:$caps[\App\Service\TextDefinitions::catalog()['types'][$field['editorType']??'paragraph']['contentPermission']]};if(isset($field['sharedKey'])&&!$caps['shared'])$allowed=false;if($allowed)$out[]=$id;}return $out;
    }
    private static function contentValues(string $html,string $kind): array {
        $fragment=(new \Masterminds\HTML5(['disable_html_ns'=>true]))->loadHTMLFragment($html);$values=[];
        $walk=function($node)use(&$walk,&$values,$kind){foreach($node->childNodes as $child){if($child instanceof \DOMText&&$kind==='text'&&!in_array(strtolower($child->parentNode->nodeName),['script','style'],true)){$text=trim(preg_replace('/\s+/u',' ',$child->data));if($text!=='')$values[]=$text;}elseif($child instanceof \DOMElement){$tag=strtolower($child->tagName);if($kind==='images'&&$tag==='img')$values[]=json_encode([$child->getAttribute('src'),$child->getAttribute('srcset'),$child->getAttribute('alt')]);if($kind==='links'&&$tag==='a')$values[]=json_encode([$child->getAttribute('href'),$child->getAttribute('target')]);$walk($child);}}};$walk($fragment);sort($values);return $values;
    }
    public static function assertPage(array $before,array $after,array $caps,bool $publish=false): void {
        // An existing page can open in the same builder without a designer first saving it.
        // Compare restricted edits against the server-imported module tree, never the submitted tree.
        if(!$caps['design']&&isset($after['builderDocument'])&&!isset($before['builderDocument'])&&PageBuilder::supports($before)){
            $baseline=PageBuilder::load($before,careFileStore()->workspace());
            $before['builderDocument']=$baseline['document'];$before['builderSources']=$baseline['sources'];
            $before['content']=PageBuilder::render($baseline['document'],$baseline['sources']);
        }
        $authoring=($after['kind']??'')==='article'&&($caps['posts']??false)&&isset($after['builderDocument'])&&(!isset($before['builderDocument'])||PageBuilder::authorable($before['builderDocument']));
        if($authoring&&!$caps['design'])PageBuilder::validateAuthorDocument($after['builderDocument'],$after['builderSources']??[]);
        if(($before['fields']??[])!==($after['fields']??[])){
            if(!$caps['settings']&&!$authoring)throw new \InvalidArgumentException('Content details are locked for this account.');
            $site=careFileStore()->workspace();
            foreach(Fields::all($site) as $f)if(($before['fields'][$f['key']]??null)!==($after['fields'][$f['key']]??null))Fields::assertAccess($f,$caps);
        }
        if(!$caps['images'])foreach(['featuredImage','featuredAlt'] as $key)if(($before[$key]??'')!==($after[$key]??''))throw new \InvalidArgumentException('Featured image changes are locked.');
        if($publish&&!$caps['publish'])throw new \InvalidArgumentException('This account can save drafts but cannot publish.');
        if(!$caps['settings'])foreach($authoring?['path','locale','kind','template']:['title','seoTitle','description','category','path','locale','kind','template'] as $key)if(($before[$key]??null)!==($after[$key]??null))throw new \InvalidArgumentException('Page settings are locked for this account.');
        if($caps['design']||$authoring)foreach(['text','images','links'] as $kind)if(!$caps[$kind]&&self::contentValues($before['content'],$kind)!==self::contentValues($after['content'],$kind))throw new \InvalidArgumentException('This content change is disabled for your account.');
        if(!$caps['design']&&!$authoring){
            if(isset($before['builderDocument'])){
                $shape=function(array $doc)use($caps):array{$walk=function(array $nodes)use(&$walk,$caps):array{$out=[];foreach($nodes as $node){if(($node['type']??'')==='text'&&$caps['text'])$node['text']='';$tag=$node['tag']??'';foreach(($tag==='img'&&$caps['images'])?['src','alt']:(($tag==='a'&&$caps['links'])?['href','target']:[]) as $key)unset($node['props'][$key]);if(isset($node['children']))$node['children']=$walk($node['children']);$out[]=$node;}return $out;};return $walk($doc['nodes']);};
                if(!isset($after['builderDocument'])||$shape($before['builderDocument'])!==$shape($after['builderDocument']))throw new \InvalidArgumentException('Module structure and custom components are locked for this account.');
            }
            if(self::signature($before['content'],$caps)!==self::signature($after['content'],$caps))throw new \InvalidArgumentException('Only permitted text and image changes are allowed. Layout, formatting and links are locked.');
            foreach(['themeImageSettings','themeHiddenSections'] as $key)if(($before[$key]??[])!==($after[$key]??[]))throw new \InvalidArgumentException('Layout and image styling are locked for this account.');
        }
        if(isset($before['template'])){
            $schema=SitePackage::template($before['template'])['fields'];$old=SitePackage::values($before);$new=array_replace($old,$after['themeFields']??[]);$allowed=array_flip(self::allowedFields($schema,$caps));
            foreach($new as $id=>$value){if($value===($old[$id]??null))continue;if(!isset($allowed[$id]))throw new \InvalidArgumentException('This content field is locked for this account.');if(!$caps['design']&&$schema[$id]['type']==='richtext'&&self::signature($old[$id],$caps)!==self::signature($value,$caps))throw new \InvalidArgumentException('Change the text without changing its formatting.');}
        }
    }
}
