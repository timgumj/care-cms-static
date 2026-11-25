<?php
declare(strict_types=1);
namespace CareFile;

/** Per-entry section choices preserve the approved template and shared header/footer. */
final class Sections
{
    public static function decorate(array $nodes,string $template,array $values,array $removed=[]): array
    {
        $catalog=[];$seen=[];
        $fields=function(array $n)use(&$fields):array{
            $ids=[];foreach(['field','altField','linkField'] as $key)if(isset($n[$key]))$ids[]=$n[$key];
            foreach($n['children']??[] as $child)$ids=[...$ids,...$fields($child)];return $ids;
        };
        $containsHeader=function(array $n)use(&$containsHeader):bool{
            if(in_array($n['tag']??'',['header','footer','nav'],true))return true;
            foreach($n['children']??[] as $child)if($containsHeader($child))return true;return false;
        };
        $heading=function(array $n)use(&$heading,$values):string{
            if(preg_match('/^h[1-6]$/',$n['tag']??'')&&isset($n['field']))return $values[$n['field']]??'';
            foreach($n['children']??[] as $child){$label=$heading($child);if($label!=='')return $label;}return '';
        };
        $walk=function(array $items,array $parents=[])use(&$walk,&$catalog,&$seen,$template,$removed,$fields,$heading,$containsHeader):array{
            foreach($items as &$node){
                if(in_array($node['tag']??'',['header','footer','nav','dialog'],true))continue;
                $classes=explode(' ',$node['attrs']['class']??'');$ids=$fields($node);$next=$parents;
                $candidate=(($node['tag']??'')==='section'||array_intersect($classes,['ym-course-row','ym-chapter','editorial-chapter','hero-slider']))
                    &&!in_array('hero',$classes,true)&&!$containsHeader($node)&&$ids;
                if($candidate){
                    $base='section-'.substr(hash('sha256',$template.'|'.($node['tag']??'').'|'.($node['attrs']['id']??'').'|'.implode('|',$ids)),0,16);
                    $index=$seen[$base]??0;$seen[$base]=$index+1;$id=$base.($index?'-'.$index:'');
                    $label=trim(preg_replace('/\s+/u',' ',html_entity_decode(strip_tags($heading($node)),ENT_QUOTES|ENT_HTML5,'UTF-8')));
                    $catalog[]=['id'=>$id,'label'=>$label!==''?mb_substr($label,0,100):'Section '.(count($catalog)+1),'parents'=>$parents];
                    $node['sectionId']=$id;$node['sectionHidden']=in_array($id,$removed,true);$next=[...$parents,$id];
                }
                if(isset($node['children']))$node['children']=$walk($node['children'],$next);
            }unset($node);return $items;
        };
        $decorated=$walk($nodes);return ['nodes'=>$decorated,'catalog'=>$catalog];
    }

    public static function validate(array $page,mixed $removed): array
    {
        if(!is_array($removed)||!array_is_list($removed)||count($removed)>256)throw new \InvalidArgumentException('Invalid section choices.');
        $t=SitePackage::template($page['template']);$data=self::decorate($t['nodes'],$page['template'],SitePackage::values($page));
        $allowed=array_column($data['catalog'],'id');
        foreach($removed as $id)if(!is_string($id)||!in_array($id,$allowed,true))throw new \InvalidArgumentException('This section cannot be removed. Reload the editor.');
        return array_values(array_unique($removed));
    }
}
