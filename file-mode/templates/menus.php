<?php
use CareFile\Renderer as View;
$screenTitle = $t('Navigation menus','Menüs');
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><div class="menu-editor">
  <h1><?= $screenTitle ?></h1>
  <?php if(isset($site['packageVersion'])):?><nav class="menu-language-tabs" aria-label="<?=$t('Menu location','Menüposition')?>"><?php foreach(['header'=>$t('Header','Kopfbereich'),'footer'=>$t('Footer','Fußbereich')] as $location=>$label):?><a href="?menu_location=<?=$location?>&amp;menu_locale=<?=View::escape($menuLocale)?>" <?=($menuLocation??'header')===$location?'aria-current="page"':''?>><?=$label?></a><?php endforeach?></nav><?php endif?>
  <p><?= $t('Choose pages, articles or custom links. Drag to reorder or use the arrow buttons.','Wählen Sie Seiten, Artikel oder individuelle Links. Ändern Sie die Reihenfolge per Ziehen oder mit den Pfeiltasten.') ?></p>
  <div class="file-menu-toolbar"><nav class="menu-language-tabs" aria-label="<?= $t('Menu language','Menüsprache') ?>">
    <?php foreach (['de'=>'Deutsch','en'=>'English'] as $key=>$label): ?><a href="?menu_locale=<?= $key ?>&amp;menu_location=<?=View::escape($menuLocation??'header')?>" <?= $key===$menuLocale?'aria-current="page"':'' ?>><?= $label ?></a><?php endforeach ?>
  </nav><button type="submit" class="submit" form="file-menu-form"><?= $t('Save menu','Menü speichern') ?></button></div>
  <?php if ($status==='saved'): ?><p class="notice" role="status"><?= $t('Menu published.','Menü veröffentlicht.') ?></p><?php endif ?>
  <form method="post" id="file-menu-form" data-menu-form><div data-menu-items>
    <?php foreach ($items as $index=>$item) require __DIR__.'/menu-item.php'; ?>
  </div>
  <button type="button" class="menu-add" data-menu-add disabled><?= $t('Add menu item','Menüpunkt hinzufügen') ?></button>
  <input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= (int) $site['configVersion'] ?>">
  </form>
  <template data-menu-template><?php
    $index = '__INDEX__';
    $item = ['title'=>'','url'=>'','type'=>'page','button'=>false,'new_tab'=>false];
    require __DIR__.'/menu-item.php';
  ?></template>
</div><?php require __DIR__.'/footer.php'; ?></main></body></html>
