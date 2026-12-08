<?php
declare(strict_types=1);
namespace CareFile;

/** Shared editor policy for every page and article. Preferences never grant permissions. */
final class Workspace
{
    public const KEYS=['reorder','modules','design','formatting','imageAdjustments','layouts'];
    public static function input(array $input): array {
        if(array_diff(array_keys($input),self::KEYS))throw new \InvalidArgumentException('Unknown Workspace option.');
        $out=[];foreach(self::KEYS as $key){if(!is_bool($input[$key]??null))throw new \InvalidArgumentException('Workspace options must be booleans.');$out[$key]=$input[$key];}return $out;
    }
    public static function rules(array $account): array {return array_replace(array_fill_keys(self::KEYS,true),array_intersect_key($account['workspaceRules']??[],array_flip(self::KEYS)));}
    public static function permissions(array $account): array {
        $caps=EditorAccess::resolve($account);$rules=self::rules($account);
        foreach(self::KEYS as $key)$rules[$key]=$rules[$key]&&($caps['design']||($caps['posts']&&in_array($key,['reorder','modules','layouts'],true)));
        return $rules;
    }
    public static function assertPage(array $before,array $after,array $rules): void {
        if(!in_array(false,array_diff_key($rules,['layouts'=>true]),true))return;
        if(!$rules['design']&&($before['themeHiddenSections']??[])!==($after['themeHiddenSections']??[]))throw new \InvalidArgumentException('Section visibility is locked.');
        if(!$rules['imageAdjustments']&&($before['themeImageSettings']??[])!==($after['themeImageSettings']??[]))throw new \InvalidArgumentException('Image appearance is locked.');
        if(!isset($after['builderDocument'])){
            // Legacy editors cannot bypass a restricted visual editor through raw markup.
            if(($before['content']??'')!==($after['content']??''))EditorAccess::assertPage($before,$after,['text'=>true,'images'=>true,'links'=>false,'design'=>false,'settings'=>true,'publish'=>true,'posts'=>false,'shared'=>false]);
            return;
        }
        $base=$before['builderDocument']??PageBuilder::load($before,careFileStore()->workspace())['document'];
        $flatten=function(array $nodes)use(&$flatten):array{$out=[];foreach($nodes as $node){$children=$node['children']??[];unset($node['children']);$out[$node['id']]=$node;$out+=$flatten($children);}return $out;};
        $old=$flatten($base['nodes']);$new=$flatten($after['builderDocument']['nodes']);
        $structural=static fn(array $n):bool=>($n['type']??'')!=='text'&&!in_array($n['tag']??'',['strong','b','em','i','u','s','span','br'],true);
        $oldModules=array_filter($old,$structural);$newModules=array_filter($new,$structural);
        if(!$rules['modules']&&(array_diff_key($oldModules,$newModules)||array_diff_key($newModules,$oldModules)))throw new \InvalidArgumentException('Adding, duplicating and removing modules is locked.');
        if(!$rules['reorder']){
            $positions=function(array $nodes,string $parent='')use(&$positions,$oldModules,$newModules):array{$out=[];$siblings=[];foreach($nodes as $n){if(isset($oldModules[$n['id']],$newModules[$n['id']]))$siblings[]=$n['id'];$out+=$positions($n['children']??[],$n['id']);}$out[$parent]=$siblings;return $out;};
            $a=$positions($base['nodes']);$b=$positions($after['builderDocument']['nodes']);foreach(array_intersect_key($a,$b) as $key=>$value)if($value!==$b[$key])throw new \InvalidArgumentException('Moving modules is locked.');
            $parents=function(array $nodes,string $parent='')use(&$parents,$structural):array{$out=[];foreach($nodes as $n){if($structural($n))$out[$n['id']]=$parent;$out+=$parents($n['children']??[],$structural($n)?$n['id']:$parent);}return $out;};$a=$parents($base['nodes']);$b=$parents($after['builderDocument']['nodes']);foreach(array_intersect_key($a,$b) as $key=>$value)if($value!==$b[$key])throw new \InvalidArgumentException('Moving modules is locked.');
        }
        $clean=function($value)use(&$clean){if(!is_array($value))return $value;$out=[];foreach($value as $k=>$v){$v=$clean($v);if($v!==null&&$v!==''&&$v!==[])$out[$k]=$v;}ksort($out);return $out;};
        foreach($new as $id=>$node){$previous=$old[$id]??[];
            if(isset($old[$id]))foreach(['source','type','module'] as $key)if(($node[$key]??null)!==($previous[$key]??null))throw new \InvalidArgumentException('Existing module bindings are protected.');
            if(!$rules['design']&&isset($old[$id])){
                $props=$node['props']??[];$prior=$previous['props']??[];
                foreach(($node['tag']??'')==='img'?['src','alt']:(($node['tag']??'')==='a'?['href','target']:[]) as $key){unset($props[$key],$prior[$key]);}
                if($clean($props)!==$clean($prior))throw new \InvalidArgumentException('Module presentation attributes are locked.');
            }
            if(!$rules['design'])foreach(['style','box','layout','columns','motion','variant'] as $key){$default=$key==='style'?\App\Service\TextDefinitions::defaults():[];if($clean($node[$key]??$default)!==$clean($previous[$key]??$default))throw new \InvalidArgumentException('Advanced design is locked.');}
            if(!$rules['imageAdjustments']&&$clean($node['image']??[])!==$clean($previous['image']??[]))throw new \InvalidArgumentException('Image appearance is locked.');
            if(!$rules['formatting']&&((isset($old[$id])&&($node['tag']??'')!==($previous['tag']??''))||(!isset($old[$id])&&in_array($node['tag']??'',['strong','b','em','i','u','s','a'],true))))throw new \InvalidArgumentException('Text formatting is locked.');
        }
        if(!$rules['formatting'])foreach($old as $id=>$node)if(in_array($node['tag']??'',['strong','b','em','i','u','s'],true)&&!isset($new[$id]))throw new \InvalidArgumentException('Text formatting is locked.');
    }
}
