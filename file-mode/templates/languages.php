<?php
use CareFile\{Languages,Renderer as View};
$active='languages';$screenTitle=$t('Website languages','Website-Sprachen');
require __DIR__.'/head.php';require __DIR__.'/chrome.php';
$configured=Languages::configured($site);$primary=Languages::primary($site);$setup=isset($_GET['setup'])||count($configured)<2;
?>
<main class="file-workspace-content care-admin-screen"><div class="care-admin-shell">
<header class="care-admin-heading"><div><h1><?= $screenTitle ?></h1><p><?= $t('Choose the default website language and an optional second language. Dashboard language is separate.','Wählen Sie die Standard-Website-Sprache und eine optionale zweite Sprache. Die Verwaltungssprache ist unabhängig.') ?></p></div></header>
<?php if($error):?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif?>
<?php if($status==='saved'):?><p class="notice" role="status"><?= $t('Website languages saved.','Website-Sprachen gespeichert.') ?></p><?php endif?>
<form method="post" class="care-admin-card care-admin-fields">
<input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= (int)$site['configVersion'] ?>">
<?php if($setup):?>
<?php foreach(['primary'=>$t('Default website language','Standard-Website-Sprache'),'secondary'=>$t('Second website language','Zweite Website-Sprache')] as $field=>$label):?>
<label><?= $label ?><select name="<?= $field ?>"><?php if($field==='secondary'):?><option value=""><?= $t('None','Keine') ?></option><?php endif?>
<?php foreach(Languages::CHOICES as $locale=>$name):?><option value="<?= $locale ?>"<?= ($field==='primary'?$primary:($configured[1]??''))===$locale?' selected':'' ?>><?= View::escape($name) ?></option><?php endforeach?></select></label>
<?php endforeach?>
<?php else:?>
<div class="care-language-summary"><p><strong><?= $t('Default website language','Standard-Website-Sprache') ?></strong> · <?= View::escape(Languages::CHOICES[$primary]) ?></p><p><strong><?= $t('Second website language','Zweite Website-Sprache') ?></strong> · <?= View::escape(Languages::CHOICES[$configured[1]]) ?></p></div>
<input type="hidden" name="primary" value="<?= $primary ?>"><input type="hidden" name="secondary" value="<?= $configured[1] ?>">
<a class="cms-outline-button" href="?setup=1"><?= $t('Change language setup','Spracheinrichtung ändern') ?></a>
<?php endif?>
<?php foreach(array_intersect_key(Languages::CHOICES,array_flip(Languages::active($site))) as $locale=>$name):$code=Languages::code($locale);?>
<label><?= $t('Homepage','Startseite') ?> · <?= View::escape($name) ?><select name="homes[<?= $code ?>]"><option value=""><?= $t('Choose a page','Seite auswählen') ?></option><?php foreach($site['pages'] as $entry):if($entry['kind']!=='page'||isset($entry['trashedAt'])||!Languages::same($entry['locale'],$locale))continue;?><option value="<?= View::escape($entry['id']) ?>"<?= (Languages::homeId($site,$locale)!==''?Languages::homeId($site,$locale)===$entry['id']:$entry['path']===Languages::prefix($site,$locale))?' selected':'' ?>><?= View::escape($entry['title']) ?></option><?php endforeach?></select></label>
<?php endforeach?>
<p><?= $t('Enable a second language, create and publish its homepage, then choose it as the default. Existing content is preserved. URL changes keep redirects where possible.','Aktivieren Sie eine zweite Sprache, erstellen und veröffentlichen Sie deren Startseite und wählen Sie sie dann als Standard. Inhalte bleiben erhalten. URL-Änderungen behalten nach Möglichkeit Weiterleitungen.') ?></p>
<p><?= $t('Choosing one language switches this plugin off. Turn it on again under Plugins to manage website languages.','Die Auswahl einer einzigen Sprache deaktiviert dieses Plugin. Unter Plugins können Sie es erneut aktivieren.') ?></p>
<button type="submit" class="cms-solid-button"><?= $t('Save languages','Sprachen speichern') ?></button>
</form></div><?php require __DIR__.'/footer.php';?></main></body></html>
