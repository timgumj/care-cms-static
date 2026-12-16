<?php
use CareFile\Renderer as View;
$screenTitle = $t('Announcements','Ankündigungen');
$active = ($_SESSION['userRole']??'')==='admin'?'plugins':'announcements';
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings">
<?php if ($active==='plugins') require __DIR__.'/plugin-back.php'; ?>
<h1><?= $screenTitle ?></h1>
<p><?= $t('Publish a notice on each language’s homepage. Choose a page section, a link, or a pop-up for the details.','Veröffentlichen Sie einen Hinweis auf der Startseite der jeweiligen Sprache. Details können als Abschnitt, Link oder Pop-up angezeigt werden.') ?></p>
<?php if ($status==='saved'): ?><p class="notice" role="status"><?= $t('Announcement settings published.','Ankündigungen veröffentlicht.') ?></p><?php endif ?>
<form method="post" class="cms-settings-form file-announcement-form">
<input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= (int) $site['configVersion'] ?>">
<div class="file-language-columns">
<?php foreach (\CareFile\Languages::active($site) as $language): $locale=\CareFile\Languages::code($language);$notice=$notices[$locale]; ?>
<fieldset class="cms-settings-panel"><legend><?= View::escape(\CareFile\Languages::CHOICES[$language]) ?></legend>
  <label class="file-check"><input type="checkbox" name="<?= $locale ?>[enabled]" value="1" <?= $notice['enabled']?'checked':'' ?>><?= $t('Show on homepage','Auf der Startseite anzeigen') ?></label>
  <?php foreach (['title'=>[$t('Title','Titel'),80],'text'=>[$t('Notice','Hinweis'),300],'link_label'=>[$t('Button label','Schaltflächentext'),80]] as $field=>[$label,$max]): ?>
  <label><?= $label ?><input name="<?= $locale ?>[<?= $field ?>]" maxlength="<?= $max ?>" value="<?= View::escape($notice[$field]) ?>"></label>
  <?php endforeach ?>
  <label><?= $t('Action','Aktion') ?><select name="<?= $locale ?>[mode]">
  <?php foreach (['anchor'=>$t('Section on this page','Abschnitt auf der Startseite'),'link'=>$t('Page or external link','Seite oder externer Link'),'popup'=>'Pop-up'] as $value=>$label): ?>
    <option value="<?= $value ?>" <?= $notice['mode']===$value?'selected':'' ?>><?= $label ?></option>
  <?php endforeach ?>
  </select></label>
  <label><?= $t('Section ID or link','Abschnitts-ID oder Link') ?><input name="<?= $locale ?>[target]" maxlength="500" value="<?= View::escape($notice['target']) ?>"></label>
  <label class="file-check"><input type="checkbox" name="<?= $locale ?>[auto_open]" value="1" <?= !empty($notice['auto_open'])?'checked':'' ?>><?= $t('Open the pop-up automatically once per browser session','Pop-up einmal pro Browsersitzung automatisch öffnen') ?></label>
  <label><?= $t('Pop-up details','Pop-up-Text') ?><textarea name="<?= $locale ?>[popup_text]" rows="4" maxlength="5000"><?= View::escape($notice['popup_text']) ?></textarea></label>
</fieldset>
<?php endforeach ?>
</div>
<button class="submit"><?= $t('Publish announcements','Ankündigungen veröffentlichen') ?></button>
</form></section><?php require __DIR__.'/footer.php'; ?></main></body></html>
