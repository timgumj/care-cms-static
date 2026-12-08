<?php

use CareFile\Renderer as View;



$id = View::escape($page['id']);

$isArticle = $page['kind']==='article';

$active = $isArticle?'articles':'pages';

$screenTitle = $isArticle?$t('Edit article','Artikel bearbeiten'):$t('Edit page','Seite bearbeiten');

require __DIR__.'/head.php';

require __DIR__.'/chrome.php';

if(\CareFile\PageBuilder::enabled()&&\CareFile\PageBuilder::supports($page)&&($editingPermissions['design']||isset($page['builderDocument'])))echo '<p class="file-workspace-content"><a class="cms-solid-button" href="/manage/builder/'.View::escape($page['id']).'/">'.$t('Open full visual builder','Vollständigen visuellen Editor öffnen').'</a></p>';

?>

<main class="file-workspace-content content-wrapper file-editor">

  <h1><?= $screenTitle ?></h1><p><a class="cms-outline-button" href="/manage/edit/<?= $id ?>/?mode=content"><?= $t('Edit text and images on the full page','Texte und Bilder direkt auf der ganzen Seite bearbeiten') ?></a></p>

  <?php if ($status==='saved' || $status==='published'): ?>

  <p class="notice" role="status"><?= $status==='published'?$t('Published to the static website.','Auf der statischen Website veröffentlicht.'):$t('Draft saved. The public site has not changed.','Entwurf gespeichert. Die öffentliche Website bleibt unverändert.') ?></p>

  <?php endif ?>

  <form method="post" action="/manage/edit/<?= $id ?>/" data-file-editor-save>

    <input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= $page['version'] ?>">

    <div class="file-editor-title pm-page-settings-group">

      <label><?= $t('Title','Titel') ?><input name="Entry[title]" required maxlength="255" value="<?= View::escape($page['title']) ?>"></label>

    </div>

    <div class="cms-settings-form pm-page-settings-group">

      <label><?= $t('SEO title','SEO-Titel') ?><input name="Entry[seoTitle]" maxlength="255" value="<?= View::escape($page['seoTitle']) ?>"></label>

      <label><?= $t('Description','Beschreibung') ?><input name="Entry[description]" maxlength="500" value="<?= View::escape($page['description']) ?>"></label>

      <?php if ($isArticle): ?><label><?= $t('Category','Kategorie') ?><select name="Entry[category]">

      <?php foreach (\CareFile\Categories::options($site) as $key=>$label): ?><option value="<?= View::escape($key) ?>" <?= ($page['category']??$site['default_category'])===$key?'selected':'' ?>><?= View::escape($label) ?></option><?php endforeach ?>

      </select></label><?php endif ?>

      <?php if ($isArticle && \CareFile\Fields::all($site)): $currentCategory = $page['category']??$site['default_category']; ?>
      <fieldset class="file-post-fields" data-post-fields><legend><?= $t('Post fields','Beitragsfelder') ?></legend>
      <?php foreach (\CareFile\Fields::all($site) as $field):
        $scope = $field['categories'] ? array_values(array_unique(array_merge($field['categories'],...array_map(static fn(string $c):array=>\CareFile\Categories::descendants($site,$c),$field['categories'])))) : [];
        $name = 'Entry[fields]['.$field['key'].']'; $val = (string)($page['fields'][$field['key']]??''); ?>
        <div data-field-scope="<?= View::escape(json_encode($scope)) ?>"><label><?= View::escape($field['label']) ?><?= $field['required']?' *':'' ?>
        <?php if ($field['type']==='textarea'): ?><textarea name="<?= $name ?>" rows="4" maxlength="5000"><?= View::escape($val) ?></textarea>
        <?php elseif ($field['type']==='select'): ?><select name="<?= $name ?>"><option value="">—</option><?php foreach ($field['options'] as $option): ?><option <?= $option===$val?'selected':'' ?>><?= View::escape($option) ?></option><?php endforeach ?></select>
        <?php elseif ($field['type']==='boolean'): ?><input type="hidden" name="<?= $name ?>" value=""><input type="checkbox" name="<?= $name ?>" value="1" <?= $val==='1'?'checked':'' ?>>
        <?php else: ?><input name="<?= $name ?>" maxlength="500" value="<?= View::escape($val) ?>" <?= ['number'=>'type="number" step="any"','date'=>'type="date"','url'=>'type="text" inputmode="url"'][$field['type']]??'type="text"' ?>><?php endif ?></label>
        <?php if ($field['help']!==''): ?><p><?= View::escape($field['help']) ?></p><?php endif ?></div>
      <?php endforeach ?></fieldset><script src="<?= View::escape(\CareFile\Assets::url('/assets/file-fields.js')) ?>" defer></script><?php endif ?>

    </div>

    <div class="file-editor-actions">

      <button type="submit" class="cms-outline-button" data-action-name="saveAndContinue" name="intent" value="draft"><?= $t('Save draft','Entwurf speichern') ?></button>

      <button type="submit" class="cms-solid-button" data-action-name="publishStatic" <?=!$editingPermissions['publish']?'hidden':''?> name="intent" value="publish"><?= $published?$t('Save changes','Änderungen speichern'):$t('Publish page','Veröffentlichen') ?></button>

      <a class="cms-outline-button" data-editor-view href="<?= $published?View::escape($page['path']):'/manage/content-view/'.$id.'/' ?>"><?= $published?$t('View page','Seite ansehen'):$t('Preview page','Vorschau ansehen') ?> <?= studioIcon('desktop') ?></a>

    </div>

    <div class="pm-editor-field" data-pm-editor data-editor-permissions="<?= View::escape(json_encode($editingPermissions,JSON_THROW_ON_ERROR)) ?>" data-content-locale="<?= View::escape($page['locale']) ?>" data-ui-locale="<?= $language ?>" data-recovery-user="<?= View::escape($_SESSION['accountId']) ?>"

         data-recovery-kind="<?= $isArticle?'post':'page' ?>" data-page-id="<?= $isArticle&&$page['content']===''?'0':$id ?>"

         data-canvas-url="/manage/canvas/" data-media-url="/manage/media/files/" data-upload-url="/manage/media/editor-upload/" data-upload-token="<?= View::escape($token) ?>" data-published-path="<?= View::escape($page['path']) ?>" data-body-class="pack-vita care-pack-vita">

      <textarea name="Entry[content]" data-content-only="<?= $editingPermissions['design']?'false':'true' ?>" aria-label="<?= $t('Page content','Seiteninhalt') ?>"><?= View::escape($page['content']) ?></textarea>

      <div data-care-live-preview data-url="/manage/preview/<?= $id ?>/" data-token="<?= View::escape($token) ?>" hidden></div>

      <div data-care-history data-url="/manage/history/<?= $id ?>/" data-token="<?= View::escape($token) ?>" data-version="<?= (int)$page['version'] ?>" data-locale="<?= $language ?>"></div>

      <?php if ($admin&&$editingPermissions['design']): ?><details class="pm-module-import" data-module-import data-url="/manage/compose/" data-token="<?= View::escape($token) ?>">

      <summary><?= $t('Designer: import a module draft (JSON)','Design: Modul-Entwurf importieren (JSON)') ?></summary>

      <textarea data-module-json rows="6" aria-label="Module JSON"></textarea><button type="button" data-module-validate><?= $t('Validate draft','Entwurf prüfen') ?></button>

      <button type="button" data-module-apply disabled><?= $t('Append validated draft','Geprüften Entwurf anfügen') ?></button><p data-module-status role="status"></p><pre data-module-preview hidden></pre></details><?php endif ?>

    </div>

  </form>

</main></body></html>
