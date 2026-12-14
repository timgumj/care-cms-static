<?php $guideAuto=!empty($_SESSION['showGuide'])&&careFileStore()->showWelcomeGuideOnce($_SESSION['accountId']);unset($_SESSION['showGuide']); ?>
<dialog class="care-onboarding-guide" data-care-guide="<?= $guideAuto?'auto':'manual' ?>" aria-labelledby="care-guide-title">
<h2 id="care-guide-title"><?= $t('Your website, step by step','Ihre Website, Schritt für Schritt') ?></h2>
<ol>
<li><strong><?= $t('Edit a page','Seite bearbeiten') ?></strong><p><?= $t('Open Pages and use the pencil, or visit your website while signed in and choose Edit page.','Öffnen Sie Seiten und nutzen Sie den Stift, oder öffnen Sie angemeldet Ihre Website und wählen Sie Seite bearbeiten.') ?></p></li>
<li><strong><?= $t('Add content','Inhalte hinzufügen') ?></strong><p><?= $t('Drag a pattern into a new page. Select text or an image to change it.','Ziehen Sie einen Baustein in eine neue Seite. Wählen Sie Text oder ein Bild aus, um es zu ändern.') ?></p></li>
<li><strong><?= $t('Preview, then publish','Prüfen und veröffentlichen') ?></strong><p><?= $t('Save a draft to keep work private. Publish only when the page is ready.','Speichern Sie einen Entwurf für private Änderungen. Veröffentlichen Sie erst, wenn die Seite fertig ist.') ?></p></li>
<li><strong><?= $t('Keep your account safe','Konto schützen') ?></strong><p><?= $t('Enable two-factor sign-in under Security. Every person should use their own account.','Aktivieren Sie unter Sicherheit die Zwei-Faktor-Anmeldung. Jede Person sollte ihr eigenes Konto verwenden.') ?></p></li>
</ol><form method="dialog"><button class="cms-solid-button"><?= $t('Start editing','Loslegen') ?></button></form></dialog>
<style>.care-onboarding-guide{width:min(38rem,calc(100vw - 2rem));max-height:85svh;overflow:auto;border:1px solid #222;border-radius:12px;padding:24px;background:#fff;color:#202020;font:inherit}.care-onboarding-guide::backdrop{background:#0007}.care-onboarding-guide h2{margin-top:0}.care-onboarding-guide li{padding:10px 0}.care-onboarding-guide p{line-height:1.5}.care-onboarding-guide strong{background:#E2F755;padding:2px 6px}</style>
<script src="<?= \CareFile\Assets::url('/assets/cms-onboarding.js') ?>" defer></script>
