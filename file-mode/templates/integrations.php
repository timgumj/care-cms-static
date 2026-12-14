<?php

use CareFile\Renderer as View;

$screenTitle = $t('Google Sheets','Google Tabellen');
$active = 'plugins';

require __DIR__.'/head.php';

require __DIR__.'/chrome.php';

?>

<main class="file-workspace-content"><section class="cms-settings"><?php require __DIR__.'/plugin-back.php'; ?><h1><?= View::escape($screenTitle) ?></h1>

<?php if ($error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif ?>

<?php $messages = ['connected'=>$t('Google Sheets connected.','Google Sheets verbunden.'),'disconnected'=>$t('Google Sheets disconnected locally.','Google Sheets lokal getrennt.'),'cancelled'=>$t('Google authorization cancelled.','Google-Autorisierung abgebrochen.'),'exported'=>$t('Published content exported.','Veröffentlichte Inhalte exportiert.')]; ?>

<?php if (is_string($status) && isset($messages[$status])): ?><p class="notice" role="status"><?= $messages[$status] ?></p><?php endif ?>

<section class="cms-settings-panel">

<p><?= $t('Export published titles, URLs, languages and update dates. Only the dedicated CareCMS tab is written to.','Exportieren Sie veröffentlichte Titel, URLs, Sprachen und Änderungsdaten. Beschrieben wird nur das vorgesehene Tabellenblatt CareCMS.') ?></p>

<?php if (!$configured): ?><p><?= $t('Configure the Google OAuth credentials and encryption key on the server to connect.','Konfigurieren Sie die Google-OAuth-Zugangsdaten und den Verschlüsselungsschlüssel auf dem Server.') ?></p>

<p><?= $t('OAuth callback','OAuth-Rückrufadresse') ?> <code><?= View::escape($callback) ?></code></p><?php endif ?>

<form method="post" action="/manage/plugins/google-sheets/" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">

<button name="action" value="connect" class="submit" <?= !$configured?'disabled':'' ?>><?= $connected?$t('Reconnect Google','Google neu verbinden'):$t('Connect Google','Google verbinden') ?></button>

<?php if ($connected): ?><button name="action" value="disconnect" class="cms-outline-button"><?= $t('Disconnect locally','Lokal trennen') ?></button><?php endif ?></form>

<?php if ($connected && $configured): ?><form method="post" action="/manage/plugins/google-sheets/" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">

<label><?= $t('Spreadsheet ID','Tabellen-ID') ?><input name="spreadsheet" minlength="10" maxlength="200" required></label>

<label class="file-check"><input type="checkbox" name="confirmed" value="1" required><?= $t('Replace the data in CareCMS!A1:D1000.','Daten in CareCMS!A1:D1000 ersetzen.') ?></label>

<button name="action" value="export" class="submit"><?= $t('Export published content','Veröffentlichte Inhalte exportieren') ?></button></form><?php endif ?>

</section></section><?php require __DIR__.'/footer.php'; ?></main></body></html>
