<?php
use CareFile\Renderer as View;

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
$groups = [
    [$t('Content','Inhalte'), [
        ['dashboard',$t('Dashboard','Übersicht'),'nav-dashboard','/manage/'],
        ['pages',$t('Pages','Seiten'),'nav-pages','/manage/pages/',[
            [$t('All pages','Alle Seiten'),'/manage/pages/'],[$t('Add page','Seite hinzufügen'),$newPage]
        ]],
        ['articles',$t('Articles','Artikel'),'nav-articles','/manage/articles/',[
            [$t('All articles','Alle Artikel'),'/manage/articles/'],[$t('Add article','Artikel hinzufügen'),$newArticle],...($admin?[[$t('Categories','Kategorien'),'/manage/categories/'],[$t('Custom fields','Eigene Felder'),'/manage/fields/'],[$t('Inquiries','Anfragen'),'/manage/inquiries/']]:[])
        ]],
        ['media',$t('Media','Medien'),'nav-media','/manage/library/',[[$t('Library','Mediathek'),'/manage/library/'],[$t('Add files','Dateien hinzufügen'),'/manage/library/#media-upload']]],
        ['announcements',$t('Announcements','Ankündigungen'),'nav-announcements','/manage/announcements/'],
        ['support','Support','info','/manage/support/'],
        ['trash',$t('Trash','Papierkorb'),'nav-trash','/manage/trash/'],
    ]],
    [$t('Practice','Praxis'), [
        ['booking',$t('Booking settings','Terminbuchung'),'nav-appointments','/manage/booking/'],
    ]],
    ['Website', [
        ['design','Design','nav-design','/manage/design/'],
        ['care-options','Care Options','nav-settings','/manage/care-options/'],
        ['menus',$t('Navigation menus','Menüs'),'nav-navigation','/manage/menus/'],
        ['integrations',$t('Integrations','Integrationen'),'nav-integrations','/manage/integrations/'],
        ['connect',$t('Connect frontend','Frontend verbinden'),'nav-integrations','/manage/connect/'],
        ['starter',$t('Starter pack','Starterpaket'),'nav-design','/manage/starter/'],
    ]],
    [$t('Administration','Verwaltung'), [
        ['accounts',$t('Accounts','Konten'),'nav-users','/manage/accounts/'],
        ['security',$t('Security','Sicherheit'),'lock','/manage/security/'],
        ['settings',$t('Settings','Einstellungen'),'nav-settings','/manage/settings/general/',[
            [$t('General','Allgemein'),'/manage/settings/general/'],[$t('Sign-in duration','Anmeldedauer'),'/manage/settings/sessions/'],[$t('Favicon / Website icon','Favicon / Website-Icon'),'/manage/settings/icon/'],[$t('Writing','Schreiben'),'/manage/settings/writing/'],[$t('Reading','Lesen'),'/manage/settings/reading/'],[$t('Add-ons','Erweiterungen'),'/manage/settings/add-ons/']
        ]],
        ['email',$t('Email','E-Mail'),'email','/manage/email/'],
        ['releases',$t('Published releases','Veröffentlichungen'),'download','/manage/releases/'],
        ['cache','Cache','nav-cache','/manage/cache/'],
    ]],
];
if(\CareFile\PageBuilder::enabled()&&($editingPermissions['design']||($editingPermissions['posts']??false))){foreach($groups[0][1] as &$item){if($item[0]==='pages'&&$editingPermissions['design']||$item[0]==='articles')$item[4][]=[$t('Layout library','Layout-Bibliothek'),'/manage/layouts/'];}unset($item);}
$deniedNav=['care-options','booking','design','menus','integrations','connect','starter','accounts','settings','email','releases','cache'];
if(!$admin&&!\CareFile\PublicDemo::enabled()){foreach($groups as &$navGroup)$navGroup[1]=array_values(array_filter($navGroup[1],static fn($item)=>!in_array($item[0],$deniedNav,true)));unset($navGroup);$groups=array_values(array_filter($groups,static fn($item)=>(bool)$item[1]));}
if(\CareFile\VisualPilot::enabled()&&!\CareFile\PageBuilder::enabled()&&!in_array(false,$editingPermissions,true))array_splice($groups[0][1],1,0,[['visual-pilot',$t('Visual studio · Test','Visuelles Studio · Test'),'layers','/manage/visual-pilot/']]);
foreach($groups as &$navGroup){$navGroup[1]=array_values(array_filter($navGroup[1],static fn($item)=>$item[0]!=='announcements'||\CareFile\Plugins::enabled($site,'announcements')));}unset($navGroup);
if(\CareFile\Plugins::enabled($site,'events'))array_splice($groups[0][1],3,0,[['events',$t('Events','Veranstaltungen'),'nav-appointments','/manage/events/',[[$t('All events','Alle Veranstaltungen'),'/manage/events/'],[$t('Add event','Veranstaltung erstellen'),'/manage/events/new/']]]]);
if($admin||\CareFile\PublicDemo::enabled())$groups[3][1][]=['plugins',$t('Plugins','Plugins'),'nav-integrations','/manage/plugins/'];
?>
<nav class="cms-toolbar" aria-label="<?= $t('Website administration','Website-Verwaltung') ?>">
  <div class="cms-toolbar-left">
    <button type="button" class="cms-mobile-sidebar-toggle" data-cms-sidebar-toggle aria-controls="cms-admin-sidebar" aria-expanded="false" aria-label="<?= $t('Navigation','Navigation') ?>"><?= studioIcon('menu') ?></button>
    <div class="cms-toolbar-brand"><span class="cms-mark" aria-hidden="true">C</span><span>Care Studio</span></div>
    <a href="<?= View::escape($homepageUrl) ?>" target="_blank" rel="noopener noreferrer"><?= studioIcon('arrow-up-right') ?><span><?= $t('Visit site','Website ansehen') ?></span></a>
    <?php if (\CareFile\Plugins::enabled($site,'announcements')): ?><a class="cms-toolbar-secondary" href="/manage/announcements/"><?= studioIcon('nav-announcements') ?><span><?= $t('News','Neuigkeiten') ?></span></a><?php endif ?>
    <details class="cms-toolbar-dropdown">
      <summary><?= studioIcon('plus') ?><?= $t('New','Neu') ?><span class="cms-chevron"><?= studioIcon('chevron-down') ?></span></summary>
      <div class="cms-toolbar-dropdown-panel">
        <a href="<?= $newPage ?>"><?= $t('Page','Seite') ?></a>
        <a href="<?= $newArticle ?>"><?= $t('Article','Artikel') ?></a>
        <a href="/manage/library/"><?= $t('Media','Medien') ?></a>
      </div>
    </details>
    <?php if ($admin): ?><a class="cms-toolbar-secondary" href="/manage/booking/"><?= studioIcon('calendar') ?><span><?= $t('Booking','Termine') ?></span></a><?php endif ?>
  </div>
  <div class="cms-toolbar-right">
    <div class="cms-toolbar-languages">
      <?php foreach (['de','en'] as $locale): ?>
      <a href="?<?= View::escape(http_build_query(array_merge($languageQuery,['_locale'=>$locale]))) ?>" target="_self" lang="<?= $locale ?>"<?= $language===$locale?' aria-current="true"':'' ?>><?= strtoupper($locale) ?></a>
      <?php endforeach ?>
    </div>
    <?php $accountId = $_SESSION['accountId']; $accountName = $_SESSION['displayName']; $accountAdmin = $admin; require __DIR__.'/account-menu.php'; ?>
  </div>
</nav>
<aside class="cms-custom-sidebar" id="cms-admin-sidebar">
  <nav class="cms-sidebar-nav" aria-label="<?= $t('Main administration navigation','Hauptnavigation Verwaltung') ?>">
    <?php foreach ($groups as [$group,$groupItems]): ?>
    <div class="cms-sidebar-group"><span class="cms-sidebar-label"><?= View::escape($group) ?></span>
      <?php foreach ($groupItems as $navItem):
        [$key,$label,$icon,$href] = $navItem;
        if (!\CareFile\PublicDemo::enabled() && !$admin && in_array($key,['booking','design','menus','integrations','accounts','settings','email','releases','cache'],true)) continue;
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

