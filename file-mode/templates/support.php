<?php
use CareFile\Renderer as View;
$screenTitle = 'Support';
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings">
<h1><?= $ticket ? View::escape($ticket['title']) : 'Support' ?></h1>
<?php if (in_array($status,['sent','saved','closed'],true)): ?>
<p class="notice" role="status"><?= match ($status) {
    'sent'=>$t('Ticket saved and support notified by email.','Anfrage gespeichert und Support per E-Mail benachrichtigt.'),
    'saved'=>$t('Ticket saved. The email notification was unavailable.','Anfrage gespeichert. Die E-Mail-Benachrichtigung war nicht verfügbar.'),
    'closed'=>$t('Support ticket closed.','Supportanfrage geschlossen.'),
} ?></p><?php endif ?>
<?php if ($ticket): ?>
<p><a href="/manage/support/"><?= $t('Back to Support','Zurück zum Support') ?></a></p>
<section class="cms-settings-panel">
  <h2><?= $t('Conversation','Verlauf') ?></h2>
  <?php foreach ($ticket['messages'] as $message): ?>
  <article class="file-ticket-message"><strong><?= View::escape($message['author']) ?></strong> <time datetime="<?= $message['at'] ?>"><?= View::escape(substr($message['at'],0,16)) ?> UTC</time><p><?= View::escape($message['body']) ?></p></article>
  <?php endforeach ?>
  <form method="post" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">
    <label><?= $t('Add an update','Weitere Informationen') ?><textarea name="body" rows="5" maxlength="4000" required></textarea></label>
    <button class="submit" name="action" value="reply"><?= $t('Send update','Aktualisierung senden') ?></button>
    <button class="cms-outline-button" name="action" value="close" formnovalidate><?= $t('Mark as solved','Als gelöst schließen') ?></button>
  </form>
</section>
<?php else: ?>
<section class="cms-settings-panel">
  <h2><?= $t('Open tickets','Offene Supportanfragen') ?></h2>
  <?php foreach ($tickets as $id=>$open): ?>
  <article class="care-ticket-card"><div><a href="/manage/support/<?= $id ?>/"><?= View::escape($open['title']) ?></a></div><a class="care-ticket-state" href="/manage/support/<?= $id ?>/"><?= $t('Open','Öffnen') ?></a></article>
  <?php endforeach ?>
  <?php if (!$tickets): ?><p><?= $t('No open tickets.','Keine offenen Supportanfragen.') ?></p><?php endif ?>
</section>
<?php if (!$tickets): ?>
<section class="cms-settings-panel"><h2><?= $t('Open a ticket','Supportanfrage erstellen') ?></h2>
  <p><?= $t('Describe the website issue. Keep patient information and credentials out of the ticket.','Beschreiben Sie das Problem auf Ihrer Website. Bitte geben Sie keine Patientendaten oder Zugangsdaten an.') ?></p>
  <form method="post" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">
    <label><?= $t('Subject','Betreff') ?><input name="title" maxlength="140" required></label>
    <label><?= $t('Your reply email','Ihre E-Mail für Rückfragen') ?><input type="email" name="contact" maxlength="254" required></label>
    <label><?= $t('Affected page (optional)','Betroffene Seite (optional)') ?><select name="page"><option value="">—</option>
    <?php foreach ($content as $page): ?><option value="<?= View::escape($page['id']) ?>"><?= View::escape($page['title'].' · '.$page['path']) ?></option><?php endforeach ?>
    </select></label>
    <label><?= $t('What happened?','Was ist passiert?') ?><textarea name="body" rows="6" maxlength="4000" required></textarea></label>
    <button class="submit" name="action" value="open"><?= $t('Create ticket','Anfrage erstellen') ?></button>
  </form>
</section>
<?php endif ?>
<?php endif ?>
</section><?php require __DIR__.'/footer.php'; ?></main></body></html>
