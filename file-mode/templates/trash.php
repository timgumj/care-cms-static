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
  <span class="file-trash-bulk-select"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 9 7 7 7-7"/></svg><select name="bulk_<?= $where ?>" form="bulk-form" aria-label="<?= $t('Bulk actions','Sammelaktionen') ?>">
    <option value=""><?= $t('Bulk actions','Sammelaktionen') ?></option>
    <option value="restore"><?= $t('Restore','Wiederherstellen') ?></option>
    <?php if ($isAdmin): ?><option value="purge"><?= $t('Delete permanently','Endgültig löschen') ?></option><?php endif ?>
  </select></span>
  <button type="submit" form="bulk-form" name="apply" value="<?= $where ?>" class="file-bulk-apply"><?= $t('Apply','Anwenden') ?></button>
</div>
<?php };
if ($entries): ?>
<form id="bulk-form" method="post" action="/manage/bulk/" data-bulk-form data-confirm-purge="<?= $t('Permanently delete the selected items? This cannot be undone.','Ausgewählte Einträge endgültig löschen? Das kann nicht rückgängig gemacht werden.') ?>"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="source" value="trash"></form>
<?php $bar('top'); endif ?>
<?php foreach ($entries as $item): $action = '/manage/content/'.rawurlencode($item['id']).'/'; ?>
<article class="file-trash-row">
  <input type="checkbox" name="ids[]" value="<?= View::escape($item['id']) ?>" form="bulk-form" data-bulk-row aria-label="<?= $t('Select','Auswählen') ?> <?= View::escape($item['title']) ?>">
  <div class="file-trash-info"><h2><?= View::escape($item['title']) ?></h2><p><?= View::escape($item['path']) ?></p><small><?= str_starts_with($item['category']??'','event-')?$t('Event','Veranstaltung'):($item['kind']==='article'?$t('Article','Artikel'):$t('Page','Seite')) ?></small></div>
  <div class="file-trash-actions">
    <form method="post" action="<?= $action ?>restore/"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><button type="submit" class="file-trash-action"><?= $t('Restore','Wiederherstellen') ?></button></form>
    <?php if ($isAdmin): ?><form method="post" action="<?= $action ?>purge/" data-confirm="<?= View::escape($t('Permanently remove this item? This cannot be undone.','Diesen Inhalt endgültig entfernen? Das kann nicht rückgängig gemacht werden.')) ?>"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="confirmed" value="1"><button type="submit" class="file-trash-action file-trash-permanent"><?= $t('Remove permanently','Endgültig entfernen') ?></button></form><?php endif ?>
  </div>
</article>
<?php endforeach ?>
<?php if ($entries) $bar('bottom') ?>
</section></section><?php require __DIR__.'/footer.php'; ?></main></body></html>
