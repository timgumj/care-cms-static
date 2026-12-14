<?php
use CareFile\Renderer as View;
$screenTitle = $t('Contact forms','Kontaktformulare');
$active = 'plugins';
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
$action = static fn(string $name,string $label,string $id,string $token):string => '<form action="/manage/plugins/forms/" method="post"><input type="hidden" name="_token" value="'.View::escape($token).'"><input type="hidden" name="action" value="'.$name.'"><input type="hidden" name="ids[]" value="'.View::escape($id).'"><button>'.View::escape($label).'</button></form>';
?>
<main class="file-workspace-content file-content-list file-categories">
<div class="file-content-table-wrap">
  <?php require __DIR__.'/plugin-back.php'; ?>
  <div class="file-content-list-head"><h1><?= $screenTitle ?></h1></div>
  <?php if ($error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif ?>
  <?php
    $messages = [
        'saved'=>$t('Email settings saved.','E-Mail-Einstellungen gespeichert.'),
        'updated'=>$t('Inbox updated.','Posteingang aktualisiert.'),
        'test-accepted'=>$t('The mail server accepted the test email. Check your inbox.','Der Mailserver hat die Test-E-Mail angenommen. Prüfen Sie Ihren Posteingang.'),
        'test-failed'=>$t('The mail server could not accept the test email. Ask your hosting provider about outgoing mail.','Der Mailserver konnte die Test-E-Mail nicht annehmen. Fragen Sie Ihren Hosting-Anbieter nach ausgehenden E-Mails.'),
    ];
  ?>
  <?php if (is_string($status) && isset($messages[$status])): ?><p class="notice" role="<?= $status==='test-failed'?'alert':'status' ?>"><?= View::escape($messages[$status]) ?></p><?php endif ?>
  <form method="post" action="/manage/plugins/forms/" class="file-quick-form">
    <input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="action" value="recipient">
    <label><?= $t('Notification email','E-Mail für Benachrichtigungen') ?><input type="email" name="email" maxlength="254" value="<?= View::escape($site['inquiryEmail']??'') ?>"></label>
    <button class="cms-solid-button"><?= $t('Save email settings','E-Mail-Einstellungen speichern') ?></button>
  </form>
  <p><?= $t('Contact and article inquiries appear here. Save an email address to receive notifications through your hosting mail service. Clear the address to turn off notifications.','Kontakt- und Beitragsanfragen erscheinen hier. Speichern Sie eine E-Mail-Adresse, um Benachrichtigungen über den Maildienst Ihres Hostings zu erhalten. Entfernen Sie die Adresse, um Benachrichtigungen auszuschalten.') ?></p>
  <?php if (!empty($site['inquiryEmail'])): ?>
  <form method="post" action="/manage/plugins/forms/" class="file-quick-form">
    <input type="hidden" name="_token" value="<?= View::escape($token) ?>">
    <button type="submit" class="cms-outline-button" name="action" value="test-email"><?= $t('Send test email','Test-E-Mail senden') ?></button>
  </form>
  <?php endif ?>
  <h2><?= $t('Inbox','Posteingang') ?></h2>
  <div class="cms-table-scroll"><table class="cms-content-table file-content-datagrid">
    <thead><tr><th><?= $t('Date','Datum') ?></th><th><?= $t('Page','Seite') ?></th><th><?= $t('From','Von') ?></th><th><?= $t('Message','Nachricht') ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($items as $item): ?>
      <tr<?= $item['read']?'':' class="file-inquiry-new"' ?>>
        <td><?= View::escape(substr($item['createdAt'],0,10)) ?></td>
        <td><a href="<?= View::escape($item['postPath']) ?>" target="_blank" rel="noopener"><?= View::escape($item['postTitle']) ?></a></td>
        <td><?= View::escape($item['name']) ?><br><a href="mailto:<?= View::escape($item['email']) ?>"><?= View::escape($item['email']) ?></a><?= $item['phone']!==''?'<br>'.View::escape($item['phone']):'' ?></td>
        <td><?= nl2br(View::escape($item['message'])) ?></td>
        <td><?= $action($item['read']?'unread':'read',$item['read']?$t('Mark unread','Als ungelesen markieren'):$t('Mark read','Als gelesen markieren'),$item['id'],$token) ?><?= $action('delete',$t('Delete','Löschen'),$item['id'],$token) ?></td>
      </tr>
    <?php endforeach ?>
    <?php if (!$items): ?><tr><td colspan="5"><?= $t('No inquiries yet.','Noch keine Anfragen.') ?></td></tr><?php endif ?>
    </tbody>
  </table></div>
</div>
</main>
