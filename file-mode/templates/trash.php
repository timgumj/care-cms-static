<?php
use CareFile\Renderer as View;
/**
 * @var callable(string, string): string $t
 * @var array<string, array<string, mixed>> $entries
 * @var array<string, mixed> $site
 * @var string $status
 * @var string $token
 */
$screenTitle = $t('Trash','Papierkorb');
$canPurge = $can('purgeContent');
$canRestore = $can('restoreContent');
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
$total = count($entries);
$bar = function(string $where) use ($t,$canPurge,$canRestore,$total): void { ?>
<div class="file-bulk-bar" data-bulk-bar>
  <select name="bulk_<?= $where ?>" form="bulk-form" aria-label="<?= $t('Bulk actions','Sammelaktionen') ?>">
    <option value=""><?= $t('Bulk actions','Sammelaktionen') ?></option>
    <?php if ($canRestore): ?><option value="restore"><?= $t('Restore','Wiederherstellen') ?></option><?php endif ?>
    <?php if ($canPurge): ?><option value="purge"><?= $t('Delete permanently','Endgültig löschen') ?></option><?php endif ?>
  </select>
  <button type="submit" form="bulk-form" name="apply" value="<?= $where ?>" class="file-bulk-apply"><?= $t('Apply','Anwenden') ?></button>
  <div class="file-page-nav"><span class="file-page-count"><?= $total ?> <?= $total===1?$t('item','Eintrag'):$t('items','Einträge') ?></span></div>
</div>
<?php }; ?>
<main class="file-workspace-content file-content-list">
<div class="file-content-table-wrap">
  <div class="file-content-list-head"><h1><?= $screenTitle ?></h1></div>
  <?php if (in_array($status,['trash','restore','purge'],true)): ?>
  <p class="notice" role="status"><?= match ($status) {
      'trash'=>$t('Moved to Trash.','In den Papierkorb verschoben.'),
      'restore'=>$t('Content restored.','Inhalt wiederhergestellt.'),
      'purge'=>$t('Removed from Trash.','Aus dem Papierkorb entfernt.'),
  } ?></p><?php endif ?>
  <?php if ($status==='bulk'): ?><p class="notice" role="status"><?= (int)($_GET['count']??0) ?> <?= $t('items updated.','Einträge aktualisiert.') ?></p><?php endif ?>
  <?php if ($status==='bulk-none'): ?><p class="notice" role="status"><?= $t('Choose an action and select at least one item.','Aktion wählen und mindestens einen Eintrag auswählen.') ?></p><?php endif ?>
  <form id="bulk-form" method="post" action="/manage/bulk/" data-bulk-form data-confirm-purge="<?= View::escape($t('Permanently delete the selected items? This cannot be undone.','Ausgewählte Einträge endgültig löschen? Das kann nicht rückgängig gemacht werden.')) ?>"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="source" value="trash"></form>
  <?php $bar('top') ?>
  <div class="cms-table-scroll"><table class="cms-content-table file-content-datagrid care-data-table"><thead><tr>
    <th scope="col" class="file-check-col"><input type="checkbox" data-bulk-all aria-label="<?= $t('Select all','Alle auswählen') ?>"></th>
    <th scope="col"><?= $t('Title','Titel') ?></th>
    <th scope="col"><?= $t('URL path','URL-Pfad') ?></th>
    <th scope="col"><?= $t('Published','Veröffentlicht') ?></th>
    <th scope="col"><?= $t('Content language','Inhaltssprache') ?></th>
    <th scope="col"><?= $t('Updated','Aktualisiert') ?></th>
  </tr></thead><tbody>
  <?php foreach ($entries as $item): $action = '/manage/content/'.rawurlencode($item['id']).'/'; ?>
    <tr>
      <td class="file-check-col"><input type="checkbox" name="ids[]" value="<?= View::escape($item['id']) ?>" form="bulk-form" data-bulk-row aria-label="<?= $t('Select','Auswählen') ?> <?= View::escape($item['title']) ?>"></td>
      <td><div class="care-content-title"><span class="care-content-name"><?= View::escape($item['title']) ?></span> <span class="file-trash-type"><?= str_starts_with($item['category']??'','event-')?$t('Event','Veranstaltung'):($item['kind']==='article'?$t('Article','Artikel'):$t('Page','Seite')) ?></span>
        <nav class="care-content-actions care-row-actions" aria-label="<?= $t('Content actions','Inhaltsaktionen') ?>">
          <?php if ($canRestore): ?><form method="post" action="<?= $action ?>restore/"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><button type="submit"><?= $t('Restore','Wiederherstellen') ?></button></form><?php endif ?>
          <?php if ($canPurge): ?><form method="post" action="<?= $action ?>purge/" data-confirm="<?= View::escape($t('Permanently remove this item? This cannot be undone.','Diesen Inhalt endgültig entfernen? Das kann nicht rückgängig gemacht werden.')) ?>"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="confirmed" value="1"><button type="submit"><?= $t('Remove permanently','Endgültig entfernen') ?></button></form><?php endif ?>
        </nav></div></td>
      <td><?= View::escape($item['path']) ?></td>
      <td class="file-publication-col">—</td>
      <td><?= $item['locale']==='en-AT'?$t('English','Englisch'):$t('German','Deutsch') ?></td>
      <td><?= View::escape(\CareFile\SiteOptions::formatDate($site,$item['updatedAt'],true)) ?></td>
    </tr>
  <?php endforeach ?>
  <?php if (!$entries): ?><tr><td colspan="6"><?= $t('Trash is empty.','Der Papierkorb ist leer.') ?></td></tr><?php endif ?>
  </tbody></table></div>
  <?php $bar('bottom') ?>
</div><?php require __DIR__.'/footer.php'; ?></main></body></html>
