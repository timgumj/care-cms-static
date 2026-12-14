<?php
declare(strict_types=1);
namespace App\Service;
/** Care's own declarative text contract. This metadata never loads or executes plugin code. */
final class TextDefinitions {
    private static ?array $cache=null;
    public static function catalog(): array {
        if(self::$cache!==null)return self::$cache;
        $data=json_decode((string)file_get_contents(dirname(__DIR__,2).'/resources/editor/text-definitions.json'),true,32,JSON_THROW_ON_ERROR);
        if(($data['version']??null)!==1||array_keys($data['types']??[])!==['heading','paragraph'])throw new \RuntimeException('Unsupported Care text definitions.');
        foreach($data['types'] as $name=>$type){if(($type['contentPermission']??'')!=='text'||($type['designPermission']??'')!=='design'||!in_array($type['defaultTag'],$type['tags'],true))throw new \RuntimeException('Invalid text definition.');foreach($type['tags'] as $tag)if(!preg_match($name==='heading'?'/^h[1-6]$/D':'/^p$/D',$tag))throw new \RuntimeException('Unsupported text tag.');}
        return self::$cache=$data;
    }
    public static function defaults(): array {return self::catalog()['defaultStyle'];}
    public static function tags(string $type): array {return self::catalog()['types'][$type]['tags']??throw new \InvalidArgumentException('Unknown text type.');}
    public static function typeForTag(string $tag): ?string {foreach(self::catalog()['types'] as $type=>$d)if(in_array(strtolower($tag),$d['tags'],true))return $type;return null;}
    public static function limit(string $scope='studio'): int {return self::catalog()['limits'][$scope]??throw new \InvalidArgumentException('Unknown text scope.');}
    public static function validateContent(mixed $value,string $scope='studio'): void {if(!is_string($value)||!mb_check_encoding($value,'UTF-8')||str_contains($value,"\0")||mb_strlen($value)>self::limit($scope))throw new \InvalidArgumentException('Invalid text content.');}
    public static function extraCss(array $style): string {
        $css='';foreach(['letterSpacing'=>'letter-spacing','transform'=>'text-transform','fontStyle'=>'font-style','decoration'=>'text-decoration','direction'=>'direction','hyphens'=>'hyphens','wrap'=>'text-wrap','opticalSizing'=>'font-optical-sizing','columns'=>'column-count','variableWeight'=>'font-weight','strokeWidth'=>'-webkit-text-stroke-width','strokeColor'=>'-webkit-text-stroke-color'] as $key=>$property){$v=$style[$key]??null;if($v===null||$v==='')continue;$css.=$property.':'.$v.(in_array($key,['letterSpacing','strokeWidth'],true)?'px':'').'!important;';}
        if(isset($style['shadow'])){$shadow=['none'=>'none','soft'=>'0 2px 6px #0003','strong'=>'1px 3px 4px #0008','outline'=>'-1px 0 #0005,1px 0 #0005,0 -1px #0005,0 1px #0005'][$style['shadow']]??'none';$css.='text-shadow:'.$shadow.'!important;';}return $css;
    }
    public static function validateStyle(mixed $style): void {
        $fields=self::catalog()['styleFields'];if(!is_array($style)||array_diff(array_keys($style),array_keys($fields)))throw new \InvalidArgumentException('Unsupported typography setting.');
        foreach($fields as $key=>$field){$value=$style[$key]??(self::defaults()[$key]??($field['control']==='color'?'':null));
            if($field['control']==='select'){if($key==='family'&&in_array($value,['Hanken Grotesk','Georgia','Arial'],true))continue;if(!in_array($value,array_column($field['options'],'value'),true))throw new \InvalidArgumentException('Choose a supported typography setting.');}
            elseif($field['control']==='color'){if($value!==''&&(!is_string($value)||!preg_match('/^#[a-f0-9]{6}$/iD',$value)))throw new \InvalidArgumentException('Use a six-digit text colour.');}
            else{$values=$field['control']==='responsive-number'?$value:[$value];if(!is_array($values))throw new \InvalidArgumentException('Invalid device settings.');if($field['control']==='responsive-number'&&array_diff(array_keys($values),self::catalog()['devices']))throw new \InvalidArgumentException('Unknown device.');foreach($values as $number)if($number!==null&&((!is_int($number)&&!is_float($number))||!is_finite((float)$number)||$number<$field['min']||$number>$field['max']))throw new \InvalidArgumentException('Text size or spacing is outside its supported range.');}
        }
    }
}
