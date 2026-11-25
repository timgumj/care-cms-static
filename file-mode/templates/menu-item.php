<?php
use CareFile\Renderer as View;
$name = 'items['.$index.']';
$field = 'menu_'.$index.'_';
$empty = $t('Menu item','Menüpunkt');
?>
<section class="menu-item" data-menu-item>
<div class="menu-item-bar">
  <button type="button" class="menu-drag" draggable="true" data-menu-drag aria-label="<?= $t('Drag to reorder','Zum Sortieren ziehen') ?>"><?= studioIcon('grip') ?></button>
  <button type="button" data-menu-details data-empty-label="<?= $empty ?>" aria-expanded="true"><span aria-hidden="true"><?= studioIcon('chevron-down') ?></span><span data-menu-label><?= View::escape($item['title'] ?: $empty) ?></span></button>
  <div class="menu-item-actions">
    <button type="button" data-menu-up aria-label="<?= $t('Move up','Nach oben') ?>"><?= studioIcon('arrow-up') ?></button>
    <button type="button" data-menu-down aria-label="<?= $t('Move down','Nach unten') ?>"><?= studioIcon('arrow-down') ?></button>
    <button type="button" data-menu-remove><?= $t('Remove from menu','Aus dem Menü entfernen') ?></button>
  </div>
</div>
<div class="menu-item-fields">
  <div><label for="<?= $field ?>title"><?= $t('Navigation label','Menütitel') ?></label><input id="<?= $field ?>title" name="<?= $name ?>[title]" value="<?= View::escape($item['title']) ?>" maxlength="100" required data-menu-title></div>
  <div class="file-menu-type"><label for="<?= $field ?>type"><?= $t('Link type','Linktyp') ?></label><select id="<?= $field ?>type" name="<?= $name ?>[type]" data-menu-type>
    <option value="page" <?= $item['type']==='page'?'selected':'' ?>><?= $t('Page or article','Seite oder Artikel') ?></option><option value="custom" <?= $item['type']==='custom'?'selected':'' ?>><?= $t('Custom link','Individueller Link') ?></option>
  </select></div>
  <div class="menu-item-destination" data-menu-page><label for="<?= $field ?>page_path"><?= $t('Page or article','Seite oder Artikel') ?></label>
    <select id="<?= $field ?>page_path" name="<?= $name ?>[page_path]" data-menu-page-select><option value=""><?= $t('Choose content','Inhalt auswählen') ?></option>
    <?php if ($item['type']==='page' && $item['url'] && !in_array($item['url'],array_column($pages,'path'),true)): ?><option value="<?= View::escape($item['url']) ?>" selected><?= View::escape($item['url']) ?> · <?= $t('Unavailable','Nicht verfügbar') ?></option><?php endif ?>
    <?php foreach ($pages as $page): ?><option value="<?= View::escape($page['path']) ?>" data-page-title="<?= View::escape($page['title']) ?>" <?= $item['type']==='page' && $item['url']===$page['path']?'selected':'' ?>><?= View::escape($page['title'].' · '.$page['path']) ?></option><?php endforeach ?>
    </select>
  </div>
  <div class="menu-item-destination" data-menu-custom><label for="<?= $field ?>custom_url"><?= $t('Custom URL','Individuelle URL') ?></label><input id="<?= $field ?>custom_url" name="<?= $name ?>[custom_url]" value="<?= $item['type']==='custom'?View::escape($item['url']):'' ?>" maxlength="2048"></div>
  <label class="menu-checkbox"><input type="checkbox" name="<?= $name ?>[new_tab]" value="1" <?= $item['new_tab']?'checked':'' ?>><?= $t('Open in a new tab','In neuem Tab öffnen') ?></label>
  <label class="menu-checkbox"><input type="checkbox" name="<?= $name ?>[button]" value="1" <?= $item['button']?'checked':'' ?>><?= $t('Display as a button','Als Schaltfläche anzeigen') ?></label>
</div></section>
