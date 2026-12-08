<?php
use CareFile\Renderer as View;
$screenTitle = $t('Starter pack','Starterpaket');
$active = 'starter';
$isOn = $starter === 'vita';
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content"><section class="cms-settings"><h1><?= $screenTitle ?></h1>
<?php if ($error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif ?>
<?php if ($status==='saved'): ?><p class="notice" role="status"><?= $t('Changes saved.','Änderungen gespeichert.') ?></p><?php endif ?>
<section class="cms-settings-panel"><h2>VITA · <?= $isOn ? $t('On','An') : $t('Off','Aus') ?></h2>
<p><?= $t('VITA is a complete bilingual example website: home, services, contact, blog and newsletter pages. Switch it on to explore the CMS with real content, or off to work on a clean website with a single home page.','VITA ist eine vollständige zweisprachige Beispielwebsite mit Start-, Leistungs-, Kontakt-, Blog- und Newsletter-Seiten. Schalten Sie sie ein, um das CMS mit echten Inhalten kennenzulernen, oder aus, um mit einer sauberen Website zu starten.') ?></p>
<?php if ($isOn): ?>
<p><?= $t('Switching off removes every VITA page, including any changes you made to them. Pages you created yourself are kept.','Das Ausschalten entfernt alle VITA-Seiten samt Ihren Änderungen daran. Selbst erstellte Seiten bleiben erhalten.') ?></p>
<form method="post" action="/manage/starter/" class="cms-settings-form" data-confirm="<?= View::escape($t('Remove all VITA starter pages?','Alle VITA-Seiten entfernen?')) ?>"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="confirmed" value="1">
<button name="action" value="off" class="submit"><?= $t('Switch off VITA starter pack','VITA-Starterpaket ausschalten') ?></button></form>
<?php else: ?>
<p><?= $t('Your own pages are kept. Switching on needs the paths of the starter pages (for example / and /en/) to be free.','Ihre eigenen Seiten bleiben erhalten. Zum Einschalten müssen die Pfade der Starterseiten (z. B. / und /en/) frei sein.') ?></p>
<form method="post" action="/manage/starter/" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">
<button name="action" value="on" class="submit"><?= $t('Switch on VITA starter pack','VITA-Starterpaket einschalten') ?></button></form>
<?php endif ?>
</section></section>
<?php require __DIR__.'/footer.php'; ?></main></body></html>
