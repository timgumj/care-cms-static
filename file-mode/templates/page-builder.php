<?php
$active=\CareFile\Plugins::isEvent($page)?'events':($page['kind']==='article'?'articles':'pages');$screenTitle=$t('Visual page builder','Visueller Seiteneditor');require __DIR__.'/head.php';require __DIR__.'/chrome.php';
$file=dirname(__DIR__,2).'/public/assets/studio-pilot/.vite/manifest.json';$manifest=is_file($file)?json_decode(file_get_contents($file),true):[];$entry=$manifest['builder.html']??null;
?>
<main class="file-workspace-content care-real-builder">
<?php if(!$entry):?><p>Build the local studio assets to open the visual page builder.</p><?php else:?>
<?php foreach(\CareFile\Assets::studioCss($manifest,'builder.html') as $css):?><link rel="stylesheet" href="/assets/studio-pilot/<?=\CareFile\Renderer::escape($css)?>"><?php endforeach?>
<style>.care-builder-boot{display:grid;place-items:center;min-height:45vh;color:#333;background:#f7f7f3;font:14px 'Inter', Arial, sans-serif}</style><div class="care-builder-boot" data-builder-boot>Loading editor… / Editor wird geladen…</div><div id="care-page-builder" data-page-id="<?=\CareFile\Renderer::escape($page['id'])?>"></div><script type="module" src="/assets/studio-pilot/<?=\CareFile\Renderer::escape($entry['file'])?>"></script>
<?php endif?></main></body></html>
