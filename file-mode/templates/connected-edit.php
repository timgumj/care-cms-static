<?php

use CareFile\Renderer as View;

use CareFile\SitePackage;

$active=$page['kind']==='article'?'articles':'pages';

$screenTitle=$active==='articles'?$t('Edit article','Artikel bearbeiten'):$t('Edit page','Seite bearbeiten');

require __DIR__.'/head.php';require __DIR__.'/chrome.php';

if(\CareFile\PageBuilder::enabled()&&\CareFile\PageBuilder::supports($page)&&($editingPermissions['design']||isset($page['builderDocument'])))echo '<p class="file-workspace-content"><a class="cms-solid-button" href="/manage/builder/'.View::escape($page['id']).'/">'.$t('Open full visual builder','Vollständigen visuellen Editor öffnen').'</a></p>';

$mapped=isset($contentMap);$values=$mapped?array_map(static fn($field)=>$field['value'],$template['fields']):SitePackage::values($page);$sliders=$mapped?[]:SitePackage::sliders($template['nodes']);$frameOrigin=$mapped?\CareFile\Hosting::origin():SitePackage::frontend();$previewUrl=$mapped?$draftUrl:SitePackage::draftUrl(careFileStore(),$page);$allowedFields=\CareFile\EditorAccess::allowedFields($template['fields'],$editingPermissions);

?>

<link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/connected-editor.css?v=20261121-weight')) ?>">

<main class="file-workspace-content connected-editor">

<form method="post" action="/manage/edit/<?=View::escape($page['id'])?>/" data-connected-editor data-content-map="<?=$mapped?'true':'false'?>" data-editing-permissions="<?=View::escape(json_encode($mapped?array_replace($editingPermissions,['design'=>false]):$editingPermissions,JSON_THROW_ON_ERROR))?>" data-allowed-fields="<?=View::escape(json_encode($allowedFields,JSON_THROW_ON_ERROR))?>" data-origin="<?=View::escape($frameOrigin)?>" data-saved-message="<?=$active==='articles'?$t('Article saved.','Artikel gespeichert.'):$t('Page saved.','Seite gespeichert.')?>" data-draft-message="<?=$t('Draft saved.','Entwurf gespeichert.')?>">

 <input type="hidden" name="_token" value="<?=View::escape($token)?>"><input type="hidden" name="version" value="<?=$page['version']?>">

 <input type="hidden" name="Entry[sharedVersion]" value="<?=(int)($site['themeSharedVersion']??1)?>">

 <input type="hidden" name="Entry[content]" value="<?=View::escape($page['content'])?>">

 <textarea hidden data-field-values name="<?=$mapped?'contentFields':'themeFields'?>"><?=View::escape(json_encode($values,JSON_THROW_ON_ERROR))?></textarea>

 <textarea hidden data-image-settings name="themeImageSettings"><?=View::escape(json_encode($page['themeImageSettings']??[],JSON_THROW_ON_ERROR))?></textarea>

 <textarea hidden data-section-values name="themeHiddenSections"><?=View::escape(json_encode($page['themeHiddenSections']??[],JSON_THROW_ON_ERROR))?></textarea>

 <script type="application/json" data-field-schema><?=json_encode($template['fields'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?></script>

 <script type="application/json" data-slider-schema><?=json_encode($sliders,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?></script>

 <div class="connected-toolbar"><a class="cms-outline-button" data-editor-exit href="/manage/"><?=$t("Exit to dashboard","Zur Übersicht")?></a><?php if($mapped&&$editingPermissions['design']):?><a class="cms-outline-button" href="/manage/edit/<?=View::escape($page['id'])?>/?mode=design"><?=$t('Designer tools','Design-Werkzeuge')?></a><?php endif?>

  <button type="button" <?=!$editingPermissions['settings']?'hidden':''?> data-panel="settings"><?=studioIcon('sliders')?> <?=$t('Page settings','Seiteneinstellungen')?></button>

  <button type="button" <?=($mapped||!$editingPermissions['design'])?'hidden':''?> data-panel="sections"><?=$t('Sections','Abschnitte')?></button>

  <button type="button" data-undo><?=$t('Undo','Rückgängig')?></button><button type="button" data-redo><?=$t('Redo','Wiederholen')?></button>

  <?php foreach(['desktop'=>1440,'tablet'=>820,'mobile'=>390] as $device=>$width):?><button type="button" data-width="<?=$width?>"><?=$device?></button><?php endforeach?>

  <?php if($sliders):?><button type="button" data-open-sliders><?=$t('Hero slider','Hero-Slider')?></button><?php endif?>

  <button type="button" data-return-workspace hidden><?=$t("← Return to workspace","← Zurück zur Arbeitsfläche")?></button>

  <button type="button" data-fullscreen><?=$t('Fullscreen','Vollbild')?></button>

  <a href="<?=View::escape(($mapped?\CareFile\Hosting::origin():SitePackage::frontend()).$page['path'])?>" target="_blank" rel="noopener"><?=$t('View page','Seite ansehen')?></a>

  <button name="intent" value="draft" class="cms-outline-button"><?=$t('Save draft','Entwurf speichern')?></button>

  <button <?=!$editingPermissions['publish']?'hidden':''?> name="intent" value="publish" class="cms-solid-button"><?=$t('Save changes','Änderungen speichern')?></button>

 </div>

 <p class="notice"><?php if($editingPermissions['text']&&$editingPermissions['images']):?><?=$t('Click text directly on the page to type. Select an image to replace it. Layout and styling stay as designed.','Text direkt auf der Seite anklicken und bearbeiten. Bild auswählen, um es zu ersetzen. Layout und Gestaltung bleiben erhalten.')?><?php elseif($editingPermissions['text']):?><?=$t('Click text on the page to edit it. Images and layout are locked.','Text auf der Seite anklicken und bearbeiten. Bilder und Layout sind geschützt.')?><?php elseif($editingPermissions['images']):?><?=$t('Select an image to replace it. Text and layout are locked.','Ein Bild auswählen, um es zu ersetzen. Texte und Layout sind geschützt.')?><?php else:?><?=$t('Page content is read-only for your account.','Die Seiteninhalte sind für Ihr Konto schreibgeschützt.')?><?php endif?></p><p role="status" data-editor-status><?php if($status==='published'):?><?=$t('Changes published.','Änderungen veröffentlicht.')?><?php elseif($status==='saved'):?><?=$t('Draft saved.','Entwurf gespeichert.')?><?php else:?><?=$t('Select text or an image on the page to edit it.','Text oder Bild auf der Seite zum Bearbeiten auswählen.')?><?php endif?></p>

 <section class="connected-settings" data-settings hidden>

  <label><?=$t('Page title','Seitentitel')?><input <?=!$editingPermissions['settings']?'readonly':''?> name="Entry[title]" maxlength="255" required value="<?=View::escape($page['title'])?>"></label>

  <label>SEO title<input <?=!$editingPermissions['settings']?'readonly':''?> name="Entry[seoTitle]" maxlength="255" value="<?=View::escape($page['seoTitle'])?>"></label>

  <label><?=$t('Description','Beschreibung')?><textarea <?=!$editingPermissions['settings']?'readonly':''?> name="Entry[description]" maxlength="500"><?=View::escape($page['description'])?></textarea></label>

 </section>

 <div class="connected-workspace">

  <div class="connected-canvas"><iframe title="<?=$t('Website editor','Website-Editor')?>" src="<?=View::escape($previewUrl)?>" data-connected-preview></iframe></div>

  <aside class="connected-inspector"><h2><?=$t('Properties','Eigenschaften')?></h2>

   <section data-sliders-panel hidden><h3><?=$t('Hero slider','Hero-Slider')?></h3><p><?=$t('Edit every slide here, including images, button labels and links.','Alle Slides mit Bildern, Button-Texten und Links hier bearbeiten.')?></p><div data-sliders-content></div></section>

   <section data-sections-panel hidden class="connected-section-list" data-remove-label="<?=$t('Remove','Entfernen')?>" data-restore-label="<?=$t('Restore','Wiederherstellen')?>">

    <h3><?=$t('Sections','Abschnitte')?></h3>

    <p><?=$t('Remove sections you do not need. Restore them here or use Undo. The header and footer stay in place.','Nicht benötigte Abschnitte entfernen. Hier oder mit Rückgängig wiederherstellen. Kopf- und Fußbereich bleiben erhalten.')?></p>

    <?php foreach($template['sections']??[] as $section):?><div class="connected-section-row" style="--section-depth:<?=min(2,count($section['parents']))?>"><span><?=View::escape($section['label'])?></span><button type="button" data-remove-section="<?=View::escape($section['id'])?>"><?=$t('Remove','Entfernen')?></button></div><?php endforeach?>

   </section>

   <?php foreach ($template['repeaters']??[] as $repeater): ?>

   <section class="connected-review-controls" data-repeat-controls data-count-field="<?=View::escape($repeater['countField'])?>">

    <h3><?=$t('Reviews','Bewertungen')?></h3><p><?=$t('Choose a review to edit its text and name.','Bewertung auswählen, um Text und Namen zu bearbeiten.')?></p>

    <select aria-label="<?=$t('Choose review','Bewertung auswählen')?>" data-repeat-picker><?php foreach($repeater['rows'] as $i=>$ids): ?><option value="<?=View::escape($ids[0])?>" data-index="<?=$i?>"><?=$t('Review','Bewertung')?> <?=$i+1?></option><?php endforeach ?></select>

    <button type="button" data-repeat-add><?=$t('Add review','Bewertung hinzufügen')?></button><button type="button" data-repeat-remove><?=$t('Remove last review','Letzte Bewertung entfernen')?></button>

   </section><?php endforeach ?>

   <label><?=$t('Find content' ,'Inhalt auswählen')?><select data-field-picker><option value=""><?=$t('Select an item','Element auswählen')?></option>

    <optgroup label="<?=$t('Images and backgrounds','Bilder und Hintergründe')?>"><?php foreach($template['fields'] as $id=>$field):if($field['type']==='image'):?><option value="<?=View::escape($id)?>"><?=View::escape($field['label'])?></option><?php endif;endforeach?></optgroup>

    <optgroup label="<?=$t('Other content','Weitere Inhalte')?>"><?php foreach($template['fields'] as $id=>$field):if(!in_array($field['type'],['image','count'],true)):?><option value="<?=View::escape($id)?>"><?=View::escape($field['label'])?></option><?php endif;endforeach?></optgroup>

   </select></label>

   <div data-inspector hidden>

    <p data-selected-label></p>

    <div data-text-tools>

     <button type="button" data-command="bold" aria-label="<?=$t('Bold','Fett')?>"><b>B</b></button>

     <button type="button" data-command="italic" aria-label="<?=$t('Italic','Kursiv')?>"><i>I</i></button>

     <button type="button" data-command="underline" aria-label="<?=$t('Underline','Unterstrichen')?>"><u>U</u></button>

     <button type="button" data-command="strikeThrough" aria-label="<?=$t('Strikethrough','Durchgestrichen')?>"><s>S</s></button>

     <button type="button" data-command="insertUnorderedList" aria-label="<?=$t('Bulleted list','Aufzählung')?>">•</button>

     <button type="button" data-command="insertOrderedList" aria-label="<?=$t('Numbered list','Nummerierung')?>">1.</button>

     <button type="button" data-command="formatBlock" data-command-value="h2" aria-label="<?=$t('Heading','Überschrift')?>">H2</button>

     <button type="button" data-command="hiliteColor" data-command-value="#E2F755" aria-label="<?=$t('Highlight','Hervorheben')?>">▰</button>

     <button type="button" data-command="removeFormat" aria-label="<?=$t('Clear formatting','Formatierung entfernen')?>">Tx</button>

     <button type="button" data-toggle-link-tools><?=$t('Link','Link')?></button>

     <label class="connected-font-weight"><?=$t('Font weight','Schriftstärke')?>

      <select data-font-weight aria-label="<?=$t('Font weight','Schriftstärke')?>">

       <option value=""><?=$t('Choose weight','Schriftstärke wählen')?></option>

       <?php foreach([100=>['Thin','Dünn'],200=>['Extra light','Sehr leicht'],300=>['Light','Leicht'],400=>['Regular','Normal'],500=>['Medium','Mittel'],600=>['Semibold','Halbfett'],700=>['Bold','Fett'],800=>['Extra bold','Sehr fett'],900=>['Black','Kräftig']] as $weight=>$names): ?><option value="<?=$weight?>"><?=$t(...$names)?> (<?=$weight?>)</option><?php endforeach ?>

      </select>

      <small><?=$t('Highlight text to change its weight, or choose a weight for the whole text block.','Text markieren, um seine Stärke zu ändern, oder eine Stärke für den gesamten Textblock wählen.')?></small>

     </label>

    </div>

    <div data-link-tools hidden><label><?=$t('Link for selected text','Link für markierten Text')?><input data-link-url type="text" maxlength="2048" placeholder="https://"></label><label><?=$t('Open in','Öffnen in')?><select data-link-target><option value=""><?=$t('Same tab','Gleicher Tab')?></option><option value="_blank"><?=$t('New tab','Neuer Tab')?></option></select></label><button type="button" data-apply-link><?=$t('Apply link','Link anwenden')?></button><button type="button" data-remove-link><?=$t('Remove link','Link entfernen')?></button></div>

    <div contenteditable="true" role="textbox" aria-label="Content" data-richtext></div>

    <label data-value-label hidden><?=$t('Value','Wert')?><input data-plain-value></label>

    <label data-link-label hidden><?=$t('Link destination','Linkziel')?><input data-link-value></label>

    <label data-alt-label hidden><?=$t('Alternative text','Alternativtext')?><input data-alt-value></label>

    <button type="button" data-media hidden><?=$t('Choose image','Bild auswählen')?></button>

    <section data-image-panel hidden>

     <h3><?=$t('Current image','Aktuelles Bild')?></h3>

     <button type="button" class="current-image-button" data-current-image-button><img data-current-image alt=""><span><?=$t('Change image','Bild ändern')?></span></button>

     <label><?=$t('Display width','Anzeigebreite')?><select data-image-setting="width"><option value="auto"><?=$t('Theme default','Theme-Standard')?></option><?php foreach([320,480,640,960,1280,1920] as $width):?><option value="<?=$width?>"><?=$width?> px</option><?php endforeach?></select></label>

     <label><?=$t('Aspect ratio','Seitenverhältnis')?><select data-image-setting="ratio"><?php foreach(['auto'=>'Theme default','1:1'=>'Square','4:3'=>'Landscape 4:3','3:4'=>'Portrait 3:4','3:2'=>'Landscape 3:2','2:3'=>'Portrait 2:3','16:9'=>'Wide 16:9','9:16'=>'Portrait 9:16'] as $value=>$label):?><option value="<?=$value?>"><?=$t($label,$label)?></option><?php endforeach?></select></label>

     <label><?=$t('Image style','Bildstil')?><select data-image-setting="filter"><option value="none"><?=$t('Original','Original')?></option><option value="grayscale"><?=$t('Black and white','Schwarz-Weiß')?></option><option value="sepia">Sepia</option><option value="contrast"><?=$t('High contrast','Hoher Kontrast')?></option></select></label>

     <label><?=$t('Alignment','Ausrichtung')?><select data-image-setting="align"><option value="theme"><?=$t('Theme default','Theme-Standard')?></option><option value="left"><?=$t('Left','Links')?></option><option value="center"><?=$t('Center','Zentriert')?></option><option value="right"><?=$t('Right','Rechts')?></option></select></label>

     <label><?=$t('Crop focus','Bildausschnitt-Fokus')?><button type="button" class="focus-image" data-focus-image><img data-focus-preview alt=""><span data-focus-marker></span></button><small><?=$t('Click the image to choose its focal point.','Klicken Sie auf das Bild, um den Fokus festzulegen.')?></small></label>

    </section>

   </div>

  </aside>

 </div>

</form>

</main><script src="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/connected-editor.js?v=20261121-weight')) ?>" defer></script>

</body></html>
