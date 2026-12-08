<?php
$active='visual-pilot';$screenTitle=$t('Visual studio · Local pilot','Visuelles Studio · Lokaler Test');require __DIR__.'/head.php';require __DIR__.'/chrome.php';
$manifestFile=dirname(__DIR__,2).'/public/assets/studio-pilot/.vite/manifest.json';$manifest=is_file($manifestFile)?json_decode(file_get_contents($manifestFile),true):[];$entry=$manifest['index.html']??null;
?>
<main class="file-workspace-content care-studio-workspace">
<?php if(!$entry): ?><p>Build the local studio assets before opening this pilot.</p><?php else: ?>
<?php foreach(array_unique(array_merge(...array_values(array_map(static fn($item)=>$item['css']??[],$manifest)))) as $css): ?><link rel="stylesheet" href="/assets/studio-pilot/<?= \CareFile\Renderer::escape($css) ?>"><?php endforeach ?>
<div id="care-visual-studio"></div><script type="module" src="/assets/studio-pilot/<?= \CareFile\Renderer::escape($entry['file']) ?>"></script>
<?php endif ?>
</main></body></html>
