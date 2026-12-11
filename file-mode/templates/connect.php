<?php
use CareFile\Renderer as View;
$screenTitle = $t('Connect frontend','Frontend verbinden');
$active = 'connect';
$base = $origin !== '' ? $origin : '';
require __DIR__.'/head.php';
require __DIR__.'/chrome.php';
?>
<main class="file-workspace-content care-connect-screen"><section class="cms-settings"><h1><?= $screenTitle ?></h1>
<section class="cms-settings-panel"><h2><?= $t('Choose how to connect','Verbindung auswählen') ?></h2>
<p><?= $t('Want AI to build pages you can still edit visually? Use AI editing connection below. It works with VITA and the same modules as your page editor.','Soll die KI Seiten erstellen, die visuell bearbeitbar bleiben? Nutzen Sie die KI-Bearbeitungsverbindung unten. Sie funktioniert mit VITA und denselben Modulen wie Ihr Seiteneditor.') ?></p>
<p><?= $t('Building a separate Svelte or other frontend? Use the read-only Content API. Its content can stay in Care CMS, but custom layouts need a developer adapter for visual editing. Connecting a key does not upload or replace your frontend.','Erstellen Sie ein separates Svelte- oder anderes Frontend? Nutzen Sie die schreibgeschützte Content-API. Inhalte bleiben in Care CMS; eigene Layouts benötigen einen Entwickler-Adapter für visuelle Bearbeitung. Ein Schlüssel lädt kein Frontend hoch und ersetzt es nicht.') ?></p></section>
<?php if ($error!==''): ?><p class="notice" role="alert"><?= View::escape($error) ?></p><?php endif ?>
<?php if ($status==='saved'): ?><p class="notice" role="status"><?= $t('Changes saved.','Änderungen gespeichert.') ?></p><?php endif ?>

<section class="cms-settings-panel"><h2><?= $t('AI editing connection','KI-Bearbeitungsverbindung') ?></h2>
<p><?= $t('An AI editing key can create, edit and publish pages and blog designs without approval. Use it only with a trusted tool; keep it private and revoke it if compromised. It is separate from the read-only frontend keys.','Ein KI-Bearbeitungsschlüssel kann Seiten und Blogdesigns ohne Freigabe erstellen, bearbeiten und veröffentlichen. Verwenden Sie ihn nur mit vertrauenswürdigen Werkzeugen, halten Sie ihn geheim und widerrufen Sie ihn bei Missbrauch. Er ist von schreibgeschützten Frontend-Schlüsseln getrennt.') ?></p>
<?php if ($newAiKey!==''): ?><p class="notice" role="status"><?= $t('Copy this key now. It is shown only once.','Kopieren Sie diesen Schlüssel jetzt. Er wird nur einmal angezeigt.') ?></p><p><code><?= View::escape($newAiKey) ?></code></p><?php endif ?>
<?php foreach ($aiKeys as $id=>$key): ?>
<form method="post" action="/manage/connect/" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="id" value="<?= View::escape((string)$id) ?>">
<p><strong><?= View::escape($key['name']) ?></strong> · <code><?= View::escape($key['prefix']) ?>…</code></p><button name="action" value="ai-revoke" class="cms-outline-button"><?= $t('Revoke','Widerrufen') ?></button></form>
<?php endforeach ?>
<form method="post" action="/manage/connect/" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><label><?= $t('AI key name','KI-Schlüsselname') ?><input name="name" maxlength="60" required></label><button name="action" value="ai-create" class="submit"><?= $t('Create AI editing key','KI-Bearbeitungsschlüssel erstellen') ?></button></form>
<p><?= $t('API instructions:','API-Anleitung:') ?> <code><?= View::escape($base) ?>/api/ai/v1/</code> · <?= $t('Send the key in an Authorization: Bearer header from a tool that can make HTTP requests.','Senden Sie den Schlüssel über Authorization: Bearer mit einem Werkzeug, das HTTP-Anfragen unterstützt.') ?></p>
<textarea id="care-ai-edit-prompt" rows="10" readonly><?= View::escape(\CareFile\AiApi::prompt($base)) ?></textarea>
<p><button type="button" class="submit" data-copy-target="care-ai-edit-prompt"><?= $t('Copy AI editing instructions','KI-Bearbeitungsanleitung kopieren') ?></button></p></section>

<section class="cms-settings-panel"><h2><?= $t('Content API','Content-API') ?></h2>
<p><?= $t('A read-only JSON API lets a separate frontend show published content: template fields or visual-builder documents, including VITA text, images and links. Drafts are not included. Changes use the dashboard or the separate AI editing connection.','Eine schreibgeschützte JSON-API liefert veröffentlichte Inhalte für ein separates Frontend: Vorlagenfelder oder visuelle Seitendokumente einschließlich VITA-Texten, Bildern und Links. Entwürfe sind nicht enthalten. Änderungen erfolgen im Dashboard oder über die separate KI-Bearbeitungsverbindung.') ?></p>
<form method="post" action="/manage/connect/" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">
<p><strong><?= $config['enabled']?$t('The API is on.','Die API ist aktiv.'):$t('The API is off.','Die API ist ausgeschaltet.') ?></strong></p>
<button name="action" value="<?= $config['enabled']?'disable':'enable' ?>" class="<?= $config['enabled']?'cms-outline-button':'submit' ?>"><?= $config['enabled']?$t('Switch off','Ausschalten'):$t('Switch on','Einschalten') ?></button></form></section>

<section class="cms-settings-panel"><h2><?= $t('API keys','API-Schlüssel') ?></h2>
<?php if ($newKey!==''): ?><p class="notice" role="status"><?= $t('Copy this key now. It is shown only once.','Kopieren Sie diesen Schlüssel jetzt. Er wird nur einmal angezeigt.') ?></p><p><code><?= View::escape($newKey) ?></code></p><?php endif ?>
<?php if (!$config['keys']): ?><p><?= $t('No keys yet. Create one for each frontend.','Noch keine Schlüssel. Erstellen Sie je Frontend einen.') ?></p><?php endif ?>
<?php foreach ($config['keys'] as $id=>$key): ?>
<form method="post" action="/manage/connect/" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>"><input type="hidden" name="id" value="<?= View::escape((string)$id) ?>">
<p><strong><?= View::escape($key['name']??'') ?></strong> · <code><?= View::escape($key['prefix']??'') ?>…</code> · <?= $t('Last used','Zuletzt verwendet') ?>: <?= isset($key['lastUsed'])?View::escape(substr((string)$key['lastUsed'],0,16)):$t('never','nie') ?></p>
<button name="action" value="revoke" class="cms-outline-button"><?= $t('Revoke','Widerrufen') ?></button></form>
<?php endforeach ?>
<form method="post" action="/manage/connect/" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">
<label><?= $t('Key name','Schlüsselname') ?><input name="name" maxlength="60" required placeholder="<?= $t('Marketing site','Marketing-Website') ?>"></label>
<button name="action" value="create" class="submit"><?= $t('Create API key','API-Schlüssel erstellen') ?></button></form></section>

<section class="cms-settings-panel"><h2><?= $t('Allowed origins','Erlaubte Ursprünge') ?></h2>
<p><?= $t('Websites that may call the API from a browser, one per line, for example https://example.com. Server-side requests with a key do not need an origin.','Websites, die die API im Browser aufrufen dürfen, eine pro Zeile, zum Beispiel https://example.com. Serverseitige Anfragen mit Schlüssel brauchen keinen Ursprung.') ?></p>
<form method="post" action="/manage/connect/" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">
<label><?= $t('Origins','Ursprünge') ?><textarea name="origins" rows="4" maxlength="2000"><?= View::escape(implode("\n",$config['origins'])) ?></textarea></label>
<button name="action" value="origins" class="submit"><?= $t('Save origins','Ursprünge speichern') ?></button></form></section>

<section class="cms-settings-panel"><h2><?= $t('Endpoints','Endpunkte') ?></h2>
<p><?= $t('Send the key as','Senden Sie den Schlüssel als') ?> <code>Authorization: Bearer YOUR_KEY</code></p>
<ul>
<li><code><?= View::escape($base) ?>/api/v1/schema/</code> · <?= $t('templates, fields and rules','Vorlagen, Felder und Regeln') ?></li>
<li><code><?= View::escape($base) ?>/api/v1/pages/</code> · <?= $t('list of pages','Liste der Seiten') ?> (<code>?locale=</code>, <code>?kind=</code>)</li>
<li><code><?= View::escape($base) ?>/api/v1/pages/?path=/example/</code> · <?= $t('one page with its fields','eine Seite mit ihren Feldern') ?></li>
<li><code><?= View::escape($base) ?>/api/v1/menus/</code> · <?= $t('navigation menus','Navigationsmenüs') ?></li>
</ul></section>

<section class="cms-settings-panel"><h2><?= $t('AI instructions','KI-Anweisungen') ?></h2>
<p><?= $t('Paste this into ChatGPT or any AI tool. It contains your live schema and the rules the frontend must follow.','Fügen Sie dies in ChatGPT oder ein anderes KI-Tool ein. Es enthält Ihr aktuelles Schema und die Regeln für das Frontend.') ?></p>
<textarea id="care-ai-prompt" rows="10" readonly><?= View::escape($prompt) ?></textarea>
<p><button type="button" class="submit" data-copy-target="care-ai-prompt"><?= $t('Copy AI instructions','KI-Anweisungen kopieren') ?></button></p></section>

<section class="cms-settings-panel"><h2><?= $t('Check a frontend','Frontend prüfen') ?></h2>
<p><?= $t('Upload the frontend source as a ZIP. It is scanned, never run or installed.','Laden Sie den Frontend-Quellcode als ZIP hoch. Er wird nur geprüft, nie ausgeführt oder installiert.') ?></p>
<?php if ($check!==null): ?><?php if ($check['errors']): ?><p class="notice" role="alert"><?= $t('Not passed','Nicht bestanden') ?> · <?= (int)$check['files'] ?> <?= $t('files scanned','Dateien geprüft') ?></p><ul><?php foreach ($check['errors'] as $problem): ?><li><?= View::escape($problem) ?></li><?php endforeach ?></ul><?php else: ?><p class="notice" role="status"><?= $t('Passed','Bestanden') ?> · <?= (int)$check['files'] ?> <?= $t('files scanned','Dateien geprüft') ?></p><?php endif ?><?php endif ?>
<form method="post" action="/manage/connect/" enctype="multipart/form-data" class="cms-settings-form"><input type="hidden" name="_token" value="<?= View::escape($token) ?>">
<label><?= $t('Frontend ZIP','Frontend-ZIP') ?><input type="file" name="frontend" accept=".zip" required></label>
<button name="action" value="check" class="submit"><?= $t('Check frontend','Frontend prüfen') ?></button></form></section></section>
<?php require __DIR__.'/footer.php'; ?></main></body></html>
