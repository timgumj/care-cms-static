<?php use CareFile\Renderer as View; ?>
<div class="cms-table-scroll"><table class="cms-content-table">
<thead><tr><th scope="col"><?= $t('Title','Titel') ?></th><th scope="col"><?= $t('Language','Sprache') ?></th><th scope="col"><?= $t('Status','Status') ?></th><th scope="col"><?= $t('Updated','Aktualisiert') ?></th></tr></thead>
<tbody>
<?php foreach ($entries as $page):
    $id = $page['id'];
    $edit = '/manage/edit/'.rawurlencode($id).'/';
    $published = $live['pages'][$id] ?? null;
    $state = !$published ? $t('Draft','Entwurf') : ($published['version']===$page['version']?$t('Published','Veröffentlicht'):$t('Unpublished changes','Unveröffentlichte Änderungen'));
?>
<tr>
  <td><strong class="cms-recent-title"><a class="care-content-name" href="<?= $edit ?>"><?= View::escape($page['title']) ?></a></strong>
    <?php if ($view==='entries'): ?><div class="file-row-actions file-content-actions">
      <a href="<?= $edit ?>"><?= $t('Edit','Bearbeiten') ?></a>
      <?php if ($view==='entries'): ?><details class="file-quick-edit"><summary><?= $t('Quick edit','Schnellbearbeitung') ?></summary>
        <form method="post" action="/manage/quick-edit/<?= rawurlencode($id) ?>/" class="cms-settings-form">
          <input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= (int) $page['version'] ?>">
          <label><?= $t('Title','Titel') ?><input name="title" value="<?= View::escape($page['title']) ?>" maxlength="255" required></label>
          <label><?= $t('SEO title','SEO-Titel') ?><input name="seoTitle" value="<?= View::escape($page['seoTitle']) ?>" maxlength="255"></label>
          <label><?= $t('Description','Beschreibung') ?><textarea name="description" rows="2" maxlength="500"><?= View::escape($page['description']) ?></textarea></label>
          <button class="cms-outline-button" type="submit"><?= $t('Save as draft','Als Entwurf speichern') ?></button>
        </form>
      </details><?php endif ?>
      <?php if ($published): ?><a href="<?= View::escape($page['path']) ?>"><?= $t('View','Ansehen') ?> <?= studioIcon('arrow-up-right') ?></a><?php endif ?>
      <?php if (!\CareFile\Languages::isHome($site,$page['path'])): ?>
      <form method="post" action="/manage/content/<?= rawurlencode($id) ?>/trash/"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><button type="submit"><?= $t('Move to Trash','In den Papierkorb') ?></button></form>
      <?php endif ?>
    </div><?php endif ?>
    <a class="cms-recent-path" href="<?= $edit ?>"><?= View::escape($page['path']) ?> <?= studioIcon('arrow-right') ?></a></td>
  <td><span class="cms-locale-tag"><?= strtoupper(substr($page['locale'],0,2)) ?></span></td>
  <td><span class="cms-content-state"><?= $state ?></span></td>
  <td><?= View::escape(\CareFile\SiteOptions::formatDate($site,$page['updatedAt'])) ?></td>
</tr>
<?php endforeach ?>
<?php if (!$entries): ?><tr><td colspan="4"><?= $t('No content yet.','Noch keine Inhalte vorhanden.') ?></td></tr><?php endif ?>
</tbody></table></div>

