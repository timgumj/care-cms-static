<?php

use CareFile\Renderer as View;



$screenTitle = !empty($eventScreen)?$t('New event','Neue Veranstaltung'):($kind==='article' ? $t('New article','Neuer Artikel') : $t('New page','Neue Seite'));

$active = !empty($eventScreen)?'events':($kind==='article' ? 'articles' : 'pages');

require __DIR__.'/head.php';

require __DIR__.'/chrome.php';

?>

<main class="file-workspace-content"><section class="cms-settings">

<h1><?= $screenTitle ?></h1>

<form method="post" action="<?=!empty($eventScreen)?'/manage/events/new/':'/manage/new/'?>" class="cms-settings-form<?= !empty($eventScreen)?' file-event-create':'' ?>" data-entry-create>

<input type="hidden" name="_token" value="<?= View::escape($token) ?>">
<?php if($kind==='article'&&($_GET['mode']??'')==='design'):?><input type="hidden" name="editor" value="design"><?php endif?>

<label><?= $t('Title','Titel') ?><input name="title" required maxlength="255"></label>

<label><?= $t('URL slug','URL-Pfad') ?><input name="slug" required maxlength="100" placeholder="<?= !empty($eventScreen)?'community-event':'practice-news' ?>"></label>
<?php if($kind==='article'&&!empty($eventScreen)): ?>
<label><?= $t('Category','Kategorie') ?><select name="category" required><?php foreach($site['categories'] as $slug=>$name):if($slug==='uncategorized'||str_starts_with($slug,'event-')!==!empty($eventScreen))continue;?><option value="<?=View::escape($slug)?>"><?=View::escape($name)?></option><?php endforeach?></select></label>
<p><?= $t('Choose a category for this event.','Wählen Sie eine Kategorie für diese Veranstaltung.') ?></p>
<?php endif?>

<?php if(!empty($eventScreen)): $eventLabels=json_decode(file_get_contents(dirname(__DIR__,2).'/resources/editor/event-field-labels.json'),true); ?>
<fieldset class="file-event-details"><legend><?= $t('Event details','Veranstaltungsdetails') ?></legend><div class="file-event-fields">
<?php foreach(\CareFile\Fields::all($site) as $definition):if(($definition['plugin']??'')!=='events')continue;$key=$definition['key'];$label=$definition['label'];if(isset($eventLabels[$key])&&$label===$eventLabels[$key]['en'])$label=$t($label,$eventLabels[$key]['de']); ?>
<label><?= View::escape($label) ?><input name="fields[<?= View::escape($key) ?>]" type="<?= View::escape(in_array($definition['type'],['date','time','url','number'],true)?$definition['type']:'text') ?>"<?= $definition['type']==='time'?' step="60"':'' ?><?= in_array($definition['type'],['text','url'],true)?' maxlength="500"':'' ?>><?php if($definition['type']==='time'):?><small><?= $t('Choose a time using the time picker.','Wählen Sie eine Uhrzeit mit der Zeitauswahl.') ?></small><?php endif?></label>
<?php endforeach ?></div></fieldset>
<?php endif ?>

<p><?= $t('The URL is generated from your title. You can edit it if needed.','Der URL-Pfad wird aus dem Titel erstellt und kann angepasst werden.') ?></p>

<?php if(isset($site['packageVersion'])):$package=json_decode((string)file_get_contents(careFileStore()->root.'/site-package.json'),true,128,JSON_THROW_ON_ERROR);?>

<label><?=$t('Page template','Seitenvorlage')?><select name="template" required><?php foreach($package['templates'] as $template):if($template['kind']!==$kind||($template['reviewOnly']??false)||(!empty($package['creationTemplates'][$kind])&&$template['id']!==$package['creationTemplates'][$kind]))continue;?><option value="<?=View::escape($template['id'])?>"><?=View::escape($template['title'])?></option><?php endforeach?></select></label>

<p><?=$t('Your draft starts with this approved layout. Change its text and images in the editor.','Der Entwurf verwendet dieses freigegebene Layout. Texte und Bilder bearbeiten Sie im Editor.')?></p>

<?php endif?>

<?php if(empty($eventScreen)&&\CareFile\PageBuilder::enabled()&&$can('workspace:layouts')):$requestedPattern=(string)($_GET['pattern']??''); ?>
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

<label><?= $t('Language','Sprache') ?><input readonly value="<?= View::escape(\CareFile\Languages::CHOICES[\CareFile\Languages::primary($site)]) ?>"><input type="hidden" name="locale" value="<?= \CareFile\Languages::primary($site) ?>"></label>

<button class="submit"><?= $t('Create draft','Entwurf erstellen') ?></button>

</form>

</section><?php require __DIR__.'/footer.php'; ?></main></body></html>
