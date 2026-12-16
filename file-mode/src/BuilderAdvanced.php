<?php
declare(strict_types=1);
namespace CareFile;

/** Small, declarative module options shared by the editor and AI contract. */
final class BuilderAdvanced
{
    public static function catalog(): array {return json_decode((string)file_get_contents(dirname(__DIR__,2).'/resources/editor/advanced-definitions.json'),true,32,JSON_THROW_ON_ERROR);}
    public static function validate(mixed $value): void
    {
        if(!is_array($value)||array_diff(array_keys($value),['classes','attributes','css','visibility']))throw new \InvalidArgumentException('Unsupported advanced module setting.');
        $classes=$value['classes']??'';
        if(!is_string($classes)||strlen($classes)>300||($classes!==''&&!preg_match('/^[a-zA-Z0-9_ -]+$/D',$classes)))throw new \InvalidArgumentException('Use plain CSS class names.');
        $attributes=$value['attributes']??[];
        if(!is_array($attributes)||count($attributes)>12)throw new \InvalidArgumentException('Use up to twelve module attributes.');
        foreach($attributes as $name=>$text){
            if(!is_string($name)||!in_array($name,['aria-label','aria-labelledby','aria-describedby','role'],true)&&(!preg_match('/^data-[a-z][a-z0-9-]{0,39}$/D',$name)||preg_match('/^data-(?:care|builder|rich)-/D',$name)))throw new \InvalidArgumentException('Use accessibility labels or a data attribute.');
            if(!is_string($text)||mb_strlen($text)>500||!mb_check_encoding($text,'UTF-8')||preg_match('/[\x00-\x1f\x7f]/',$text))throw new \InvalidArgumentException('Invalid module attribute value.');
            if($name==='role'&&!in_array($text,self::catalog()['roles'],true))throw new \InvalidArgumentException('Choose a supported accessibility role.');
        }
        $css=$value['css']??[];
        if(!is_array($css)||array_diff(array_keys($css),['desktop','tablet','mobile']))throw new \InvalidArgumentException('Unknown CSS device.');
        foreach($css as $declarations)self::declarations($declarations);
        if(isset($value['visibility'])){
            $v=$value['visibility'];if(!is_array($v)||array_diff(array_keys($v),['desktop','tablet','mobile'])||count($v)!==3||array_filter($v,static fn($x)=>!is_bool($x)))throw new \InvalidArgumentException('Set visibility separately for desktop, tablet and mobile.');
        }
    }
    public static function declarations(mixed $css): string
    {
        if(!is_string($css)||strlen($css)>4000||!mb_check_encoding($css,'UTF-8')||preg_match('/[{}<>@\\\\\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$css))throw new \InvalidArgumentException('Enter CSS declarations for this module, without selectors or external URLs.');
        $css=preg_replace('~/\*.*?\*/~s','',$css);if(str_contains($css,'/*')||str_contains($css,'*/'))throw new \InvalidArgumentException('Close the CSS comment.');$result='';
        foreach(explode(';',$css) as $declaration){if(trim($declaration)==='')continue;
            $pair=explode(':',$declaration,2);$property=strtolower(trim($pair[0]));$value=trim($pair[1]??'');$value=trim(preg_replace('/\s*!important\s*$/i','',$value));
            if(!in_array($property,self::catalog()['cssProperties'],true)||$value===''||!preg_match('/^[a-zA-Z0-9#%.,()\s+*\/\-]+$/D',$value))throw new \InvalidArgumentException('Use a supported CSS property and a plain value.');
            preg_match_all('/([a-zA-Z-]+)\s*\(/',$value,$calls);
            if(array_diff(array_map('strtolower',$calls[1]),['var','calc','min','max','clamp','rgb','rgba','hsl','hsla','repeat','minmax','fit-content']))throw new \InvalidArgumentException('CSS functions must use local values, without external URLs.');
            if(substr_count($value,'(')!==substr_count($value,')'))throw new \InvalidArgumentException('Close the parentheses in the CSS value.');
            $result.=$property.':'.$value.'!important;';
        }return $result;
    }
}
