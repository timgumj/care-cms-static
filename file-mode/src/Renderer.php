<?php
declare(strict_types=1);

namespace CareFile;

final class Renderer
{
    public const PRESENTATION_VERSION = 7;
    public const SHEETS = [
        '/assets/vita/care.css', '/assets/vita/pack-refinements.css', '/assets/vita/premium.css',
        '/assets/vita/clinical-system.css', '/assets/vita/vita.css', '/assets/vita/cms.css',
        '/assets/care-embeds.css', '/assets/file-site.css',
    ];

    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function archivePath(string $locale,?array $site=null): string
    {
        if($site!==null)return Languages::prefix($site,$locale).'blog/';
        return $locale === 'en-AT' ? '/en/blog/' : (Languages::code($locale)==='de'?'/blog/':'/'.Languages::code($locale).'/blog/');
    }

    public static function defaultMenu(string $lang,?array $site=null): array
    {
        $en = $lang === 'en';
        $home = $site?Languages::prefix($site,$lang):($en?'/en/':'/');
        $items = [];
        foreach ([$home=>($en?'Home':'Startseite'),$home.'about/'=>$en?'About':'Über uns',$home.'services/'=>$en?'Services':'Leistungen',
            $home.'blog/'=>'Blog',$home.'contact/'=>$en?'Contact':'Kontakt',$home.'planner/'=>$en?'Appointments':'Termine'] as $url=>$title) {
            $items[] = ['url'=>$url,'title'=>$title,'type'=>'page','new_tab'=>false,'button'=>false];
        }
        return $items;
    }

    /** Resolve homepage content by its route, even when the starter placeholder has another locale. */
    public static function homepagePage(array $page, array $site, bool $preview = false): array
    {
        if ($preview || !Languages::isHome($site,$page['path'])) return $page;
        $lang=SiteOptions::homeLanguage($site,$page['path']);
        if(count(SiteOptions::languages($site))===1)$page['locale']=Languages::locale($lang);
        if(($site['homepage']??'theme')==='posts'){
            unset($page['template'],$page['builderDocument'],$page['builderSources']);
            $page['kind']='archive';$page['content']='';$page['title']=$page['seoTitle']=$lang==='en'?'Latest articles':'Neueste Artikel';$page['description']='';
            return $page;
        }
        if(($site['homepage']??'theme')!=='static')return $page;
        if ($lang === null) return $page;
        $selected = $site['pages'][$site['home_'.$lang] ?? ''] ?? null;
        if (!$selected || isset($selected['trashedAt']) || $selected['kind'] !== 'page') return $page;
        // Keep the requested root URL; use the selected page's identity, locale, design and SEO.
        $selected['path'] = $page['path'];
        return $selected;
    }

    public function page(array $page, array $site, bool $preview = false): string
    {
        $site=Plugins::frontend($site);
        $page = self::homepagePage($page, $site, $preview);
        if (isset($page['template'])) return SitePublisher::page($page, $site, $preview);
        if(isset($page['builderDocument'])&&!isset($page['builderPreviewHtml']))$page['content']=PageBuilder::render($page['builderDocument'],$page['builderSources'],['__site'=>$site,'__locale'=>$page['locale']]+Fields::context($site,$page['category']??'',$page['fields']??[]));
        $english = Languages::code($page['locale'])==='en';
        $lang = Languages::code($page['locale']);
        $title = self::escape($page['seoTitle'] ?: $page['title']);
        $description = self::escape($page['description']);
        $canonical = self::escape($site['origin'].$page['path']);
        $sheets = '';
        foreach (self::SHEETS as $sheet) {
            $sheets .= '<link rel="stylesheet" href="'.Assets::url($sheet).'">';
        }

        $seo=Seo::data($page,$site,null,$preview);$title=self::escape($seo['title']);
        $alternates = '';
        if (!$preview && !empty($page['translationKey'])) {
            foreach ($site['pages'] as $translation) {
                if ($translation['translationKey'] === $page['translationKey']&&Languages::enabled($site,$translation['locale'])) {
                    $alternates .= '<link rel="alternate" hreflang="'.self::escape($translation['locale'])
                        .'" href="'.self::escape($site['origin'].$translation['path']).'">';
                }
            }
        }
        $home = Languages::prefix($site,$page['locale']);
        $nav = '';
        $paths = array_flip(array_column(array_filter($site['pages'],fn($p)=>Plugins::visible($site,$p)),'path'));
        foreach ($site['menus'][$lang] ?? self::defaultMenu($lang,$site) as $item) {
            $path = $item['url'];
            if ($item['type']==='page' && !isset($paths[$path])) continue;
            $nav .= '<a href="'.self::escape($path).'"'.($path === $page['path'] ? ' aria-current="page"' : '')
                .($item['new_tab']?' target="_blank" rel="noopener noreferrer"':'')
                .($item['button']?' class="cp-contact-link"':'').'>'.self::escape($item['title']).'</a>';
        }
        $other = $english ? '/' : '/en/';
        if (!empty($page['translationKey'])) {
            foreach ($site['pages'] as $translation) {
                if ($translation['translationKey'] === $page['translationKey'] && $translation['locale'] !== $page['locale']) {
                    $other = $translation['path'];
                    break;
                }
            }
        }
        $body = match ($page['kind']) {
            'booking' => $this->booking(Plugins::enabled($site,'booking')?($site['bookingUrl']??''):'', $english),
            'archive' => $this->archive($site,$page['locale'],$page['archiveNumber']??1,$page['archiveCategory']??''),
            'article' => $this->article($site,$page),
            default => $page['content'],
        };
        if (!$preview && $page['path']===$home && ($site['homepage']??'theme')==='posts') $body = $this->archive($site,$page['locale'],1);
        if(!$preview&&Plugins::enabled($site,'events')){
            if(!empty($page['eventArchive']))$body=\CarePlugin\Events\Plugin::listing($page,$site);
            elseif(Plugins::isEvent($page))$body='<main id="main" class="care-events">'.\CarePlugin\Events\Plugin::detail($page,$site).'</main>';
            if(Plugins::isEvent($page)||!empty($page['eventArchive']))$sheets.='<link rel="stylesheet" href="'.Assets::url('/assets/care-events.css').'">';
        }
        if (!$preview && $page['kind'] === 'page' && !empty($page['contactForm']) && Plugins::enabled($site,'forms') && !PublicDemo::enabled()) {
            $form = '<section class="vh-wrap care-contact-form">'.InquiryForm::markup($page['id'], $page['locale'], true).'</section>';
            $mainEnd = strripos($body, '</main>');
            $body = $mainEnd === false ? $body.$form : substr_replace($body, $form, $mainEnd, 0);
        }
        $alternate=Languages::alternate($site,$page);$other=$alternate['path']??'';
        $alternateLabel = $alternate?strtoupper(Languages::code($alternate['locale'])):'';
        $practice = self::escape(($site['headerNames'][$lang] ?? '') ?: $site['name']);
        $notice = $page['path'] === $home ? \CarePlugin\Announcements\Plugin::render($site,$lang) : '';
        $otherCode = strtolower($alternateLabel);
        $hasTranslation=false;
        foreach($site['pages'] as $candidate)if($candidate['path']===$other&&!isset($candidate['trashedAt'])&&str_starts_with($candidate['locale'],$otherCode))$hasTranslation=true;
        $menu = $nav.(count(SiteOptions::languages($site))>1&&$hasTranslation?'<a class="care-language" href="'.self::escape($other).'" hreflang="'.$otherCode.'" lang="'.$otherCode.'">'.$alternateLabel.'</a>':'');
        $header = '<div class="vh-header-shell"><header class="cp-header"><div class="cp-shell">'
            .'<a class="cp-brand" href="'.$home.'"><span>'.$practice.'<span class="cp-brand-sub">'
            .self::escape(($site['tagline']??'') ?: (Store::starterOf($site)==='vita'?($english?'Family practice':'Familienpraxis'):'')).'</span></span></a>'
            .'<nav class="care-site-navigation'.(($site['desktopMenu']??'inline')==='hamburger'?' vita-menu-collapsed':'').'" aria-label="'.($english?'Main navigation':'Hauptnavigation').'">'
            .'<div class="care-desktop-links">'.$menu.'</div><details class="care-mobile-navigation"><summary><span>'.($english?'Menu':'Menü').'</span>'
            .'<svg class="pack-icon" width="34" height="34" aria-hidden="true"><use href="/assets/admin-icons.svg#menu"></use></svg></summary>'
            .'<div class="vita-menu-drawer">'.$menu.'</div></details></nav></div></header></div>';
        $body=LayoutSets::body($site,$page,$body);
        $header=SiteLayout::markup($site,$page['locale'],'header',$page)??$header;
        $consent=['consent'=>Plugins::enabled($site,'cookie-consent')?($site['consent']??[]):[]];
        if(Consent::manualBlocking($consent))$body=Consent::markup($body,$page['locale']);
        $footer = str_replace(['[care:site-name]','[care:certifications]'],[self::escape($site['name']),''],$site['sharedFooters'][$lang] ?? $page['footer']);
        $footer=SiteLayout::markup($site,$page['locale'],'footer',$page)??$footer;
        if(!empty($page['globalLayout'])){$header='';$footer='';$notice='';}
        return Navigation::apply(MediaLocalization::markup(CareOptions::apply('<!doctype html><html lang="'.$lang.'"'.($lang==='ar'?' dir="rtl"':'').'><head><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<title>'.$title.'</title>'
            .'<meta name="description" content="'.$description.'">'
            .$seo['head'].((isset($page['builderDocument'])||($page['kind']==='article'&&(!empty($site['builderArticleTemplate'])||array_filter($site['categoryMeta']??[],static fn($m)=>!empty($m['template'])))))?'<script src="'.Assets::url('/assets/builder-motion.js').'" defer></script>':'').'<style data-care-shared-design>'.PageBuilder::designCss($site).'</style>'.($preview?'':Consent::head($consent,$page['locale'],$site['origin'])).Newsletter::head($site,$page,$preview).$alternates.$sheets.'<script src="'.Assets::url('/assets/vita/cms.js').'" defer></script>'.($notice!==''?'<link rel="stylesheet" href="/assets/announcements.css"><script src="/assets/file-announcements.js" defer></script>':'')
            .'</head><body class="pack-vita care-pack-vita'.($page['path']===$home?' is-home':'').'">'
            .$header.$notice.$this->contentLinks($body,$english).$this->contentLinks($footer,$english).(!$preview&&Store::starterOf($site)==='vita'?$this->shortcuts($english,$home):'').'</body></html>',$site,$preview),$site,$page['locale']),$site,$page);
    }

    public function notFound(array $site, string $path): string
    {
        $locale=Languages::atPath($site,$path);$language=Languages::code($locale);
        $english = $language === 'en';
        $home=Languages::prefix($site,$locale);
        $title = $english ? 'Page not found' : 'Seite nicht gefunden';
        $description = $english ? 'This page may have moved or been removed.' : 'Diese Seite wurde möglicherweise verschoben oder entfernt.';
        $link = $english ? 'Go to homepage' : 'Zur Startseite';
        $body = '<main id="main" class="vh-wrap care-not-found"><p class="care-not-found-code">404</p><h1>'.self::escape($title).'</h1><p>'.self::escape($description).'</p>'
            .'<a class="vh-button" href="'.$home.'">'.self::escape($link).'</a></main>';
        return $this->page(['id'=>'care-404','kind'=>'page','path'=>'/404/','locale'=>$locale,'title'=>$title,'seoTitle'=>'',
            'description'=>$description,'content'=>$body,'footer'=>'','seoIndexable'=>false],$site);
    }

    private function shortcuts(bool $english,?string $home=null): string
    {
        $prefix = $english?'/en/':'/';
        $html = '<nav class="care-shortcuts" aria-label="'.($english?'Practice shortcuts':'Praxis-Schnellzugriff').'">';
        foreach ([['planner/',$english?'Appointments':'Termine','calendar'],['contact/',$english?'Medication':'Medikamente','medication'],['contact/',$english?'Announcements':'Mitteilungen','notice']] as [$path,$label,$icon]) {
            $html .= '<a href="'.$prefix.$path.'"><svg class="pack-icon" aria-hidden="true" width="24" height="24"><use href="/assets/admin-icons.svg?v=5#'.$icon.'"/></svg><span>'.$label.'</span></a>';
        }
        return $html.'</nav>';
    }

    private function contentLinks(string $html, bool $english): string
    {
        return preg_replace_callback('~\bhref="(/booking/?(?:\?lang(?:=|&#0*61;|&#x0*3[dD];)(?:en|de))?|/en/articles/|/artikel/)"~',
            static function (array $match) use ($english): string {
                $path = html_entity_decode($match[1],ENT_QUOTES|ENT_HTML5,'UTF-8');
                $target = match ($path) {
                    '/en/articles/' => '/en/blog/',
                    '/artikel/' => '/blog/',
                    '/booking/?lang=en' => '/en/planner/',
                    '/booking/?lang=de' => '/planner/',
                    default => $english?'/en/planner/':'/planner/',
                };
                return 'href="'.$target.'"';
            },$html) ?? $html;
    }

    public static function announcement(array $notice, bool $english): string
    {
        if (empty($notice['enabled'])) return '';
        $title = self::escape($notice['title']);
        $label = self::escape($notice['link_label']);
        $text = self::escape($notice['text']);
        $popup = $notice['mode'] === 'popup';
        $action = $popup ? '<button type="button" class="practice-announcement__link" data-announcement-open aria-haspopup="dialog">'.$label.'</button>'
            : '<a class="practice-announcement__link" href="'.self::escape($notice['target']).'">'.$label.'</a>';
        $dialog = !$popup ? '' : '<dialog id="practice-announcement-dialog" class="practice-announcement-dialog" aria-labelledby="practice-announcement-heading"'.(!empty($notice['auto_open'])?' data-care-auto-open="'.substr(hash('sha256',json_encode($notice)),0,20).'"':'').'> '
            .'<form method="dialog"><button class="practice-announcement-dialog__close" aria-label="'.($english?'Close announcement':'Ankündigung schließen').'">×</button></form>'
            .'<h2 id="practice-announcement-heading">'.$title.'</h2><p class="practice-announcement-dialog__body">'.self::escape($notice['popup_text']).'</p></dialog>';
        return '<aside class="practice-announcement file-announcement" aria-label="'.$title.'"><p class="practice-announcement__label">'.$title
            .'</p><p class="practice-announcement__text">'.$text.'</p>'.$action.'</aside>'.$dialog;
    }

    private function booking(string $url, bool $english): string
    {
        $heading = $english ? 'Book an appointment' : 'Termin vereinbaren';
        $text = $english ? 'Choose a time through the practice’s booking service.' : 'Wählen Sie einen Termin über den Buchungsdienst der Praxis.';
        $button = $english ? 'Book online' : 'Termin online buchen';
        $action = $url === '' ? ($english?'Online booking is being set up.':'Die Online-Terminbuchung wird eingerichtet.')
            : '<a class="vh-button" rel="noopener noreferrer" href="'.self::escape($url).'">'.$button.'</a>';
        return '<main class="file-article vh-wrap"><h1>'.$heading.'</h1><p>'.$text.'</p>'.$action.'</main>';
    }

    private function article(array $site, array $page): string
    {
        if($layout=PageBuilder::article($page,$site,$page['content']))return $layout;
        $category = $site['categories'][$page['category']??''] ?? '';
        $image = empty($page['featuredImage']) ? '' : '<figure class="vh-article-cover"><img src="'.self::escape($page['featuredImage']).'" alt="'.self::escape($page['featuredAlt']??'').'"></figure>';
        return '<main class="file-article vh-wrap"><header class="vh-article-heading">'.($category!==''?'<span class="vita-category">'.self::escape($category).'</span>':'')
            .'<h1>'.self::escape($page['title']).'</h1><time datetime="'.self::escape($page['updatedAt']).'">'
            .self::escape(SiteOptions::formatDate($site,$page['updatedAt'],true)).'</time></header>'.$image.$page['content'].'</main>';
    }

    public static function articles(array $site, string $locale): array
    {
        $articles = array_filter($site['pages'], static fn(array $page) => $page['kind']==='article' && !Plugins::isEvent($page) && $page['locale']===$locale);
        uasort($articles, static fn(array $a, array $b) => strcmp($b['updatedAt'], $a['updatedAt']));
        return $articles;
    }

    public static function archiveNumberPath(string $locale,int $number,?array $site=null): string
    {
        return self::archivePath($locale,$site).($number>1?'page/'.$number.'/':'');
    }

    private function archive(array $site, string $locale,int $number,string $category=''): string
    {
        $articles = self::articles($site,$locale);
        if ($category!=='') {
            $in = array_merge([$category],Categories::descendants($site,$category));
            $articles = array_values(array_filter($articles,static fn(array $a):bool=>in_array($a['category']??'',$in,true)));
        }
        $limit = $category!=='' ? max(1,count($articles)) : ($site['posts_per_page']??9);
        $last = (int)ceil(count($articles)/$limit);
        $en = $locale==='en-AT';
        $heading = $category!=='' ? (SiteOptions::defaults($site)['categories'][$category]??'Blog') : 'Blog';
        $html = '<main class="file-article vh-wrap"><h1>'.self::escape($heading).'</h1><div class="file-blog-list">';
        foreach (array_slice($articles,($number-1)*$limit,$limit) as $article) {
            $html .= '<article><h2><a href="'.self::escape($article['path']).'">'.self::escape($article['title'])
                .'</a></h2><p>'.self::escape($article['description']).'</p></article>';
        }
        $html .= '</div>';
        if ($last>1) {
            $html .= '<nav class="file-archive-pagination" aria-label="'.($en?'Article pages':'Artikelseiten').'">';
            if ($number>1) $html .= '<a href="'.self::archiveNumberPath($locale,$number-1,$site).'">'.($en?'Previous page':'Vorherige Seite').'</a>';
            if ($number<$last) $html .= '<a href="'.self::archiveNumberPath($locale,$number+1,$site).'">'.($en?'Next page':'Nächste Seite').'</a>';
            $html .= '</nav>';
        }
        return $html.'</main>';
    }
}

