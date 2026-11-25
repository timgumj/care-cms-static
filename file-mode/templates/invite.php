<?php
use CareFile\Renderer as View;
$screenTitle = $t('Set your password','Passwort festlegen');
require __DIR__.'/head.php';
?>
<main class="auth-main"><div class="auth-card"><h1><?= $screenTitle ?></h1><form method="post">
<input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="code" value="<?= View::escape($code) ?>">
<label><?= $t('New password','Neues Passwort') ?><input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
<label><?= $t('Confirm password','Passwort bestätigen') ?><input type="password" name="confirm" autocomplete="new-password" minlength="12" maxlength="72" required></label>
<button class="submit"><?= $t('Set password','Passwort festlegen') ?></button></form></div></main></body></html>
