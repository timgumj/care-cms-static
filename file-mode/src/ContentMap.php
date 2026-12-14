<?php
declare(strict_types=1);
namespace CareFile;
/** Text/image bindings for an existing HTML page. The saved design remains its own source. */
final class ContentMap {
    public static function build(string $html,?array $input=null,?array $caps=null): array {
        $parser=new \Masterminds\HTML5(['disable_html_ns'=>true]);$fragment=$parser->loadHTMLFragment((new \App\Security\EditorContentSanitizer())->sanitize($html));$fields=[];$bindings=[];$n=0;
        $walk=function($node)use(&$walk,&$fields,&$bindings,&$n){
            foreach(iterator_to_array($node->childNodes) as $child){
                if($child instanceof \DOMText){if(trim($child->data)==='')continue;$id='text-'.++$n;$fields[$id]=['type'=>'text','value'=>$child->data,'label'=>mb_substr(trim($child->data),0,65)];$bindings[$id]=['text',$child];$parent=$child->parentNode;while($parent instanceof \DOMElement){$type=\App\Service\TextDefinitions::typeForTag(strtolower($parent->tagName));if($type){$fields[$id]['editorType']=$type;$fields[$id]['semanticTag']=strtolower($parent->tagName);$fields[$id]['maxLength']=\App\Service\TextDefinitions::limit('page');break;}$parent=$parent->parentNode;}}
                elseif($child instanceof \DOMElement){$tag=strtolower($child->tagName);if(in_array($tag,['style','script','svg','template','noscript'],true))continue;
                    if($tag==='img'){$id='image-'.++$n;$alt='alt-'.++$n;$fields[$id]=['type'=>'image','value'=>$child->getAttribute('src'),'label'=>$child->getAttribute('alt')?:'Image','altField'=>$alt];$fields[$alt]=['type'=>'text','value'=>$child->getAttribute('alt'),'label'=>'Alternative text'];$bindings[$id]=['src',$child];$bindings[$alt]=['alt',$child];}
                    if($tag==='a'&&$child->hasAttribute('href')){$id='link-'.++$n;$fields[$id]=['type'=>'link','value'=>$child->getAttribute('href'),'label'=>'Link · '.mb_substr(trim($child->textContent),0,50)];$bindings[$id]=['href',$child];}
                    $walk($child);
                }
            }
        };$walk($fragment);
        if($input!==null){
            if(array_diff_key($input,$fields))throw new \InvalidArgumentException('Unknown page content field.');$allowed=array_flip(EditorAccess::allowedFields($fields,$caps));$images=null;
            foreach($input as $id=>$value){$f=$fields[$id];if(!is_string($value)||!mb_check_encoding($value,'UTF-8')||str_contains($value,"\0")||mb_strlen($value)>\App\Service\TextDefinitions::limit('page'))throw new \InvalidArgumentException('Invalid content value.');if($value===$f['value'])continue;
                if(!isset($allowed[$id]))throw new \InvalidArgumentException('This field is locked for your account.');
                if($f['type']==='image'){$images??=array_keys((new FileMedia(careFileStore(),dirname(__DIR__,2).'/public'))->files(false));if(!in_array($value,$images,true))throw new \InvalidArgumentException('Choose an image from the media library.');}
                if($f['type']==='link'&&!preg_match('~^(?:/(?!/)|https://|mailto:|tel:|#)[^\x00-\x20<>"\x7f]*$~iD',$value))throw new \InvalidArgumentException('Use a safe link.');
                [$attr,$node]=$bindings[$id];
                if($attr==='text'){
                    if(!$node instanceof \DOMText)throw new \LogicException('Invalid text binding.');
                    $node->data=$value;
                }else{
                    if(!$node instanceof \DOMElement)throw new \LogicException('Invalid element binding.');
                    $node->setAttribute($attr,$value);
                    if($attr==='src'){
                        $node->removeAttribute('srcset');
                        $parent=$node->parentNode;
                        if($parent instanceof \DOMElement&&strtolower($parent->tagName)==='picture')
                            foreach($parent->getElementsByTagName('source') as $source)if($source instanceof \DOMElement)$source->removeAttribute('srcset');
                    }
                }
            }
        }else{
            foreach($bindings as $id=>[$attr,$node]){
                if($attr==='text'){
                    if(!$node instanceof \DOMText)throw new \LogicException('Invalid text binding.');
                    $parent=$node->parentNode;
                    if(!$parent instanceof \DOMElement)throw new \LogicException('Text binding has no element parent.');
                    if($parent->childNodes->length===1)$parent->setAttribute('data-care-field',$id);
                    else{$document=$node->ownerDocument;if(!$document instanceof \DOMDocument)throw new \LogicException('Text binding has no owner document.');$span=$document->createElement('span');$span->setAttribute('data-care-field',$id);$span->setAttribute('style','display:contents');$parent->replaceChild($span,$node);$span->appendChild($node);}
                }elseif($attr==='src'){
                    if(!$node instanceof \DOMElement)throw new \LogicException('Invalid image binding.');
                    $node->setAttribute('data-care-field',$id);$node->setAttribute('data-care-alt',$fields[$id]['altField']);
                }elseif($attr==='alt')continue;
                else{
                    if(!$node instanceof \DOMElement)throw new \LogicException('Invalid link binding.');
                    $node->setAttribute('data-care-link',$id);
                }
            }
        }
        return ['html'=>$parser->saveHTML($fragment),'fields'=>$fields,'nodes'=>[],'sections'=>[],'repeaters'=>[]];
    }
}
