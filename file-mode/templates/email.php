<?php
use CareFile\Renderer as View;
$screenTitle = $t('Support email','Support-E-Mail');
$active = 'plugins';
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings"><?php require __DIR__.'/plugin-back.php'; ?><h1><?= $screenTitle ?></h1>
<section class="cms-settings-panel"><h2><?= $t('Support notifications','Supportbenachrichtigungen') ?></h2>
<?php if ($mailerConfigured && $sender && $recipient): ?>
<p><?= $t('SMTP is configured. Delivery is checked when a support ticket or update is sent.','SMTP ist konfiguriert. Die Zustellung wird beim Senden einer Supportanfrage oder Ergänzung geprüft.') ?></p>
<dl><dt><?= $t('Sender','Absender') ?></dt><dd><?= View::escape($sender) ?></dd><dt><?= $t('Support recipient','Support-Empfänger') ?></dt><dd><?= View::escape($recipient) ?></dd></dl>
<?php else: ?>
<p><?= $t('Tickets are saved in Care CMS. Configure the sender, support recipient and SMTP connection on the server to enable email notifications.','Anfragen werden in Care CMS gespeichert. Um E-Mail-Benachrichtigungen zu aktivieren, konfigurieren Sie Absender, Support-Empfänger und SMTP-Verbindung auf dem Server.') ?></p>
<?php endif ?>
<p><a href="/manage/support/"><?= $t('Open Support','Zum Support') ?></a></p>
</section></section><?php require __DIR__.'/footer.php'; ?></main></body></html>
