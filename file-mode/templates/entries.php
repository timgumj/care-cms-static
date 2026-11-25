<?php
use CareFile\Renderer as View;
$screenTitle = $kind==='article' ? $t('Articles','Artikel') : $t('Pages','Seiten');
$active = $kind==='article' ? 'articles' : 'pages';
$queryLink = static fn(array $changes):string=>'?'.View::escape(http_build_query(array_replace($listOptions,$changes)));
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content file-content-list">
<form method="get" class="file-list-search"><label for="content-search"><?= studioIcon('search') ?></label><input id="content-search" type="search" aria-label="<?= $t('Search','Suchen') ?>" placeholder="<?= $t('Search','Suchen') ?>" name="q" value="<?= View::escape($listOptions['q']) ?>">
<?php foreach (array_diff_key($listOptions,['q'=>true]) as $key=>$value): ?><input type="hidden" name="<?= $key ?>" value="<?= View::escape((string)$value) ?>"><?php endforeach ?></form>
<div class="file-content-table-wrap">
  <div class="file-content-list-head"><h1><?= $screenTitle ?></h1><div>
  <details><summary><?= $t('Rows per page','Einträge pro Seite') ?> · <?= $limit ?></summary><div><?php foreach ([10,20,30,40,50] as $size): ?><a href="<?= $queryLink(['limit'=>$size]) ?>" <?= $size===$limit?'aria-current="true"':'' ?>><?= $size ?></a><?php endforeach ?></div></details>
  <details><summary><?= studioIcon('filter') ?> <?= $t('Filters','Filter') ?></summary><form method="get">
  <?php foreach (array_diff_key($listOptions,['locale'=>true,'published'=>true]) as $key=>$value): ?><input type="hidden" name="<?= $key ?>" value="<?= View::escape((string)$value) ?>"><?php endforeach ?>
  <label><?= $t('Content language','Inhaltssprache') ?><select name="locale"><option value="">—</option><option value="en-AT" <?= $listOptions['locale']==='en-AT'?'selected':'' ?>>English</option><option value="de-AT" <?= $listOptions['locale']==='de-AT'?'selected':'' ?>>Deutsch</option></select></label>
  <label><?= $t('Published','Veröffentlicht') ?><select name="published"><option value="">—</option><option value="yes" <?= $listOptions['published']==='yes'?'selected':'' ?>><?= $t('Yes','Ja') ?></option><option value="no" <?= $listOptions['published']==='no'?'selected':'' ?>><?= $t('No','Nein') ?></option></select></label>
  <button class="cms-solid-button"><?= $t('Apply','Anwenden') ?></button></form></details>
  <a class="cms-solid-button" href="<?= $kind==='article'?$newArticle:$newPage ?>"><?= $kind==='article'?$t('Add Article','Artikel hinzufügen'):$t('Add Page','Seite hinzufügen') ?></a></div></div>
  <?php if ($status==='saved'): ?><p class="notice" role="status"><?= $t('Changes saved.','Änderungen gespeichert.') ?></p><?php endif ?>
  <div class="cms-table-scroll"><table class="cms-content-table file-content-datagrid"><thead><tr>
  <?php foreach (['title'=>$t('Title','Titel'),'path'=>$t('URL path','URL-Pfad'),'published'=>$t('Published','Veröffentlicht'),'locale'=>$t('Content language','Inhaltssprache'),'updatedAt'=>$t('Updated','Aktualisiert')] as $key=>$label):
    $selected = $listOptions['sort']===$key; $direction = $selected&&$listOptions['direction']==='asc'?'desc':'asc'; ?>
  <th scope="col" <?= $selected?'aria-sort="'.($direction==='desc'?'ascending':'descending').'"':'' ?>><a href="<?= $queryLink(['sort'=>$key,'direction'=>$direction]) ?>"><?= $label ?> <?= studioIcon($selected?($direction==='desc'?'arrow-up':'arrow-down'):'sort') ?></a></th>
  <?php endforeach ?></tr></thead><tbody>
  <?php foreach ($entries as $page):
    $id = rawurlencode($page['id']); $published = isset($live['pages'][$page['id']]);
    $editable = $page['kind']!=='booking'; $protected = in_array($page['path'],['/','/en/'],true);
    $edit = $editable?'/manage/edit/'.$id.'/':($admin?'/manage/booking/':$page['path']); ?>
  <tr><td><div class="care-content-title"><a class="care-content-name" href="<?= $edit ?>"><?= View::escape($page['title']) ?></a><?php if ($page['path']==='/'): ?> <span class="care-homepage-label"><?= $t('Homepage','Startseite') ?></span><?php endif ?>
    <nav class="care-content-actions" aria-label="<?= $t('Content actions','Inhaltsaktionen') ?>">
      <a href="<?= $edit ?>"><?= $t('Edit','Bearbeiten') ?></a>
      <?php if ($editable): ?><a href="/manage/quick-edit/<?= $id ?>/"><?= $t('Quick edit','Schnellbearbeitung') ?></a><?php endif ?>
      <a href="<?= $published?View::escape(($packageSite?\CareFile\SitePackage::frontend():'').$page['path']):'/manage/content-view/'.$id.'/' ?>" target="_blank" rel="noopener"><?= $published?$t('View','Ansehen'):$t('Preview','Vorschau') ?></a>
      <?php if ($admin): ?><a href="/manage/cache/"><?= $t('Clear site cache','Website-Cache leeren') ?></a><?php endif ?>
      <?php if ($editable&&!$protected): ?><form action="/manage/content/<?= $id ?>/trash/" method="post"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><button><?= $t('Trash','Papierkorb') ?></button></form><?php endif ?>
    </nav></div></td>
    <td><a href="<?= $edit ?>"><?= View::escape($page['path']) ?></a></td>
    <td><form method="post" action="/manage/publication/<?= $id ?>/"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="kind" value="<?= $kind ?>">
    <button type="submit" name="published" value="<?= $published?'0':'1' ?>" class="file-publish-switch" role="switch" aria-label="<?= $t('Published','Veröffentlicht') ?>" aria-checked="<?= $published?'true':'false' ?>" <?= $protected||!$editable?'disabled':'' ?>></button></form></td>
    <td><?= $page['locale']==='en-AT'?$t('English','Englisch'):$t('German','Deutsch') ?></td>
    <td><?= View::escape(\CareFile\SiteOptions::formatDate($site,$page['updatedAt'],true)) ?></td></tr>
  <?php endforeach ?>
  <?php if (!$entries): ?><tr><td colspan="5"><?= $t('No matching content.','Keine passenden Inhalte.') ?></td></tr><?php endif ?></tbody></table></div>
  <?php if ($last>1): ?><nav class="file-list-size" aria-label="<?= $t('List pagination','Seitennavigation') ?>">
  <?php if ($number>1): ?><a href="<?= $queryLink(['page'=>$number-1]) ?>"><?= $t('Previous','Zurück') ?></a><?php endif ?><span><?= $number ?> / <?= $last ?></span>
  <?php if ($number<$last): ?><a href="<?= $queryLink(['page'=>$number+1]) ?>"><?= $t('Next','Weiter') ?></a><?php endif ?></nav><?php endif ?>
</div></main></body></html>
