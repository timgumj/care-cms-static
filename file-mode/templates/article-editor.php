<?php

use CareFile\Renderer as View;

$active = 'articles';
$screenTitle = isset($page) ? $t('Edit article','Artikel bearbeiten') : $t('New article','Neuer Artikel');
$manifestFile = dirname(__DIR__,2).'/public/assets/studio-pilot/.vite/manifest.json';
$manifest = is_file($manifestFile) ? json_decode((string)file_get_contents($manifestFile),true) : [];
$entry = $manifest['article.html'] ?? null;
if (!$entry && !isset($page)) {
    $kind = 'article';
    require __DIR__.'/entry-new.php';
    return;
}
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
$categories = array_filter(\CareFile\Categories::options($site),static fn(string $key): bool => !str_starts_with($key,'event-'),ARRAY_FILTER_USE_KEY);
$fields = array_values(array_map(static function (array $field) use ($site): array {
    $field['scope'] = $field['categories'] ? array_values(array_unique(array_merge($field['categories'],
        ...array_map(static fn(string $key): array => \CareFile\Categories::descendants($site,$key),$field['categories'])))) : [];
    return $field;
},\CareFile\Fields::all($site)));
$publishedPage = isset($page) ? careFileStore()->published()['pages'][$page['id']]??null : null;
$personalOptions = careFileStore()->profile($_SESSION['accountId'])['workspace'] ?? [];
$config = [
    'token'=>$token,'origin'=>$site['origin'],'language'=>$language,'page'=>$page??null,'body'=>$body??null,'categories'=>$categories,'fieldDefs'=>$fields,'fieldOptions'=>\CareFile\Fields::editorOptions($site,$language),
    'localeNames'=>\CareFile\Languages::CHOICES,'languagePrefixes'=>array_combine(\CareFile\Languages::active($site),array_map(fn($l)=>\CareFile\Languages::prefix($site,$l).(\CareFile\Languages::code($l)==='de'?'artikel/':'articles/'),\CareFile\Languages::active($site))),'locales'=>\CareFile\SiteOptions::languages($site),'defaultLocale'=>$site['language']??'en-AT',
    'defaultCategory'=>\CareFile\SiteOptions::defaults($site)['default_category'],
    'permissions'=>$editingPermissions,'rules'=>$workspaceRules,'mediaAccess'=>$can('media'),'allowImages'=>$can('module:image'),
    'allowHeadings'=>$can('module:heading'),'allowDividers'=>$can('module:divider'),'allowParagraphs'=>$can('module:paragraph'),
    'useLayouts'=>$can('workspace:layouts'),
    'fullScreen'=>$workspaceRules['fullscreen']&&($personalOptions['fullscreen']??true),
    'publishedPath'=>$publishedPage['path']??'',
];
?>
<main class="file-workspace-content care-article-workspace">
<?php if ($entry): ?>
    <?php foreach (\CareFile\Assets::studioPreloads($manifest,'article.html') as $preload): ?><link rel="modulepreload" href="/assets/studio-pilot/<?=View::escape($preload)?>"><?php endforeach ?>
    <?php foreach (\CareFile\Assets::studioCss($manifest,'article.html') as $css): ?>
        <link rel="stylesheet" href="/assets/studio-pilot/<?= View::escape($css) ?>">
    <?php endforeach ?>
    <div class="care-editor-loading" data-article-boot role="status"><span class="care-editor-spinner" aria-hidden="true"></span><?= $t('Loading editor…','Editor wird geladen…') ?></div><div id="care-article-editor"></div>
    <script type="application/json" id="care-article-config"><?=json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?></script>
    <script type="module" src="/assets/studio-pilot/<?= View::escape($entry['file']) ?>"></script>
<?php else: ?>
    <p><a href="/manage/builder/<?= View::escape($page['id']) ?>/"><?=$t('Open visual editor','Visuellen Editor öffnen')?></a></p>
<?php endif ?>
</main></body></html>
