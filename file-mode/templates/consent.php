<?php
use CareFile\Renderer as View;
$active='integrations';$screenTitle=$t('Cookie consent','Cookie-Einwilligung');require __DIR__.'/head.php';require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings"><h1><?= $screenTitle ?></h1>
<p><?= $t('Connect the client’s existing Iubenda configuration. Only public identifiers belong here; no API password is needed.','Verbinden Sie die bestehende Iubenda-Konfiguration des Kunden. Hier werden nur öffentliche IDs benötigt, kein API-Passwort.') ?></p>
<?php if($error): ?><p role="alert" class="notice error"><?= View::escape($error) ?></p><?php elseif($status==='saved'): ?><p class="notice" role="status"><?= $t('Cookie settings published.','Cookie-Einstellungen veröffentlicht.') ?></p><?php endif ?>
<form method="post" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= (int)$site['configVersion'] ?>"><label class="file-check"><input type="checkbox" name="enabled" value="1" <?= $values['provider']==='iubenda'?'checked':'' ?>><?= $t('Enable Iubenda','Iubenda aktivieren') ?></label>
<?php foreach(['siteId'=>'Site ID','cookiePolicyId'=>'Cookie policy ID'] as $key=>$label): ?><label><?= $label ?><input type="number" min="0" max="9999999999" name="<?= $key ?>" value="<?= (int)$values[$key] ?>" required></label><?php endforeach ?>
<label><?= $t('Cookie policy page or HTTPS URL','Cookie-Richtlinie: Seite oder HTTPS-URL') ?><input name="cookiePolicyUrl" value="<?= View::escape($values['cookiePolicyUrl']) ?>" required maxlength="500"></label><label><?= $t('Banner button colour','Farbe der Banner-Schaltflächen') ?><input type="color" name="color" value="<?= View::escape($values['color']) ?>"></label>
<button class="submit"><?= $t('Save cookie settings','Cookie-Einstellungen speichern') ?></button></form></section><?php require __DIR__.'/footer.php'; ?></main></body></html>
