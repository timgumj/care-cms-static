<?php

use CareFile\Renderer as View;

$screenTitle = $t('Integrations','Integrationen');

require __DIR__.'/head.php';

require __DIR__.'/chrome.php';

?>

<main class="file-workspace-content"><section class="cms-settings"><h1><?= $screenTitle ?></h1>

<?php if ($error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif ?>

<?php $messages = ['connected'=>$t('Google Sheets connected.','Google Sheets verbunden.'),'disconnected'=>$t('Google Sheets disconnected locally.','Google Sheets lokal getrennt.'),'cancelled'=>$t('Google authorization cancelled.','Google-Autorisierung abgebrochen.'),'exported'=>$t('Published content exported.','Veröffentlichte Inhalte exportiert.')]; ?>

<?php if (is_string($status) && isset($messages[$status])): ?><p class="notice" role="status"><?= $messages[$status] ?></p><?php endif ?>

<section class="cms-settings-panel"><h2><?= $t('Cookie consent','Cookie-Einwilligung') ?></h2><a class="cms-solid-button" href="/manage/integrations/consent/"><?= $t('Set up cookie consent','Cookie-Einwilligung einrichten') ?></a></section>
<section class="cms-settings-panel"><h2>Newsletter</h2><p><?= $t('Signup forms, homepage pop-ups and email-confirmation pages.','Anmeldeformulare, Startseiten-Pop-ups und E-Mail-Bestätigungsseiten.') ?></p><a class="cms-solid-button" href="/manage/integrations/newsletter/"><?= $t('Set up newsletter signup','Newsletter-Anmeldung einrichten') ?></a></section>

<section class="cms-settings-panel"><h2>Google Calendar</h2>

<p><?= $t('Connect the public booking page from Google Calendar Appointment schedules. Google manages bookings and availability.','Verknüpfen Sie die öffentliche Buchungsseite Ihres Google-Kalender-Terminplans. Google verwaltet Buchungen und Verfügbarkeiten.') ?></p>

<a class="cms-solid-button" href="/manage/booking/"><?= $t('Open booking settings','Terminbuchung öffnen') ?></a></section>

<section class="cms-settings-panel"><h2>Google Sheets</h2>

<p><?= $t('Export published titles, URLs, languages and update dates. Only the dedicated CareCMS tab is written to.','Exportieren Sie veröffentlichte Titel, URLs, Sprachen und Änderungsdaten. Beschrieben wird nur das vorgesehene Tabellenblatt CareCMS.') ?></p>

<?php if (!$configured): ?><p><?= $t('Configure the Google OAuth credentials and encryption key on the server to connect.','Konfigurieren Sie die Google-OAuth-Zugangsdaten und den Verschlüsselungsschlüssel auf dem Server.') ?></p>

<p><?= $t('OAuth callback','OAuth-Rückrufadresse') ?> <code><?= View::escape($callback) ?></code></p><?php endif ?>

<form method="post" action="/manage/integrations/" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">

<button name="action" value="connect" class="submit" <?= !$configured?'disabled':'' ?>><?= $connected?$t('Reconnect Google','Google neu verbinden'):$t('Connect Google','Google verbinden') ?></button>

<?php if ($connected): ?><button name="action" value="disconnect" class="cms-outline-button"><?= $t('Disconnect locally','Lokal trennen') ?></button><?php endif ?></form>

<?php if ($connected && $configured): ?><form method="post" action="/manage/integrations/" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">

<label><?= $t('Spreadsheet ID','Tabellen-ID') ?><input name="spreadsheet" minlength="10" maxlength="200" required></label>

<label class="file-check"><input type="checkbox" name="confirmed" value="1" required><?= $t('Replace the data in CareCMS!A1:D1000.','Daten in CareCMS!A1:D1000 ersetzen.') ?></label>

<button name="action" value="export" class="submit"><?= $t('Export published content','Veröffentlichte Inhalte exportieren') ?></button></form><?php endif ?>

</section></section><?php require __DIR__.'/footer.php'; ?></main></body></html>
