<?php
use CareFile\Renderer as View;
$active = 'plugins';
$screenTitle = 'Google Maps';
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings">
  <?php require __DIR__.'/plugin-back.php'; ?>
  <h1>Google Maps</h1>
  <p><?= $t('Enter the public browser key for your map components. Restrict it to your website domain in Google Cloud.','Geben Sie den öffentlichen Browser-Schlüssel für Ihre Karten-Komponenten ein. Beschränken Sie ihn in Google Cloud auf Ihre Website-Domain.') ?></p>
  <?php if ($error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php elseif ($status==='saved'): ?><p class="notice" role="status"><?= $t('Google Maps settings saved.','Google-Maps-Einstellungen gespeichert.') ?></p><?php endif ?>
  <form method="post" class="cms-settings-form">
    <input type="hidden" name="_token" value="<?= View::escape($token) ?>">
    <input type="hidden" name="version" value="<?= (int)$site['configVersion'] ?>">
    <label><?= $t('Browser API key','Browser-API-Schlüssel') ?><input name="mapsKey" value="<?= View::escape($mapsKey) ?>" maxlength="160" autocomplete="off" required></label>
    <button class="submit"><?= $t('Save Google Maps settings','Google-Maps-Einstellungen speichern') ?></button>
  </form>
</section><?php require __DIR__.'/footer.php'; ?></main></body></html>
