<?php
use CareFile\Renderer as View;
$screenTitle = $t('Published releases','Veröffentlichungen');
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings"><h1><?= $screenTitle ?></h1>
<?php if ($status==='restored'): ?><p class="notice" role="status"><?= $t('Previous release restored. Drafts are still available in the editor.','Frühere Version wiederhergestellt. Entwürfe sind weiterhin im Editor verfügbar.') ?></p><?php endif ?>
<section class="cms-settings-panel">
<?php if ($can('restoreRelease')): ?><form method="post" action="/manage/restore/" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">
<label><?= $t('Release','Version') ?><select name="release" required>
<?php foreach ($releases as $release): ?><option value="<?= View::escape($release) ?>" <?= $release===$current?'selected':'' ?>><?= View::escape($release) ?><?= $release===$current?' (live)':'' ?></option><?php endforeach ?>
</select></label><button class="submit"><?= $t('Restore release','Version wiederherstellen') ?></button></form><?php else: ?><ul><?php foreach ($releases as $release): ?><li><?= View::escape($release) ?><?= $release===$current?' (live)':'' ?></li><?php endforeach ?></ul><?php endif ?>
</section></section><?php require __DIR__.'/footer.php'; ?></main></body></html>
