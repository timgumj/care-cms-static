<?php
use CareFile\Renderer as View;
$active='settings';$section='sessions';$screenTitle=$t('Sign-in duration','Anmeldedauer');
require __DIR__.'/head.php';require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content care-admin-screen care-settings-screen"><div class="care-admin-shell">
  <header class="care-admin-heading"><div><h1><?= $screenTitle ?></h1><p><?= $t('Choose when your team must sign in again.','Legen Sie fest, wann sich Ihr Team erneut anmelden muss.') ?></p></div></header>
  <?php require __DIR__.'/settings-nav.php'; ?>
  <?php if ($error): ?><p class="notice error" role="alert"><?= View::escape($error) ?></p><?php elseif ($status==='saved'): ?><p class="notice" role="status"><?= $t('Sign-in limits saved.','Anmeldedauer gespeichert.') ?></p><?php endif ?>
  <form method="post">
    <input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="revision" value="<?= (int)$values['revision'] ?>">
    <section class="care-admin-card"><h2><?= $t('Session limits','Sitzungslimits') ?></h2><div class="care-admin-fields">
      <label><?= $t('Inactive for (minutes)','Inaktiv seit (Minuten)') ?><input type="number" min="5" max="120" name="idle_minutes" value="<?= (int)$values['idle_minutes'] ?>" required><small><?= $t('Signs users out after this much inactivity.','Meldet Benutzer nach dieser Zeit ohne Aktivität ab.') ?></small></label>
      <label><?= $t('Maximum sign-in duration (hours)','Maximale Anmeldedauer (Stunden)') ?><input type="number" min="1" max="24" name="maximum_hours" value="<?= (int)$values['maximum_hours'] ?>" required><small><?= $t('Applies even while a user is active.','Gilt auch, wenn ein Benutzer aktiv ist.') ?></small></label>
      <label><?= $t('Your current password','Ihr aktuelles Passwort') ?><input type="password" name="password" autocomplete="current-password" required></label>
    </div></section>
    <div class="care-admin-actions"><button class="cms-solid-button" type="submit"><?= $t('Save sign-in limits','Anmeldedauer speichern') ?></button></div>
  </form>
</div><?php require __DIR__.'/footer.php'; ?></main></body></html>
