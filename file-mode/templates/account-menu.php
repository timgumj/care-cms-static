<?php use CareFile\Renderer as View; ?>
<details class="cms-toolbar-dropdown cms-account">
  <summary aria-label="<?= $t('Account','Konto') ?>"><span class="cms-account-name"><?= View::escape($accountName) ?></span><img class="cms-avatar" alt="" width="28" height="28" src="/manage/avatar/<?= $accountId ?>/"></summary>
  <div class="cms-toolbar-dropdown-panel">
    <span class="cms-account-role"><?= $accountId==='owner'?$t('Site owner','Website-Inhaber'):$t(...\CareFile\Access::ROLES[$accessAccount['role']]) ?></span>
    <?php if ($can('accounts')): ?><a href="/manage/accounts/"><?= $t('Manage users','Benutzer verwalten') ?></a><?php endif ?>
    <a href="/manage/profile/<?= $accountId ?>/"><?= $t('Profile & language','Profil & Sprache') ?></a>
    <?php if ($can('security')): ?><a href="/manage/security/"><?= $t('Security','Sicherheit') ?></a><?php endif ?>
    <form method="post" action="/manage/logout/" class="file-account-menu"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><button type="submit"><?= $t('Sign out','Abmelden') ?></button></form>
  </div>
</details>
