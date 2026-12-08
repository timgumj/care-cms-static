<?php
declare(strict_types=1);
namespace CareFile;

/** One metadata contract for static publication and framework frontends. */
final class Seo
{
    private static function plain(string $value): string
    {
        $value=preg_replace('~<(?:style|script)\b[^>]*>.*?</(?:style|script)>~is','',$value)??'';
        return trim(preg_replace('/\s+/u',' ',html_entity_decode(strip_tags($value),ENT_QUOTES|ENT_HTML5,'UTF-8'))??'');
    }

    private static function url(string $value,string $origin): string
    {
        if(str_starts_with($value,'/')&&!str_starts_with($value,'//'))return $origin.$value;
        return preg_match('~^https?://[^\s<>"\x27]+$~D',$value)?$value:'';
    }

    public static function indexable(array $page,?array $template=null): bool
    {
        return !isset($page['trashedAt'])&&!($template['reviewOnly']??false)&&!($template['creationOnly']??false)
            &&($template['seo']['indexable']??true)&&($page['seoIndexable']??true);
    }

    public static function data(array $page,array $site,?array $template=null,bool $preview=false): array
    {
        $origin=rtrim($site['origin'],'/');$canonical=$origin.$page['path'];
        $settings=$template['seo']??[];$brand=$settings['siteName']??($site['name']??$site['site_title']??'');
        $title=self::plain(($page['seoTitle']??'')?:$page['title']);$description=self::plain($page['description']??'');
        if(($site['siteTemplate']??'')==='vita'&&empty($page['seoTitle'])&&$brand!==''&&$title!==$brand)$title.=' | '.$brand;
        $locale=$page['locale']??'de-CH';if(str_starts_with($locale,'de'))$locale=$settings['locale']??$locale;
        $noindex=$preview||($site['discourage_indexing']??true)||!self::indexable($page,$template);
        $robots=$noindex?'noindex,nofollow':'index,follow,max-image-preview:large';
        $fields=$template?SitePackage::values($page,$site):[];
        if($description===''){
            $candidate=self::plain($page['content']??'');
            if($candidate===''&&$template){
                $find=function(array $nodes)use(&$find,$fields,$template):string{foreach($nodes as $node){
                    if(in_array($node['tag']??'',['header','footer'],true))continue;
                    if(($node['tag']??'')==='p'&&isset($node['field'])&&!isset($template['fields'][$node['field']]['sharedKey'])){
                        $value=self::plain($fields[$node['field']]??'');if(mb_strlen($value)>50)return $value;
                    }
                    if($value=$find($node['children']??[]))return $value;
                }return '';};$candidate=$find($template['nodes']);
            }
            if($candidate!=='')$description=mb_strimwidth($candidate,0,165,'…','UTF-8');
        }
        $image=self::url(($page['featuredImage']??'')?:($fields[$template['featuredField']??'']??($settings['image']??'')),$origin);
        if($image===''&&preg_match('~<img\b[^>]*\bsrc="([^"]+)"~i',$page['content']??'',$firstImage))$image=self::url(html_entity_decode($firstImage[1],ENT_QUOTES|ENT_HTML5,'UTF-8'),$origin);
        $logo=self::url($settings['logo']??'',$origin);$person=$settings['personName']??'';
        $personUrl=$origin.($settings['personPath']??'/');
        $article=($page['kind']??'')==='article';
        $graph=[];
        if($person!==''){
            $graph[]=['@type'=>'Person','@id'=>$origin.'/#person','name'=>$person,'url'=>$personUrl];
            $org=['@type'=>'Organization','@id'=>$origin.'/#organization','name'=>$brand,'url'=>$origin.'/','founder'=>['@id'=>$origin.'/#person']];
            if($logo!=='')$org['logo']=['@type'=>'ImageObject','url'=>$logo];
            if(!empty($settings['sameAs']))$org['sameAs']=$settings['sameAs'];
            $graph[]=$org;
        }
        $website=['@type'=>'WebSite','@id'=>$origin.'/#website','url'=>$origin.'/','name'=>$brand,'inLanguage'=>$locale];
        if($person!=='')$website['publisher']=['@id'=>$origin.'/#organization'];
        $graph[]=$website;
        $webpage=['@type'=>!empty($settings['profilePage'])?'ProfilePage':'WebPage','@id'=>$canonical.'#webpage','url'=>$canonical,'name'=>$title,'description'=>$description,'inLanguage'=>$locale,'isPartOf'=>['@id'=>$origin.'/#website']];
        if($image!=='')$webpage['primaryImageOfPage']=['@type'=>'ImageObject','url'=>$image];
        if(!empty($settings['profilePage'])&&$person!=='')$webpage['mainEntity']=['@id'=>$origin.'/#person'];
        $publishedPaths=array_column($site['pages'],'path');$en=str_starts_with($locale,'en');$home=$en&&in_array('/en/',$publishedPaths,true)?'/en/':'/';
        if($page['path']!==$home){
            $crumbs=[['@type'=>'ListItem','position'=>1,'name'=>$en?'Home':'Startseite','item'=>$origin.$home]];
            $archive=Renderer::archivePath($locale);
            if($article&&in_array($archive,$publishedPaths,true))$crumbs[]=['@type'=>'ListItem','position'=>2,'name'=>'Blog','item'=>$origin.$archive];
            elseif(str_starts_with($page['path'],'/angebote/')&&$page['path']!=='/angebote/'&&in_array('/angebote/',$publishedPaths,true))$crumbs[]=['@type'=>'ListItem','position'=>2,'name'=>'Angebote','item'=>$origin.'/angebote/'];
            $crumbs[]=['@type'=>'ListItem','position'=>count($crumbs)+1,'name'=>self::plain($fields[$template['titleField']??'']??$page['title']),'item'=>$canonical];
            $graph[]=['@type'=>'BreadcrumbList','@id'=>$canonical.'#breadcrumb','itemListElement'=>$crumbs];
            $webpage['breadcrumb']=['@id'=>$canonical.'#breadcrumb'];
        }
        $graph[]=$webpage;
        if($article){
            $post=['@type'=>'BlogPosting','@id'=>$canonical.'#article','mainEntityOfPage'=>['@id'=>$canonical.'#webpage'],'headline'=>self::plain($fields[$template['titleField']??'']??$page['title']),'description'=>$description,'inLanguage'=>$locale];
            if($person!==''){$post['author']=['@type'=>'Person','@id'=>$origin.'/#person','name'=>$person,'url'=>$personUrl];$post['publisher']=['@id'=>$origin.'/#organization'];}
            if($image!=='')$post['image']=[$image];
            foreach(['datePublished'=>$page['publishedAt']??$template['date']??null,'dateModified'=>$page['updatedAt']??null] as $key=>$value){
                if($value)try{$post[$key]=(new \DateTimeImmutable($value))->format(DATE_ATOM);}catch(\Exception){}
            }
            $graph[]=$post;
        }
        $e=Renderer::escape(...);
        $head=SiteIcon::head($site).'<link rel="canonical" href="'.$e($canonical).'"><meta name="robots" content="'.$e($robots).'">';
        foreach(['og:type'=>$article?'article':'website','og:site_name'=>$brand,'og:title'=>$title,'og:description'=>$description,'og:url'=>$canonical,'og:locale'=>str_replace('-','_',$locale)] as $property=>$value)$head.='<meta property="'.$property.'" content="'.$e($value).'">';
        foreach(['twitter:card'=>$image!==''?'summary_large_image':'summary','twitter:title'=>$title,'twitter:description'=>$description] as $name=>$value)$head.='<meta name="'.$name.'" content="'.$e($value).'">';
        if($image!=='')$head.='<meta property="og:image" content="'.$e($image).'"><meta property="og:image:alt" content="'.$e(self::plain($fields[$template['titleField']??'']??$page['title'])).'"><meta name="twitter:image" content="'.$e($image).'">';
        if($person!==''&&$article)$head.='<meta name="author" content="'.$e($person).'">';
        $head.='<script type="application/ld+json">'.json_encode(['@context'=>'https://schema.org','@graph'=>$graph],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).'</script>';
        return compact('canonical','robots','title','description','image','locale','head');
    }
}
