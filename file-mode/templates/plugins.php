<?php
use CareFile\{Access,Renderer as View,Plugins};

$screenTitle = $t('Plugins','Plugins');
$active = 'plugins';
$catalog = Plugins::catalog();
$pluginGroups = [
    'website'=>$t('Website features','Website-Funktionen'),
    'connections'=>$t('Connected services','Verbundene Dienste'),
];
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content care-plugins"><section class="cms-settings">
  <h1><?= $screenTitle ?></h1>
  <p><?= $can('plugins')?$t('Turn on the features you need. Open an active plugin to manage its settings.','Aktivieren Sie die Funktionen, die Sie brauchen. Öffnen Sie ein aktives Plugin, um es einzurichten.'):$t('Manage plugins that your account can configure.','Verwalten Sie die Plugins, die Ihr Konto konfigurieren kann.') ?></p>
  <?php if ($status==='saved'): ?><p class="notice" role="status"><?= $t('Plugin settings updated.','Plugin-Einstellungen aktualisiert.') ?></p><?php endif ?>
  <?php if ($error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif ?>
  <?php foreach ($pluginGroups as $group=>$heading): ?>
    <?php $available = array_filter($catalog,static fn(array $meta,string $id): bool => $meta['group']===$group
         && ($can('plugins')||(isset(Access::PLUGINS[$id])&&$can(Access::PLUGINS[$id]))),ARRAY_FILTER_USE_BOTH); if (!$available) continue; ?>
    <section class="care-plugin-group" aria-labelledby="plugins-<?= $group ?>">
      <h2 id="plugins-<?= $group ?>"><?= View::escape($heading) ?></h2>
      <div class="care-plugin-grid">
      <?php foreach ($available as $id=>$meta): ?>
        <?php
        $name = $t($meta['name'],$meta['nameDe']);
        $on = Plugins::enabled($site,$id);
        $needsSetup = $on && ($setup[$id]??true)===false;
        $settings = $id==='google-fonts' ? null : $meta['path'];
        ?>
        <article class="care-plugin-card" id="plugin-<?= View::escape($id) ?>">
          <header>
            <h3 id="plugin-title-<?= View::escape($id) ?>"><?= View::escape($name) ?></h3>
            <span class="care-plugin-status" data-state="<?= $needsSetup?'setup':($on?'on':'off') ?>"><?= $needsSetup?$t('Setup needed','Einrichtung nötig'):($on?$t('Active','Aktiv'):$t('Inactive','Inaktiv')) ?></span>
          </header>
          <p><?= View::escape($t($meta['description'],$meta['descriptionDe'])) ?></p>
          <footer>
            <?php if ($on && $settings!==null && (($feature=Access::route($settings))===null||$can($feature))): ?>
              <a class="cms-solid-button" href="<?= View::escape($settings) ?>" aria-describedby="plugin-title-<?= View::escape($id) ?>"><?= $needsSetup?$t('Set up','Einrichten'):$t('Manage','Verwalten') ?></a>
            <?php endif ?>
            <?php if ($can('plugins')&&$can('plugin:'.$id)): ?><form method="post" action="/manage/plugins/">
              <input type="hidden" name="_token" value="<?= View::escape($token) ?>">
              <input type="hidden" name="version" value="<?= (int)$site['configVersion'] ?>">
              <input type="hidden" name="plugin" value="<?= View::escape($id) ?>">
              <input type="hidden" name="enabled" value="<?= $on?'0':'1' ?>">
              <button class="<?= $on?'cms-outline-button':'cms-solid-button' ?>" type="submit" aria-describedby="plugin-title-<?= View::escape($id) ?>"><?= $on?$t('Deactivate','Deaktivieren'):$t('Activate','Aktivieren') ?></button>
            </form><?php endif ?>
          </footer>
        </article>
      <?php endforeach ?>
      </div>
    </section>
  <?php endforeach ?>
</section><?php require __DIR__.'/footer.php'; ?></main></body></html>
