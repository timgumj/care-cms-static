<?php
$screenTitle = 'Cache';
require __DIR__.'/head.php'; require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings">
<?= \CareFile\OriginalView::render('cache',$language,$token,['admin_cache'=>'/manage/cache/','admin'=>'/manage/'],[
    'error'=>null,'cache_status'=>['pending'=>false,'last_cleared'=>$status==='saved'?time():null],
]) ?>
</section><?php require __DIR__.'/footer.php'; ?></main></body></html>
