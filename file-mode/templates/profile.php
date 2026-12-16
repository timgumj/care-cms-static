<?php
use CareFile\Renderer as View;

$active='accounts';
$screenTitle=$t('Profile & language','Profil & Sprache');
require __DIR__.'/head.php';require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content care-admin-screen care-account-screen"><div class="care-admin-shell">
  <?php if ($can('accounts')): ?><a class="care-admin-back" href="/manage/accounts/"><?= $t('Back to users','Zurück zu den Benutzern') ?></a><?php endif ?>
  <header class="care-admin-heading"><div><h1><?= View::escape($person['name']?:$person['username']) ?></h1><p><?= $screenTitle ?></p></div></header>
  <?php if ($error): ?><p role="alert" class="notice error"><?= View::escape($error) ?></p><?php elseif ($status==='saved'): ?><p role="status" class="notice"><?= $t('Profile saved.','Profil gespeichert.') ?></p><?php endif ?>
  <div class="care-admin-split">
    <section class="care-admin-card">
      <h2><?= $t('Account details','Kontodetails') ?></h2>
      <form method="post" class="care-admin-fields">
        <input type="hidden" name="_token" value="<?= View::escape($token) ?>">
        <label><?= $t('Display name','Anzeigename') ?><input type="text" name="name" maxlength="120" value="<?= View::escape($person['name']) ?>"></label>
        <label><?= $t('Sign-in email','Anmelde-E-Mail') ?><input type="text" readonly value="<?= View::escape($person['username']) ?>"></label>
        <div class="care-admin-actions"><button class="cms-solid-button" type="submit" name="action" value="name"><?= $t('Save name','Namen speichern') ?></button></div>
      </form>
      <?php if ($own): ?>
        <form method="post" class="care-admin-fields care-admin-separated">
          <input type="hidden" name="_token" value="<?= View::escape($token) ?>">
          <label><?= $t('Dashboard language','Sprache der Verwaltung') ?><select name="language"><option value=""><?= $t('Use site default','Website-Standard verwenden') ?></option><?php foreach (\App\Service\AdminTranslations::LANGUAGES as $locale=>$name): ?><option value="<?= $locale ?>"<?= $preferred===$locale?' selected':'' ?>><?= View::escape($name) ?></option><?php endforeach ?></select></label>
          <div class="care-admin-actions"><button class="cms-outline-button" type="submit" name="action" value="locale"><?= $t('Save language','Sprache speichern') ?></button></div>
        </form>
      <?php endif ?>
    </section>
    <?php require __DIR__.'/profile-photo.php'; ?>
  </div>
</div><?php require __DIR__.'/footer.php'; ?></main></body></html>
