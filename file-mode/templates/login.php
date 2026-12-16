<?php
use CareFile\Renderer as View;

$screenTitle = $t('Sign in','Anmeldung');
require __DIR__.'/head.php';
?>
<header class="auth-topbar">
  <a class="brand" href="/"><?= studioIcon('workspace') ?><strong>Care Studio</strong><span>/ <?= $t('Administration','Verwaltung') ?></span></a>
  <nav aria-label="<?= $t('Interface language','Sprache der Oberfläche') ?>" class="admin-language-switch">
    <?php foreach (\App\Service\AdminTranslations::LANGUAGES as $locale=>$label): ?>
    <a href="?_locale=<?= $locale ?>" lang="<?= $locale ?>"<?= $language===$locale?' aria-current="true"':'' ?>><?= $label ?></a>
    <?php endforeach ?>
  </nav>
</header>
<div class="auth-main"><main class="auth-card">
  <div class="auth-eyebrow"><?= studioIcon('lock') ?><?= $t('Protected workspace','Geschützter Arbeitsbereich') ?></div>
  <h1><?= $t('Sign in','Anmelden') ?></h1>
  <p><?= $t('Sign in with your administrator account.','Melden Sie sich mit Ihrem Administratorkonto an.') ?></p>
  <?php if (isset($error)): ?>
  <p class="notice error" role="alert"><?= $t('Sign-in details are incorrect.','Anmeldung fehlgeschlagen. Bitte prüfen Sie Ihre Zugangsdaten.') ?></p>
  <?php endif ?>
  <form method="post" action="/manage/login/">
    <label for="username"><?= $t('Username','Benutzername') ?></label>
    <input id="username" name="username" required autocomplete="username" autocapitalize="none">
    <label for="password"><?= $t('Password','Passwort') ?></label>
    <div class="password-field">
      <input id="password" name="password" type="password" required autocomplete="current-password">
      <button type="button" class="password-toggle" data-toggle-password aria-controls="password" aria-pressed="false"><?= $t('Show','Anzeigen') ?></button>
    </div>
    <input type="hidden" name="_token" value="<?= View::escape($token) ?>">
    <button class="submit" type="submit"><?= $t('Sign in','Anmelden') ?></button>
  </form>
</main></div>
<footer class="auth-footer"><span><?= $t('Website administration','Website-Verwaltung') ?></span><a href="/"><?= $t('View website','Zur Website') ?><?= studioIcon('arrow-up-right') ?></a></footer>
</body></html>

