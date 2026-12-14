<?php

use CareFile\Renderer as View;



$screenTitle = !empty($eventScreen)?$t('New event','Neue Veranstaltung'):($kind==='article' ? $t('New article','Neuer Artikel') : $t('New page','Neue Seite'));

$active = !empty($eventScreen)?'events':($kind==='article' ? 'articles' : 'pages');

require __DIR__.'/head.php';

require __DIR__.'/chrome.php';

?>

<main class="file-workspace-content"><section class="cms-settings">

<h1><?= $screenTitle ?></h1>

<form method="post" action="<?=!empty($eventScreen)?'/manage/events/new/':'/manage/new/'?>" class="cms-settings-form" data-entry-create>

<input type="hidden" name="_token" value="<?= View::escape($token) ?>">

<label><?= $t('Title','Titel') ?><input name="title" required maxlength="255"></label>

<label><?= $t('URL slug','URL-Pfad') ?><input name="slug" required maxlength="100" placeholder="practice-news"></label>
<?php if($kind==='article'&&!empty($eventScreen)): ?>
<label>Collection<select name="category" required><?php foreach($site['categories'] as $slug=>$name):if($slug==='uncategorized'||str_starts_with($slug,'event-')!==!empty($eventScreen))continue;?><option value="<?=View::escape($slug)?>"><?=View::escape($name)?></option><?php endforeach?></select></label>
<p>Choose the archive where this event should appear when it finishes.</p>
<?php endif?>

<p><?= $t('The URL is generated from your title. You can edit it if needed.','Der URL-Pfad wird aus dem Titel erstellt und kann angepasst werden.') ?></p>

<?php if(isset($site['packageVersion'])):$package=json_decode((string)file_get_contents(careFileStore()->root.'/site-package.json'),true,128,JSON_THROW_ON_ERROR);?>

<label><?=$t('Page template','Seitenvorlage')?><select name="template" required><?php foreach($package['templates'] as $template):if($template['kind']!==$kind||($template['reviewOnly']??false)||(!empty($package['creationTemplates'][$kind])&&$template['id']!==$package['creationTemplates'][$kind]))continue;?><option value="<?=View::escape($template['id'])?>"><?=View::escape($template['title'])?></option><?php endforeach?></select></label>

<p><?=$t('Your draft starts with this approved layout. Change its text and images in the editor.','Der Entwurf verwendet dieses freigegebene Layout. Texte und Bilder bearbeiten Sie im Editor.')?></p>

<?php endif?>

<?php if(\CareFile\PageBuilder::enabled()&&$can('workspace:layouts')):$requestedPattern=(string)($_GET['pattern']??''); ?>
<fieldset class="care-layout-picker"><legend><?=$t('Choose a starting layout','Startlayout auswählen')?></legend>
<p><?=$t('Start empty or choose a saved page. Each layout creates an independent draft.','Leer beginnen oder eine gespeicherte Seite auswählen. Jedes Layout erstellt einen unabhängigen Entwurf.')?> <a href="/manage/layouts/"><?=$t('Open layout library','Layout-Bibliothek öffnen')?></a></p>
<label><?=$t('Reusable layout','Wiederverwendbares Layout')?><select name="builderPattern"><option value=""><?=$t('Start empty / use the standard blog design','Leer beginnen / Standard-Blogdesign verwenden')?></option><?php foreach($site['builderLibrary']??[] as $pattern):if(!in_array($pattern['kind'],['page','post'],true)||(!$editingPermissions['design']&&$pattern['kind']!=='post'))continue; $patternKind=$pattern['kind']==='post'?'article':'page';?><option data-kind="<?=$patternKind?>" value="<?=View::escape($pattern['id'])?>" <?=$patternKind!==$kind?'disabled':''?> <?=$patternKind===$kind&&$requestedPattern===$pattern['id']?'selected':''?>><?=View::escape($pattern['name'])?></option><?php endforeach?></select></label>
<div class="care-layout-choices"><button type="button" data-layout-choice="" class="care-layout-choice"><?=$t('Empty page / standard article','Leere Seite / Standardartikel')?></button><?php foreach($site['builderLibrary']??[] as $pattern):if(!in_array($pattern['kind'],['page','post'],true)||(!$editingPermissions['design']&&$pattern['kind']!=='post'))continue;?><button type="button" class="care-layout-choice" data-kind="<?=$pattern['kind']==='post'?'article':'page'?>" data-layout-choice="<?=View::escape($pattern['id'])?>"><?=View::escape($pattern['name'])?></button><?php endforeach?></div>
</fieldset><link rel="stylesheet" href="<?=View::escape(\CareFile\Assets::url('/assets/layout-library.css'))?>">
<?php endif?>

<?php if(!empty($eventScreen)):?><input type="hidden" name="kind" value="article"><?php else:?><label><?= $t('Type','Typ') ?><select name="kind">

  <option value="page" <?= !$canCreatePage?'disabled':'' ?><?= $kind==='page'?' selected':'' ?>><?= $t('Page','Seite') ?></option>

  <option value="article" <?= !$canCreateArticle?'disabled':'' ?><?= $kind==='article'?' selected':'' ?>><?= $t('Article','Artikel') ?></option>

</select></label><?php endif?>

<label><?= $t('Language','Sprache') ?><select name="locale"><option value="de-AT">Deutsch</option><option value="en-AT" <?= $site['language']==='en-AT'?'selected':'' ?>>English</option></select></label>

<button class="submit"><?= $t('Create draft','Entwurf erstellen') ?></button>

</form>

</section><?php require __DIR__.'/footer.php'; ?></main></body></html>
