<?php
use CareFile\Renderer as View;
use CareFile\Fields;
$screenTitle = $t('Content details','Inhaltsangaben');
$active = 'fields';
$current = $editing!==null ? Fields::find($site,$editing) : null;
$typeNames=[];foreach(json_decode(file_get_contents(dirname(__DIR__,2).'/resources/editor/content-detail-types.json'),true) as $type=>$names)$typeNames[$type]=$t($names['en'],$names['de']);
$value = static fn(string $key,string $fallback='')=>$current[$key]??$fallback;
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
if($error!==''&&$_SERVER['REQUEST_METHOD']==='POST'){try{$submitted=json_decode($_POST['settings']??'{}',true,8,JSON_THROW_ON_ERROR);}catch(\JsonException){$submitted=[];}$current=array_replace($current??[],is_array($submitted)?$submitted:[],array_intersect_key($_POST,array_flip(['label','key','type','help'])));$current['options']=preg_split('/\R/u',$_POST['options']??'');$current['required']=isset($_POST['required']);$current['categories']=(array)($_POST['categories']??[]);}
$settings=$current??[];
?>
<link rel="stylesheet" href="<?=\CareFile\Assets::url('/assets/content-detail-config.css')?>">
<main class="file-workspace-content file-content-list file-categories">
<div class="file-content-table-wrap">
  <div class="file-content-list-head"><h1><?= $screenTitle ?></h1></div>
  <?php if ($error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif ?>
  <?php foreach (['added'=>['Field added.','Feld hinzugefügt.'],'updated'=>['Field updated.','Feld aktualisiert.'],'deleted'=>['Field deleted.','Feld gelöscht.']] as $key=>$text): if ($status===$key): ?><p class="notice" role="status"><?= $t($text[0],$text[1]) ?></p><?php endif; endforeach ?>
  <div class="file-category-layout">
    <form method="post" action="/manage/fields/" class="file-category-add" data-detail-config><h2><?= $current?$t('Edit field','Feld bearbeiten'):$t('Add field','Feld hinzufügen') ?></h2>
      <input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="current" value="<?= View::escape($editing??'') ?>">
      <label><?= $t('Label','Bezeichnung') ?><input name="label" maxlength="80" required value="<?= View::escape($value('label')) ?>"></label>
      <label><?= $t('Key','Schlüssel') ?><input name="key" maxlength="40" value="<?= View::escape($value('key')) ?>" <?= $current?'readonly':'' ?>></label><p><?= $t('Used by your website and the API, for example rent or city. It cannot be changed later.','Wird von Ihrer Website und der API verwendet, z. B. miete oder stadt. Später nicht änderbar.') ?></p>
      <label><?= $t('Type','Typ') ?><select name="type"><?php foreach ($typeNames as $type=>$name): ?><option value="<?= $type ?>" <?= $value('type','text')===$type?'selected':'' ?>><?= $name ?></option><?php endforeach ?></select></label>
      <label><?= $t('Choices (for choice lists, one per line)','Auswahl (für Auswahllisten, eine pro Zeile)') ?><textarea name="options" rows="4" maxlength="3000"><?= View::escape(implode("\n",$current['options']??[])) ?></textarea></label>
      <label><?= $t('Short help text','Kurzer Hilfetext') ?><input name="help" maxlength="200" value="<?= View::escape($value('help')) ?>"></label>
      <input type="hidden" name="settings" data-detail-settings>
      <script type="application/json" data-detail-config-state><?=json_encode(['settings'=>$settings,'presets'=>Fields::presets(),'types'=>json_decode(file_get_contents(dirname(__DIR__,2).'/resources/editor/content-detail-types.json'),true),'siblings'=>array_map(fn($f)=>['key'=>$f['key'],'label'=>Fields::adminName($f,$language)],array_values(array_filter($fields,fn($f)=>$f['key']!==($current['key']??''))))],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script>
      <div data-detail-config-controls></div>
      <fieldset class="file-field-categories"><legend><?= $t('Show for categories','Anzeigen für Kategorien') ?></legend>
        <?php foreach ($categories as $slug=>$name): ?><label class="file-field-check"><input type="checkbox" name="categories[]" value="<?= View::escape($slug) ?>" <?= in_array($slug,$current['categories']??[],true)?'checked':'' ?>> <?= View::escape($name) ?></label><?php endforeach ?>
        <p><?= $t('Leave categories empty to use this detail on all selected content types. Subcategories inherit their parent.','Kategorien leer lassen, um diese Angabe für alle ausgewählten Inhaltstypen zu verwenden. Unterkategorien erben vom Elternteil.') ?></p></fieldset>
      <label class="file-field-check"><input type="checkbox" name="required" value="1" <?= !empty($current['required'])?'checked':'' ?>> <?= $t('Required','Pflichtfeld') ?></label>
      <button class="cms-solid-button"><?= $current?$t('Update field','Feld aktualisieren'):$t('Add field','Feld hinzufügen') ?></button>
      <?php if ($current): ?> <a href="/manage/fields/"><?= $t('Cancel','Abbrechen') ?></a><?php endif ?>
    </form>
    <div><div class="cms-table-scroll"><table class="cms-content-table file-content-datagrid care-data-table"><thead><tr><th scope="col"><?= $t('Label','Bezeichnung') ?></th><th scope="col"><?= $t('Key','Schlüssel') ?></th><th scope="col"><?= $t('Type','Typ') ?></th><th scope="col"><?= $t('Used on','Verwendet in') ?></th></tr></thead><tbody>
      <?php foreach ($fields as $field): $url='/manage/fields/?edit='.rawurlencode($field['key']); ?>
        <tr><td><div class="care-content-title"><a class="care-content-name" href="<?= $url ?>"><?= View::escape(Fields::adminName($field,$language)) ?></a><?php if ($field['required']): ?> <span class="care-homepage-label"><?= $t('Required','Pflicht') ?></span><?php endif ?>
          <nav class="care-content-actions care-row-actions"><a href="<?= $url ?>"><?= $t('Edit','Bearbeiten') ?></a><form action="/manage/fields/" method="post" data-confirm="<?= View::escape($t('Delete this field? Saved values stay hidden in the articles.','Dieses Feld löschen? Gespeicherte Werte bleiben ausgeblendet in den Artikeln.')) ?>"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="current" value="<?= View::escape($field['key']) ?>"><button><?= $t('Delete','Löschen') ?></button></form></nav></div></td>
        <td><?= View::escape($field['key']) ?></td><td><?= $typeNames[$field['type']]??$field['type'] ?></td>
        <td><?= $field['categories'] ? View::escape(implode(', ',array_map(static fn(string $s):string=>trim($categories[$s]??$s,'— '),$field['categories']))) : View::escape(implode(', ',array_map(fn($target)=>['page'=>$t('Pages','Seiten'),'article'=>$t('Posts','Beiträge'),'event'=>$t('Events','Veranstaltungen')][$target]??$target,$field['targets']??['article','event']))) ?></td></tr>
      <?php endforeach ?>
      <?php if (!$fields): ?><tr><td colspan="4"><?= $t('No custom fields yet. Add one to store extra details on your articles.','Noch keine eigenen Felder. Fügen Sie eines hinzu, um zusätzliche Angaben zu Artikeln zu speichern.') ?></td></tr><?php endif ?></tbody></table></div></div>
  </div>
</div><?php require __DIR__.'/footer.php'; ?></main><script src="<?=\CareFile\Assets::url('/assets/content-detail-config.js')?>" defer></script></body></html>
