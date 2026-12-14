<?php
use CareFile\Access;
use CareFile\Renderer as View;
$canCreatePage = Access::canCreate($accessAccount,$workspace,'pages');
$canCreateArticle = Access::canCreate($accessAccount,$workspace,'articles');
$canUpload = $can('media')&&$can('uploadMedia');
?>
<nav data-sveltekit-reload class="cms-toolbar" aria-label="<?= $t('Website administration','Website-Verwaltung') ?>">
  <div class="cms-toolbar-left">
    <div class="cms-toolbar-brand"><span class="cms-mark" aria-hidden="true">C</span><span>Care Studio</span></div>
    <a href="/manage/"><?= studioIcon('workspace') ?><span><?= $t('Dashboard','Übersicht') ?></span></a>
    <?php if ($canCreatePage||$canCreateArticle||$canUpload): ?><details class="cms-toolbar-dropdown"><summary><?= studioIcon('plus') ?><?= $t('New','Neu') ?><?= studioIcon('chevron-down') ?></summary>
      <div class="cms-toolbar-dropdown-panel">
        <?php if ($canCreatePage): ?><a href="/manage/new/?kind=page"><?= $t('Page','Seite') ?></a><?php endif ?>
        <?php if ($canCreateArticle): ?><a href="/manage/new/?kind=article"><?= $t('Article','Artikel') ?></a><?php endif ?>
        <?php if ($canUpload): ?><a href="/manage/library/#media-upload"><?= $t('Media','Medien') ?></a><?php endif ?>
      </div>
    </details><?php endif ?>
    <?php if ($edit): ?><a class="cms-toolbar-edit" href="<?= View::escape($edit) ?>"><?= studioIcon('edit') ?><span><?= $page['kind']==='article'?$t('Edit article','Artikel bearbeiten'):$t('Edit page','Seite bearbeiten') ?></span></a><?php endif ?>
  </div>
  <div class="cms-toolbar-right"><?php $accountId = $_SESSION['accountId']; $accountName = $account['name'] ?: $account['username']; require __DIR__.'/account-menu.php'; ?></div>
</nav>
