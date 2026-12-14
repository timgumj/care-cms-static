<?php
use CareFile\Renderer as View;
$active='plugins';$screenTitle=$t('Cookie consent','Cookie-Einwilligung');
$provider=$values['provider']==='custom'?'custom':'iubenda';
require __DIR__.'/head.php';require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content care-admin-screen"><div class="care-admin-shell">
  <?php require __DIR__.'/plugin-back.php'; ?>
  <header class="care-admin-heading"><div><h1><?= $screenTitle ?></h1><p><?= $t('Connect the cookie banner you already use on your website.','Verbinden Sie das Cookie-Banner, das Sie für Ihre Website verwenden.') ?></p></div></header>
  <?php if ($error): ?><p role="alert" class="notice error"><?= View::escape($error) ?></p><?php elseif ($status==='saved'): ?><p class="notice" role="status"><?= $t('Cookie settings published.','Cookie-Einstellungen veröffentlicht.') ?></p><?php endif ?>
  <form method="post">
    <input type="hidden" name="_token" value="<?= View::escape($token) ?>">
    <input type="hidden" name="version" value="<?= (int)$site['configVersion'] ?>">
    <section class="care-admin-card">
      <h2><?= $t('Banner provider','Banner-Anbieter') ?></h2>
      <div class="care-admin-fields">
        <label><?= $t('Integration method','Art der Integration') ?><select name="provider" data-consent-provider>
          <option value="iubenda"<?= $provider==='iubenda'?' selected':'' ?>>Iubenda</option>
          <?php if ($can('siteCode')||$provider==='custom'): ?><option value="custom"<?= $provider==='custom'?' selected':'' ?>><?= $t('Provider installation code','Installationscode des Anbieters') ?></option><?php endif ?>
        </select></label>
      </div>
    </section>
    <section class="care-admin-card" data-consent-fields="iubenda">
      <h2><?= $t('Iubenda configuration','Iubenda-Konfiguration') ?></h2>
      <div class="care-admin-fields">
        <?php foreach (['siteId'=>$t('Site ID','Website-ID'),'cookiePolicyId'=>$t('Cookie policy ID','Cookie-Richtlinien-ID')] as $key=>$label): ?>
          <label><?= $label ?><input type="number" min="0" max="9999999999" name="<?= $key ?>" value="<?= (int)$values[$key] ?>"></label>
        <?php endforeach ?>
        <label><?= $t('Cookie policy page or HTTPS URL','Seite oder HTTPS-URL der Cookie-Richtlinie') ?><input name="cookiePolicyUrl" value="<?= View::escape($values['cookiePolicyUrl']) ?>" maxlength="500"></label>
        <label><?= $t('Banner button colour','Farbe der Banner-Schaltflächen') ?><input type="color" name="color" value="<?= View::escape($values['color']) ?>"></label>
      </div>
    </section>
    <?php if ($can('siteCode')||$provider==='custom'): ?>
    <section class="care-admin-card" data-consent-fields="custom">
      <h2><?= $t('Provider installation code','Installationscode des Anbieters') ?></h2>
      <?php if ($can('siteCode')): ?>
        <p><?= $t('Paste the code your provider gives you for the website head, or enter its HTTPS script URL. Your provider controls which resources load before and after consent.','Fügen Sie den Code Ihres Anbieters für den Head-Bereich ein oder geben Sie die HTTPS-Skript-URL ein. Der Anbieter steuert, welche Ressourcen vor und nach der Einwilligung laden.') ?></p>
        <div class="care-admin-fields">
          <label class="care-admin-wide"><?= $t('Installation code or script URL','Installationscode oder Skript-URL') ?><textarea class="care-consent-code" name="embed" rows="8" maxlength="24000" spellcheck="false"><?= View::escape($values['embed']) ?></textarea></label>
          <label class="care-admin-wide"><?= $t('Additional provider origins (optional)','Weitere Anbieter-Ursprünge (optional)') ?>
            <textarea name="allowedOrigins" rows="3" maxlength="1500" spellcheck="false" placeholder="https://cdn.example.com"><?= View::escape($values['allowedOrigins']) ?></textarea>
            <small><?= $t('Use one HTTPS origin per line if the provider loads resources from another host.','Geben Sie einen HTTPS-Ursprung pro Zeile an, wenn der Anbieter Ressourcen von anderen Hosts lädt.') ?></small></label>
        </div>
      <?php else: ?><p><?= $t('Custom banner code is managed by users with permission to publish custom website code.','Eigenen Banner-Code verwalten Benutzer mit der Berechtigung, Website-Code zu veröffentlichen.') ?></p><?php endif ?>
    </section>
    <?php endif ?>
    <div class="care-admin-actions"><button type="submit" class="cms-solid-button"><?= $t('Save cookie settings','Cookie-Einstellungen speichern') ?></button></div>
  </form>
</div><?php require __DIR__.'/footer.php'; ?></main></body></html>
