<?php
use CareFile\Renderer as View;
$screenTitle = !empty($eventScreen)?$t('Events','Veranstaltungen'):($kind==='article' ? $t('Articles','Artikel') : $t('Pages','Seiten'));
$active = !empty($eventScreen)?'events':($kind==='article' ? 'articles' : 'pages');
$queryLink = static fn(array $changes):string=>'?'.View::escape(http_build_query(array_replace($listOptions,$changes)));
$canPublish = $can('publishFromList')&&$editingPermissions['publish'];
$canTrash = $can('trashContent');
$bulkBar = function (string $where) use ($t,$number,$last,$total,$queryLink,$canPublish,$canTrash): void {
  $page = static fn(int $n):string=>$queryLink(['page'=>$n]);
  $icon = static fn(string $direction,bool $edge):string => $edge
    ? '<span class="care-chevron-pair" aria-hidden="true">'.studioIcon('chevron-'.$direction).studioIcon('chevron-'.$direction).'</span>'
    : studioIcon('chevron-'.$direction);
  $box = static fn(string $label,string $glyph,?string $href):string=>$href!==null
    ? '<a class="file-page-box" href="'.$href.'" aria-label="'.$label.'">'.$glyph.'</a>'
    : '<span class="file-page-box" aria-disabled="true" aria-label="'.$label.'">'.$glyph.'</span>';
  $name = 'bulk_'.$where; ?>
  <div class="file-bulk-bar" data-bulk-bar>
    <?php if ($canPublish||$canTrash): ?><select name="<?= $name ?>" form="bulk-form" aria-label="<?= $t('Bulk actions','Sammelaktionen') ?>">
      <option value=""><?= $t('Bulk actions','Sammelaktionen') ?></option>
      <?php if ($canPublish): ?><optgroup label="<?= $t('Bulk edit','Sammelbearbeitung') ?>"><option value="publish"><?= $t('Publish','Veröffentlichen') ?></option><option value="unpublish"><?= $t('Unpublish','Zurückziehen') ?></option></optgroup><?php endif ?>
      <?php if ($canTrash): ?><option value="trash"><?= $t('Move to Trash','In den Papierkorb') ?></option><?php endif ?>
    </select>
    <button type="submit" form="bulk-form" name="apply" value="<?= $where ?>" class="file-bulk-apply"><?= $t('Apply','Anwenden') ?></button><?php endif ?>
    <nav class="file-page-nav" aria-label="<?= $t('List pagination','Seitennavigation') ?>">
      <span class="file-page-count"><?= (int)$total ?> <?= $total===1?$t('item','Eintrag'):$t('items','Einträge') ?></span>
      <?= $box($t('First page','Erste Seite'),$icon('left',true),$number>1?$page(1):null) ?>
      <?= $box($t('Previous page','Vorherige Seite'),$icon('left',false),$number>1?$page($number-1):null) ?>
      <span class="file-page-current"><?= $number ?> <?= $t('of','von') ?> <?= $last ?></span>
      <?= $box($t('Next page','Nächste Seite'),$icon('right',false),$number<$last?$page($number+1):null) ?>
      <?= $box($t('Last page','Letzte Seite'),$icon('right',true),$number<$last?$page($last):null) ?>
    </nav>
  </div>
<?php };
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content file-content-list">
<div class="file-content-table-wrap">
  <header class="file-content-list-head care-screen-heading"><h1><?= $screenTitle ?></h1><div>
  <form method="get" class="file-list-search"><div class="file-search-field"><?= studioIcon('search') ?><input id="content-search" type="search" aria-label="<?= $t('Search','Suchen') ?>" placeholder="<?= $t('Search','Suchen') ?>" name="q" value="<?= View::escape($listOptions['q']) ?>"></div><button type="submit" class="cms-solid-button"><?= $t('Search','Suchen') ?></button>
<?php foreach (array_diff_key($listOptions,['q'=>true]) as $key=>$value): ?><input type="hidden" name="<?= $key ?>" value="<?= View::escape((string)$value) ?>"><?php endforeach ?></form>
  <details><summary><?= $t('Rows per page','Einträge pro Seite') ?> · <?= $limit ?></summary><div><?php foreach ([10,20,30,40,50] as $size): ?><a href="<?= $queryLink(['limit'=>$size]) ?>" <?= $size===$limit?'aria-current="true"':'' ?>><?= $size ?></a><?php endforeach ?></div></details>
  <details><summary><?= studioIcon('filter') ?> <?= $t('Filters','Filter') ?></summary><form method="get">
  <?php foreach (array_diff_key($listOptions,['locale'=>true,'published'=>true]) as $key=>$value): ?><input type="hidden" name="<?= $key ?>" value="<?= View::escape((string)$value) ?>"><?php endforeach ?>
  <label><?= $t('Content language','Inhaltssprache') ?><select name="locale"><option value="">—</option><?php foreach(\CareFile\Languages::active($site) as $locale):?><option value="<?= $locale ?>"<?= $listOptions['locale']===$locale?' selected':'' ?>><?= View::escape(\CareFile\Languages::CHOICES[$locale]) ?></option><?php endforeach?></select></label>
  <label><?= $t('Published','Veröffentlicht') ?><select name="published"><option value="">—</option><option value="yes" <?= $listOptions['published']==='yes'?'selected':'' ?>><?= $t('Yes','Ja') ?></option><option value="no" <?= $listOptions['published']==='no'?'selected':'' ?>><?= $t('No','Nein') ?></option></select></label>
  <button class="cms-solid-button"><?= $t('Apply','Anwenden') ?></button></form></details>
  <?php if (!empty($eventScreen)?$canCreateEvent:($kind==='article'?$canCreateArticle:$canCreatePage)): ?><a class="cms-solid-button" href="<?= !empty($eventScreen)?'/manage/events/new/':($kind==='article'?$newArticle:$newPage) ?>"><?= !empty($eventScreen)?$t('Add event','Veranstaltung erstellen'):($kind==='article'?$t('Add Article','Artikel hinzufügen'):$t('Add Page','Seite hinzufügen')) ?></a><?php endif ?></div></header>
  <?php if ($status==='saved'): ?><p class="notice" role="status"><?= $t('Changes saved.','Änderungen gespeichert.') ?></p><?php endif ?>
  <?php if ($status==='bulk'): ?><p class="notice" role="status"><?= (int)($_GET['count']??0) ?> <?= $t('items updated.','Einträge aktualisiert.') ?></p><?php endif ?>
  <?php if ($status==='bulk-none'): ?><p class="notice" role="status"><?= $t('Choose an action and select at least one item.','Aktion wählen und mindestens einen Eintrag auswählen.') ?></p><?php endif ?>
  <form id="bulk-form" method="post" action="/manage/bulk/" data-bulk-form data-confirm-trash="<?= View::escape($t('Move the selected items to Trash? You can restore them later.','Ausgewählte Inhalte in den Papierkorb verschieben? Sie können später wiederhergestellt werden.')) ?>"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="kind" value="<?= $kind ?>"><?php if (!empty($eventScreen)): ?><input type="hidden" name="source" value="events"><?php endif ?></form>
  <?php $bulkBar('top') ?>
  <div class="cms-table-scroll"><table class="cms-content-table file-content-datagrid care-data-table"><thead><tr>
  <th scope="col" class="file-check-col"><input type="checkbox" data-bulk-all aria-label="<?= $t('Select all','Alle auswählen') ?>"></th>
  <?php foreach (['title'=>$t('Title','Titel'),'path'=>$t('URL path','URL-Pfad'),'published'=>$t('Published','Veröffentlicht'),'locale'=>$t('Content language','Inhaltssprache'),'updatedAt'=>$t('Updated','Aktualisiert')] as $key=>$label):
    $selected = $listOptions['sort']===$key; $direction = $selected&&$listOptions['direction']==='asc'?'desc':'asc'; ?>
  <th scope="col" <?= $selected?'aria-sort="'.($direction==='desc'?'ascending':'descending').'"':'' ?>><a href="<?= $queryLink(['sort'=>$key,'direction'=>$direction]) ?>"><?= $label ?> <?= studioIcon($selected?($direction==='desc'?'arrow-up':'arrow-down'):'sort') ?></a></th>
  <?php endforeach ?></tr></thead><tbody>
  <?php foreach ($entries as $page):
    $id = rawurlencode($page['id']); $published = isset($live['pages'][$page['id']]);
    $editable = $page['kind']!=='booking'; $protected = \CareFile\Languages::isHome($site,$page['path']);
    $visual = ($page['kind']!=='article'||\CareFile\Plugins::isEvent($page))&&\CareFile\PageBuilder::enabled()&&\CareFile\PageBuilder::supports($page);
    $edit = $editable?'/manage/'.($visual?'builder':'edit').'/'.$id.'/':($can('booking')?'/manage/plugins/booking/':$page['path']); ?>
  <tr><td class="file-check-col"><?php if ($editable&&!$protected&&($canTrash||$canPublish)): ?><input type="checkbox" name="ids[]" value="<?= View::escape($page['id']) ?>" form="bulk-form" data-bulk-row aria-label="<?= $t('Select','Auswählen') ?> <?= View::escape($page['title']) ?>"><?php endif ?></td>
  <td><div class="care-content-title"><a class="care-content-name" href="<?= $edit ?>"><?= View::escape($page['title']) ?></a><?php if ($page['path']==='/'): ?> <span class="care-homepage-label"><?= $t('Homepage','Startseite') ?></span><?php endif ?>
    <nav class="care-content-actions care-row-actions" aria-label="<?= $t('Content actions','Inhaltsaktionen') ?>">
      <a href="<?= $edit ?>"><?= $t('Edit','Bearbeiten') ?></a>
      <?php if ($editable&&$editingPermissions['settings']): ?><a href="/manage/quick-edit/<?= $id ?>/"><?= $t('Quick edit','Schnellbearbeitung') ?></a><?php endif ?>
      <a href="<?= $published?View::escape(($packageSite?\CareFile\SitePackage::frontend():'').$page['path']):'/manage/content-view/'.$id.'/' ?>" target="_blank" rel="noopener"><?= $published?$t('View','Ansehen'):$t('Preview','Vorschau') ?></a>
      <?php if(\CareFile\Plugins::enabled($site,'multilingual')&&$editable&&($kind==='article'?$canCreateArticle:$canCreatePage)):foreach(\CareFile\Languages::active($site) as $targetLocale):if(\CareFile\Languages::same($page['locale'],$targetLocale))continue;$translated=null;foreach($site['pages'] as $candidate)if(!empty($page['translationKey'])&&($candidate['translationKey']??null)===$page['translationKey']&&\CareFile\Languages::same($candidate['locale'],$targetLocale)){$translated=$candidate;break;}?>
      <?php if($translated):?><a href="/manage/edit/<?= View::escape($translated['id']) ?>/"><?= View::escape(\CareFile\Languages::CHOICES[$targetLocale]) ?></a><?php else:?><form method="post" action="/manage/translations/<?= $id ?>/"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="locale" value="<?= $targetLocale ?>"><button type="submit"><?= $t('Create translation','Übersetzung erstellen') ?> · <?= View::escape(\CareFile\Languages::CHOICES[$targetLocale]) ?></button></form><?php endif?>
      <?php endforeach;endif?>
      <?php if ($can('cache')): ?><a href="/manage/cache/"><?= $t('Clear site cache','Website-Cache leeren') ?></a><?php endif ?>
      <?php if ($editable&&!$protected&&$canTrash): ?><form action="/manage/content/<?= $id ?>/trash/" method="post" data-confirm="<?= View::escape($t('Move this item to Trash? You can restore it later.','Diesen Inhalt in den Papierkorb verschieben? Er kann später wiederhergestellt werden.')) ?>"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><button><?= $t('Trash','Papierkorb') ?></button></form><?php endif ?>
    </nav></div></td>
    <td><a href="<?= $edit ?>"><?= View::escape($page['path']) ?></a></td>
    <td class="file-publication-col"><form method="post" action="/manage/publication/<?= $id ?>/"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="kind" value="<?= $kind ?>">
    <button type="submit" name="published" value="<?= $published?'0':'1' ?>" class="file-publish-switch" role="switch" aria-label="<?= $t('Published','Veröffentlicht') ?>" aria-checked="<?= $published?'true':'false' ?>" <?= $protected||!$editable||!$canPublish?'disabled':'' ?>></button></form></td>
    <td><?= View::escape(\CareFile\Languages::CHOICES[\CareFile\Languages::locale($page['locale'])]) ?></td>
    <td><?= View::escape(\CareFile\SiteOptions::formatDate($site,$page['updatedAt'],true)) ?></td></tr>
  <?php endforeach ?>
  <?php if (!$entries): ?><tr><td colspan="6"><?= $t('No matching content.','Keine passenden Inhalte.') ?></td></tr><?php endif ?></tbody></table></div>
  <?php $bulkBar('bottom') ?>
</div><?php require __DIR__.'/footer.php'; ?></main></body></html>
