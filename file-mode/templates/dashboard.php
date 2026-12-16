<?php
use CareFile\Renderer as View;

/**
 * @var callable(string, string): string $t
 * @var array<string, mixed> $site
 * @var array<string, mixed> $live
 * @var array<int, int|float> $analytics
 */
$screenTitle = $t('Dashboard','Übersicht');
$content = array_filter($site['pages'], static fn(array $page): bool => in_array($page['kind'],['page','article'],true) && !isset($page['trashedAt']) && empty($page['autoDraft'])
    && $can(\CareFile\Access::contentFeature($page)) && \CareFile\Plugins::visible($site,$page));
$pages = count(array_filter($content, static fn(array $page): bool => $page['kind']==='page'));

$published = count(array_intersect_key($content,$live['pages']));
$publishedPercent = count($content) ? round($published/count($content)*100,1) : 0;
$stats = [
  ['published',$t('Published','Veröffentlicht'),$published],
  ['drafts',$t('Drafts','Entwürfe'),count($content)-$published],
  ['pages',$t('Pages','Seiten'),$pages],
  ['articles',$t('Articles','Artikel'),count($content)-$pages],
];
uasort($content,static fn(array $a,array $b): int => strcmp($b['updatedAt'],$a['updatedAt']));
$entries = array_slice($content,0,3);
$displayName = trim((string) ($_SESSION['displayName'] ?? ''));

require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content">
<div class="cms-dashboard">
  <div class="cms-overview-heading">
    <div class="cms-overview-title cms-dashboard-greeting">
      <h1><strong><?= $t('Welcome!','Willkommen!') ?></strong><span><?= View::escape($displayName) ?></span></h1>
    </div>
    <div><button type="button" class="cms-outline-button" data-care-guide-open><?= $t('Quick guide','Kurzanleitung') ?></button>
      <a class="cms-outline-button" href="<?= View::escape($homepageUrl) ?>" target="_blank" rel="noopener noreferrer"><?= $t('Visit site','Website ansehen') ?> <?= studioIcon('arrow-up-right') ?></a></div>
  </div>
  <?php require __DIR__.'/guide.php'; ?>
  <div class="cms-dashboard-top-row">
    <section class="cms-panel cms-dashboard-welcome" aria-labelledby="cms-dashboard-welcome">
      <header><h2 id="cms-dashboard-welcome"><?= $t('Welcome to Care CMS','Willkommen bei Care CMS') ?></h2></header>
      <div class="cms-dashboard-welcome-actions">
        <?php if ($can('pages')): ?><a href="/manage/pages/"><?= studioIcon('nav-pages') ?><span><?= $t('Manage pages','Seiten verwalten') ?></span></a><?php endif ?>
        <?php if ($can('articles')&&!$can('pages')): ?><a href="/manage/articles/"><?= studioIcon('nav-articles') ?><span><?= $t('Manage articles','Artikel verwalten') ?></span></a><?php endif ?>
        <?php if ($can('media')): ?><a href="/manage/library/"><?= studioIcon('nav-media') ?><span><?= $t('Manage images','Bilder verwalten') ?></span></a><?php endif ?>
        <?php if ($can('menus')): ?><a href="/manage/menus/"><?= studioIcon('nav-navigation') ?><span><?= $t('Manage menu','Menü verwalten') ?></span></a><?php endif ?>
      </div>
    </section>
    <?php if ($canCreatePage||$canCreateArticle): ?><section class="cms-panel cms-dashboard-compose" aria-labelledby="cms-dashboard-compose">
      <header><h2 id="cms-dashboard-compose"><?= $t('Add content','Inhalte erstellen') ?></h2></header>
      <div class="cms-dashboard-compose-actions">
        <?php if ($canCreatePage): ?><a class="is-primary" href="<?= $newPage ?>"><?= studioIcon('nav-pages') ?><span><?= $t('New page','Neue Seite') ?></span><?= studioIcon('arrow-right') ?></a><?php endif ?>
        <?php if ($canCreateArticle): ?>
          <a href="<?= $newArticle ?>"><?= studioIcon('nav-articles') ?><span><?= $t('New article','Neuer Artikel') ?></span><?= studioIcon('arrow-right') ?></a>
        <?php endif ?>
      </div>
    </section><?php endif ?>
  </div>
  <div class="cms-dashboard-bottom-row">
    <section class="cms-panel cms-dashboard-quick-info" aria-labelledby="cms-quick-info">
      <header>
        <h2 id="cms-quick-info"><?= $t('Quick info','Kurzübersicht') ?></h2>
        <div class="cms-dashboard-languages" aria-label="<?= $t('Content by language','Inhalte nach Sprache') ?>">
          <?php foreach(\CareFile\Languages::active($site) as $language): ?><span><b><?= strtoupper(\CareFile\Languages::code($language)) ?></b><?= count(array_filter($content,static fn($page)=>\CareFile\Languages::same($page['locale'],$language))) ?></span><?php endforeach ?>
        </div>
      </header>
      <div class="cms-dashboard-quick-info-body">
        <ul class="cms-dashboard-quick-info-list">
          <?php foreach ($stats as [$kind,$label,$number]): ?>
            <li class="is-<?= $kind ?>"><span><i aria-hidden="true"></i><?= View::escape($label) ?></span><strong><?= $number ?></strong></li>
          <?php endforeach ?>
        </ul>
        <div class="cms-dashboard-chart" role="img" aria-label="<?= View::escape($t('Published content','Veröffentlichte Inhalte')) ?>: <?= $publishedPercent ?>%">
          <svg viewBox="0 0 100 100" aria-hidden="true" focusable="false">
            <circle class="cms-dashboard-chart-track" cx="50" cy="50" r="40" pathLength="100"></circle>
            <circle class="cms-dashboard-chart-value" cx="50" cy="50" r="40" pathLength="100" stroke-dasharray="<?= number_format($publishedPercent,1,'.','') ?> <?= number_format(100-$publishedPercent,1,'.','') ?>"></circle>
          </svg>
          <span><strong><?= number_format($publishedPercent,0) ?>%</strong><small><?= $t('published','veröffentlicht') ?></small></span>
        </div>
      </div>
      </section>
    <section class="cms-panel cms-dashboard-activity" aria-labelledby="cms-activity">
      <header><h2 id="cms-activity"><?= $t('Recent activities','Letzte Aktivitäten') ?></h2><a href="/manage/pages/"><?= $t('View all','Alle anzeigen') ?> <?= studioIcon('arrow-right') ?></a></header>
      <div class="cms-dashboard-activity-list">
        <?php foreach ($entries as $page): ?>
          <a href="/manage/edit/<?= rawurlencode($page['id']) ?>/">
            <span class="cms-dashboard-activity-icon"><?= studioIcon($page['kind']==='article'?'nav-articles':'nav-pages') ?></span>
            <span class="cms-dashboard-activity-copy">
              <strong><?= View::escape($page['title']) ?></strong>
              <small><?= $page['kind']==='article'?$t('Article','Artikel'):$t('Page','Seite') ?> · <?= View::escape(\CareFile\SiteOptions::formatDate($site,$page['updatedAt'])) ?></small>
            </span>
          </a>
        <?php endforeach ?>
        <?php if (!$entries): ?><p class="cms-dashboard-empty"><?= $t('Nothing here yet.','Noch keine Einträge.') ?></p><?php endif ?>
      </div>
    </section>
  </div>
  <section class="cms-panel cms-dashboard-traffic" aria-labelledby="cms-traffic">
    <header class="cms-dashboard-traffic-heading">
      <h2 id="cms-traffic"><?= $t('Traffic','Besuche') ?></h2>
      <p><?= $t('Last 30 days · no cookies','30 Tage · ohne Cookies') ?></p>
    </header>
    <div class="cms-overview-stats cms-analytics-stats">
      <?php foreach ([$t('Views','Aufrufe'),$t('Active days','Aktive Tage'),$t('Unique pages','Einzigartige Seiten'),$t('Average per day','Ø pro Tag'),$t('Today','Heute')] as $i=>$label): ?>
        <div><span><?= $label ?></span><strong><?= $i===3?number_format($analytics[$i],1,$t('.',','),''):$analytics[$i] ?></strong></div>
          <?php endforeach ?>
    </div>
  </section>
  <?php require __DIR__.'/footer.php'; ?>
</div>
</main></body></html>

