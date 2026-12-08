<?php
$screenTitle=$t('Image links & replacements','Bildlinks & Ersetzungen');require __DIR__.'/head.php';require __DIR__.'/chrome.php';
$esc=\CareFile\Renderer::escape(...);
$options=static function(array $files,string $selected='')use($esc):string{$html='<option value="">—</option>';foreach($files as $src=>$file){if($file['type']!=='image')continue;$label=(!empty($file['metadata']['legacyOnly'])?'[Legacy] ':'').($file['metadata']['title']??$file['name']);$html.='<option value="'.$esc($src).'"'.($src===$selected?' selected':'').'>'.$esc($label).'</option>';}return $html;};
?>
<main class="file-workspace-content"><div class="auth-card media-links-page">
<h1><?= $esc($screenTitle) ?></h1>
<p><?= $t('New uploads keep their own permanent addresses. Changing one page does not change any other page. Use the shared replacement below only when you want to replace the image everywhere.','Neue Uploads behalten ihre eigenen dauerhaften Adressen. Ein Bildwechsel auf einer Seite ändert keine andere Seite. Verwende die gemeinsame Ersetzung nur, wenn das Bild überall ersetzt werden soll.') ?></p>
<p><a href="/manage/library/"><?= $t('Back to media library','Zurück zur Mediathek') ?></a></p>
<?php if($error): ?><p role="alert"><?= $esc($error) ?></p><?php endif ?>
<?php if(($_GET['status']??'')==='saved'): ?><p role="status"><?= $t('Saved. Published pages and old image links have been updated.','Gespeichert. Veröffentlichte Seiten und alte Bildlinks wurden aktualisiert.') ?></p><?php endif ?>
<section><h2><?= $t('Replace an image everywhere','Ein Bild überall ersetzen') ?></h2>
<p><?= $t('Upload the new photo in the library first. This updates pages, drafts, social preview images and old links. The previous file remains available for saved releases.','Lade das neue Foto zuerst in die Mediathek. Die Ersetzung aktualisiert Seiten, Entwürfe, Vorschaubilder und alte Links. Die vorherige Datei bleibt für gespeicherte Versionen erhalten.') ?></p>
<form method="post"><input type="hidden" name="_token" value="<?= $esc($token) ?>"><input type="hidden" name="operation" value="replace">
<label><?= $t('Current image','Bisheriges Bild') ?><select name="source" required><?= $options($allFiles,$_GET['source']??'') ?></select></label>
<label><?= $t('New image from library','Neues Bild aus der Mediathek') ?><select name="target" required><?= $options($activeFiles) ?></select></label>
<button type="submit"><?= $t('Replace everywhere and preserve old links','Überall ersetzen und alte Links erhalten') ?></button></form></section>
<section><h2><?= $t('Old WordPress image addresses','Alte WordPress-Bildadressen') ?></h2>
<p><?= $t('These are routing rules, not WordPress folders. Map a known old address to a suitable replacement, or explicitly retire an address with status 410.','Dies sind Weiterleitungsregeln, keine WordPress-Ordner. Weise eine bekannte alte Adresse einem passenden Ersatz zu oder entferne eine Adresse ausdrücklich mit Status 410.') ?></p>
<form method="post"><input type="hidden" name="_token" value="<?= $esc($token) ?>">
<label><?= $t('Old image URL or path','Alte Bild-URL oder Pfad') ?><input name="old" list="legacy-image-links" required placeholder="/wp-content/uploads/2023/12/photo.jpg" maxlength="1200"></label>
<datalist id="legacy-image-links"><?php foreach($routes as $old=>$target)if(\CareFile\MediaRoutes::legacy($old)): ?><option value="<?= $esc($old) ?>"><?php endif ?></datalist>
<label><?= $t('Replacement from the library','Ersatz aus der Mediathek') ?><select name="target"><?= $options($activeFiles) ?></select></label>
<div class="media-links-actions"><button type="submit" name="operation" value="map"><?= $t('Save redirect','Weiterleitung speichern') ?></button><button type="submit" name="operation" value="retire" class="media-links-secondary"><?= $t('Retire this old address (410)','Diese alte Adresse entfernen (410)') ?></button></div></form></section>
<details><summary><?= $t('Existing redirects','Vorhandene Weiterleitungen') ?> · <?= count($routes) ?></summary><div class="media-links-table"><table><thead><tr><th><?= $t('Old address','Alte Adresse') ?></th><th><?= $t('Current destination','Aktuelles Ziel') ?></th></tr></thead><tbody><?php foreach($routes as $old=>$target): ?><tr><td><?= $esc($old) ?></td><td><?= $target===null?'410 Gone':$esc($target) ?></td></tr><?php endforeach ?></tbody></table></div></details>
</div><?php require __DIR__.'/footer.php'; ?></main></body></html>
