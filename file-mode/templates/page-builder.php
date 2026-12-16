<?php
$active=!empty($page['globalLayout'])?'site-layouts':(\CareFile\Plugins::isEvent($page)?'events':($page['kind']==='article'?'articles':'pages'));$screenTitle=$t('Visual page builder','Visueller Seiteneditor');require __DIR__.'/head.php';require __DIR__.'/chrome.php';
$file=dirname(__DIR__,2).'/public/assets/studio-pilot/.vite/manifest.json';$manifest=is_file($file)?json_decode(file_get_contents($file),true):[];$entry=$manifest['builder.html']??null;
?>
<main class="file-workspace-content care-real-builder">
<?php if(!$entry):?><p>Build the local studio assets to open the visual page builder.</p><?php else:?>
<?php foreach(\CareFile\Assets::studioPreloads($manifest,'builder.html') as $preload):?><link rel="modulepreload" href="/assets/studio-pilot/<?=\CareFile\Renderer::escape($preload)?>"><?php endforeach?>
<?php foreach(\CareFile\Assets::studioCss($manifest,'builder.html') as $css):?><link rel="stylesheet" href="/assets/studio-pilot/<?=\CareFile\Renderer::escape($css)?>"><?php endforeach?>
<div class="care-editor-loading" data-builder-boot role="status" aria-live="polite"><span class="care-editor-spinner" aria-hidden="true"></span><span><?= $t('Loading editor…','Editor wird geladen…') ?></span></div><div id="care-page-builder" data-page-id="<?=\CareFile\Renderer::escape($page['id'])?>"></div><script type="application/json" id="care-builder-state"><?=json_encode($builderState??null,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?></script><script type="module" src="/assets/studio-pilot/<?=\CareFile\Renderer::escape($entry['file'])?>"></script>
<?php endif?></main></body></html>
