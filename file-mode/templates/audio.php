<?php
use CareFile\Renderer as View;
$active='media';$screenTitle=$t('Public audio','Öffentliche Audiodateien');require __DIR__.'/head.php';require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings"><h1><?= $screenTitle ?></h1>
<p><a class="cms-outline-button" href="/manage/library/"><?= studioIcon('arrow-left') ?> <?= $t('Back to media library','Zurück zur Mediathek') ?></a></p>
<p><?= $t('Upload an audio practice and copy its permanent public link for an email or a page. Anyone with the link can listen without signing in. Use private storage for confidential files.','Laden Sie eine Audiopraxis hoch und kopieren Sie den dauerhaften öffentlichen Link für eine E-Mail oder Seite. Alle Personen mit dem Link können ohne Anmeldung zuhören. Vertrauliche Dateien gehören in privaten Speicher.') ?></p>
<?php if($error): ?><p role="alert" class="notice error"><?= View::escape($error) ?></p><?php endif ?>
<form method="post" enctype="multipart/form-data" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><label>M4A / MP3 · <?= $t('up to 64 MB, subject to your hosting upload limit','bis 64 MB, abhängig vom Upload-Limit des Hostings') ?><input type="file" name="audio" accept=".m4a,.mp3,audio/mp4,audio/mpeg" required></label><label class="file-check"><input type="checkbox" name="public" value="1" required><?= $t('This audio may be shared publicly.','Diese Audiodatei darf öffentlich geteilt werden.') ?></label><button class="submit"><?= $t('Upload audio','Audio hochladen') ?></button></form>
<?php foreach($files as $item): ?><section class="cms-settings-panel"><h2><?= View::escape($item['name']) ?></h2><audio controls preload="none" src="<?= View::escape($item['url']) ?>"></audio><label><?= $t('Public link','Öffentlicher Link') ?><input readonly value="<?= View::escape(rtrim(\CareFile\Hosting::origin(),'/').$item['url']) ?>"></label></section><?php endforeach ?>
</section><?php require __DIR__.'/footer.php'; ?></main></body></html>
