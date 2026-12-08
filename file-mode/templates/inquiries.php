<?php
use CareFile\Renderer as View;
$screenTitle = $t('Inquiries','Anfragen');
$active = 'articles';
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
$action = static fn(string $name,string $label,string $id,string $token):string => '<form action="/manage/inquiries/" method="post"><input type="hidden" name="_token" value="'.View::escape($token).'"><input type="hidden" name="action" value="'.$name.'"><input type="hidden" name="ids[]" value="'.View::escape($id).'"><button>'.View::escape($label).'</button></form>';
?>
<main class="file-workspace-content file-content-list file-categories">
<div class="file-content-table-wrap">
  <div class="file-content-list-head"><h1><?= $screenTitle ?></h1></div>
  <?php if ($error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif ?>
  <?php if ($status!==''): ?><p class="notice" role="status"><?= $t('Saved.','Gespeichert.') ?></p><?php endif ?>
  <form method="post" action="/manage/inquiries/" class="file-quick-form">
    <input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="action" value="recipient">
    <label><?= $t('Send new inquiries by email to','Neue Anfragen per E-Mail senden an') ?><input type="email" name="email" maxlength="254" value="<?= View::escape($site['inquiryEmail']??'') ?>"></label>
    <button class="cms-solid-button"><?= $t('Save','Speichern') ?></button>
  </form>
  <p><?= $t('Visitors send inquiries from the form on a post. They always appear here; email needs the mail server settings of this installation.','Besucher senden Anfragen über das Formular eines Beitrags. Sie erscheinen immer hier; E-Mail benötigt die Mailserver-Einstellungen dieser Installation.') ?></p>
  <div class="cms-table-scroll"><table class="cms-content-table file-content-datagrid">
    <thead><tr><th><?= $t('Date','Datum') ?></th><th><?= $t('Post','Beitrag') ?></th><th><?= $t('From','Von') ?></th><th><?= $t('Message','Nachricht') ?></th><th></th></tr></thead>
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
