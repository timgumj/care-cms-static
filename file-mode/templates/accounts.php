<?php
use CareFile\Renderer as View;
$screenTitle = $t('Users','Benutzer');
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><div class="auth-card">
<?php if ($status==='saved'): ?><p class="notice" role="status"><?= $t('Account saved.','Konto gespeichert.') ?></p><?php endif ?>
<?php if ($status==='invited'): ?><p class="notice" role="status"><?= $t('Invitation sent.','Einladung gesendet.') ?></p><?php endif ?>
<?php if ($invitation!==''): ?><p class="notice"><?= $t('Email was unavailable. Open or share the local invitation link.','E-Mail nicht verfügbar. Öffnen oder teilen Sie den lokalen Einladungslink.') ?> <a href="<?= View::escape($invitation) ?>"><?= $t('Open invitation','Einladung öffnen') ?></a></p><?php endif ?>
<?php if (!$member):
    $users = [];
    foreach ($members as $key=>$person) $users[] = ['id'=>$key,'displayName'=>$person['name'],'email'=>$person['username'],'accessRole'=>$person['role']==='admin'?'ROLE_ADMIN':'ROLE_EDITOR','enabled'=>$person['enabled'],'passwordSet'=>!isset($person['inviteHash'])];
    echo \CareFile\OriginalView::render('users',$language,$token,[
        'admin_avatar_image'=>'/manage/avatar/{id}/','admin_user_edit'=>'/manage/accounts/{id}/','admin_avatar_profile'=>'/manage/profile/{id}/',
        'admin_user_invitation'=>'/manage/accounts/{id}/invite/','admin_users'=>'/manage/accounts/','admin'=>'/manage/',
    ],['users'=>$users,'error'=>null,'values'=>['name'=>'','email'=>'','role'=>'ROLE_EDITOR']]);
else: ?>
<section class="users-admin"><p><a href="/manage/accounts/"><?= $t('Back to accounts','Zurück zu den Konten') ?></a></p>
<h1><?= $t('Edit account','Konto bearbeiten') ?></h1>
<form method="post" class="cms-settings-form">
<input type="hidden" name="_token" value="<?= View::escape($token) ?>">
<label><?= $t('Full name','Vollständiger Name') ?><input name="name" maxlength="120" required value="<?= View::escape($member['name']??'') ?>"></label>
<label><?= $t('Email address','E-Mail-Adresse') ?><input name="email" type="email" maxlength="254" required value="<?= View::escape($member['email']??'') ?>"></label>
<label><?= $t('Role','Rolle') ?><select name="role"><option value="editor"><?= $t('Editor','Redaktion') ?></option><option value="admin" <?= ($member['role']??'')==='admin'?'selected':'' ?>><?= $t('Administrator','Administration') ?></option></select></label>
<fieldset data-page-access><legend><?= $t('Page editing access','Zugriff auf die Seitenbearbeitung') ?></legend><p><?= $t('Editors start with text and image changes only. Enable additional controls only when needed.','Redaktion kann standardmäßig nur Texte und Bilder ändern. Weitere Funktionen nur bei Bedarf freigeben.') ?></p><input type="hidden" name="editorPermissionsPresent" value="1"><p><button type="button" data-access-preset="content"><?= $t('Text and images only','Nur Text und Bilder') ?></button> <button type="button" data-access-preset="designer"><?= $t('Full designer access','Voller Design-Zugriff') ?></button></p>
<?php $caps=\CareFile\EditorAccess::resolve($member);foreach(['text'=>['Change text','Texte ändern'],'images'=>['Replace images and alt text','Bilder und Alternativtexte ändern'],'links'=>['Change link destinations','Linkziele ändern'],'design'=>['Layout, modules and styling','Layout, Module und Gestaltung'],'settings'=>['Page and SEO settings','Seiten- und SEO-Einstellungen'],'shared'=>['Shared header and footer content','Gemeinsame Kopf- und Fußbereich-Inhalte'],'publish'=>['Publish changes','Änderungen veröffentlichen'],'posts'=>['Create and write blog posts (shared design stays locked)','Blogbeiträge erstellen und schreiben (gemeinsames Design bleibt gesperrt)']] as $key=>$label): ?><label class="file-check"><input type="checkbox" name="editorPermissions[<?= $key ?>]" value="1" <?= $caps[$key]?'checked':'' ?>><?= $t(...$label) ?></label><?php endforeach ?></fieldset><script src="<?= View::escape(\CareFile\Assets::url('/assets/editor-access.js')) ?>" defer></script>
<label class="file-check"><input type="checkbox" name="enabled" value="1" <?= ($member['enabled']??true)?'checked':'' ?>><?= $t('Allow sign-in','Anmeldung erlauben') ?></label>
<label><?= $member?$t('New password (optional)','Neues Passwort (optional)'):$t('Initial password','Erstes Passwort') ?><input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" <?= $member?'':'required' ?>></label>
<button class="submit"><?= $t('Save account','Konto speichern') ?></button>
</form></section><?php endif ?></div><?php require __DIR__.'/footer.php'; ?></main></body></html>
