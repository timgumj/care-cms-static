<?php
use CareFile\Renderer as View;

/**
 * @var callable(string, string): string $t
 * @var string $token
 * @var string $error
 * @var list<array{name: string, url: string, bytes: int}> $files
 */
$active='media';$screenTitle=$t('Public audio','Öffentliche Audiodateien');require __DIR__.'/head.php';require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content care-admin-screen care-media-tools-screen"><div class="care-admin-shell">
  <a class="care-admin-back" href="/manage/library/"><?= $t('Back to media library','Zurück zur Mediathek') ?></a>
  <header class="care-admin-heading"><div><h1><?= View::escape($screenTitle) ?></h1>
    <p><?= $t('Upload audio and share a link on your website or in an email.','Laden Sie Audio hoch und teilen Sie den Link auf Ihrer Website oder per E-Mail.') ?></p>
  </div></header>
  <?php if($error): ?><p role="alert" class="notice error"><?= View::escape($error) ?></p><?php endif ?>
  <section class="care-admin-card">
    <h2><?= $t('Add audio','Audio hinzufügen') ?></h2>
    <p><?= $t('Anyone with the link can listen. Do not upload confidential files.','Alle Personen mit dem Link können zuhören. Laden Sie keine vertraulichen Dateien hoch.') ?></p>
    <form method="post" enctype="multipart/form-data" class="care-admin-fields">
      <input type="hidden" name="_token" value="<?= View::escape($token) ?>">
      <label><?= $t('Choose an MP3 or M4A file','MP3- oder M4A-Datei auswählen') ?><input type="file" name="audio" accept=".m4a,.mp3,audio/mp4,audio/mpeg" required>
        <small><?= $t('Up to 64 MB; your hosting limit may be lower.','Bis 64 MB; das Hosting-Limit kann niedriger sein.') ?></small></label>
      <label class="care-admin-check"><input type="checkbox" name="public" value="1" required><?= $t('This audio may be shared publicly.','Diese Audiodatei darf öffentlich geteilt werden.') ?></label>
      <div class="care-admin-actions"><button class="cms-solid-button submit" type="submit"><?= $t('Upload audio','Audio hochladen') ?></button></div>
    </form>
  </section>
  <section class="care-admin-card">
    <h2><?= $t('Your audio','Ihre Audiodateien') ?></h2>
    <?php if(!$files): ?><p><?= $t('No audio files yet.','Noch keine Audiodateien vorhanden.') ?></p><?php endif ?>
    <?php foreach($files as $index=>$item): ?><article class="care-audio-item" data-audio-item>
      <h3><?= View::escape($item['name']) ?></h3>
      <audio controls preload="none" src="<?= View::escape($item['url']) ?>"></audio>
      <div class="care-audio-link"><label for="care-audio-link-<?= (int)$index ?>"><?= $t('Public link','Öffentlicher Link') ?></label>
        <div class="care-audio-copy"><input id="care-audio-link-<?= (int)$index ?>" readonly value="<?= View::escape(rtrim(\CareFile\Hosting::origin(),'/').$item['url']) ?>"><button type="button" class="cms-outline-button" data-copy-audio data-copy-success="<?= $t('Link copied.','Link kopiert.') ?>" data-copy-failure="<?= $t('Copy failed. Select and copy the link.','Kopieren fehlgeschlagen. Markieren und kopieren Sie den Link.') ?>"><?= $t('Copy link','Link kopieren') ?></button></div>
      </div>
      <p class="care-audio-status" role="status" aria-live="polite"></p>
    </article><?php endforeach ?>
  </section>
</div><?php require __DIR__.'/footer.php'; ?></main></body></html>
