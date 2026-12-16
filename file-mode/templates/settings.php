<?php
use CareFile\Renderer as View;
use App\Service\SiteSettings;
$active='settings';
[$screenTitle,$intro]=[
    'general'=>[$t('General settings','Allgemeine Einstellungen'),$t('Set your website’s identity, default language and regional formats.','Legen Sie Identität, Standardsprache und regionale Formate Ihrer Website fest.')],
    'writing'=>[$t('Writing settings','Schreibeinstellungen'),$t('Organise your articles with categories and custom fields.','Organisieren Sie Ihre Artikel mit Kategorien und eigenen Feldern.')],
    'reading'=>[$t('Reading settings','Leseeinstellungen'),$t('Choose what visitors see on your homepage and how articles are listed.','Legen Sie fest, was Besucher auf der Startseite sehen und wie Artikel aufgelistet werden.')],
][$section];
require __DIR__.'/head.php';require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content care-admin-screen care-settings-screen"><div class="care-admin-shell">
  <header class="care-admin-heading"><div><h1><?= $screenTitle ?></h1><p><?= $intro ?></p></div></header>
  <?php require __DIR__.'/settings-nav.php'; ?>
  <?php if ($status==='saved'): ?><p class="notice" role="status"><?= $t('Settings published.','Einstellungen veröffentlicht.') ?></p><?php endif ?>
  <?php if ($error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif ?>
  <?php if ($section==='writing'): ?>
    <div class="care-admin-split">
      <?php foreach ([
          ['categories',$t('Categories','Kategorien'),$t('Group articles by topic and organise them into subcategories.','Gruppieren Sie Artikel nach Thema und ordnen Sie sie in Unterkategorien.')],
          ['fields',$t('Custom fields','Eigene Felder'),$t('Add structured information to articles in selected categories.','Ergänzen Sie strukturierte Angaben für Artikel in ausgewählten Kategorien.')],
      ] as [$key,$label,$description]): if (!$can($key==='fields'?'customFields':$key)) continue; ?>
        <section class="care-admin-card"><h2><?= $label ?></h2><p><?= $description ?></p><a class="cms-outline-button" href="/manage/<?= $key ?>/"><?= $label ?> <?= studioIcon('arrow-right') ?></a></section>
      <?php endforeach ?>
      <?php if (!$can('categories')&&!$can('customFields')): ?><p><?= $t('Ask your administrator for access to categories or custom fields.','Bitten Sie die Administration um Zugriff auf Kategorien oder eigene Felder.') ?></p><?php endif ?>
    </div>
  <?php else: ?>
  <form method="post">
    <input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= (int)$site['configVersion'] ?>">
    <?php if ($section==='general'): ?>
      <section class="care-admin-card"><h2><?= $t('Website identity','Website-Identität') ?></h2><div class="care-admin-fields">
        <label><?= $t('Website name','Website-Name') ?><input name="title" value="<?= View::escape($values['name']) ?>" required maxlength="120"></label>
        <label><?= $t('Tagline','Untertitel') ?><input name="tagline" value="<?= View::escape($values['tagline']) ?>" maxlength="200"></label>
        <label><?= $t('Website address','Website-Adresse') ?><input name="public_url" type="url" value="<?= View::escape($values['origin']) ?>" required></label>
        <input type="hidden" name="favicon" value="<?= View::escape($values['favicon']) ?>">
        <?php if ($can('siteIcon')): ?><div class="care-admin-actions"><a class="cms-outline-button" href="/manage/settings/icon/"><?= $t('Edit website icon','Website-Icon bearbeiten') ?> <?= studioIcon('arrow-right') ?></a></div><?php endif ?>
      </div></section>
      <section class="care-admin-card"><h2><?= $t('Administration language','Verwaltungssprache') ?></h2><div class="care-admin-fields">
        <p><?= $t('Changes the dashboard only. Website content and languages stay unchanged.','Ändert nur die Verwaltung. Website-Inhalte und Sprachen bleiben unverändert.') ?></p>
        <label><?= $t('Default dashboard language','Standard-Verwaltungssprache') ?><select name="admin_language"><?php foreach (\App\Service\AdminTranslations::LANGUAGES as $locale=>$name): ?><option value="<?= $locale ?>"<?= ($values['admin_language']??'en')===$locale?' selected':'' ?>><?= View::escape($name) ?></option><?php endforeach ?></select></label>
      </div></section>
      <section class="care-admin-card"><h2><?= $t('Language and regional formats','Sprache und regionale Formate') ?></h2><div class="care-admin-fields">
        <?php foreach (['language'=>[$t('Default content language','Standard-Inhaltssprache'),array_intersect_key(\CareFile\Languages::CHOICES,array_flip(\CareFile\Languages::active($site)))],
          'timezone'=>[$t('Time zone','Zeitzone'),array_combine(DateTimeZone::listIdentifiers(),DateTimeZone::listIdentifiers())],
          'date_format'=>[$t('Date format','Datumsformat'),array_combine(SiteSettings::DATE_FORMATS,SiteSettings::DATE_FORMATS)],
          'time_format'=>[$t('Time format','Zeitformat'),['H:i'=>$t('24-hour · 13:00','24 Stunden · 13:00 Uhr'),'g:i a'=>$t('12-hour · 1 pm','12 Stunden · 1 pm')]]] as $field=>[$label,$choices]): ?>
          <label><?= $label ?><select name="<?= $field ?>"<?= $field==='language'?' disabled':'' ?>><?php foreach ($choices as $value=>$name): ?><option value="<?= View::escape($value) ?>"<?= $values[$field]===$value?' selected':'' ?>><?= View::escape($name) ?></option><?php endforeach ?></select><?php if($field==='language'):?><input type="hidden" name="language" value="<?= \CareFile\Languages::primary($site) ?>"><a href="/manage/plugins/#plugin-multilingual"><?= $t('Manage website languages in the multilingual plugin.','Website-Sprachen im Mehrsprachigkeits-Plugin verwalten.') ?></a><?php endif?></label>
        <?php endforeach ?>
      </div></section>
    <?php else: ?>
      <?php $enabledLanguages=\CareFile\SiteOptions::languages($values); ?>
      <section class="care-admin-card"><h2><?= $t('Homepage','Startseite') ?></h2><div class="care-admin-fields">
        <p><a href="/manage/plugins/#plugin-multilingual"><?= $t('Manage website languages in the multilingual plugin.','Website-Sprachen im Mehrsprachigkeits-Plugin verwalten.') ?></a></p>
        <label><?= $t('Homepage displays','Anzeige der Startseite') ?><select name="homepage">
          <?php foreach (['theme'=>$t('Built-in homepage','Vorhandene Startseite'),'static'=>$t('A published page','Eine veröffentlichte Seite'),'posts'=>$t('Latest articles','Neueste Artikel')] as $value=>$label): ?><option value="<?= $value ?>"<?= $values['homepage']===$value?' selected':'' ?>><?= $label ?></option><?php endforeach ?>
        </select></label>
        <?php foreach (array_combine(array_map(\CareFile\Languages::code(...),\CareFile\Languages::active($site)),array_map(fn($l)=>\CareFile\Languages::CHOICES[$l],\CareFile\Languages::active($site))) as $lang=>$label): ?>
          <label data-care-home-language="<?= $lang ?>"<?= in_array(\CareFile\Languages::locale($lang),$enabledLanguages,true)?'':' hidden' ?>><?= $t('Static homepage','Statische Startseite') ?> · <?= $label ?><select name="home_<?= $lang ?>"><option value="">—</option>
            <?php foreach ($values['pages'] as $entry): if ($entry['kind']!=='page'||$entry['locale']!==\CareFile\Languages::locale($lang)) continue; ?>
              <option value="<?= View::escape($entry['id']) ?>"<?= ($values['home_'.$lang]??'')===$entry['id']?' selected':'' ?>><?= View::escape($entry['title'].' · '.$entry['path']) ?></option>
            <?php endforeach ?>
          </select></label>
        <?php endforeach ?>
      </div></section>
      <section class="care-admin-card"><h2><?= $t('Articles and search visibility','Artikel und Suchmaschinen') ?></h2><div class="care-admin-fields">
        <label><?= $t('Articles per page','Artikel pro Seite') ?><input type="number" name="posts_per_page" min="1" max="50" value="<?= (int)$values['posts_per_page'] ?>" required></label>
        <label class="care-admin-check"><input type="checkbox" name="discourage_indexing" value="1"<?= $values['discourage_indexing']?' checked':'' ?>><?= $t('Ask search engines to skip this website','Suchmaschinen bitten, diese Website nicht zu indexieren') ?></label>
      </div></section>
    <?php endif ?>
    <div class="care-admin-actions"><button class="cms-solid-button" type="submit"><?= $t('Save settings','Einstellungen speichern') ?></button></div>
  </form>
  <?php endif ?>
</div><?php require __DIR__.'/footer.php'; ?></main>
<?php if ($section==='reading'): ?><script src="<?= View::escape(\CareFile\Assets::url('/assets/settings-languages.js')) ?>" defer></script><?php endif ?>
</body></html>
