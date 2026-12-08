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
<?php if ($status==='bulk'): ?><p class="notice" role="status"><?= (int)($_GET['count']??0) ?> <?= $t('items updated.','Einträge aktualisiert.') ?></p><?php endif ?>
<?php $isAdmin = ($_SESSION['userRole']??'')==='admin';
$bar = function(string $where) use ($t,$isAdmin): void { ?>
<div class="file-bulk-bar" data-bulk-bar>
  <input type="checkbox" data-bulk-all aria-label="<?= $t('Select all','Alle auswählen') ?>">
  <select name="bulk_<?= $where ?>" form="bulk-form" aria-label="<?= $t('Bulk actions','Sammelaktionen') ?>">
    <option value=""><?= $t('Bulk actions','Sammelaktionen') ?></option>
    <option value="restore"><?= $t('Restore','Wiederherstellen') ?></option>
    <?php if ($isAdmin): ?><option value="purge"><?= $t('Delete permanently','Endgültig löschen') ?></option><?php endif ?>
  </select>
  <button type="submit" form="bulk-form" name="apply" value="<?= $where ?>" class="file-bulk-apply"><?= $t('Apply','Anwenden') ?></button>
</div>
<?php };
if ($entries): ?>
<form id="bulk-form" method="post" action="/manage/bulk/" data-bulk-form data-confirm-purge="<?= $t('Permanently delete the selected items? This cannot be undone.','Ausgewählte Einträge endgültig löschen? Das kann nicht rückgängig gemacht werden.') ?>"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="source" value="trash"></form>
<?php $bar('top'); endif ?>
<?php foreach ($entries as $item): $action = '/manage/content/'.rawurlencode($item['id']).'/'; ?>
<article class="file-trash-row">
  <input type="checkbox" name="ids[]" value="<?= View::escape($item['id']) ?>" form="bulk-form" data-bulk-row aria-label="<?= $t('Select','Auswählen') ?> <?= View::escape($item['title']) ?>">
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
<?php if ($entries) $bar('bottom') ?></section><?php require __DIR__.'/footer.php'; ?></main></body></html>
</section></section><?php require __DIR__.'/footer.php'; ?></main></body></html>