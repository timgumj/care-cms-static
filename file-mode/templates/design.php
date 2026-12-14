<?php
use CareFile\Renderer as View;

/**
 * @var callable(string, string): string $t
 * @var array<string, mixed> $site
 * @var string $locale
 * @var string $status
 * @var string $token
 * @var array<string, mixed> $layout
 * @var list<string> $footerText
 */
$screenTitle = $t('Design','Design');
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content care-design-screen"><section class="cms-settings"><h1><?= $screenTitle ?></h1>
<p><?= $t('Choose the desktop navigation style and edit shared header and footer text.','Wählen Sie die Desktop-Navigation und bearbeiten Sie gemeinsame Texte in Kopf- und Fußzeile.') ?></p>
<p><?= $t('Global visual layouts apply across every page in their language. Save a draft to test, or publish to update the shared header/footer.','Globale visuelle Layouts gelten für alle Seiten ihrer Sprache. Speichern Sie einen Entwurf zum Testen oder veröffentlichen Sie die gemeinsame Kopf-/Fußzeile.') ?></p>
<nav class="file-row-actions" aria-label="<?= $t('Global layouts','Globale Layouts') ?>"><?php foreach(\CareFile\SiteOptions::languages($site) as $globalLocale):foreach(['header'=>$t('Edit global header','Globale Kopfzeile bearbeiten'),'footer'=>$t('Edit global footer','Globale Fußzeile bearbeiten')] as $slot=>$label):?><a href="/manage/builder/care-global-<?=substr($globalLocale,0,2)?>-<?=$slot?>/"><?=$label?> · <?=substr($globalLocale,0,2)?></a><?php endforeach;endforeach?></nav>
<nav class="file-row-actions" aria-label="<?= $t('Layout language','Layoutsprache') ?>">
  <a href="?menu_locale=de" <?= $locale==='de'?'aria-current="page"':'' ?>>Deutsch</a><a href="?menu_locale=en" <?= $locale==='en'?'aria-current="page"':'' ?>>English</a>
</nav>
<?php if ($status==='saved'): ?><p class="notice" role="status"><?= $t('Design settings published.','Design-Einstellungen veröffentlicht.') ?></p><?php endif ?>
<section class="cms-settings-panel"><form method="post" class="cms-settings-form care-design-form">
  <input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="version" value="<?= (int) $site['configVersion'] ?>">
  <div class="care-design-grid"><section class="care-design-card"><h2><?= $t('Header','Kopfzeile') ?></h2>
  <label><?= $t('Header name','Name in der Kopfzeile') ?><input name="headerName" maxlength="120" value="<?= View::escape($layout['headerNames'][$locale]??'') ?>" placeholder="<?= View::escape($layout['name']) ?>"></label>
  <label><?= $t('Desktop menu','Desktop-Menü') ?><select name="desktopMenu">
    <option value="inline"><?= $t('Inline links','Links in einer Reihe') ?></option>
    <option value="hamburger" <?= ($layout['desktopMenu']??'')==='hamburger'?'selected':'' ?>><?= $t('Menu button','Menüschaltfläche') ?></option>
  </select></label>
  </section><section class="care-design-card"><h2><?= $t('Shared footer text','Text in der gemeinsamen Fußzeile') ?></h2>
  <?php foreach ($footerText as $index=>$value): ?>
  <label><?= $t('Text','Text') ?> <?= $index+1 ?><input name="footer[<?= $index ?>]" required maxlength="500" value="<?= View::escape($value) ?>"></label>
  <?php endforeach ?>
  <?php if (!$footerText): ?><p><?= $t('The homepage has no editable footer text.','Die Startseite hat keinen bearbeitbaren Fußzeilentext.') ?></p><?php endif ?>
  </section><?php if(\CareFile\PageBuilder::enabled()):$shared=\CareFile\PageBuilder::designInput($layout['builderDesign']??[]);?><section class="care-design-card">
  <h2><?=$t('Shared visual styles','Gemeinsame visuelle Stile')?></h2><p><?=$t('Applies across the website. Blank values inherit the current theme. Local module overrides take precedence.','Gilt auf der gesamten Website. Leere Werte übernehmen das aktuelle Theme. Lokale Modulwerte haben Vorrang.')?></p>
  <?php foreach(['primary'=>['Accent colour','Akzentfarbe'],'background'=>['Page background','Seitenhintergrund'],'text'=>['Default text colour','Standard-Textfarbe']] as $key=>$label):?><label><?=$t(...$label)?><input name="builderDesign[<?=$key?>]" value="<?=View::escape($shared[$key])?>" pattern="#[a-fA-F0-9]{6}" placeholder="<?=$t('Theme default','Theme-Standard')?>"></label><?php endforeach?>
  <?php foreach(['font'=>['Body font','Textschrift'],'headingFont'=>['Heading font','Überschriftenschrift']] as $key=>$label):?><label><?=$t(...$label)?><select name="builderDesign[<?=$key?>]"><?php foreach(['global','Inter'] as $font):?><option value="<?=View::escape($font)?>" <?=$shared[$key]===$font?'selected':''?>><?=$font==='global'?$t('Inherit theme font','Theme-Schrift übernehmen'):$font?></option><?php endforeach?></select></label><?php endforeach?>
  <label><?=$t('Paragraph line height','Zeilenhöhe für Absätze')?><input name="builderDesign[lineHeight]" type="number" min="0.9" max="2.5" step="0.05" value="<?=View::escape((string)($shared['lineHeight']??''))?>" placeholder="Auto"></label>
  <label><?=$t('Section top and bottom padding · px','Abschnitt-Abstand innen oben und unten · px')?><input name="builderDesign[sectionSpace]" type="number" min="0" max="160" value="<?=View::escape((string)($shared['sectionSpace']??''))?>" placeholder="Auto"></label>
  <details><summary><?=$t('Responsive shared text sizes','Gemeinsame Textgrößen je Gerät')?></summary><table><thead><tr><th><?=$t('Text type','Texttyp')?></th><th>Desktop</th><th>Tablet</th><th>Mobile</th></tr></thead><tbody><?php foreach($shared['sizes'] as $tag=>$sizes):?><tr><th><?=strtoupper($tag)?></th><?php foreach($sizes as $device=>$value):?><td><input aria-label="<?=strtoupper($tag).' '.$device?>" name="builderDesign[sizes][<?=$tag?>][<?=$device?>]" type="number" min="10" max="160" value="<?=View::escape((string)($value??''))?>" placeholder="Auto"></td><?php endforeach?></tr><?php endforeach?></tbody></table></details>
  </section><?php endif?></div>
  <button type="submit" class="submit"><?= $t('Publish design settings','Design-Einstellungen veröffentlichen') ?></button>
</form></section></section><?php require __DIR__.'/footer.php'; ?></main></body></html>
