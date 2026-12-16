<?php
/**
 * @var callable(string, string): string $t
 * @var callable(string): bool $can
 * @var string $language
 * @var string $token
 */
$screenTitle = $t('Media library','Mediathek');
$picker = ($_GET['picker'] ?? '') === '1';
require __DIR__.'/head.php';
if (!$picker) require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><div class="auth-card"><?= \CareFile\OriginalView::render('media',$language,$token,[
    'admin_media_files'=>'/manage/media/files/', 'admin_media_upload'=>'/manage/media/upload/',
    'admin_media_details'=>'/manage/media/details/', 'admin_media_download'=>'/manage/media/download/',
    'admin_media_bulk'=>'/manage/media/bulk/', 'admin_editor_image_variant'=>'/manage/media/variant/',
],['contentLanguages'=>\CareFile\Languages::active($site),'defaultContentLocale'=>\CareFile\Languages::primary($site),'contentLanguageNames'=>\CareFile\Languages::CHOICES,'picker'=>$picker,'audio'=>$can('audio'),'mediaLinks'=>$can('mediaLinks'),'deleteMedia'=>$can('deleteMedia')]) ?></div><?php if (!$picker) require __DIR__.'/footer.php'; ?></main></body></html>
