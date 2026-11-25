<?php
$active = $kind;
$screenTitle = $t('Quick edit','Schnellbearbeitung');
require __DIR__.'/head.php'; require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><?= \CareFile\OriginalView::render('content_quick_edit',$language,$token,[
    'admin_content_link'=>'/manage/{kind}/',
],['en'=>$language==='en','kind'=>$kind,'page'=>$page,'error'=>null]) ?></main></body></html>
