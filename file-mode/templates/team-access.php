<?php
use CareFile\Access;
use CareFile\Renderer as View;

$screenTitle = $t('Team access','Teamzugriff');
$screenUrl = '/manage/team-access/';
$formUrl = $screenUrl.'?'.http_build_query($selection);
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content">
  <div class="care-team-access">
    <header class="care-access-heading">
      <h1><?= View::escape($screenTitle) ?></h1>
      <?php if ($showRoleTabs): ?><p><?= $t('Choose what each role can do. Select a team member to make an exception for that account.','Legen Sie fest, was jede Rolle tun darf. Wählen Sie ein Teammitglied, um eine Ausnahme für dieses Konto festzulegen.') ?></p><?php endif ?>
    </header>
    <?php if ($showRoleTabs): ?><div class="care-access-selector">
      <nav class="care-access-roles" aria-label="<?= $t('Team roles','Teamrollen') ?>">
        <?php foreach (Access::ROLES as $key=>$label): ?>
          <a href="<?= $screenUrl ?>?role=<?= $key ?>"<?= $targetId===''&&$role===$key?' aria-current="page"':'' ?>><?= $t(...$label) ?></a>
        <?php endforeach ?>
      </nav>
      <form class="care-access-account" method="get" action="<?= $screenUrl ?>">
        <label for="care-access-account"><?= $t('Individual account','Einzelnes Konto') ?></label>
        <select id="care-access-account" name="account" required>
          <option value=""><?= $t('Choose a team member','Teammitglied auswählen') ?></option>
          <?php foreach ($members as $id=>$person): ?>
            <option value="<?= View::escape($id) ?>"<?= $targetId===$id?' selected':'' ?>><?= View::escape($person['name']?:$person['username']) ?></option>
          <?php endforeach ?>
        </select>
        <button type="submit" class="cms-outline-button"><?= $t('Open','Öffnen') ?></button>
      </form>
    </div><?php endif ?>
    <?php if ($status==='saved'): ?><p role="status" class="notice"><?= $t('Access saved.','Zugriff gespeichert.') ?></p><?php endif ?>
    <form method="post" action="<?= View::escape($formUrl) ?>" class="care-access-form">
      <input type="hidden" name="_token" value="<?= View::escape($token) ?>">
      <input type="hidden" name="role" value="<?= View::escape($role) ?>">
      <input type="hidden" name="version" value="<?= (int)$policy['version'] ?>">
      <div class="care-access-bar">
        <div>
          <h2><?= $targetId!==''?View::escape($members[$targetId]['name']?:$members[$targetId]['username']):$t(...Access::ROLES[$role]) ?></h2>
          <?php if ($targetId!==''&&$showRoleTabs): ?>
            <a href="<?= $screenUrl ?>?role=<?= $role ?>"><?= $t(...Access::ROLES[$role]) ?></a>
          <?php endif ?>
        </div>
        <?php if ($editable): ?>
          <div class="care-access-actions">
            <button type="submit" name="action" value="reset" formnovalidate class="cms-outline-button"><?= $targetId!==''?$t('Use role defaults','Rollenstandard übernehmen'):$t('Restore defaults','Standard wiederherstellen') ?></button>
            <button type="submit" class="cms-solid-button"><?= $t('Save access','Zugriff speichern') ?></button>
          </div>
        <?php endif ?>
      </div>
      <p class="care-access-note">
        <?php if (!$editable): ?>
          <?= $showRoleTabs?$t('The site owner manages administrator access.','Die Website-Inhaberin oder der Website-Inhaber verwaltet Administratorrechte.'):$t('An administrator manages these permissions.','Die Administration verwaltet diese Berechtigungen.') ?>
        <?php elseif ($targetId==='owner'): ?>
          <?= $t('The site owner always keeps Team access so they can restore permissions.','Die Website-Inhaberin oder der Website-Inhaber behält den Teamzugriff, um Berechtigungen wiederherstellen zu können.') ?>
        <?php elseif ($role!=='admin'): ?>
          <?= $t('Some editor tools also require layout or publishing access.','Einige Editor-Werkzeuge erfordern außerdem Zugriff auf Layouts oder Veröffentlichungen.') ?>
        <?php else: ?>
          <?= $t('Individual plugin switches apply when plugin activation is allowed.','Einzelne Plugin-Schalter gelten, wenn das Aktivieren von Plugins erlaubt ist.') ?>
        <?php endif ?>
      </p>
      <?php foreach (Access::groups() as [$en,$de,$options]): ?>
        <fieldset class="care-access-group">
          <legend><?= $t($en,$de) ?></legend>
          <div class="care-access-grid">
            <?php foreach ($options as $key=>$label):
              $locked = !$editable||($targetId==='owner'&&in_array($key,Access::PROTECTED,true));
              $name = 'permissions['.$key.']';
            ?>
              <label class="care-access-option"<?= $locked?' data-locked':'' ?>>
                <?php if ($editable): ?><input type="hidden" name="<?= View::escape($name) ?>" value="<?= $locked&&$permissions[$key]?'1':'0' ?>"><?php endif ?>
                <input type="checkbox" role="switch" aria-label="<?= View::escape($t(...$label)) ?>" name="<?= View::escape($name) ?>" value="1" <?= $permissions[$key]?'checked':'' ?> <?= $locked?'disabled':'' ?>>
                <span><?= View::escape($t(...$label)) ?>
                  <?php if ($targetId!==''&&!$locked&&array_key_exists($key,$overrides)): ?><small><?= $t('Account override','Kontoausnahme') ?></small><?php endif ?>
                </span>
              </label>
            <?php endforeach ?>
          </div>
        </fieldset>
      <?php endforeach ?>
    </form>
  </div>
  <?php require __DIR__.'/footer.php'; ?>
</main>
</body></html>
