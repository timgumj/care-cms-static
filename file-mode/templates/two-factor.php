<?php use CareFile\Renderer as View;$screenTitle=$t('Verify sign-in','Anmeldung bestätigen');require __DIR__.'/head.php'; ?>
<div class="auth-main"><main class="auth-card">
<h1><?=$t('Verify sign-in','Anmeldung bestätigen')?></h1>
<p><?=$t('Enter the code from your authenticator app, or one of your recovery codes.','Geben Sie den Code Ihrer Authenticator-App oder einen Wiederherstellungscode ein.')?></p>
<?php if($error):?><p class="notice error" role="alert"><?=$t('The code is incorrect or has already been used.','Der Code ist falsch oder wurde bereits verwendet.')?></p><?php endif ?>
<form method="post" action="/manage/two-factor/">
<input type="hidden" name="_token" value="<?=View::escape($token)?>">
<label for="factor-code"><?=$t('Verification or recovery code','Bestätigungs- oder Wiederherstellungscode')?></label>
<input id="factor-code" name="code" maxlength="32" autocomplete="one-time-code" required autofocus>
<button class="submit" type="submit"><?=$t('Verify','Bestätigen')?></button>
</form><p><a href="/manage/login/"><?=$t('Return to sign-in','Zurück zur Anmeldung')?></a></p>
</main></div></body></html>
