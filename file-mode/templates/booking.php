<?php
use CareFile\Renderer as View;
$screenTitle = $t('Online booking','Online-Termine');
$active = 'plugins';
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings"><?php require __DIR__.'/plugin-back.php'; ?><h1><?= $screenTitle ?></h1>
<?php if ($status==='saved'): ?><p role="status" class="notice"><?= $t('Booking link published.','Buchungslink veröffentlicht.') ?></p><?php endif ?>
<section class="cms-settings-panel"><h2><?= $t('Appointment provider','Buchungsanbieter') ?></h2>
<p><?= $t('Use the provider’s public booking link. The provider controls availability, confirmations and cancellations.','Verwenden Sie den öffentlichen Buchungslink. Der Anbieter verwaltet Verfügbarkeiten, Bestätigungen und Stornierungen.') ?></p>
<form method="post" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= (int)$site['configVersion'] ?>">
  <label><?= $t('Provider','Anbieter') ?><select name="provider">
    <?php foreach (['external'=>$t('Other provider','Anderer Anbieter'),'google'=>'Google Calendar','clickdoc'=>'CLICKDOC'] as $key=>$label): ?>
    <option value="<?= $key ?>" <?= ($live['bookingProvider']??'external')===$key?'selected':'' ?>><?= $label ?></option><?php endforeach ?>
  </select></label>
  <label><?= $t('Booking link','Buchungslink') ?><input type="url" name="bookingUrl" maxlength="1024" value="<?= View::escape($live['bookingUrl']) ?>" placeholder="https://…"></label>
  <p><?= $t('For Google Calendar, copy the public link from Appointment schedules. Clear the link to remove the booking button.','Für Google Calendar kopieren Sie den öffentlichen Link aus dem Terminplan. Löschen Sie den Link, um die Buchungsschaltfläche zu entfernen.') ?></p>
  <button class="submit"><?= $t('Publish booking link','Buchungslink veröffentlichen') ?></button>
</form></section></section><?php require __DIR__.'/footer.php'; ?></main></body></html>
