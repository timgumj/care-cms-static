<?php
use CareFile\Renderer as View;

/**
 * @var string $view
 * @var string $language
 * @var string $screenTitle
 * @var callable(string): bool $can
 * @var bool $picker
 * @var array<string, bool> $editingPermissions
 * @var string $status
 * @var bool $isArticle
 * @var array<string, mixed> $page
 */
$bodyClass = in_array($view,['login','invite','two-factor'],true) ? 'studio-auth' : 'studio-auth cms-workspace cms-has-toolbar file-workspace';
if(isset($editingPermissions)&&!$editingPermissions['design'])$bodyClass.=' care-content-access';
if ($view === 'edit') $bodyClass .= ' ea-edit';
if ($view === 'media' && !empty($picker)) $bodyClass .= ' file-media-picker';
?>
<!doctype html>
<html lang="<?= $language ?>" dir="<?= \App\Service\AdminTranslations::direction($language) ?>">
<head>
<meta charset="utf-8">
<script type="application/json" id="care-admin-i18n"><?= json_encode(['locale'=>$language,'messages'=>\App\Service\AdminTranslations::catalog($language),'aliases'=>\App\Service\AdminTranslations::aliases()],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?></script>
<script src="<?= View::escape(\CareFile\Assets::url('/assets/admin-i18n.js')) ?>" defer></script>
<link rel="icon" type="image/svg+xml" href="/assets/care-icon.svg">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Care Studio · <?= View::escape($screenTitle) ?></title>
<link rel="preload" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/fonts/inter-variable.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/admin-theme.css?v=20261120-min12')) ?>">
<link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/admin-auth.css?v=20261120-min12')) ?>">
<script src="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/admin-auth.js?v=4')) ?>" defer></script>
<script src="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/cms-workspace.js?v=8')) ?>" defer></script>
<?php if (!in_array($view,['login','invite'],true)): ?>
<link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/cms-toolbar.css?v=20261120-min12')) ?>">
<link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/cms-workspace.css?v=20261120-min12')) ?>">
<link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/admin-settings.css?v=7')) ?>">
<?php endif ?>
<?php if (in_array($view,['media','edit','connected-edit'],true)): ?><link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/media-library.css?v=20261212-media-title')) ?>"><script src="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/image-upload.js?v=20261119')) ?>" defer></script><?php endif ?>
<?php if ($view==='media'): ?><script src="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/media-library.js?v=20261120-media')) ?>" defer></script><?php endif ?>
<?php if ($view==='media' && !empty($picker)): ?><link rel="stylesheet" href="<?= View::escape(\CareFile\Assets::url('/assets/file-editor-tools.css')) ?>"><?php endif ?>
<?php if (in_array($view,['media','media-links','audio'],true)): ?><link rel="stylesheet" href="<?= View::escape(\CareFile\Assets::url('/assets/file-media-links.css')) ?>"><?php endif ?>
<?php if ($view==='media'&&$can('mediaLinks')): ?><script src="<?= View::escape(\CareFile\Assets::url('/assets/file-media-links.js')) ?>" defer></script><?php endif ?>
<?php if(in_array($view,['edit','connected-edit','entry-new'],true)):?><script type="application/json" id="care-text-definitions"><?=json_encode(\App\Service\TextDefinitions::catalog(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?></script><script src="<?=View::escape(\CareFile\Assets::url('/assets/text-definitions.js'))?>" defer></script><?php endif?>
<?php if (in_array($view,['edit','connected-edit'],true)): ?>
<link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/file-editor-tools.css?v=20261120-media')) ?>">
<script src="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/file-editor-tools.js?v=20261120-media')) ?>" defer></script>
<?php endif ?>
<?php if ($view==='accounts'): ?><link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/users.css?v=20261120-min12')) ?>"><?php endif ?>
<?php if (in_array($view,['accounts','consent','audio'],true)): ?><script src="<?= View::escape(\CareFile\Assets::url('/assets/file-admin-controls.js')) ?>" defer></script><?php endif ?>
<?php if ($view === 'menus'): ?>
<link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/menu-editor.css?v=14')) ?>">
<script src="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/menu-editor.js?v=3')) ?>" defer></script>
<?php endif ?>
<?php if ($view === 'edit'): ?>
<?php if (in_array($status,['saved','published'],true)): ?><meta name="practice-editor-saved" content="<?= View::escape(json_encode(['user'=>$_SESSION['accountId'],'kind'=>$isArticle?'post':'page','id'=>$page['id']])) ?>"><?php endif ?>
<link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/vendor/grapesjs/grapes.min.css')) ?>">
<link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/page-editor.css')) ?>">
<script src="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/vendor/grapesjs/grapes.min.js')) ?>" defer></script>
<script src="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/editor-recovery.js?v=2')) ?>" defer></script>
<script src="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/editor-history.js?v=2')) ?>" defer></script>
<script src="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/page-editor.js?v=21')) ?>" defer></script>
<?php endif ?>
<link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/hanken.css?v=2')) ?>">
<link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/mint-theme.css?v=2')) ?>">
<link rel="stylesheet" href="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/file-admin.css?v=20261120-min12')) ?>">
<script src="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/studio-layout.js?v=20261120')) ?>" defer></script>
<?php if($view==='site-icon'): ?><link rel="stylesheet" href="<?= View::escape(\CareFile\Assets::url('/assets/file-site-icon.css')) ?>"><script src="<?= View::escape(\CareFile\Assets::url('/assets/file-site-icon.js')) ?>" defer></script><?php endif ?>
<?php if(in_array($view,['entries','trash','categories'],true)): ?><script src="<?= View::escape(\CareFile\Assets::url('/assets/file-bulk.js')) ?>" defer></script><?php endif ?>
<?php if($view==='categories'||$view==='fields'): ?><script src="<?= View::escape(\CareFile\Assets::url('/assets/file-categories.js')) ?>" defer></script><?php endif ?>
<?php if(in_array($view,['connect','starter'],true)): ?><script src="<?= View::escape(\CareFile\Assets::url('/assets/file-connect.js')) ?>" defer></script><?php endif ?>
<?php if($view==='entry-new'): ?><script src="<?= \CareFile\Renderer::escape(\CareFile\Assets::url('/assets/entry-create.js?v=20261120')) ?>" defer></script><?php endif ?>
<?php if(isset($editingPermissions)&&!$editingPermissions['design']):?><style><?=($editingPermissions['posts']??false)?'.care-content-access a[href="/manage/new/"],.care-content-access a[href^="/manage/new/?kind=page"],':'.care-content-access a[href^="/manage/new/"],'?>.care-content-access form[action^="/manage/content/"],.care-content-access a[href^="/manage/quick-edit/"],.care-content-access a[href="/manage/trash/"]{display:none!important}</style><?php endif?>
<?php if(in_array($view,['care-options','design'],true)):?><link rel="stylesheet" href="<?=View::escape(\CareFile\Assets::url('/assets/care-settings.css'))?>"><script src="<?=View::escape(\CareFile\Assets::url('/assets/care-settings.js'))?>" defer></script><?php endif?>
<?php if (!in_array($view,['login','invite','two-factor'],true)): ?>
<link rel="stylesheet" href="<?= View::escape(\CareFile\Assets::url('/assets/care-ui.css?v=1')) ?>">
<?php endif ?>
<link rel="stylesheet" href="<?= View::escape(\CareFile\Assets::url('/assets/admin-languages.css')) ?>">
<link rel="stylesheet" href="<?= View::escape(\CareFile\Assets::url('/assets/admin-polish.css')) ?>">
<script src="<?= View::escape(\CareFile\Assets::url('/assets/admin-confirm.js')) ?>" defer></script>
<script src="<?= View::escape(\CareFile\Assets::url('/assets/admin-ui.js')) ?>" defer></script>
<?php if(in_array($view,['page-builder','article-editor'],true)): ?>
<style>body.care-editor-booting{visibility:hidden;overflow:hidden}body.care-editor-booting [data-builder-boot],body.care-editor-booting [data-article-boot]{visibility:visible;position:fixed;inset:0;z-index:2147483640;margin:0;background:#fff;display:flex;align-items:center;justify-content:center;gap:12px;color:#111;font:13px Inter,Arial,sans-serif}</style>
<?php endif ?>
</head>
<body class="<?= $bodyClass ?><?=in_array($view,['page-builder','article-editor'],true)?' care-editor-booting':''?>">
<script src="<?= View::escape(\CareFile\Assets::url('/assets/cms-start.js')) ?>"></script>

