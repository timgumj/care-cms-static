<?php
use CareFile\Renderer as View;
$screenTitle = $t('Design','Design');
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings"><h1><?= $screenTitle ?></h1>
<p><?= $t('Choose the desktop navigation style and edit shared header and footer text.','Wählen Sie die Desktop-Navigation und bearbeiten Sie gemeinsame Texte in Kopf- und Fußzeile.') ?></p>
<nav class="file-row-actions" aria-label="<?= $t('Layout language','Layoutsprache') ?>">
  <a href="?menu_locale=de" <?= $locale==='de'?'aria-current="page"':'' ?>>Deutsch</a><a href="?menu_locale=en" <?= $locale==='en'?'aria-current="page"':'' ?>>English</a>
</nav>
<?php if ($status==='saved'): ?><p class="notice" role="status"><?= $t('Design settings published.','Design-Einstellungen veröffentlicht.') ?></p><?php endif ?>
<section class="cms-settings-panel"><form method="post" class="cms-settings-form">
  <input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= (int) $site['configVersion'] ?>">
  <h2><?= $t('Header','Kopfzeile') ?></h2>
  <label><?= $t('Header name','Name in der Kopfzeile') ?><input name="headerName" maxlength="120" value="<?= View::escape($layout['headerNames'][$locale]??'') ?>" placeholder="<?= View::escape($layout['name']) ?>"></label>
  <label><?= $t('Desktop menu','Desktop-Menü') ?><select name="desktopMenu">
    <option value="inline"><?= $t('Inline links','Links in einer Reihe') ?></option>
    <option value="hamburger" <?= ($layout['desktopMenu']??'')==='hamburger'?'selected':'' ?>><?= $t('Menu button','Menüschaltfläche') ?></option>
  </select></label>
  <h2><?= $t('Shared footer text','Text in der gemeinsamen Fußzeile') ?></h2>
  <?php foreach ($footerText as $index=>$value): ?>
  <label><?= $t('Text','Text') ?> <?= $index+1 ?><input name="footer[<?= $index ?>]" required maxlength="500" value="<?= View::escape($value) ?>"></label>
  <?php endforeach ?>
  <?php if (!$footerText): ?><p><?= $t('The homepage has no editable footer text.','Die Startseite hat keinen bearbeitbaren Fußzeilentext.') ?></p><?php endif ?>
  <button type="submit" class="submit"><?= $t('Publish design settings','Design-Einstellungen veröffentlichen') ?></button>
</form></section></section></main></body></html>
