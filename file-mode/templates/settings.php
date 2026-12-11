<?php
use CareFile\Renderer as View;
use App\Service\SiteSettings;
$active = 'settings';
$tabs = ['general'=>$t('General','Allgemein'),'writing'=>$t('Writing','Schreiben'),'reading'=>$t('Reading','Lesen')];
$screenTitle = $t('Settings','Einstellungen').' · '.$tabs[$section];
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content care-settings-screen"><section class="cms-settings"><h1><?= $screenTitle ?></h1>
<nav class="file-row-actions" aria-label="<?= $t('Settings sections','Einstellungsbereiche') ?>"><?php foreach ($tabs as $key=>$label): ?><a href="/manage/settings/<?= $key ?>/" <?= $key===$section?'aria-current="page"':'' ?>><?= $label ?></a><?php endforeach ?></nav>
<?php if ($status==='saved'): ?><p class="notice" role="status"><?= $t('Settings published.','Einstellungen veröffentlicht.') ?></p><?php endif ?>
<?php if ($error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif ?>
<section class="cms-settings-panel">
<form method="post" class="cms-settings-form">
  <input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= (int)$site['configVersion'] ?>">
  <?php if ($section==='general'): ?>
  <h2><?= $t('Website identity','Website-Identität') ?></h2>
  <label><?= $t('Website name','Website-Name') ?><input name="title" value="<?= View::escape($values['name']) ?>" required maxlength="120"></label>
  <label><?= $t('Tagline','Untertitel') ?><input name="tagline" value="<?= View::escape($values['tagline']) ?>" maxlength="200"></label>
  <label><?= $t('Website address','Website-Adresse') ?><input name="public_url" type="url" value="<?= View::escape($values['origin']) ?>" required></label>
  <input type="hidden" name="favicon" value="<?= View::escape($values['favicon']) ?>">
  <p><a href="/manage/settings/icon/"><?= $t('Favicon / Website icon · upload and crop','Favicon / Website-Icon · hochladen und zuschneiden') ?></a></p>
  <h2><?= $t('Language and regional formats','Sprache und regionale Formate') ?></h2>
  <?php foreach (['language'=>[$t('Default content language','Standard-Inhaltssprache'),['de-AT'=>'Deutsch','en-AT'=>'English']],
    'timezone'=>[$t('Time zone','Zeitzone'),array_combine(DateTimeZone::listIdentifiers(),DateTimeZone::listIdentifiers())],
    'date_format'=>[$t('Date format','Datumsformat'),array_combine(SiteSettings::DATE_FORMATS,SiteSettings::DATE_FORMATS)],
    'time_format'=>[$t('Time format','Zeitformat'),['H:i'=>$t('24-hour · 13:00 Uhr','24 Stunden · 13:00 Uhr'),'g:i a'=>$t('12-hour · 1 pm','12 Stunden · 1 pm')]]] as $field=>[$label,$choices]): ?>
  <label><?= $label ?><select name="<?= $field ?>"><?php foreach ($choices as $value=>$name): ?><option value="<?= View::escape($value) ?>" <?= $values[$field]===$value?'selected':'' ?>><?= View::escape($name) ?></option><?php endforeach ?></select></label>
  <?php endforeach ?>
  <?php elseif ($section==='reading'): ?>
  <h2><?= $t('Homepage and articles','Startseite und Artikel') ?></h2>
  <?php $enabledLanguages=\CareFile\SiteOptions::languages($values);$languageMode=count($enabledLanguages)>1?'de,en':substr($enabledLanguages[0],0,2); ?>
  <label><?= $t('Website languages','Website-Sprachen') ?><select name="website_languages" data-care-website-languages>
  <?php foreach(['de'=>$t('German only','Nur Deutsch'),'en'=>$t('English only','Nur Englisch'),'de,en'=>$t('German and English','Deutsch und Englisch')] as $value=>$label): ?><option value="<?= $value ?>" <?= $languageMode===$value?'selected':'' ?>><?= $label ?></option><?php endforeach ?></select></label>
  <p><?= $t('A single-language website needs only one homepage and shows no automatic language switcher. Other saved pages are kept.','Eine einsprachige Website benötigt nur eine Startseite und zeigt keinen automatischen Sprachwechsel. Andere gespeicherte Seiten bleiben erhalten.') ?></p>
  <label><?= $t('Homepage displays','Anzeige der Startseite') ?><select name="homepage">
  <?php foreach (['theme'=>$t('Built-in homepage','Vorhandene Startseite'),'static'=>$t('A published page','Eine veröffentlichte Seite'),'posts'=>$t('Latest articles','Neueste Artikel')] as $value=>$label): ?><option value="<?= $value ?>" <?= $values['homepage']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach ?></select></label>
  <?php foreach (['de'=>'Deutsch','en'=>'English'] as $lang=>$label): ?>
  <label data-care-home-language="<?= $lang ?>" <?=in_array($lang.'-AT',$enabledLanguages,true)?'':'hidden'?>><?= $t('Static homepage','Statische Startseite') ?> · <?= $label ?><select name="home_<?= $lang ?>"><option value="">—</option>
  <?php foreach ($values['pages'] as $entry): if ($entry['kind']!=='page' || $entry['locale']!==$lang.'-AT') continue; ?>
  <option value="<?= View::escape($entry['id']) ?>" <?= $values['home_'.$lang]===$entry['id']?'selected':'' ?>><?= View::escape($entry['title'].' · '.$entry['path']) ?></option><?php endforeach ?></select></label>
  <?php endforeach ?>
  <label><?= $t('Articles per page','Artikel pro Seite') ?><input type="number" name="posts_per_page" min="1" max="50" value="<?= (int)$values['posts_per_page'] ?>" required></label>
  <label class="file-check"><input type="checkbox" name="discourage_indexing" value="1" <?= $values['discourage_indexing']?'checked':'' ?>><?= $t('Discourage search indexing of the exported site','Suchmaschinenindexierung der exportierten Website verhindern') ?></label>
  <?php else: ?>
  <h2><?= $t('Article categories','Artikelkategorien') ?></h2>
  <p><?= $t('Categories now have their own screen with parent categories, slugs and descriptions.','Kategorien haben jetzt einen eigenen Bereich mit übergeordneten Kategorien, Slugs und Beschreibungen.') ?> <a href="/manage/categories/"><?= $t('Manage categories','Kategorien verwalten') ?></a></p>
  <?php endif ?>
  <button class="submit"><?= $t('Save settings','Einstellungen speichern') ?></button>
</form></section></section><?php require __DIR__.'/footer.php'; ?></main><script src="<?=View::escape(\CareFile\Assets::url('/assets/settings-languages.js'))?>" defer></script></body></html>
