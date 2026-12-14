<?php
use CareFile\Renderer as View;
$active='settings';$section='icon';$screenTitle=$t('Website icon','Website-Icon');require __DIR__.'/head.php';require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content care-admin-screen care-settings-screen"><div class="care-admin-shell site-icon-settings">
<header class="care-admin-heading"><div><h1><?= View::escape($screenTitle) ?></h1><p><?= $t('Choose the image visitors see in their browser tabs.','Wählen Sie das Bild, das Besucher in ihren Browser-Tabs sehen.') ?></p></div></header>
<?php require __DIR__.'/settings-nav.php'; ?>
<?php if($status==='saved'): ?><p role="status"><?= $t('Website icon published on all pages.','Website-Icon auf allen Seiten veröffentlicht.') ?></p><?php endif ?>
<section class="care-admin-card"><h2><?= $t('Upload and crop','Hochladen und zuschneiden') ?></h2>
<p><?= $t('Choose a square image of at least 512 × 512 pixels for a clear icon at small sizes.','Wählen Sie ein quadratisches Bild mit mindestens 512 × 512 Pixeln, damit das Icon auch klein erkennbar ist.') ?></p>
<form data-site-icon-form enctype="multipart/form-data" method="post">
<input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= (int)$site['configVersion'] ?>">
<?php if(!empty($site['favicon'])): ?><div class="site-icon-current"><span><?= $t('Current icon','Aktuelles Icon') ?></span><img src="<?= View::escape($site['favicon']) ?>" width="48" height="48" alt="<?= $t('Current website icon','Aktuelles Website-Icon') ?>"></div><?php endif ?>
<label for="site-icon-file"><?= $t('Upload image · PNG, JPG or WebP (up to 25 MB)','Bild hochladen · PNG, JPG oder WebP (bis 25 MB)') ?></label>
<input id="site-icon-file" type="file" accept="image/png,image/jpeg,image/webp">
<div data-icon-editor hidden><div class="site-icon-crop-layout"><canvas width="512" height="512" data-icon-canvas aria-label="<?= $t('Square crop preview','Vorschau des quadratischen Ausschnitts') ?>"></canvas><div class="site-icon-controls">
<label><?= $t('Zoom','Zoom') ?><input data-icon-zoom type="range" min="1" max="4" value="1" step="0.01"></label>
<label><?= $t('Horizontal position','Horizontale Position') ?><input data-icon-x type="range" min="0" max="100" value="50"></label>
<label><?= $t('Vertical position','Vertikale Position') ?><input data-icon-y type="range" min="0" max="100" value="50"></label>
<button type="button" data-icon-reset><?= $t('Reset crop','Ausschnitt zurücksetzen') ?></button>
<p><?= $t('Browser-tab preview','Vorschau im Browser-Tab') ?></p><div class="site-icon-tab-preview"><canvas width="32" height="32" data-icon-small></canvas><span><?= View::escape($site['name']??'Website') ?></span></div>
</div></div></div>
<p><?= $t('Automatically creates 16, 32, 48, 96 and 512 px browser icons, an ICO file and a 180 px Apple touch icon.','Erstellt automatisch Browser-Icons mit 16, 32, 48, 96 und 512 px, eine ICO-Datei und ein Apple-Touch-Icon mit 180 px.') ?></p>
<p data-icon-message role="status" aria-live="polite"></p>
<div class="site-icon-actions"><button type="submit" name="action" value="save" data-icon-save disabled><?= $t('Save and publish icon','Icon speichern und veröffentlichen') ?></button>
<?php if(!empty($site['favicon'])): ?><button type="submit" name="action" value="remove" class="site-icon-remove"><?= $t('Remove icon','Icon entfernen') ?></button><?php endif ?></div>
<noscript><?= $t('Enable JavaScript to crop and upload the icon.','Aktiviere JavaScript, um das Icon zuzuschneiden und hochzuladen.') ?></noscript>
</form></section></div><?php require __DIR__.'/footer.php'; ?></main></body></html>
