<?php
use CareFile\Renderer as View;
$active = 'settings';
$screenTitle = $t('Add-ons','Erweiterungen');
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings"><h1><?= $screenTitle ?></h1>
<?php if ($status==='saved'): ?><p class="notice" role="status"><?= $t('Settings published.','Einstellungen veröffentlicht.') ?></p><?php endif ?>
<section class="cms-settings-panel"><h2><?= $t('Online appointments','Online-Termine') ?></h2>
<form method="post" class="cms-settings-form">
<input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= (int)$site['configVersion'] ?>">
<label class="file-check"><input type="checkbox" name="booking_visible" value="1" <?= $bookingVisible?'checked':'' ?>><?= $t('Show the external booking button','Schaltfläche zur externen Terminbuchung anzeigen') ?></label>
<p><a href="/manage/booking/"><?= $t('Manage booking provider','Buchungsanbieter verwalten') ?></a></p>
<button class="submit"><?= $t('Save settings','Einstellungen speichern') ?></button></form></section>
<section class="cms-settings-panel"><h2><?= $t('Other optional features','Weitere optionale Funktionen') ?></h2><ul>
<li><a href="/manage/announcements/"><?= $t('Manage announcements','Ankündigungen verwalten') ?></a></li>
<li><a href="/manage/integrations/"><?= $t('Manage connected services','Verbundene Dienste verwalten') ?></a></li>
</ul></section></section><?php require __DIR__.'/footer.php'; ?></main></body></html>
