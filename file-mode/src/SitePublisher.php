<?php
declare(strict_types=1);
namespace CareFile;

/** Framework-independent renderer of the same versioned tree used by the Svelte preview. */
final class SitePublisher
{
    public static function attributes(array $attrs): string
    {
        $html='';
        foreach($attrs as $key=>$value){
            if(!preg_match('/^(?:[a-z][a-z0-9:-]*|viewBox|preserveAspectRatio)$/D',(string)$key)||str_starts_with(strtolower((string)$key),'on')||$value===null||$value===false)continue;
            $html.=' '.Renderer::escape((string)$key).'="'.Renderer::escape($value===true?'':(string)$value).'"';
        }
        return $html;
    }

    public static function imageStyle(array $settings): string
    {
        $style=[];
        if(($settings['width']??'auto')!=='auto')$style[]='width:100%;max-width:'.$settings['width'].'px;height:auto';
        if(($settings['ratio']??'auto')!=='auto')$style[]='aspect-ratio:'.str_replace(':',' / ',$settings['ratio']).';object-fit:cover';
        if(isset($settings['focusX'],$settings['focusY']))$style[]='object-position:'.$settings['focusX'].'% '.$settings['focusY'].'%';
        $filters=['grayscale'=>'grayscale(1)','sepia'=>'sepia(1)','contrast'=>'contrast(1.2)'];
        if(isset($filters[$settings['filter']??'']))$style[]='filter:'.$filters[$settings['filter']];
        $align=['left'=>'display:block;margin-left:0;margin-right:auto','center'=>'display:block;margin-left:auto;margin-right:auto','right'=>'display:block;margin-left:auto;margin-right:0'];
        if(isset($align[$settings['align']??'']))$style[]=$align[$settings['align']];
        return implode(';',$style);
    }

    public static function nodes(array $nodes,array $fields,array $images=[],bool $preview=false): string
    {
        $out='';
        foreach($nodes as $node){
            if(($node['sectionHidden']??false)&&!$preview)continue;
            if($node['type']==='literal'){$out.=Renderer::escape($node['text']);continue;}
            if($node['type']==='art'){$out.=$node['html'];continue;}
            if($node['type']==='svgText'){
                // Only template-owned SVG is trusted; editable wording is always plain text.
                $svg=str_replace('{{care:text}}',Renderer::escape($fields[$node['field']]??''),$node['html']);
                $out.=str_replace('{{care:field}}',$preview?' data-care-field="'.Renderer::escape($node['field']).'"':'',$svg);
                continue;
            }
            $tag=$node['type']==='image'?'img':($node['tag']??'div');
            if(!preg_match('/^[a-z][a-z0-9-]*$/D',$tag))throw new \RuntimeException('Invalid template element.');
            $attrs=$node['attrs']??[];
            if($preview&&isset($node['sectionId'])){$attrs['data-care-section']=$node['sectionId'];if($node['sectionHidden'])$attrs['hidden']=true;}
            if(isset($node['repeat'])){
                $repeat=$node['repeat'];$visible=$repeat['index']<(int)($fields[$repeat['countField']]??0);
                if(!$visible&&!$preview)continue;
                $attrs['data-care-repeat-field']=$repeat['countField'];$attrs['data-care-repeat-index']=$repeat['index'];
                if(!$visible)$attrs['hidden']=true;
            }
            if(isset($node['linkField']))$attrs['href']=$fields[$node['linkField']]??'';
            if($preview&&isset($node['linkField']))$attrs['data-care-link']=$node['linkField'];
            if($preview&&isset($node['field'])){
                $attrs['data-care-field']=$node['field'];$attrs['data-care-link']=$node['linkField']??'';$attrs['data-care-alt']=$node['altField']??'';
            }
            if($node['type']==='image'){
                if($preview)$attrs['data-care-base-style']=$node['attrs']['style']??'';
                $attrs['src']=$fields[$node['field']]??'';$attrs['alt']=$fields[$node['altField']]??'';
                $custom=self::imageStyle($images[$node['field']]??[]);
                if($custom!=='')$attrs['style']=rtrim($attrs['style']??'',';').';'.$custom;
            }
            $out.='<'.$tag.self::attributes($attrs).'>';
            if(in_array($tag,['img','br','hr','input','source','wbr','area','embed','track'],true))continue;
            $out.=$node['type']==='text'?($fields[$node['field']]??''):self::nodes($node['children']??[],$fields,$images,$preview);
            $out.='</'.$tag.'>';
        }
        return $out;
    }

    /** Render configured typography before paint; runtime controls use the same settings. */
    public static function typographyCss(array $design): string
    {
        $properties=['size'=>'font-size','weight'=>'font-weight','leading'=>'line-height','tracking'=>'letter-spacing'];
        $prefix='html body'.str_repeat('#top',12).' ';
        $css='';$devices=[];
        foreach(['desktop','tablet','mobile'] as $device){
            $devices[]=$device;$rules='';
            foreach($design['schema']['typography']??[] as $group){
                $settings=[];foreach($devices as $active)$settings=array_replace($settings,$design['settings']['type'][$group['id']][$active]??[]);
                $declarations='';
                foreach($properties as $key=>$property){
                    $value=$settings[$key]??null;if(!is_numeric($value))continue;
                    $declarations.=$property.':'.(float)$value.(in_array($key,['size','tracking'],true)?'px':'').'!important;';
                }
                if($declarations==='')continue;
                $selectors=SharedChrome::selectors((string)($group['selector']??''));$scoped=[];
                // Child combinators are valid CSS; reject markup and rule delimiters only.
                foreach($selectors as $selector){$selector=trim($selector);if($selector!==''&&!preg_match('/[<{}]/',$selector))$scoped[]=$prefix.$selector.(isset($design['sharedChrome'])?':not(:where([data-care-shared-chrome],[data-care-shared-chrome] *))':'');}
                if($scoped)$rules.=implode(',',$scoped).'{'.$declarations.'}';
            }
            $css.=$device==='desktop'?$rules:'@media(max-width:'.($device==='tablet'?'1100':'620').'px){'.$rules.'}';
        }
        return $css.(isset($design['sharedChrome'])?'@layer care-chrome-priority{'.self::typographyCss($design['sharedChrome']).'}':'');
    }

    /** Saved element controls must also apply before the live editor runtime starts. */
    public static function elementLayoutCss(array $nodes): string
    {
        $css='';$mapping=['direction'=>'flex-direction','wrap'=>'flex-wrap','align'=>'align-items','justify'=>'justify-content','grow'=>'flex-grow','basis'=>'flex-basis','columnSpan'=>'grid-column'];
        foreach($nodes as $node){
            $attrs=$node['attrs']??[];
            if(isset($attrs['data-care-layout'])){
                $designs=[];$base=json_decode($attrs['data-wh-design']??'{}',true);if($base)$designs[]=$base;
                foreach(json_decode($attrs['data-wh-targets']??'{}',true)??[] as $target=>$design)$designs[]=$design+['target'=>$target];
                foreach($designs as $design){
                    $selector='html body'.str_repeat('#top',20).' [data-care-layout="'.$attrs['data-care-layout'].'"]';
                    if(!empty($design['target'])){if(preg_match('/[<>{}]/',$design['target']))continue;$selector.=' :is('.$design['target'].')';}
                    $values=[];
                    foreach(['desktop','tablet','mobile'] as $device){
                        $values=array_replace($values,$design[$device]??[]);$rules='';
                        foreach($values as $key=>$value){
                            if(!is_scalar($value)||preg_match('/[<>{};]/',(string)$value))continue;
                            $property=$mapping[$key]??strtolower(preg_replace('/[A-Z]/','-$0',$key));
                            if(!preg_match('/^[a-z-]+$/D',$property)||in_array($key,['iconColor','iconSize','svgFill','svgStroke','circleTextColor','columns','hidden'],true))continue;
                            if($key==='fontFamily')$value=['body'=>'var(--font)','title'=>'var(--font-title)'][$value]??$value;
                            if($key==='columnSpan')$value='span '.$value;
                            $rules.=$property.':'.$value.'!important;';
                        }
                        if($rules!==''){$rule=$selector.'{'.$rules.'}';$css.=$device==='desktop'?$rule:'@media(max-width:'.($device==='tablet'?'1100':'620').'px){'.$rule.'}';}
                    }
                }
            }
            $css.=self::elementLayoutCss($node['children']??[]);
        }return $css;
    }

    public static function page(array $page,array $site,bool $preview=false): string
    {
        $site=Plugins::frontend($site);
        $page=Renderer::homepagePage($page,$site,$preview);
        if(!isset($page['template']))return (new Renderer())->page($page,$site,$preview);
        if(isset($page['builderDocument'])&&!isset($page['builderPreviewHtml']))$page['content']=PageBuilder::render($page['builderDocument'],$page['builderSources'],['__site'=>$site,'__locale'=>$page['locale']]);
        $template=SitePackage::resolvedTemplate($page,$site);
        $fields=SitePackage::values($page,$site);
        $images=SitePackage::validateImageSettings($page,$page['themeImageSettings']??[]);
        $escape=Renderer::escape(...);
        $seo=Seo::data($page,$site,$template,$preview);
        $head='<meta charset="utf-8">'.($preview?'':Consent::head($template,$page['locale'],$site['origin'])).'<meta name="viewport" content="width=device-width,initial-scale=1"><title>'.$escape($seo['title']).'</title><meta name="description" content="'.$escape($seo['description']).'">'.$seo['head'];
        $head.=Newsletter::head($site,$page,$preview);
        foreach($template['fontPreloads']??[] as $font){
            if(preg_match('~^/theme/fonts/[a-zA-Z0-9_-]+\.woff2$~D',$font))$head.='<link rel="preload" href="'.$escape(Assets::url($font)).'" as="font" type="font/woff2" crossorigin>';
        }
        foreach($template['styles'] as $style)$head.='<link rel="stylesheet" href="'.$escape(Assets::url($style)).'">';
        $head.='<style>'.$template['spacing'].'</style>';
        if(isset($page['builderDocument']))$head.='<script src="'.Assets::url('/assets/builder-motion.js').'" defer></script>';
        $head.='<style data-care-shared-design>'.PageBuilder::designCss($site).'</style>';
        $head.='<style data-care-typography>'.self::typographyCss($template['design']).'</style>';
        $head.='<style data-care-element-layout>'.self::elementLayoutCss($template['nodes']).'</style>';
        if($preview)$head.='<style>[data-care-selected]{outline:2px solid #E2F755!important;outline-offset:4px}[data-care-section][hidden]{display:none!important}</style>';
        $notice=($page['path']==='/'||$page['path']==='/en/')?\CarePlugin\Announcements\Plugin::render($site,substr($page['locale'],0,2)):'';
        if($notice!=='')$head.='<link rel="stylesheet" href="'.Assets::url('/assets/announcements.css').'"><script src="'.Assets::url('/assets/file-announcements.js').'" defer></script>';
        $config=['protocol'=>1,'scripts'=>array_map(Assets::url(...),$template['scripts']),'design'=>$template['design'],'preview'=>$preview,'origin'=>$preview?SitePackage::frontend():$site['origin'],
            'fields'=>$preview?$fields:[],'imageSettings'=>$preview?$images:[],'schema'=>$preview?$template['fields']:[],'hiddenSections'=>$preview?($page['themeHiddenSections']??[]):[]];
        $json=json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR);
        $bodyNodes=self::nodes($template['nodes'],$fields,$images,$preview);
        if(isset($page['builderDocument'])){$replacement=$page['kind']==='article'?(PageBuilder::article($page,$site,$page['content'])??(preg_match('~<main\b~i',$page['content'])?$page['content']:'<main id="main">'.$page['content'].'</main>')):$page['content'];$bodyNodes=PageBuilder::replaceMain($bodyNodes,$replacement);}
        $html='<!doctype html><html lang="'.$escape($seo['locale']).'" dir="'.(Languages::code($page['locale'])==='ar'?'rtl':'ltr').'"><head>'.$head.'</head><body id="top" class="'.$escape($template['bodyClass']).'"><a class="skip-link" href="#main">Zum Inhalt</a>'.$notice.$bodyNodes.'<script type="application/json" id="care-site-config">'.$json.'</script><script src="'.$escape(Assets::url('/assets/site-runtime.js')).'" defer></script></body></html>';
        if(!empty($site['mediaReplacements']))$html=strtr($html,$site['mediaReplacements']);
        return ImageDelivery::markup(Navigation::apply(MediaLocalization::markup(CareOptions::apply(SiteLayout::apply($html,$site,$page['locale'],$page),$site,$preview),$site,$page['locale']),$site,$page),$preview);
    }
}
