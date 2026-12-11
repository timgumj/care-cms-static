<?php use CareFile\Renderer as View; ?>
<nav data-sveltekit-reload class="cms-toolbar" aria-label="<?= $t('Website administration','Website-Verwaltung') ?>">
  <div class="cms-toolbar-left">
    <div class="cms-toolbar-brand"><span class="cms-mark" aria-hidden="true">C</span><span>Care Studio</span></div>
    <a href="/manage/"><?= studioIcon('workspace') ?><span><?= $t('Dashboard','Übersicht') ?></span></a>
    <details class="cms-toolbar-dropdown"><summary><?= studioIcon('plus') ?><?= $t('New','Neu') ?><?= studioIcon('chevron-down') ?></summary>
      <div class="cms-toolbar-dropdown-panel">
        <a href="/manage/new/?kind=page"><?= $t('Page','Seite') ?></a>
        <a href="/manage/new/?kind=article"><?= $t('Article','Artikel') ?></a>
      <a href="/manage/library/#media-upload"><?= $t('Media','Medien') ?></a>
      </div>
    </details>
    <?php if ($edit): ?><a class="cms-toolbar-edit" href="<?= View::escape($edit) ?>"><?= studioIcon('edit') ?><span><?= $page['kind']==='article'?$t('Edit article','Artikel bearbeiten'):$t('Edit page','Seite bearbeiten') ?></span></a><?php endif ?>
  </div>
  <div class="cms-toolbar-right"><?php $accountId = $_SESSION['accountId']; $accountName = $account['name'] ?: $account['username']; $accountAdmin = $account['role']==='admin'; require __DIR__.'/account-menu.php'; ?></div>
</nav>
