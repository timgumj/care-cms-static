<?php
use CareFile\{LayoutSets,SiteOptions,Languages,Renderer as View,Assets};
$screenTitle=$t('Site layouts','Website-Layouts');
$state=['icons'=>Assets::url('/assets/admin-icons.svg'),'sets'=>LayoutSets::all($site),'library'=>$site['layoutSetLibrary']??[],'version'=>$site['layoutSetsVersion']??1,'token'=>$token,'locales'=>array_map(static fn($l)=>['locale'=>$l,'code'=>Languages::code($l),'name'=>Languages::CHOICES[$l]],SiteOptions::languages($site)),'contentKinds'=>array_map(static fn($p)=>\CareFile\Plugins::isEvent($p)?'event':($p['kind']==='article'?'post':'page'),$site['pages']),'choices'=>LayoutSets::choices($site),'canPublish'=>$editingPermissions['publish']];
require __DIR__.'/head.php';require __DIR__.'/chrome.php';
?>
<link rel="stylesheet" href="<?=Assets::url('/assets/site-layouts.css')?>">
<script id="care-site-layouts-state" type="application/json"><?=json_encode($state,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?></script>
<script src="<?=Assets::url('/assets/site-layouts.js')?>" defer></script>
<main class="file-workspace-content care-admin-screen"><div class="care-admin-shell care-layout-screen" data-site-layouts>
<header class="care-admin-heading"><h1><?=$screenTitle?></h1></header>
<section class="care-layout-board" aria-label="<?=$screenTitle?>">
<div class="care-layout-toolbar">
<button type="button" class="cms-solid-button" data-layout-add><?=studioIcon('plus')?> <?=$t('Add layout','Layout hinzufügen')?></button>
<button type="button" class="cms-outline-button" data-layout-library aria-expanded="false"><?=studioIcon('layers')?> <?=$t('Saved layouts','Gespeicherte Layouts')?></button>
<label><?=$t('Content language','Inhaltssprache')?> <select data-layout-locale><?php foreach($state['locales'] as $l):?><option value="<?=View::escape($l['locale'])?>"><?=View::escape($l['name'])?></option><?php endforeach?></select></label>
</div>
<dialog data-layout-library-panel class="care-layout-library" aria-labelledby="care-layout-library-title"><header><h2 id="care-layout-library-title"><?=$t('Saved layouts','Gespeicherte Layouts')?></h2><button type="button" data-layout-library-close aria-label="<?=$t('Close','Schließen')?>"><?=studioIcon('close')?></button></header><div data-layout-library-items></div></dialog>

<p role="alert" data-layout-error hidden></p>
<div class="care-layout-grid" data-layout-grid></div>
</section>
<div class="care-layout-save"><button type="button" class="cms-solid-button" data-layout-publish<?=!$state['canPublish']?' disabled':''?>><?=$t('Apply layouts','Layouts anwenden')?></button><span data-layout-status role="status" aria-live="polite"></span></div>
<dialog class="care-layout-dialog" data-layout-dialog aria-labelledby="layout-dialog-title">
<form method="dialog" data-layout-form>
<header><h2 id="layout-dialog-title"><?=$t('Layout rules','Layout-Regeln')?></h2><button type="button" data-layout-close aria-label="<?=$t('Close','Schließen')?>"><?=studioIcon('close')?></button></header>
<div class="care-layout-dialog-body"><label><?=$t('Layout name','Layout-Name')?><input name="name" maxlength="100" required></label>
<nav class="care-layout-rule-tabs" aria-label="<?=$t('Layout rules','Layout-Regeln')?>"><button type="button" data-rule-tab="include" aria-pressed="true"><?=$t('Show on','Anzeigen auf')?></button><button type="button" data-rule-tab="exclude" aria-pressed="false"><?=$t('Skip on','Auslassen auf')?></button></nav>
<label class="care-layout-rule-search"><span class="care-layout-sr-only"><?=$t('Find a destination','Ziel suchen')?></span><input type="search" data-layout-search placeholder="<?=$t('Find a destination','Ziel suchen')?>"></label>
<div data-layout-rule-options></div>
</div><footer><button type="button" data-layout-close><?=$t('Cancel','Abbrechen')?></button><button type="submit" class="cms-solid-button"><?=$t('Save rules','Regeln speichern')?></button></footer>
</form></dialog>
</div><?php require __DIR__.'/footer.php';?></main></body></html>
