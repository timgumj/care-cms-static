<?php
$screenTitle = $t('Media library','Mediathek');
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><div class="auth-card"><?php if(($_SESSION['userRole']??'')==='admin'): ?><p><a href="/manage/media/links/" class="media-button"><?= $t('Image links & replacements','Bildlinks & Ersetzungen') ?></a></p><?php endif ?><?= \CareFile\OriginalView::render('media',$language,$token,[
    'admin_media_files'=>'/manage/media/files/', 'admin_media_upload'=>'/manage/media/upload/',
    'admin_media_details'=>'/manage/media/details/', 'admin_media_download'=>'/manage/media/download/',
    'admin_media_bulk'=>'/manage/media/bulk/', 'admin_editor_image_variant'=>'/manage/media/variant/',
]) ?></div></main></body></html>
