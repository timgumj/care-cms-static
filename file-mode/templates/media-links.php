<?php
/**
 * @var callable(string, string): string $t
 * @var string $token
 * @var string $error
 * @var array<string, array<string, mixed>> $allFiles
 * @var array<string, array<string, mixed>> $activeFiles
 * @var array<string, string|null> $routes
 */
$active='media';$screenTitle=$t('Image links & replacements','Bildlinks & Ersetzungen');require __DIR__.'/head.php';require __DIR__.'/chrome.php';
$esc=\CareFile\Renderer::escape(...);
$options=static function(array $files,string $selected='')use($esc):string{$html='<option value="">—</option>';foreach($files as $src=>$file){if($file['type']!=='image')continue;$label=(!empty($file['metadata']['legacyOnly'])?'[Legacy] ':'').($file['metadata']['title']??$file['name']);$html.='<option value="'.$esc($src).'"'.($src===$selected?' selected':'').'>'.$esc($label).'</option>';}return $html;};
?>
<main class="file-workspace-content care-admin-screen care-media-tools-screen"><div class="care-admin-shell">
  <a class="care-admin-back" href="/manage/library/"><?= $t('Back to media library','Zurück zur Mediathek') ?></a>
  <header class="care-admin-heading"><div><h1><?= $esc($screenTitle) ?></h1>
    <p><?= $t('Replace images across your website or manage old image links.','Ersetzen Sie Bilder auf Ihrer Website oder verwalten Sie alte Bildlinks.') ?></p>
  </div></header>
  <?php if($error): ?><p class="notice error" role="alert"><?= $esc($error) ?></p><?php endif ?>
  <?php if(($_GET['status']??'')==='saved'): ?><p class="notice" role="status"><?= $t('Saved. Published pages and old image links have been updated.','Gespeichert. Veröffentlichte Seiten und alte Bildlinks wurden aktualisiert.') ?></p><?php endif ?>
  <section class="care-admin-card"><h2><?= $t('Replace an image everywhere','Ein Bild überall ersetzen') ?></h2>
    <p><?= $t('Upload the new image to the library first. This updates published pages, drafts, social previews and old links. The original remains available for saved releases.','Laden Sie das neue Bild zuerst in die Mediathek. Veröffentlichte Seiten, Entwürfe, Vorschauen und alte Links werden aktualisiert. Das Original bleibt für gespeicherte Versionen erhalten.') ?></p>
    <form method="post" class="care-admin-fields"><input type="hidden" name="_token" value="<?= $esc($token) ?>"><input type="hidden" name="operation" value="replace">
      <label><?= $t('Current image','Bisheriges Bild') ?><select name="source" required><?= $options($allFiles,$_GET['source']??'') ?></select></label>
      <label><?= $t('New image from library','Neues Bild aus der Mediathek') ?><select name="target" required><?= $options($activeFiles) ?></select></label>
      <div class="care-admin-actions"><button class="cms-solid-button" type="submit"><?= $t('Replace everywhere','Überall ersetzen') ?></button></div>
    </form>
  </section>
  <section class="care-admin-card"><h2><?= $t('Old WordPress image addresses','Alte WordPress-Bildadressen') ?></h2>
    <p><?= $t('Redirect an old address to a library image, or retire it with status 410.','Leiten Sie eine alte Adresse zu einem Bild in der Mediathek weiter oder entfernen Sie sie mit Status 410.') ?></p>
    <form method="post" class="care-admin-fields"><input type="hidden" name="_token" value="<?= $esc($token) ?>">
      <label><?= $t('Old image URL or path','Alte Bild-URL oder Pfad') ?><input name="old" list="legacy-image-links" required placeholder="/wp-content/uploads/2023/12/photo.jpg" maxlength="1200"></label>
      <datalist id="legacy-image-links"><?php foreach($routes as $old=>$target)if(\CareFile\MediaRoutes::legacy($old)): ?><option value="<?= $esc($old) ?>"><?php endif ?></datalist>
      <label><?= $t('Replacement from the library','Ersatz aus der Mediathek') ?><select name="target"><?= $options($activeFiles) ?></select></label>
      <div class="care-admin-actions"><button class="cms-solid-button" type="submit" name="operation" value="map"><?= $t('Save redirect','Weiterleitung speichern') ?></button><button class="cms-outline-button" type="submit" name="operation" value="retire"><?= $t('Retire old address (410)','Alte Adresse entfernen (410)') ?></button></div>
    </form>
  </section>
  <details class="care-admin-card care-media-redirects"><summary><?= $t('Existing redirects','Vorhandene Weiterleitungen') ?> · <?= count($routes) ?></summary>
    <div class="care-media-redirect-table"><table><thead><tr><th><?= $t('Old address','Alte Adresse') ?></th><th><?= $t('Current destination','Aktuelles Ziel') ?></th></tr></thead><tbody><?php foreach($routes as $old=>$target): ?><tr><td><?= $esc($old) ?></td><td><?= $target===null?'410 Gone':$esc($target) ?></td></tr><?php endforeach ?></tbody></table></div>
  </details>
</div><?php require __DIR__.'/footer.php'; ?></main></body></html>
