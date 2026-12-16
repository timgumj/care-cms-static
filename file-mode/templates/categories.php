<?php
use CareFile\Renderer as View;
use CareFile\Categories;
$screenTitle = $editing!==null ? $t('Edit category','Kategorie bearbeiten') : $t('Categories','Kategorien');
$active = 'articles';
$names = \CareFile\SiteOptions::defaults($site)['categories'];
$meta = $site['categoryMeta'] ?? [];
$tplSelect = static function (string $selected) use ($templates,$t): string {
  $html = '<select name="template"><option value="">'.$t('Inherit (parent or site default)','Erben (übergeordnet oder Standard)').'</option>';
  foreach ($templates as $id=>$name) $html .= '<option value="'.View::escape($id).'"'.($id===$selected?' selected':'').'>'.View::escape($name).'</option>';
  return $html.'</select>';
};
$packageSite = isset($site['packageVersion']);
$archiveLocale = 'de-AT';
foreach ($site['pages'] as $candidate) if ($candidate['kind']==='archive') { $archiveLocale = $candidate['locale']; break; }
$viewUrl = static fn(string $slug):string=>\CareFile\Renderer::archivePath($archiveLocale).'category/'.rawurlencode($slug).'/';
$parentSelect = static function (?string $current,string $selected) use ($site,$t): string {
  $html = '<select name="parent" id="category-parent"><option value="">'.$t('None','Keine').'</option>';
  foreach (Categories::parentChoices($site,$current) as $slug=>$choice) $html .= '<option value="'.View::escape($slug).'"'.($slug===$selected?' selected':'').($choice['disabled']&&$slug!==$selected?' disabled':'').'>'.View::escape($choice['label']).'</option>';
  return $html.'</select>';
};
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content file-content-list file-categories">
<div class="file-content-table-wrap">
<?php if ($editing!==null): $row = ['slug'=>$editing,'name'=>$names[$editing],'parent'=>$meta[$editing]['parent']??'','description'=>$meta[$editing]['description']??'']; ?>
  <div class="file-content-list-head"><h1><?= $screenTitle ?></h1></div>
  <?php if ($error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif ?>
  <form method="post" action="/manage/categories/" class="file-category-edit"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="current" value="<?= View::escape($editing) ?>">
    <div class="file-category-field"><label for="category-name"><?= $t('Name','Name') ?></label><div><input id="category-name" name="name" maxlength="100" required value="<?= View::escape($row['name']) ?>"><p><?= $t('The name is how it appears on your site.','Der Name erscheint so auf Ihrer Website.') ?></p></div></div>
    <div class="file-category-field"><label for="category-slug"><?= $t('Slug','Slug') ?></label><div><input id="category-slug" name="slug" maxlength="60" required value="<?= View::escape($editing) ?>"><p><?= $t('The slug is the URL-friendly version of the name: lowercase letters, numbers and hyphens.','Der Slug ist die URL-freundliche Form des Namens: Kleinbuchstaben, Zahlen und Bindestriche.') ?></p></div></div>
    <div class="file-category-field"><label for="category-parent"><?= $t('Parent category','Übergeordnete Kategorie') ?></label><div><?= $parentSelect($editing,$row['parent']) ?><p><?= $t('Nest categories up to three levels: parent, sub and sub of sub.','Kategorien lassen sich bis zu drei Ebenen verschachteln: Haupt-, Unter- und Unter-Unterkategorie.') ?></p></div></div>
    <div class="file-category-field"><label for="category-description"><?= $t('Description','Beschreibung') ?></label><div><textarea id="category-description" name="description" rows="5" maxlength="1000"><?= View::escape($row['description']) ?></textarea></div></div>
    <div class="file-category-field"><label for="category-template"><?= $t('Blog design','Blogdesign') ?></label><div><?= $tplSelect($meta[$editing]['template']??'') ?><p><?= $t('Shared blog template for articles in this category. Sub categories inherit it.','Gemeinsame Blogvorlage für Artikel dieser Kategorie. Unterkategorien erben sie.') ?></p></div></div>
    <div class="file-category-actions"><button class="cms-solid-button"><?= $t('Update','Aktualisieren') ?></button><a href="/manage/categories/"><?= $t('Back to categories','Zurück zu den Kategorien') ?></a></div>
  </form>
  <?php if ($editing!==$default): ?><form method="post" action="/manage/categories/" class="file-category-delete" data-confirm="<?= View::escape($t('Delete this category? Its articles move to the default category.','Diese Kategorie löschen? Ihre Artikel wechseln in die Standardkategorie.')) ?>"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="current" value="<?= View::escape($editing) ?>"><button><?= $t('Delete','Löschen') ?></button></form><?php endif ?>
<?php else: ?>
  <div class="file-content-list-head"><h1><?= $screenTitle ?></h1><div>
  <form method="get" class="file-list-search"><div class="file-search-field"><?= studioIcon('search') ?><input type="search" aria-label="<?= $t('Search','Suchen') ?>" placeholder="<?= $t('Search','Suchen') ?>" name="q" value="<?= View::escape($query) ?>"></div><button type="submit" class="cms-solid-button"><?= $t('Search categories','Kategorien suchen') ?></button></form></div></div>
  <?php if ($error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif ?>
  <?php if ($status==='added'): ?><p class="notice" role="status"><?= $t('Category added.','Kategorie hinzugefügt.') ?></p><?php endif ?>
  <?php if ($status==='updated'): ?><p class="notice" role="status"><?= $t('Category updated.','Kategorie aktualisiert.') ?></p><?php endif ?>
  <?php if ($status==='deleted'): ?><p class="notice" role="status"><?= (int)($_GET['count']??0) ?> <?= $t('categories deleted.','Kategorien gelöscht.') ?></p><?php endif ?>
  <?php if ($status==='none'): ?><p class="notice" role="status"><?= $t('Choose an action and select at least one category.','Aktion wählen und mindestens eine Kategorie auswählen.') ?></p><?php endif ?>
  <div class="file-category-layout">
    <form method="post" action="/manage/categories/" class="file-category-add" data-category-add><h2><?= $t('Add category','Kategorie hinzufügen') ?></h2>
      <input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="action" value="add">
      <label><?= $t('Name','Name') ?><input name="name" maxlength="100" required></label><p><?= $t('The name is how it appears on your site.','Der Name erscheint so auf Ihrer Website.') ?></p>
      <label><?= $t('Slug','Slug') ?><input name="slug" maxlength="60"></label><p><?= $t('Used in the web address. Filled in from the name if left empty.','Wird in der Webadresse verwendet. Wird aus dem Namen erzeugt, wenn leer.') ?></p>
      <label for="category-parent"><?= $t('Parent category','Übergeordnete Kategorie') ?></label><?= $parentSelect(null,'') ?><p><?= $t('Up to three levels: parent, sub and sub of sub.','Bis zu drei Ebenen: Haupt-, Unter- und Unter-Unterkategorie.') ?></p>
      <label><?= $t('Description','Beschreibung') ?><textarea name="description" rows="4" maxlength="1000"></textarea></label>
      <label><?= $t('Blog design','Blogdesign') ?><?= $tplSelect('') ?></label><p><?= $t('Published shared blog template for this category.','Veröffentlichte gemeinsame Blogvorlage für diese Kategorie.') ?></p>
      <button class="cms-solid-button"><?= $t('Add category','Kategorie hinzufügen') ?></button>
    </form>
    <div>
      <form id="bulk-form" method="post" action="/manage/categories/" data-bulk-form data-confirm-purge="<?= View::escape($t('Delete the selected categories? Their articles move to the default category.','Die ausgewählten Kategorien löschen? Ihre Artikel wechseln in die Standardkategorie.')) ?>"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="action" value="bulk"></form>
      <?php $bar = static function(string $where) use ($t,$rows): void { ?>
        <div class="file-bulk-bar" data-bulk-bar>
          <select name="bulk_<?= $where ?>" form="bulk-form" aria-label="<?= $t('Bulk actions','Sammelaktionen') ?>"><option value=""><?= $t('Bulk actions','Sammelaktionen') ?></option><option value="delete"><?= $t('Delete','Löschen') ?></option></select>
          <button type="submit" form="bulk-form" name="apply" value="<?= $where ?>" class="file-bulk-apply"><?= $t('Apply','Anwenden') ?></button>
          <span class="file-page-count"><?= count($rows) ?> <?= count($rows)===1?$t('item','Eintrag'):$t('items','Einträge') ?></span>
        </div>
      <?php }; ?>
      <?php $bar('top') ?>
      <div class="cms-table-scroll"><table class="cms-content-table file-content-datagrid care-data-table"><thead><tr>
        <th scope="col" class="file-check-col"><input type="checkbox" data-bulk-all aria-label="<?= $t('Select all','Alle auswählen') ?>"></th>
        <th scope="col"><?= $t('Name','Name') ?></th><th scope="col"><?= $t('Description','Beschreibung') ?></th><th scope="col"><?= $t('Slug','Slug') ?></th><th scope="col"><?= $t('Count','Anzahl') ?></th></tr></thead><tbody>
      <?php foreach ($rows as $row): $slug = $row['slug']; $url = '/manage/categories/'.rawurlencode($slug).'/'; $isDefault = $slug===$default; ?>
        <tr><td class="file-check-col"><?php if (!$isDefault): ?><input type="checkbox" name="ids[]" value="<?= View::escape($slug) ?>" form="bulk-form" data-bulk-row aria-label="<?= $t('Select','Auswählen') ?> <?= View::escape($row['name']) ?>"><?php endif ?></td>
        <td><div class="care-content-title"><a class="care-content-name" href="<?= $url ?>"><?= $query===''?str_repeat('— ',$row['depth']):'' ?><?= View::escape($row['name']) ?></a><?php if ($isDefault): ?> <span class="care-homepage-label"><?= $t('Default','Standard') ?></span><?php endif ?>
          <nav class="care-content-actions care-row-actions" aria-label="<?= $t('Category actions','Kategorieaktionen') ?>">
            <a href="<?= $url ?>"><?= $t('Edit','Bearbeiten') ?></a>
            <a href="#quick-<?= View::escape($slug) ?>" data-quick-edit="quick-<?= View::escape($slug) ?>"><?= $t('Quick edit','Schnellbearbeitung') ?></a>
            <a href="<?= View::escape(($packageSite?\CareFile\SitePackage::frontend():'').$viewUrl($slug)) ?>" target="_blank" rel="noopener"><?= $t('View','Ansehen') ?></a>
            <?php if (!$isDefault): ?><form action="/manage/categories/" method="post" data-confirm="<?= View::escape($t('Delete this category? Its articles move to the default category.','Diese Kategorie löschen? Ihre Artikel wechseln in die Standardkategorie.')) ?>"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="current" value="<?= View::escape($slug) ?>"><button><?= $t('Delete','Löschen') ?></button></form><?php endif ?>
          </nav></div></td>
        <td><?= $row['description']!=='' ? View::escape(mb_strimwidth($row['description'],0,90,'…')) : '—' ?></td><td><?= View::escape($slug) ?></td><td><?= (int)($counts[$slug]??0) ?></td></tr>
        <tr class="file-quick-row" id="quick-<?= View::escape($slug) ?>" hidden><td></td><td colspan="4"><form method="post" action="/manage/categories/" class="file-quick-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="current" value="<?= View::escape($slug) ?>"><input type="hidden" name="description" value="<?= View::escape($row['description']) ?>"><input type="hidden" name="template" value="<?= View::escape($meta[$slug]['template']??'') ?>">
          <label><?= $t('Name','Name') ?><input name="name" maxlength="100" required value="<?= View::escape($row['name']) ?>"></label>
          <label><?= $t('Slug','Slug') ?><input name="slug" maxlength="60" required value="<?= View::escape($slug) ?>"></label>
          <label><?= $t('Parent category','Übergeordnete Kategorie') ?><?= str_replace('id="category-parent"','',$parentSelect($slug,$row['parent'])) ?></label>
          <button class="cms-solid-button"><?= $t('Update','Aktualisieren') ?></button><button type="button" data-quick-cancel><?= $t('Cancel','Abbrechen') ?></button></form></td></tr>
      <?php endforeach ?>
      <?php if (!$rows): ?><tr><td colspan="5"><?= $t('No categories found.','Keine Kategorien gefunden.') ?></td></tr><?php endif ?></tbody></table></div>
      <?php $bar('bottom') ?>
      <p class="file-category-note"><?= $t('Deleting a category does not delete its articles. They move to the default category, and sub categories move up one level. The default category cannot be deleted.','Das Löschen einer Kategorie löscht keine Artikel. Sie wechseln in die Standardkategorie, Unterkategorien rücken eine Ebene nach oben. Die Standardkategorie kann nicht gelöscht werden.') ?></p>
    </div>
  </div>
<?php endif ?>
</div><?php require __DIR__.'/footer.php'; ?></main></body></html>
