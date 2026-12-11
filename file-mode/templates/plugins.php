<?php
use CareFile\{Renderer as View,Plugins};
$screenTitle=$t('Plugins','Plugins');$active='plugins';require __DIR__.'/head.php';require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings">
<h1><?= $screenTitle ?></h1><p><?= $t('Enable only the features this website needs. Deactivating a plugin keeps its content and settings.','Aktivieren Sie nur die benötigten Funktionen. Beim Deaktivieren bleiben Inhalte und Einstellungen erhalten.') ?></p>
<?php if($status==='saved'):?><p class="notice" role="status"><?= $t('Plugin settings updated.','Plugin-Einstellungen aktualisiert.') ?></p><?php endif?>
<?php if($error!==''):?><p role="alert"><?= View::escape($error) ?></p><?php endif?>
<div class="care-plugin-grid">
<?php foreach(Plugins::catalog() as $id=>$meta):$on=Plugins::enabled($site,$id);?>
<article class="care-plugin-card"><header><h2><?= View::escape($t($meta['name'],$meta['nameDe'])) ?></h2><span><?= $on?$t('Active','Aktiv'):$t('Inactive','Inaktiv') ?></span></header>
<p><?= View::escape($t($meta['description'],$meta['descriptionDe'])) ?></p><small>Care CMS · <?= View::escape($meta['version']) ?></small>
<footer><form method="post"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= (int)$site['configVersion'] ?>"><input type="hidden" name="plugin" value="<?= $id ?>"><input type="hidden" name="enabled" value="<?= $on?'0':'1' ?>"><button class="cms-outline-button" type="submit"><?= $on?$t('Deactivate','Deaktivieren'):$t('Activate','Aktivieren') ?></button></form>
<?php if($on):?><a href="<?= $id==='events'?'/manage/events/':'/manage/announcements/' ?>"><?= $t('Open','Öffnen') ?></a><?php endif?></footer></article>
<?php endforeach?>
</div></section><?php require __DIR__.'/footer.php';?></main></body></html>
