<?php
use CareFile\Renderer as View;

$screenTitle = $kind==='article' ? $t('New article','Neuer Artikel') : $t('New page','Neue Seite');
$active = $kind==='article' ? 'articles' : 'pages';
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings">
<h1><?= $screenTitle ?></h1>
<form method="post" action="/manage/new/" class="cms-settings-form" data-entry-create>
<input type="hidden" name="_token" value="<?= View::escape($token) ?>">
<label><?= $t('Title','Titel') ?><input name="title" required maxlength="255"></label>
<label><?= $t('URL slug','URL-Pfad') ?><input name="slug" required maxlength="100" placeholder="practice-news"></label>
<p><?= $t('The URL is generated from your title. You can edit it if needed.','Der URL-Pfad wird aus dem Titel erstellt und kann angepasst werden.') ?></p>
<?php if(isset($site['packageVersion'])):$package=json_decode((string)file_get_contents(careFileStore()->root.'/site-package.json'),true,128,JSON_THROW_ON_ERROR);?>
<label><?=$t('Page template','Seitenvorlage')?><select name="template" required><?php foreach($package['templates'] as $template):if($template['kind']!==$kind||($template['reviewOnly']??false)||(!empty($package['creationTemplates'][$kind])&&$template['id']!==$package['creationTemplates'][$kind]))continue;?><option value="<?=View::escape($template['id'])?>"><?=View::escape($template['title'])?></option><?php endforeach?></select></label>
<p><?=$t('Your draft starts with this approved layout. Change its text and images in the editor.','Der Entwurf verwendet dieses freigegebene Layout. Texte und Bilder bearbeiten Sie im Editor.')?></p>
<?php endif?>
<label><?= $t('Type','Typ') ?><select name="kind">
  <option value="page"<?= $kind==='page'?' selected':'' ?>><?= $t('Page','Seite') ?></option>
  <option value="article"<?= $kind==='article'?' selected':'' ?>><?= $t('Article','Artikel') ?></option>
</select></label>
<label><?= $t('Language','Sprache') ?><select name="locale"><option value="de-AT">Deutsch</option><option value="en-AT" <?= $site['language']==='en-AT'?'selected':'' ?>>English</option></select></label>
<button class="submit"><?= $t('Create draft','Entwurf erstellen') ?></button>
</form>
<?php require __DIR__.'/footer.php'; ?>
</section></main></body></html>

