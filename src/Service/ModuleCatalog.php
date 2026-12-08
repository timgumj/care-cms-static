<?php
namespace App\Service;

/** Fixed, versioned module contract. Neither JSON nor AI output can execute code. */
final class ModuleCatalog
{
    public const VERSION=1;

    public function definitions(): array
    {
        $definitions=[
            'text'=>['label'=>['en'=>'Text','de'=>'Text'],'fields'=>['heading'=>'text','text'=>'text']],
            'hero'=>['label'=>['en'=>'Hero with image','de'=>'Hero mit Bild'],'fields'=>['heading'=>'text','text'=>'text','image'=>'image','alt'=>'text','link'=>'link','button'=>'text']],
            'hero-intro'=>['label'=>['en'=>'Centred hero','de'=>'Zentrierter Hero'],'fields'=>['heading'=>'text','text'=>'text','link'=>'link','button'=>'text']],
            'video-embed'=>['label'=>['en'=>'Video embed','de'=>'Video einbetten'],'fields'=>['heading'=>'text']],
            'image'=>['label'=>['en'=>'Image','de'=>'Bild'],'fields'=>['image'=>'image','alt'=>'text','caption'=>'text','ratio'=>'ratio','position'=>'position']],
            'service'=>['label'=>['en'=>'Service','de'=>'Leistung'],'fields'=>['heading'=>'text','text'=>'text','link'=>'link','button'=>'text']],
            'team'=>['label'=>['en'=>'Team profile','de'=>'Teamprofil'],'fields'=>['heading'=>'text','text'=>'text','image'=>'image','alt'=>'text']],
            'faq'=>['label'=>['en'=>'Question and answer','de'=>'Frage und Antwort'],'fields'=>['heading'=>'text','text'=>'text']],
            'notice'=>['label'=>['en'=>'Announcement','de'=>'Ankündigung'],'fields'=>['heading'=>'text','text'=>'text']],
            'contact'=>['label'=>['en'=>'Contact details','de'=>'Kontaktdaten'],'fields'=>['heading'=>'text','text'=>'text','link'=>'link','button'=>'text']],
            'hours'=>['label'=>['en'=>'Opening hours','de'=>'Öffnungszeiten'],'fields'=>['heading'=>'text','text'=>'text']],
            'columns'=>['label'=>['en'=>'Columns','de'=>'Spalten'],'fields'=>['columns'=>'columns'],'children'=>true],
        ];
        foreach($definitions as &$definition){foreach(['heading'=>'heading','text'=>'paragraph'] as $name=>$type)if(isset($definition['fields'][$name]))$definition['editorTypes'][$name]=$type;}unset($definition);
        return $definitions;
    }

    public function contract(): array
    {
        return ['version'=>self::VERSION,'limits'=>['modules'=>80,'depth'=>5,'textLength'=>TextDefinitions::limit('module')],
            'document'=>['version'=>1,'modules'=>[['type'=>'text','fields'=>['heading'=>'Example','text'=>'Replace this text.']]]],
            'fieldValues'=>['ratio'=>['auto','1/1','4/3','3/2','16/9'],'position'=>['center','top','bottom','left','right'],'columns'=>[1,2,3]],
            'modules'=>$this->definitions(),
            'rules'=>['Only listed module types and fields are accepted. Text is plain text, not HTML.','Images must be local /assets/, /uploads/, /demo-media/ or /optimized-images/ raster paths.','Unsupported components require separate developer review. Importing a draft never publishes it.']];
    }

    public function renderDocument(array $document): string
    {
        if (array_diff(array_keys($document),['version','modules']) || ($document['version']??null)!==1 || !is_array($document['modules']??null) || !array_is_list($document['modules'])) throw new \InvalidArgumentException('Use a version 1 module document.');
        $count=0;
        return $this->renderList($document['modules'],0,$count);
    }

    private function renderList(array $modules,int $depth,int &$count): string
    {
        if ($depth>5) throw new \InvalidArgumentException('The module nesting limit is five.');
        $html='';$definitions=$this->definitions();
        foreach($modules as $module) {
            if (++$count>80) throw new \InvalidArgumentException('A document may contain at most 80 modules.');
            if (!is_array($module) || array_diff(array_keys($module),['type','fields','children']) || !is_string($module['type']??null) || !isset($definitions[$module['type']])) throw new \InvalidArgumentException('Unsupported module. A new component requires developer review.');
            $type=$module['type'];$definition=$definitions[$type];$fields=$module['fields']??[];
            if (!is_array($fields) || array_diff(array_keys($fields),array_keys($definition['fields']))) throw new \InvalidArgumentException('Unsupported module fields.');
            foreach($fields as $name=>$value) {
                $kind=$definition['fields'][$name];
                if($kind==='columns'){if(!is_int($value)||$value<1||$value>3)throw new \InvalidArgumentException('Choose one to three columns.');continue;}
                if(!is_string($value)||mb_strlen($value)>TextDefinitions::limit('module'))throw new \InvalidArgumentException('Invalid module field.');
                if($kind==='link' && !$this->safeLink($value))throw new \InvalidArgumentException('Only local links, HTTPS, email and telephone links are supported.');
                if($kind==='image' && $value!=='' && !preg_match('~^/(?:assets|uploads|demo-media|optimized-images)/[a-zA-Z0-9/_-]+\.(?:webp|png|jpe?g|gif)$~D',$value))throw new \InvalidArgumentException('Choose an image from the local media library.');
                if($kind==='ratio' && !in_array($value,['auto','1/1','4/3','3/2','16/9'],true))throw new \InvalidArgumentException('Unsupported image ratio.');
                if($kind==='position' && !in_array($value,['center','top','bottom','left','right'],true))throw new \InvalidArgumentException('Unsupported image position.');
            }
            $e=static fn(string $value):string=>htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
            $headingTag=TextDefinitions::catalog()['contexts'][in_array($type,['hero','hero-intro'],true)?'heroHeading':'sectionHeading'];
            $heading=isset($fields['heading'])?'<'.$headingTag.'>'.$e($fields['heading']).'</'.$headingTag.'>':'';
            $body=isset($fields['text'])?'<p>'.nl2br($e($fields['text']),false).'</p>':'';
            $link=!empty($fields['link'])?'<a class="pm-builder-button" href="'.$e($fields['link']).'">'.$e($fields['button']??'Continue').'</a>':'';
            $image=!empty($fields['image'])?'<img class="pm-builder-image" src="'.$e($fields['image']).'" alt="'.$e($fields['alt']??'').'" loading="lazy" style="aspect-ratio:'.$e($fields['ratio']??'auto').';object-fit:cover;object-position:'.$e($fields['position']??'center').'">':'';
            $children=$module['children']??[];
            if(!is_array($children)||!array_is_list($children)||($type!=='columns'&&$children))throw new \InvalidArgumentException('Only columns can contain child modules.');
            $inner=match($type){
                'columns'=>'<div class="pm-builder-row pm-builder-cols-'.($fields['columns']??2).'">'.$this->renderList($children,$depth+1,$count).'</div>',
                'faq'=>'<details><summary>'.$e($fields['heading']??'Question').'</summary>'.$body.'</details>',
                'hero'=>'<div>'.$heading.$body.$link.'</div>'.$image,
                'hero-intro'=>'<div class="care-module-intro">'.$heading.$body.$link.'</div>',
                'video-embed'=>'<a class="care-embed-link" href="#care-video">'.$e($fields['heading']??'Video').'</a>',
                'image'=>$image.(isset($fields['caption'])?'<p>'.$e($fields['caption']).'</p>':''),
                default=>$image.$heading.$body.$link,
            };
            $html.='<section class="pm-builder-section care-module care-module-'.$type.'" data-care-module="'.$type.'" data-care-module-version="1">'.$inner.'</section>';
        }
        return $html;
    }

    private function safeLink(string $value): bool
    {
        if($value==='')return true;
        if(preg_match('~[\x00-\x20\x7f\\\\]~',$value))return false;
        return preg_match('~^(?:/(?!/)|#[a-zA-Z0-9_-]+$|https://[^/]+|mailto:[^@]+@|tel:\+?[0-9])~D',$value)===1;
    }
}
