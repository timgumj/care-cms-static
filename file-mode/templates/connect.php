<?php
use CareFile\Renderer as View;

/**
 * @var callable(string, string): string $t
 * @var string $origin
 * @var string $token
 * @var string $newKey
 * @var string $newAiKey
 * @var string $error
 * @var mixed $status
 * @var bool $advancedRequest
 * @var array<string, array{name: string, prefix: string}> $aiKeys
 * @var array{enabled: bool, origins: list<string>, keys: array<string, array{name?: string, prefix?: string, lastUsed?: string}>} $config
 * @var null|array{errors: list<string>, files: int} $check
 * @var string $prompt
 */
$screenTitle = $t('Connect AI','KI verbinden');
$active = 'plugins';
$base = $origin !== '' ? $origin : '';
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content care-connect-screen"><section class="cms-settings">
<header class="care-ai-heading">
  <div><h1><?= $screenTitle ?></h1>
    <p><?= $t('Create with AI. Stay in control.','Mit KI gestalten. Die Kontrolle behalten.') ?></p></div>
  <div class="care-ai-heading-actions">
    <a href="/manage/plugins/"><?= $t('Back to Plugins','Zurück zu Plugins') ?></a>
    <span class="care-ai-badge"><?= studioIcon('sliders') ?> <?= $t('Access per key','Zugriff je Schlüssel') ?></span>
  </div>
</header>
<?php if (!$advancedRequest && $error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif ?>
<?php if (!$advancedRequest && $status==='saved'): ?><p class="notice" role="status"><?= $t('Changes saved.','Änderungen gespeichert.') ?></p><?php endif ?>

<div class="care-ai-layout">
<section class="care-ai-setup" aria-labelledby="care-ai-setup-title">
  <div class="care-ai-card-heading"><div>
    <h2 id="care-ai-setup-title"><?= $t('Set up your AI tool','KI-Werkzeug einrichten') ?></h2></div>
    <?= studioIcon('arrow-right') ?>
  </div>
  <ol class="care-ai-steps">
    <li class="care-ai-step"><span class="care-ai-step-number" aria-hidden="true">01</span><div class="care-ai-step-content">
      <h3><?= $t('Create a private key','Privaten Schlüssel erstellen') ?></h3>
      <p><?= $t('For your trusted AI tool.','Für Ihr vertrauenswürdiges KI-Werkzeug.') ?></p>
      <?php if ($newAiKey===''): ?><form method="post" action="/manage/plugins/connect/" class="care-ai-create-form">
        <input type="hidden" name="_token" value="<?= View::escape($token) ?>">
        <label for="care-ai-name"><?= $t('Name your AI tool','Name Ihres KI-Werkzeugs') ?></label>
        <div><input id="care-ai-name" name="name" maxlength="60" required placeholder="<?= $t('For example, my AI assistant','Zum Beispiel mein KI-Assistent') ?>">
          <button name="action" value="ai-create" class="submit"><?= $t('Create AI editing key','KI-Bearbeitungsschlüssel erstellen') ?> <?= studioIcon('arrow-right') ?></button></div>
        <label class="care-ai-publish-choice"><input type="checkbox" name="can_publish" value="1"> <span><?= $t('Allow publishing','Veröffentlichen erlauben') ?></span></label>
      </form><?php endif ?>
      <?php if ($newAiKey!==''): ?><div class="care-ai-new-key" role="status">
        <strong><?= $t('Your key is ready','Ihr Schlüssel ist bereit') ?></strong>
        <p><?= $t('Copy now; shown only once. Never share in chats or public code.','Jetzt kopieren; nur einmal sichtbar. Nie in Chats oder öffentlichem Code teilen.') ?></p>
        <label for="care-ai-key"><?= $t('Your private key','Ihr privater Schlüssel') ?></label>
        <div class="care-ai-copy-row"><input id="care-ai-key" class="care-connect-key" value="<?= View::escape($newAiKey) ?>" readonly>
          <button type="button" class="cms-outline-button" aria-live="polite" data-copy-target="care-ai-key" data-copy-success="<?= $t('Copied','Kopiert') ?>" data-copy-error="<?= $t('Copy failed. Select and copy the key.','Kopieren fehlgeschlagen. Markieren und kopieren Sie den Schlüssel.') ?>"><?= $t('Copy key','Schlüssel kopieren') ?></button></div>
      </div><?php endif ?>
    </div></li>
    <li class="care-ai-step"><span class="care-ai-step-number" aria-hidden="true">02</span><div class="care-ai-step-content">
      <h3><?= $t('Add the key and instructions','Schlüssel und Anleitung hinzufügen') ?></h3>
      <p><?= $t('Add the key to your tool’s private settings, then copy the instructions.','Fügen Sie den Schlüssel in die privaten Zugangsdaten ein und kopieren Sie die Anleitung.') ?></p>
      <button type="button" class="cms-outline-button care-ai-instructions-copy" aria-live="polite" data-copy-target="care-ai-edit-prompt" data-copy-success="<?= $t('Copied','Kopiert') ?>" data-copy-error="<?= $t('Copy failed. Select and copy the instructions.','Kopieren fehlgeschlagen. Markieren und kopieren Sie die Anleitung.') ?>"><?= studioIcon('copy') ?> <?= $t('Copy AI editing instructions','KI-Bearbeitungsanleitung kopieren') ?></button>
      <details class="care-ai-instructions"><summary><?= $t('View instructions','Anleitung ansehen') ?> <?= studioIcon('chevron-down') ?></summary>
        <textarea id="care-ai-edit-prompt" aria-label="<?= $t('AI editing instructions','KI-Bearbeitungsanleitung') ?>" rows="8" readonly><?= View::escape(\CareFile\AiApi::prompt($base)) ?></textarea>
      </details>
      <p class="care-ai-note"><?= $t('Key not included.','Ohne Schlüssel.') ?></p>
    </div></li>
    <li class="care-ai-step"><span class="care-ai-step-number" aria-hidden="true">03</span><div class="care-ai-step-content">
      <h3><?= $t('Build and go live','Erstellen und live schalten') ?></h3>
      <p><?= $t('Ask for a draft, or enable publishing for the key and tell your AI to go live.','Bitten Sie um einen Entwurf oder erlauben Sie dem Schlüssel das Veröffentlichen und weisen Sie Ihre KI an, live zu schalten.') ?></p>
    </div></li>
  </ol>
</section>
<aside class="care-ai-sidebar">
  <section class="care-ai-info" aria-labelledby="care-ai-safety-title">
    <div class="care-ai-info-heading"><span class="care-ai-info-icon"><?= studioIcon('lock') ?></span>
    <h2 id="care-ai-safety-title"><?= $t('You’re in control','Sie behalten die Kontrolle') ?></h2></div>
    <ul><li><?= $t('Choose publishing access for each key','Veröffentlichungszugriff je Schlüssel wählen') ?></li>
      <li><?= $t('Switch publishing access on or off anytime','Veröffentlichungszugriff jederzeit ändern') ?></li>
      <li><?= $t('Site settings stay protected','Website-Einstellungen bleiben geschützt') ?></li></ul>
  </section>
  <section class="care-ai-keys" aria-labelledby="care-ai-keys-title">
    <div class="care-ai-keys-heading"><h2 id="care-ai-keys-title"><?= $t('Your AI keys','Ihre KI-Schlüssel') ?></h2><span><?= count($aiKeys) ?></span></div>
    <p><?= $t('Revoke access when you no longer need it.','Widerrufen Sie den Zugriff, wenn Sie ihn nicht mehr benötigen.') ?></p>
    <?php if (!$aiKeys): ?><p class="care-ai-empty"><?= $t('No keys created yet.','Noch keine Schlüssel erstellt.') ?></p><?php endif ?>
    <?php foreach ($aiKeys as $id=>$key): ?>
    <form method="post" action="/manage/plugins/connect/" class="care-ai-key-item"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="id" value="<?= View::escape((string)$id) ?>">
      <div class="care-ai-key-title"><strong><?= View::escape($key['name']) ?></strong><code><?= View::escape($key['prefix']) ?>…</code><small><?= !empty($key['canPublish'])?$t('Can publish','Darf veröffentlichen'):$t('Drafts only','Nur Entwürfe') ?></small></div>
      <div class="care-ai-key-access"><label class="care-ai-publish-choice"><input type="checkbox" name="can_publish" value="1" <?= !empty($key['canPublish'])?'checked':'' ?>> <span><?= $t('Allow publishing','Veröffentlichen erlauben') ?></span></label>
        <div class="care-ai-key-actions"><button name="action" value="ai-permissions" class="cms-outline-button"><?= $t('Save access','Zugriff speichern') ?></button><button name="action" value="ai-revoke" class="cms-outline-button"><?= $t('Revoke','Widerrufen') ?></button></div>
      </div>
    </form>
    <?php endforeach ?>
  </section>
  <p class="care-ai-compatibility"><?= $t('For trusted tools with server-side HTTP and private keys. They can read your drafts. Creating a key does not connect or test the tool.','Für vertrauenswürdige Werkzeuge mit serverseitigem HTTP und privaten Schlüsseln. Sie können Ihre Entwürfe lesen. Das Erstellen eines Schlüssels verbindet oder prüft das Werkzeug nicht.') ?></p>
</aside>
</div>

<details id="care-connect-advanced" class="care-connect-advanced"<?= ($advancedRequest||$newKey!==''||$check!==null)?' open':'' ?>>
<summary><span><?= $t('Advanced: connect a separate frontend','Erweitert: separates Frontend verbinden') ?></span><?= studioIcon('chevron-down') ?></summary>
<div class="care-frontend">
  <header class="care-frontend-heading"><div><h2><?= $t('Separate frontend','Separates Frontend') ?></h2>
    <p><?= $t('Connect a custom website to your published Care CMS content.','Verbinden Sie eine eigene Website mit Ihren veröffentlichten Care-CMS-Inhalten.') ?></p></div>
    <span class="care-ai-badge"><?= studioIcon('lock') ?> <?= $t('Published content only','Nur veröffentlichte Inhalte') ?></span>
  </header>
  <?php if ($advancedRequest && $error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif ?>
  <?php if ($advancedRequest && $status==='saved'): ?><p class="notice" role="status"><?= $t('Changes saved.','Änderungen gespeichert.') ?></p><?php endif ?>
  <div class="care-frontend-grid">
    <section class="care-frontend-card" aria-labelledby="frontend-api-title">
      <div class="care-frontend-card-heading"><h3 id="frontend-api-title"><?= $t('Content API','Content-API') ?></h3>
        <span class="care-frontend-status<?= $config['enabled']?' is-on':'' ?>"><?= $config['enabled']?$t('On','Aktiv'):$t('Off','Aus') ?></span></div>
      <p><?= $t('Allow a separate frontend to read published content. It cannot edit your site or read drafts.','Erlaubt einem separaten Frontend, veröffentlichte Inhalte zu lesen. Entwürfe und Änderungen sind nicht möglich.') ?></p>
      <form method="post" action="/manage/plugins/connect/#care-connect-advanced" class="care-frontend-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">
        <button name="action" value="<?= $config['enabled']?'disable':'enable' ?>" class="<?= $config['enabled']?'cms-outline-button':'submit' ?>"><?= $config['enabled']?$t('Switch off','Ausschalten'):$t('Switch on','Einschalten') ?></button>
      </form>
    </section>
    <section class="care-frontend-card" aria-labelledby="frontend-keys-title">
      <div class="care-frontend-card-heading"><h3 id="frontend-keys-title"><?= $t('Frontend API keys','Frontend-API-Schlüssel') ?></h3><span class="care-frontend-count"><?= count($config['keys']) ?></span></div>
      <p><?= $t('Create a separate key for each frontend. Keep it private and use it server-side.','Erstellen Sie je Frontend einen Schlüssel. Halten Sie ihn geheim und verwenden Sie ihn serverseitig.') ?></p>
      <?php if ($newKey!==''): ?><div class="care-frontend-new-key" role="status">
        <strong><?= $t('Your frontend key is ready','Ihr Frontend-Schlüssel ist bereit') ?></strong>
        <p><?= $t('Copy now; shown only once. Do not share in chats or public code.','Jetzt kopieren; nur einmal sichtbar. Nicht in Chats oder öffentlichem Code teilen.') ?></p>
        <label for="care-frontend-key"><?= $t('Frontend API key','Frontend-API-Schlüssel') ?></label>
        <div class="care-frontend-key-copy"><input id="care-frontend-key" value="<?= View::escape($newKey) ?>" readonly>
          <button type="button" class="cms-outline-button" aria-live="polite" data-copy-target="care-frontend-key" data-copy-success="<?= $t('Copied','Kopiert') ?>" data-copy-error="<?= $t('Copy failed. Select and copy the key.','Kopieren fehlgeschlagen. Markieren und kopieren Sie den Schlüssel.') ?>"><?= $t('Copy key','Schlüssel kopieren') ?></button></div>
      </div><?php endif ?>
      <?php if (!$config['keys']): ?><p class="care-frontend-empty"><?= $t('No frontend keys yet.','Noch keine Frontend-Schlüssel.') ?></p><?php endif ?>
      <?php foreach ($config['keys'] as $id=>$key): ?>
      <form method="post" action="/manage/plugins/connect/#care-connect-advanced" class="care-frontend-key-item"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="id" value="<?= View::escape((string)$id) ?>">
        <div><strong><?= View::escape($key['name']??'') ?></strong><span><code><?= View::escape($key['prefix']??'') ?>…</code> · <?= $t('Last used','Zuletzt verwendet') ?>: <?= isset($key['lastUsed'])?View::escape(substr((string)$key['lastUsed'],0,16)):$t('never','nie') ?></span></div>
        <button name="action" value="revoke" class="cms-outline-button"><?= $t('Revoke','Widerrufen') ?></button>
      </form><?php endforeach ?>
      <form method="post" action="/manage/plugins/connect/#care-connect-advanced" class="care-frontend-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">
        <label for="care-frontend-name"><?= $t('Key name','Schlüsselname') ?></label>
        <div class="care-frontend-inline"><input id="care-frontend-name" name="name" maxlength="60" required value="<?= View::escape($error!=='' && ($_POST['action']??'')==='create' && is_string($_POST['name']??null)?$_POST['name']:'') ?>" placeholder="<?= $t('For example, my website','Zum Beispiel meine Website') ?>">
          <button name="action" value="create" class="submit"><?= $t('Create API key','API-Schlüssel erstellen') ?></button></div>
      </form>
    </section>
    <section class="care-frontend-card" aria-labelledby="frontend-origins-title">
      <h3 id="frontend-origins-title"><?= $t('Browser access','Browserzugriff') ?></h3>
      <p><?= $t('Allow websites to request content from a browser. Add one origin per line. Server-side requests do not need an origin.','Erlauben Sie Websites, Inhalte im Browser abzurufen. Ein Ursprung pro Zeile. Serverseitige Anfragen benötigen keinen Ursprung.') ?></p>
      <form method="post" action="/manage/plugins/connect/#care-connect-advanced" class="care-frontend-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">
        <label for="care-frontend-origins"><?= $t('Allowed origins','Erlaubte Ursprünge') ?></label>
        <textarea id="care-frontend-origins" name="origins" rows="3" maxlength="2000" placeholder="https://example.com"><?= View::escape($error!=='' && ($_POST['action']??'')==='origins' && is_string($_POST['origins']??null)?$_POST['origins']:implode("\n",$config['origins'])) ?></textarea>
        <button name="action" value="origins" class="cms-outline-button"><?= $t('Save origins','Ursprünge speichern') ?></button>
      </form>
    </section>
    <section class="care-frontend-card" aria-labelledby="frontend-check-title">
      <h3 id="frontend-check-title"><?= $t('Check frontend source','Frontend-Quellcode prüfen') ?></h3>
      <p><?= $t('Scan a source ZIP for common API issues. It is not run or installed; this does not test the connection.','Prüfen Sie eine Quellcode-ZIP auf häufige API-Probleme. Sie wird nicht ausgeführt oder installiert; die Verbindung wird nicht getestet.') ?></p>
      <?php if ($check!==null): ?><?php if ($check['errors']): ?><p class="notice" role="alert"><?= $t('Issues found','Probleme gefunden') ?> · <?= (int)$check['files'] ?> <?= $t('files scanned','Dateien geprüft') ?></p><ul class="care-frontend-results"><?php foreach ($check['errors'] as $problem): ?><li><?= View::escape($problem) ?></li><?php endforeach ?></ul><?php else: ?><p class="notice" role="status"><?= $t('No issues found','Keine Probleme gefunden') ?> · <?= (int)$check['files'] ?> <?= $t('files scanned','Dateien geprüft') ?></p><?php endif ?><?php endif ?>
      <form method="post" action="/manage/plugins/connect/#care-connect-advanced" enctype="multipart/form-data" class="care-frontend-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">
        <label for="care-frontend-zip"><?= $t('Frontend ZIP (up to 10 MB)','Frontend-ZIP (bis 10 MB)') ?></label>
        <input id="care-frontend-zip" type="file" name="frontend" accept=".zip" required>
        <button name="action" value="check" class="cms-outline-button"><?= $t('Check frontend','Frontend prüfen') ?></button>
      </form>
    </section>
  </div>
  <section class="care-frontend-card care-frontend-developer" aria-labelledby="frontend-developer-title">
    <h3 id="frontend-developer-title"><?= $t('Developer details','Details für Entwickler') ?></h3>
    <p><?= $t('Share these details with your developer or trusted AI tool. Do not share your key in chat.','Teilen Sie diese Angaben mit Ihrem Entwickler oder vertrauenswürdigen KI-Werkzeug. Teilen Sie Ihren Schlüssel nicht im Chat.') ?></p>
    <div class="care-frontend-developer-grid">
      <div><h4><?= $t('Read-only endpoints','Schreibgeschützte Endpunkte') ?></h4>
        <p><?= $t('Send the key as','Senden Sie den Schlüssel als') ?> <code>Authorization: Bearer YOUR_KEY</code></p>
        <ul class="care-frontend-endpoints">
          <li><code><?= View::escape($base) ?>/api/v1/schema/</code><span><?= $t('Templates, fields and rules','Vorlagen, Felder und Regeln') ?></span></li>
          <li><code><?= View::escape($base) ?>/api/v1/pages/</code><span><?= $t('Page list; filter with locale or kind','Seitenliste; Filter nach Sprache oder Typ') ?></span></li>
          <li><code><?= View::escape($base) ?>/api/v1/pages/?path=/example/</code><span><?= $t('A page and its fields','Eine Seite mit ihren Feldern') ?></span></li>
          <li><code><?= View::escape($base) ?>/api/v1/menus/</code><span><?= $t('Navigation menus','Navigationsmenüs') ?></span></li>
        </ul>
      </div>
      <div><h4><?= $t('Frontend AI instructions','Frontend-KI-Anleitung') ?></h4>
        <p><?= $t('Instructions based on your published schema.','Anleitung auf Basis Ihres veröffentlichten Schemas.') ?></p>
        <textarea id="care-ai-prompt" aria-label="<?= $t('Frontend AI instructions','Frontend-KI-Anleitung') ?>" rows="8" readonly><?= View::escape($prompt) ?></textarea>
        <button type="button" class="cms-outline-button" aria-live="polite" data-copy-target="care-ai-prompt" data-copy-success="<?= $t('Copied','Kopiert') ?>" data-copy-error="<?= $t('Copy failed. Select and copy the instructions.','Kopieren fehlgeschlagen. Markieren und kopieren Sie die Anleitung.') ?>"><?= $t('Copy AI instructions','KI-Anweisungen kopieren') ?></button>
      </div>
    </div>
  </section>
</div></details></section>
<?php require __DIR__.'/footer.php'; ?></main></body></html>
