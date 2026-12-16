<?php
use CareFile\Renderer as View;
use CareFile\Access;

/**
 * @var callable(string, string): string $t
 * @var string $view
 * @var string $language
 * @var array<string, mixed> $languageQuery
 * @var array<string, bool> $editingPermissions
 */
$site??=careFileStore()->workspace();

$active = $active ?? $view;
$admin = ($_SESSION['userRole'] ?? '') === 'admin';
$packageSite = isset($site['packageVersion']);
$homepageUrl = $packageSite ? \CareFile\SitePackage::frontend().'/' : '/';
$newPage = '/manage/new/?kind=page';
$newArticle = '/manage/new/?kind=article';
$canCreatePage = Access::canCreate($accessAccount,$site,'pages');
$canCreateArticle = Access::canCreate($accessAccount,$site,'articles');
$canCreateEvent = Access::canCreate($accessAccount,$site,'events');
$groups = [
    [$t('Content','Inhalte'), [
        ['dashboard',$t('Dashboard','Übersicht'),'nav-dashboard','/manage/'],
        ['pages',$t('Pages','Seiten'),'nav-pages','/manage/pages/',[
            [$t('All pages','Alle Seiten'),'/manage/pages/'],[$t('Add page','Seite hinzufügen'),$newPage]
        ]],
        ['articles',$t('Articles','Artikel'),'nav-articles','/manage/articles/',[
            [$t('All articles','Alle Artikel'),'/manage/articles/'],[$t('Add article','Artikel hinzufügen'),$newArticle],[$t('Categories','Kategorien'),'/manage/categories/']
        ]],
        ['fields',$t('Content details','Inhaltsangaben'),'sliders','/manage/fields/'],
        ['media',$t('Media','Medien'),'nav-media','/manage/library/',[[$t('Library','Mediathek'),'/manage/library/'],[$t('Add files','Dateien hinzufügen'),'/manage/library/#media-upload']]],
        ['support',$t('Support','Support'),'info','/manage/support/'],
        ['trash',$t('Trash','Papierkorb'),'nav-trash','/manage/trash/'],
    ]],
    [$t('Website','Website'), [
        ['site-layouts',$t('Site layouts','Website-Layouts'),'layers','/manage/site-layouts/'],
        ['design',$t('Design','Design'),'nav-design','/manage/design/'],
        ['care-options',$t('Care Options','Care Optionen'),'nav-settings','/manage/care-options/'],
        ['menus',$t('Menu','Menü'),'nav-navigation','/manage/menus/'],
        ['starter',$t('Starter pack','Starterpaket'),'nav-design','/manage/starter/'],
        ['plugins',$t('Plugins','Plugins'),'nav-integrations','/manage/plugins/'],
    ]],
    [$t('Administration','Verwaltung'), [
        ['accounts',$t('Accounts','Konten'),'nav-users','/manage/accounts/'],
        ['team-access',$t('Team access','Teamzugriff'),'lock','/manage/team-access/'],
        ['security',$t('Security','Sicherheit'),'lock','/manage/security/'],
        ['settings',$t('Settings','Einstellungen'),'nav-settings','/manage/settings/general/',[
            [$t('General','Allgemein'),'/manage/settings/general/'],[$t('Reading','Lesen'),'/manage/settings/reading/'],[$t('Writing','Schreiben'),'/manage/settings/writing/'],[$t('Website icon','Website-Icon'),'/manage/settings/icon/'],[$t('Sign-in duration','Anmeldedauer'),'/manage/settings/sessions/']
        ]],
        ['releases',$t('Published releases','Veröffentlichungen'),'download','/manage/releases/'],
        ['cache',$t('Cache','Cache'),'nav-cache','/manage/cache/'],
    ]],
];
if(\CareFile\Plugins::enabled($site,'multilingual'))$groups[1][1][]=['languages',$t('Website languages','Website-Sprachen'),'languages','/manage/languages/'];
if(\CareFile\PageBuilder::enabled()&&($editingPermissions['design']||($editingPermissions['posts']??false))){foreach($groups[0][1] as &$item){if($item[0]==='pages'&&$editingPermissions['design']||$item[0]==='articles')$item[4][]=[$t('Layout library','Layout-Bibliothek'),'/manage/layouts/'];}unset($item);}
if(\CareFile\VisualPilot::enabled()&&!\CareFile\PageBuilder::enabled()&&!in_array(false,$editingPermissions,true))array_splice($groups[0][1],1,0,[['visual-pilot',$t('Visual studio · Test','Visuelles Studio · Test'),'layers','/manage/visual-pilot/']]);
if(\CareFile\Plugins::enabled($site,'events'))array_splice($groups[0][1],3,0,[['events',$t('Events','Veranstaltungen'),'nav-appointments','/manage/events/',[[$t('All events','Alle Veranstaltungen'),'/manage/events/'],[$t('Add event','Veranstaltung erstellen'),'/manage/events/new/']]]]);
if(\CareFile\Plugins::enabled($site,'announcements'))$groups[0][1][]=['announcements',$t('Announcements','Ankündigungen'),'nav-announcements','/manage/announcements/'];
$showLink = static function(string $link) use ($can,$accessAccount,$canCreatePage,$canCreateArticle,$canCreateEvent): bool {
    if (\CareFile\PublicDemo::blocked($link)) return true;
    $path = (string)parse_url($link,PHP_URL_PATH);
    if ($path==='/manage/new/') return str_contains($link,'kind=article')?$canCreateArticle:$canCreatePage;
    if ($path==='/manage/events/new/') return $canCreateEvent;
    if ($path==='/manage/site-layouts/') return \CareFile\PageBuilder::enabled()&&$can('siteDesign')&&$can('editor:design')&&$can('editor:shared')&&$can('workspace:globalStyles');
    if ($path==='/manage/plugins/') return Access::canOpenPlugins($accessAccount);
    if (str_ends_with($link,'#media-upload')) return $can('media')&&$can('uploadMedia');
    $feature = Access::route($path);
    return $feature===null||$can($feature);
};
foreach ($groups as &$navGroup) {
    foreach ($navGroup[1] as &$item) {
        $item[4] = array_values(array_filter($item[4]??[],static fn(array $child): bool => $showLink($child[1])));
        if ($item[0]==='settings'&&!$showLink($item[3])&&$item[4]) $item[3]=$item[4][0][1];
    }
    unset($item);
    $navGroup[1] = array_values(array_filter($navGroup[1],static fn(array $item): bool => $item[3]===null||$showLink($item[3])));
}
unset($navGroup);
$groups = array_values(array_filter($groups,static fn(array $group): bool => (bool)$group[1]));
?>
<nav class="cms-toolbar" aria-label="<?= $t('Website administration','Website-Verwaltung') ?>">
  <div class="cms-toolbar-left">
    <button type="button" class="cms-mobile-sidebar-toggle" data-cms-sidebar-toggle aria-controls="cms-admin-sidebar" aria-expanded="false" aria-label="<?= $t('Navigation','Navigation') ?>"><?= studioIcon('menu') ?></button>
    <div class="cms-toolbar-brand"><span class="cms-mark" aria-hidden="true">C</span><span>Care Studio</span></div>
    <a aria-label="<?= $t('Visit site','Website ansehen') ?>" href="<?= View::escape($homepageUrl) ?>" target="_blank" rel="noopener noreferrer"><?= studioIcon('arrow-up-right') ?><span><?= $t('Visit site','Website ansehen') ?></span></a>
    <?php if ($canCreatePage||$canCreateArticle||($can('media')&&$can('uploadMedia'))): ?><details class="cms-toolbar-dropdown">
      <summary aria-label="<?= $t('New','Neu') ?>"><?= studioIcon('plus') ?><span class="cms-toolbar-label"><?= $t('New','Neu') ?></span><span class="cms-chevron"><?= studioIcon('chevron-down') ?></span></summary>
      <div class="cms-toolbar-dropdown-panel">
        <?php if ($canCreatePage): ?><a href="<?= $newPage ?>"><?= $t('Page','Seite') ?></a><?php endif ?>
        <?php if ($canCreateArticle): ?><a href="<?= $newArticle ?>"><?= $t('Article','Artikel') ?></a><?php endif ?>
        <?php if ($can('media')&&$can('uploadMedia')): ?><a href="/manage/library/#media-upload"><?= $t('Media','Medien') ?></a><?php endif ?>
      </div>
    </details><?php endif ?>
  </div>
  <div class="cms-toolbar-right">
    <div class="cms-toolbar-languages"><details>
      <summary aria-label="<?= $t('Interface language','Sprache der Oberfläche') ?>"><bdi><?= View::escape(\App\Service\AdminTranslations::LANGUAGES[$language]) ?></bdi></summary>
      <div class="care-language-menu">
      <?php foreach (\App\Service\AdminTranslations::LANGUAGES as $locale=>$name): ?>
      <a href="?<?= View::escape(http_build_query(array_merge($languageQuery,['_locale'=>$locale]))) ?>" lang="<?= $locale ?>"<?= $language===$locale?' aria-current="true"':'' ?>><bdi><?= View::escape($name) ?></bdi></a>
      <?php endforeach ?></div>
    </details></div>
    <?php $accountId = $_SESSION['accountId']; $accountName = $_SESSION['displayName']; require __DIR__.'/account-menu.php'; ?>
  </div>
</nav>
<aside class="cms-custom-sidebar" id="cms-admin-sidebar">
  <nav class="cms-sidebar-nav" aria-label="<?= $t('Main administration navigation','Hauptnavigation Verwaltung') ?>">
    <?php foreach ($groups as [$group,$groupItems]): ?>
    <div class="cms-sidebar-group"><span class="cms-sidebar-label"><?= View::escape($group) ?></span>
      <?php foreach ($groupItems as $navItem):
        [$key,$label,$icon,$href] = $navItem;
        $children = $navItem[4] ?? [];
        $selected = $key === $active;
        $name = View::escape($label);
      ?>
      <div class="cms-sidebar-item<?= $selected?' is-active':'' ?><?= $selected && $children?' is-inline-open':'' ?>"<?= $children?' data-sidebar-parent':'' ?>>
        <div class="cms-sidebar-item-row">
          <?php if ($href!==null&&\CareFile\PublicDemo::blocked($href)): ?><a class="cms-sidebar-link" href="<?= View::escape($href) ?>" title="Admin Only"><?= studioIcon($icon) ?><span><?= $name ?></span><small class="care-admin-only">Admin Only</small></a>
          <?php elseif ($href === null): ?>
          <span class="cms-sidebar-link file-sidebar-pending" title="<?= $name ?> · <?= $t('Not yet available in the file-based pilot','Im dateibasierten Pilotprojekt noch nicht verfügbar') ?>" aria-disabled="true"><?= studioIcon($icon) ?><span><?= $name ?></span></span>
          <?php else: ?>
          <a class="cms-sidebar-link<?= $selected?' is-active':'' ?>" href="<?= View::escape($href) ?>" title="<?= $name ?>"<?= $selected?' aria-current="page"':'' ?>><?= studioIcon($icon) ?><span><?= $name ?></span></a>
          <?php endif ?>
          <?php if ($children): ?>
          <button type="button" data-submenu-toggle aria-controls="cms-sub-<?= $key ?>" aria-expanded="<?= $selected?'true':'false' ?>" aria-label="<?= $name ?> <?= $t('shortcuts','Verknüpfungen') ?>"><?= studioIcon('chevron-down') ?></button>
          <?php endif ?>
        </div>
        <?php if ($children): ?>
        <ul class="cms-sidebar-submenu" id="cms-sub-<?= $key ?>" aria-label="<?= $name ?>">
          <?php foreach ($children as [$child,$link]): ?><li><a href="<?= View::escape($link) ?>"><?= View::escape($child) ?></a></li><?php endforeach ?>
        </ul>
        <?php endif ?>
      </div>
      <?php endforeach ?>
    </div>
    <?php endforeach ?>
  </nav>
  <div class="cms-sidebar-footer">
    <button type="button" class="cms-sidebar-collapse" data-sidebar-collapse
        data-collapse-label="<?= $t('Collapse navigation','Navigation einklappen') ?>"
        data-expand-label="<?= $t('Expand navigation','Navigation ausklappen') ?>" aria-expanded="true">
      <span class="cms-sidebar-collapse-icon"><?= studioIcon('arrow-left') ?></span><span class="cms-sidebar-collapse-label"><?= $t('Collapse menu','Menü einklappen') ?></span>
    </button>
    <div class="cms-sidebar-bottom"><span>Care CMS</span></div>
  </div>
</aside>

