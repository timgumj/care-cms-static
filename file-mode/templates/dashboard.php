<?php
use CareFile\Renderer as View;

$screenTitle = $t('Overview','Übersicht');
$content = array_filter($site['pages'], static fn(array $page): bool => in_array($page['kind'],['page','article'],true) && !isset($page['trashedAt']));
$pages = count(array_filter($content, static fn(array $page): bool => $page['kind']==='page'));
$german = count(array_filter($content, static fn(array $page): bool => $page['locale']==='de-AT'));
$published = count(array_intersect_key($content,$live['pages']));
$stats = [
  [$t('Pages','Seiten'),$pages,$t('Website pages','Website-Seiten')],
  [$t('Articles','Artikel'),count($content)-$pages,$t('Journal entries','Journal-Beiträge')],
  [$t('Published','Veröffentlicht'),$published,$t('Content items online','Inhalte online')],
  [$t('Drafts','Entwürfe'),count($content)-$published,$t('Not yet published','Noch nicht veröffentlicht')],
  ['DE',$german,$t('German content items','Deutsche Inhalte')],
  ['EN',count($content)-$german,$t('English content items','Englische Inhalte')],
  [$t('Total content','Inhalte gesamt'),count($content),$t('Pages and articles','Seiten und Artikel')],
  [$t('Content languages','Inhaltssprachen'),count(array_unique(array_column($content,'locale'))),$t('Languages with content','Sprachen mit Inhalten')],
];
uasort($content,static fn(array $a,array $b): int => strcmp($b['updatedAt'],$a['updatedAt']));
$entries = array_slice($content,0,5);

require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content">
<div class="cms-dashboard">
  <div class="cms-overview-heading">
    <div class="cms-overview-title"><h1><?= $screenTitle ?></h1><p><?= $t('Manage your website, content and practice.','Website, Inhalte und Praxis verwalten.') ?></p></div>
    <div><button type="button" class="cms-outline-button" data-care-guide-open><?= $t('Quick guide','Kurzanleitung') ?></button> <a class="cms-outline-button" href="<?= View::escape($homepageUrl) ?>" target="_blank" rel="noopener noreferrer"><?= $t('Visit site','Website ansehen') ?> <?= studioIcon('arrow-up-right') ?></a>
      <a class="cms-solid-button" href="<?= $newPage ?>">+ <?= $t('New page','Neue Seite') ?></a></div>
  </div>
  <?php require __DIR__.'/guide.php'; ?>
  <section class="cms-dashboard-band" aria-labelledby="cms-publishing">
    <h2 id="cms-publishing"><?= $t('Languages & publishing','Sprachen & Veröffentlichung') ?></h2>
    <div class="cms-overview-stats cms-publishing-stats">
      <?php foreach ($stats as [$label,$number,$detail]): ?><div><span><?= View::escape($label) ?></span><strong><?= $number ?></strong><small><?= View::escape($detail) ?></small></div><?php endforeach ?>
    </div>
  </section>
  <section class="cms-panel cms-dashboard-band" aria-labelledby="cms-page-views">
    <header class="cms-analytics-header">
      <h3 id="cms-page-views"><?= $t('Website analytics · Last 30 days','Website-Statistik · Letzte 30 Tage') ?></h3>
      <p class="cms-analytics-note"><?= $t('Counts public page requests, including repeat visits. No analytics cookies or visitor profiles.','Zählt öffentliche Seitenaufrufe einschließlich wiederholter Besuche. Ohne Analyse-Cookies oder Besucherprofile.') ?></p>
    </header>
    <div class="cms-overview-stats cms-analytics-stats">
      <?php foreach ([$t('Total views','Aufrufe insgesamt'),$t('Active days','Aktive Tage'),$t('Distinct pages viewed','Aufgerufene Seiten'),$t('Average per day','Durchschnitt pro Tag'),$t('Today','Heute')] as $i=>$label): ?>
      <div><span><?= $label ?></span><strong><?= $i===3?number_format($analytics[$i],1,$t('.',','),''):$analytics[$i] ?></strong></div>
      <?php endforeach ?>
    </div>
  </section>
  <div class="cms-dashboard-grid">
    <div class="cms-dashboard-column">
      <section class="cms-panel"><header><h3><?= $t('Recent content','Zuletzt bearbeitet') ?></h3><a href="/manage/pages/"><?= $t('View all pages','Alle Seiten') ?></a></header>
        <?php require __DIR__.'/content-table.php'; ?>
      </section>
    </div>
    <div class="cms-dashboard-column">
      <section class="cms-panel"><header><h3><?= $t('Quick links','Direktzugriff') ?></h3><?= studioIcon('link') ?></header>
        <div class="cms-quick-links">
          <a href="/manage/library/"><?= $t('Manage images','Bilder verwalten') ?><?= studioIcon('arrow-right') ?></a>
          <a href="/manage/announcements/"><?= $t('Post an announcement','Ankündigung erstellen') ?><?= studioIcon('arrow-right') ?></a>
          <?php if ($admin): ?><a href="/manage/menus/"><?= $t('Edit navigation menus','Menüs bearbeiten') ?><?= studioIcon('arrow-right') ?></a>
          <a href="/manage/booking/"><?= $t('Booking settings','Terminbuchung') ?><?= studioIcon('arrow-right') ?></a><?php endif ?>
        </div>
      </section>
    </div>
  </div>
  <?php require __DIR__.'/footer.php'; ?>
</div>
</main></body></html>

