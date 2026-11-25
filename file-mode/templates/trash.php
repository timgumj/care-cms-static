<?php
use CareFile\Renderer as View;
$screenTitle = $t('Trash','Papierkorb');
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings">
<h1><?= $screenTitle ?></h1>
<?php if (in_array($status,['trash','restore','purge'],true)): ?>
<p class="notice" role="status"><?= match ($status) {
    'trash'=>$t('Moved to Trash.','In den Papierkorb verschoben.'),
    'restore'=>$t('Content restored.','Inhalt wiederhergestellt.'),
    'purge'=>$t('Removed from Trash.','Aus dem Papierkorb entfernt.'),
} ?></p><?php endif ?>
<section class="cms-settings-panel">
<?php if (!$entries): ?><p><?= $t('Trash is empty.','Der Papierkorb ist leer.') ?></p><?php endif ?>
<?php foreach ($entries as $item): $action = '/manage/content/'.rawurlencode($item['id']).'/'; ?>
<article class="file-trash-row">
  <div><h2><?= View::escape($item['title']) ?></h2><p><?= View::escape($item['path']) ?></p></div>
  <form method="post" action="<?= $action ?>restore/"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><button class="cms-outline-button"><?= $t('Restore','Wiederherstellen') ?></button></form>
  <?php if(($_SESSION['userRole']??'')==='admin'): ?><details><summary><?= $t('Remove permanently','Endgültig entfernen') ?></summary>
    <form method="post" action="<?= $action ?>purge/" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">
      <p><?= $t('This removes the item from the editor. Existing archived backups may still contain it.','Der Inhalt wird aus dem Editor entfernt. Vorhandene Sicherungen können ihn weiterhin enthalten.') ?></p>
      <label class="file-check"><input type="checkbox" name="confirmed" value="1" required><?= $t('Confirm removal','Entfernen bestätigen') ?></label>
      <button class="submit"><?= $t('Remove permanently','Endgültig entfernen') ?></button>
    </form>
  </details><?php endif ?>
</article>
<?php endforeach ?>
</section></section></main></body></html>
