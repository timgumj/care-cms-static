<?php
use CareFile\{PageBuilder,Renderer as View,SiteOptions};
$screenTitle=$t('Website design','Website-Design');
$builder=PageBuilder::enabled();
$editLayouts=$builder&&$can('workspace:globalStyles')&&$editingPermissions['design']&&$editingPermissions['shared'];
$languages=SiteOptions::languages($site);
$shared=$builder?PageBuilder::designInput($layout['builderDesign']??[]):[];
$tabs=['header'=>$t('Header','Kopfzeile'),'footer'=>$t('Footer','Fußzeile')];
if ($builder) $tabs+=['styles'=>$t('Colours and typography','Farben und Typografie')];
require __DIR__.'/head.php';require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content care-admin-screen"><div class="care-admin-shell">
  <header class="care-admin-heading">
    <div><h1><?= $screenTitle ?></h1><p><?= $t('Set the shared header, footer and styles that appear across your website.','Gestalten Sie Kopfzeile, Fußzeile und Stile für Ihre gesamte Website.') ?></p></div>
    <a class="cms-outline-button" href="<?= View::escape($homepageUrl) ?>" target="_blank" rel="noopener"><?= $t('View website','Website ansehen') ?> <?= studioIcon('arrow-up-right') ?></a>
  </header>
  <?php if ($status==='saved'): ?><p class="notice" role="status"><?= $t('Design settings published.','Design-Einstellungen veröffentlicht.') ?></p><?php endif ?>
  <form method="post" class="care-design-form" data-care-option-tabs="design">
    <input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= (int)$site['configVersion'] ?>">
    <nav class="care-admin-tabs" aria-label="<?= $t('Design sections','Design-Bereiche') ?>">
      <?php foreach ($tabs as $id=>$label): ?><button type="button" id="design-tab-<?= $id ?>" data-option-tab="<?= $id ?>" aria-controls="design-<?= $id ?>"><?= $label ?></button><?php endforeach ?>
    </nav>
    <section id="design-header" data-option-panel="header" aria-labelledby="design-tab-header">
      <?php if (count($languages)>1): ?><nav class="care-admin-tabs" aria-label="<?= $t('Header and footer language','Sprache für Kopf- und Fußzeile') ?>"><?php foreach($languages as $language): $code=\CareFile\Languages::code($language); ?><a href="?menu_locale=<?= $code ?>"<?= $locale===$code?' aria-current="page"':'' ?>><?= View::escape(\CareFile\Languages::CHOICES[$language]) ?></a><?php endforeach ?></nav><?php endif ?>
      <div class="care-admin-split">
        <section class="care-admin-card">
          <h2><?= $t('Header name','Name in der Kopfzeile') ?></h2>
          <div class="care-admin-fields"><label class="care-admin-wide"><?= $t('Name shown in the header','Angezeigter Name') ?>
            <input name="headerName" maxlength="120" value="<?= View::escape($layout['headerNames'][$locale]??'') ?>" placeholder="<?= View::escape($layout['name']) ?>">
            <small><?= $t('Leave empty to use the website name.','Lassen Sie das Feld leer, um den Website-Namen zu übernehmen.') ?></small></label></div>
        </section>
        <section class="care-admin-card">
          <h2><?= $t('Desktop navigation','Desktop-Navigation') ?></h2>
          <div class="care-admin-fields">
            <?php foreach (['inline'=>[$t('Links in a row','Links in einer Reihe'),'nav-navigation'],'hamburger'=>[$t('Menu button','Menüschaltfläche'),'menu']] as $value=>[$label,$icon]): ?>
              <label class="care-design-menu-choice"><input type="radio" name="desktopMenu" value="<?= $value ?>"<?= ($layout['desktopMenu']??'inline')===$value?' checked':'' ?>><?= $label ?> <?= studioIcon($icon) ?></label>
            <?php endforeach ?>
          </div>
        </section>
      </div>
      <?php if ($editLayouts): ?>
        <section class="care-admin-card care-design-slot"><?= studioIcon('layers') ?><div><h2><?= $t('Visual header layout','Visuelles Kopfzeilen-Layout') ?></h2>
          <p><?= $t('Open the builder to rearrange the header across pages in the selected language.','Öffnen Sie den Editor, um die Kopfzeile für alle Seiten der gewählten Sprache zu gestalten.') ?></p>
          <div class="care-admin-actions"><?php foreach ($languages as $lang): $code=substr($lang,0,2); ?>
            <a class="cms-outline-button" href="/manage/builder/care-global-<?= $code ?>-header/"><?= $t('Edit global header','Globale Kopfzeile bearbeiten') ?> · <?= $code ?> <?= studioIcon('arrow-right') ?></a>
          <?php endforeach ?></div>
        </div></section>
      <?php endif ?>
    </section>
    <section id="design-footer" data-option-panel="footer" aria-labelledby="design-tab-footer">
      <?php if (count($languages)>1): ?><nav class="care-admin-tabs" aria-label="<?= $t('Header and footer language','Sprache für Kopf- und Fußzeile') ?>"><?php foreach($languages as $language): $code=\CareFile\Languages::code($language); ?><a href="?menu_locale=<?= $code ?>"<?= $locale===$code?' aria-current="page"':'' ?>><?= View::escape(\CareFile\Languages::CHOICES[$language]) ?></a><?php endforeach ?></nav><?php endif ?>
      <section class="care-admin-card">
        <h2><?= $t('Footer text','Text in der Fußzeile') ?></h2>
        <?php if (!$footerText): ?><p><?= $t('The homepage has no editable footer text.','Die Startseite hat keinen bearbeitbaren Fußzeilentext.') ?></p><?php endif ?>
        <div class="care-admin-fields">
          <?php foreach ($footerText as $index=>$value): ?>
            <label><?= $t('Footer text','Fußzeilentext') ?> <?= $index+1 ?><input name="footer[<?= $index ?>]" required maxlength="500" value="<?= View::escape($value) ?>"></label>
          <?php endforeach ?>
        </div>
      </section>
      <?php if ($editLayouts): ?>
        <section class="care-admin-card care-design-slot"><?= studioIcon('layers') ?><div><h2><?= $t('Visual footer layout','Visuelles Fußzeilen-Layout') ?></h2><p><?= $t('Open the builder to change the footer structure.','Öffnen Sie den Editor, um die Fußzeilen-Struktur zu ändern.') ?></p>
          <div class="care-admin-actions"><?php foreach ($languages as $lang): $code=substr($lang,0,2); ?>
            <a class="cms-outline-button" href="/manage/builder/care-global-<?= $code ?>-footer/"><?= $t('Edit global footer','Globale Fußzeile bearbeiten') ?> · <?= $code ?> <?= studioIcon('arrow-right') ?></a>
          <?php endforeach ?></div>
        </div></section>
      <?php endif ?>
    </section>
    <?php if ($builder): ?>
    <section id="design-styles" data-option-panel="styles" aria-labelledby="design-tab-styles">
      <div class="care-admin-split">
        <section class="care-admin-card"><h2><?= $t('Website colours','Website-Farben') ?></h2>
          <p><?= $t('Empty fields use the colours from your theme.','Leere Felder übernehmen die Farben Ihres Themes.') ?></p>
          <div class="care-admin-fields">
            <?php foreach (['primary'=>[$t('Accent colour','Akzentfarbe'),'#e2f755'],'background'=>[$t('Page background','Seitenhintergrund'),'#ffffff'],'text'=>[$t('Text colour','Textfarbe'),'#111111']] as $key=>[$label,$fallback]): ?>
              <label><span class="care-design-colour-label"><span aria-hidden="true" class="care-design-swatch" style="background:<?= View::escape($shared[$key]?:$fallback) ?>"></span><?= $label ?></span>
                <input name="builderDesign[<?= $key ?>]" value="<?= View::escape($shared[$key]) ?>" pattern="#[a-fA-F0-9]{6}" placeholder="<?= $t('Theme default','Theme-Standard') ?>"></label>
            <?php endforeach ?>
          </div>
        </section>
        <section class="care-admin-card"><h2><?= $t('Typography and spacing','Typografie und Abstände') ?></h2>
          <div class="care-admin-fields">
            <?php foreach (['font'=>$t('Body font','Textschrift'),'headingFont'=>$t('Heading font','Überschriftenschrift')] as $key=>$label): ?>
              <label><?= $label ?><select name="builderDesign[<?= $key ?>]">
                <option value="global"><?= $t('Inherit theme font','Theme-Schrift übernehmen') ?></option>
                <option value="Inter"<?= $shared[$key]==='Inter'?' selected':'' ?>>Inter</option>
              </select></label>
            <?php endforeach ?>
            <label><?= $t('Paragraph line height','Zeilenhöhe für Absätze') ?><input name="builderDesign[lineHeight]" type="number" min="0.9" max="2.5" step="0.05" value="<?= View::escape((string)($shared['lineHeight']??'')) ?>" placeholder="Auto"></label>
            <label><?= $t('Section padding (px)','Abschnittsabstand (px)') ?><input name="builderDesign[sectionSpace]" type="number" min="0" max="160" value="<?= View::escape((string)($shared['sectionSpace']??'')) ?>" placeholder="Auto"></label>
          </div>
        </section>
      </div>
      <details class="care-admin-card"><summary><?= $t('Text sizes by device','Textgrößen je Gerät') ?></summary>
        <div class="care-admin-fields">
          <table class="care-design-size-table care-admin-wide"><thead><tr><th><?= $t('Text type','Texttyp') ?></th><th>Desktop</th><th>Tablet</th><th>Mobile</th></tr></thead><tbody>
          <?php foreach ($shared['sizes'] as $tag=>$sizes): ?><tr><th scope="row"><?= strtoupper($tag) ?></th><?php foreach ($sizes as $device=>$value): ?>
            <td><input aria-label="<?= strtoupper($tag).' '.$device ?>" name="builderDesign[sizes][<?= $tag ?>][<?= $device ?>]" type="number" min="10" max="160" value="<?= View::escape((string)($value??'')) ?>" placeholder="Auto"></td>
          <?php endforeach ?></tr><?php endforeach ?>
          </tbody></table>
        </div>
      </details>
    </section>
    <?php endif ?>
    <div class="care-admin-actions"><button type="submit" class="cms-solid-button"><?= $t('Publish design settings','Design-Einstellungen veröffentlichen') ?></button></div>
  </form>
</div><?php require __DIR__.'/footer.php'; ?></main></body></html>
