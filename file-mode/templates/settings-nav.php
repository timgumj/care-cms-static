<?php
$settingsLinks = [
    'general'=>['siteSettings',$t('General','Allgemein')],
    'reading'=>['siteSettings',$t('Reading','Lesen')],
    'writing'=>['siteSettings',$t('Writing','Schreiben')],
    'icon'=>['siteIcon',$t('Website icon','Website-Icon')],
    'sessions'=>['sessionPolicy',$t('Sign-in duration','Anmeldedauer')],
];
?>
<nav class="care-admin-tabs" aria-label="<?= $t('Settings sections','Einstellungsbereiche') ?>">
  <?php foreach ($settingsLinks as $key=>[$feature,$label]): if (!$can($feature)) continue; ?>
    <a href="/manage/settings/<?= $key ?>/"<?= $section===$key?' aria-current="page"':'' ?>><?= $label ?></a>
  <?php endforeach ?>
</nav>
