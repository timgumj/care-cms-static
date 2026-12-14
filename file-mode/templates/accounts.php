<?php
use CareFile\{Access,Renderer as View};

$screenTitle = $member ? $t('Edit account','Konto bearbeiten') : $t('Users','Benutzer');
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content care-admin-screen care-account-screen">
<div class="care-admin-shell">
  <?php if ($member): ?><a class="care-admin-back" href="/manage/accounts/"><?= $t('Back to users','Zurück zu den Benutzern') ?></a><?php endif ?>
  <header class="care-admin-heading">
    <div><h1><?= View::escape($member?($member['name']?:$member['username']):$screenTitle) ?></h1>
      <p><?= $member?$t(...Access::ROLES[$member['role']]):$t('Manage who can sign in to Care Studio.','Verwalten Sie, wer sich in Care Studio anmelden kann.') ?></p>
    </div>
    <?php if (!$member&&$availableRoles): ?><a class="cms-solid-button" href="#add-user" data-open-invitation><?= $t('Invite user','Benutzer einladen') ?></a><?php endif ?>
    <?php if ($member&&$can('access')): ?><a class="cms-outline-button" href="/manage/team-access/?account=<?= View::escape($id) ?>"><?= $t('Manage this account’s access','Zugriff für dieses Konto verwalten') ?></a><?php endif ?>
  </header>
  <?php if ($status==='saved'&&$invitation===''): ?><p class="notice" role="status"><?= $t('Account saved.','Konto gespeichert.') ?></p><?php endif ?>
  <?php if ($status==='profile-saved'): ?><p class="notice" role="status"><?= $t('Profile photo updated.','Profilbild aktualisiert.') ?></p><?php endif ?>
  <?php if ($status==='invited'): ?><p class="notice" role="status"><?= $t('Invitation sent.','Einladung gesendet.') ?></p><?php endif ?>
  <?php if ($invitation!==''): ?><p class="notice" role="status"><?= $t('Email was unavailable. Open or share the local invitation link.','E-Mail nicht verfügbar. Öffnen oder teilen Sie den lokalen Einladungslink.') ?> <a href="<?= View::escape($invitation) ?>"><?= $t('Open invitation','Einladung öffnen') ?></a></p><?php endif ?>
  <?php if (!$member): ?>
    <section class="care-admin-card">
      <div class="care-admin-card-head"><h2><?= $t('Team members','Teammitglieder') ?></h2>
        <label class="care-user-search" for="care-user-search" hidden><?= $t('Find a user','Benutzer suchen') ?>
          <input type="search" id="care-user-search" autocomplete="off" data-user-search>
        </label>
      </div>
      <div class="care-user-list" data-user-list>
        <?php foreach ($members as $key=>$person):
          $label = $person['name']?:$person['username'];
          $roleLabel = $key==='owner'?$t('Site owner','Website-Inhaber'):$t(...Access::ROLES[$person['role']]);
          $state = !$person['enabled']?'disabled':(isset($person['inviteHash'])?'pending':'active');
          $stateLabel = ['active'=>$t('Active','Aktiv'),'pending'=>$t('Invitation pending','Einladung ausstehend'),'disabled'=>$t('Sign-in disabled','Anmeldung gesperrt')][$state];
        ?>
        <article class="care-user-row" data-user-row>
          <img src="/manage/avatar/<?= View::escape($key) ?>/" alt="" width="44" height="44" loading="lazy">
          <div class="care-user-name"><strong><?= View::escape($label) ?></strong>
            <?php if ($person['name']!==''): ?><span><?= View::escape($person['username']) ?></span><?php endif ?>
            <?php if ($key===$_SESSION['accountId']): ?><small><?= $t('Your account','Ihr Konto') ?></small><?php endif ?>
          </div>
          <span class="care-user-role"><?= View::escape($roleLabel) ?></span>
          <span class="care-user-status" data-state="<?= $state ?>"><?= $stateLabel ?></span>
          <?php if ($manageable[$key]): ?><a class="cms-outline-button" href="/manage/accounts/<?= View::escape($key) ?>/"><?= $t('Edit account','Konto bearbeiten') ?> <?= studioIcon('arrow-right') ?></a><?php endif ?>
        </article>
        <?php endforeach ?>
        <p data-user-empty hidden><?= $t('No matching users.','Keine passenden Benutzer.') ?></p>
      </div>
    </section>
    <?php if ($availableRoles): ?>
    <section class="care-admin-card care-user-invitation" id="add-user">
      <h2><?= $t('Invite someone to Care Studio','Einladung zu Care Studio') ?></h2>
      <p><?= $t('They’ll receive a link to set their own password.','Die eingeladene Person erhält einen Link, um ihr eigenes Passwort festzulegen.') ?></p>
      <form method="post" class="care-admin-fields">
        <input type="hidden" name="_token" value="<?= View::escape($token) ?>">
        <label><?= $t('Display name','Anzeigename') ?><input name="displayName" maxlength="120"></label>
        <label><?= $t('Sign-in email','Anmelde-E-Mail') ?><input name="email" type="email" maxlength="254" required></label>
        <label><?= $t('Role','Rolle') ?><select name="accessRole">
          <?php foreach ($availableRoles as $key=>$label): ?><option value="ROLE_<?= strtoupper($key) ?>"<?= $key==='editor'?' selected':'' ?>><?= $t(...$label) ?></option><?php endforeach ?>
        </select></label>
        <div class="care-admin-actions"><button type="submit" class="cms-solid-button"><?= $t('Send invitation','Einladung senden') ?></button></div>
      </form>
    </section>
    <?php endif ?>
  <?php else: ?>
    <div class="care-admin-split">
      <section class="care-admin-card"><h2><?= $t('Account details','Kontodetails') ?></h2>
        <form method="post" class="care-admin-fields">
          <input type="hidden" name="_token" value="<?= View::escape($token) ?>">
          <label><?= $t('Display name','Anzeigename') ?><input name="name" maxlength="120" value="<?= View::escape($member['name']) ?>"></label>
          <label><?= $t('Sign-in email','Anmelde-E-Mail') ?><input type="text" value="<?= View::escape($member['username']) ?>" readonly>
            <small><?= $t('Used by this team member to sign in.','Wird von diesem Teammitglied zur Anmeldung verwendet.') ?></small></label>
          <label><?= $t('Role','Rolle') ?><select name="role">
            <?php foreach ($availableRoles as $key=>$label): ?><option value="<?= $key ?>"<?= $member['role']===$key?' selected':'' ?>><?= $t(...$label) ?></option><?php endforeach ?>
          </select></label>
          <label><?= $t('New password (optional)','Neues Passwort (optional)') ?><input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72"></label>
          <label class="care-admin-check"><input type="checkbox" name="enabled" value="1" <?= $member['enabled']?'checked':'' ?>><?= $t('Allow sign-in','Anmeldung erlauben') ?></label>
          <div class="care-admin-actions"><button class="cms-solid-button" type="submit"><?= $t('Save account','Konto speichern') ?></button></div>
        </form>
        <?php if (isset($member['inviteHash'])&&$member['enabled']): ?>
          <form method="post" action="/manage/accounts/<?= View::escape($id) ?>/invite/" class="care-admin-actions">
            <input type="hidden" name="_token" value="<?= View::escape($token) ?>">
            <button type="submit" class="cms-outline-button"><?= $t('Send invitation again','Einladung erneut senden') ?></button>
          </form>
        <?php endif ?>
      </section>
      <?php $personId=$id;$returnToAccount=true;require __DIR__.'/profile-photo.php'; ?>
    </div>
  <?php endif ?>
</div>
<?php require __DIR__.'/footer.php'; ?>
</main></body></html>
