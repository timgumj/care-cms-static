<?php
$active='accounts';
$screenTitle=$t('Profile & language','Profil & Sprache');
require __DIR__.'/head.php'; require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><div class="auth-card"><section class="cms-settings">
<?php if ($status==='saved'): ?><p role="status" class="notice"><?= $t('Profile saved.','Profil gespeichert.') ?></p><?php endif ?>
<?= \CareFile\OriginalView::render('avatar_profile',$language,$token,['admin_avatar_image'=>'/manage/avatar/{id}/'],[
    'en'=>$language==='en','account'=>['id'=>$personId,'displayName'=>$person['name'],'email'=>$person['username']],
    'has_avatar'=>$hasAvatar,'own_profile'=>$own,'preferred_locale'=>$preferred,'error'=>$error,
]) ?>
</section></div><?php require __DIR__.'/footer.php'; ?></main></body></html>
