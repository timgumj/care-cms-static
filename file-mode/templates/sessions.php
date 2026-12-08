<?php
use CareFile\Renderer as View;
$active='settings';$screenTitle=$t('Sign-in duration','Anmeldedauer');require __DIR__.'/head.php';require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings"><h1><?= $screenTitle ?></h1>
<p><?= $t('Choose when inactive users must sign in again. Each person keeps their own session.','Legen Sie fest, wann inaktive Benutzer sich erneut anmelden müssen. Jede Person hat ihre eigene Sitzung.') ?></p>
<?php if($error): ?><p class="notice error" role="alert"><?= View::escape($error) ?></p><?php elseif($status==='saved'): ?><p class="notice" role="status"><?= $t('Sign-in limits saved.','Anmeldedauer gespeichert.') ?></p><?php endif ?>
<form method="post" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="revision" value="<?= (int)$values['revision'] ?>">
<label><?= $t('Inactive for (minutes)','Inaktiv seit (Minuten)') ?><input type="number" min="5" max="120" name="idle_minutes" value="<?= (int)$values['idle_minutes'] ?>" required></label>
<label><?= $t('Maximum sign-in duration (hours)','Maximale Anmeldedauer (Stunden)') ?><input type="number" min="1" max="24" name="maximum_hours" value="<?= (int)$values['maximum_hours'] ?>" required></label>
<label><?= $t('Your current password','Ihr aktuelles Passwort') ?><input type="password" name="password" autocomplete="current-password" required></label>
<button class="submit"><?= $t('Save sign-in limits','Anmeldedauer speichern') ?></button></form></section><?php require __DIR__.'/footer.php'; ?></main></body></html>
