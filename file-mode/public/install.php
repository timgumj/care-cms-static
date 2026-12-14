<?php
declare(strict_types=1);

$root = dirname(__DIR__, 3);
$public = $root.'/public';
$data = $root.'/data';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

function installPage(string $body, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Install Care CMS</title><style>body{font:16px/1.5 Inter, Arial, sans-serif;max-width:620px;margin:6vh auto;padding:0 20px;color:#111}label{display:block;margin:16px 0}input,select{box-sizing:border-box;display:block;width:100%;padding:10px;font:inherit;border:1px solid #999}input[type=checkbox]{display:inline-block;width:auto;margin-right:8px}fieldset{border:1px solid #999;margin:20px 0;padding:16px}button{background:#e2f755;border:1px solid #111;padding:10px 18px;font:inherit;cursor:pointer}.error{border:1px solid #999;padding:12px}</style><h1>Install Care CMS</h1>'.$body.'</html>';
    exit;
}

$local = PHP_SAPI === 'cli-server' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
    && preg_match('~^(?:127\.0\.0\.1|localhost)(?::[0-9]+)?$~D', $_SERVER['HTTP_HOST'] ?? '');
if (($_SERVER['HTTPS'] ?? '') !== 'on' && !$local) installPage('<p>Enable HTTPS before installing.</p>', 403);
if (!is_dir($data) || is_link($data) || is_link($public) || !is_writable($data) || realpath($_SERVER['DOCUMENT_ROOT'] ?? '') !== realpath($public)) {
    installPage('<p>Set the domain document root to the package public folder and make its private data folder writable.</p>', 503);
}
if (is_file($data.'/installed') || is_file($data.'/current') || is_file($data.'/account.json') || is_file($data.'/install-in-progress')) {
    installPage('<p>Setup is already complete or was interrupted. Do not overwrite this installation; check the private data folder.</p>', 409);
}
$missing = [];
foreach (['ctype', 'curl', 'dom', 'fileinfo', 'gd', 'iconv', 'mbstring', 'openssl', 'zip'] as $extension) {
    if (!extension_loaded($extension)) $missing[] = $extension;
}
if (PHP_VERSION_ID < 80200 || $missing) installPage('<p>PHP 8.2 or newer and the required PHP extensions are needed. Missing: '.htmlspecialchars(implode(', ', $missing), ENT_QUOTES, 'UTF-8').'</p>', 503);
if (!is_file($root.'/app/vendor/autoload.php')) installPage('<p>The installation package is incomplete.</p>', 503);

$lock = fopen($data.'/install.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX)) installPage('<p>Installation is busy. Try again.</p>', 503);
$entries = scandir($data);
if ($entries === false) installPage('<p>Cannot read the private data folder.</p>', 503);
$existing = array_diff($entries, ['.', '..', '.htaccess', 'install.lock', 'installation-code.txt', 'installation-attempts.txt']);
if ($existing) installPage('<p>The private data folder is not empty. Refusing to overwrite an existing website.</p>', 409);
$codeFile = $data.'/installation-code.txt';
$attemptsFile = $data.'/installation-attempts.txt';
if (is_link($codeFile) || is_link($attemptsFile)) installPage('<p>The private installation code is not safe.</p>', 503);
// A code expires after 24 hours; the next visit creates a new one.
if (is_file($codeFile) && (filemtime($codeFile) ?: 0) < time() - 86400 && (!unlink($codeFile) || (is_file($attemptsFile) && !unlink($attemptsFile)))) installPage('<p>Cannot renew the installation code.</p>', 503);
if (!is_file($codeFile)) {
    $code = bin2hex(random_bytes(16));
    if (file_put_contents($codeFile, $code."\n", LOCK_EX) === false || !chmod($codeFile, 0600)) installPage('<p>Cannot create the private installation code.</p>', 503);
}
$storedCode = file_get_contents($codeFile);
if ($storedCode === false || !preg_match('/^[a-f0-9]{32}$/D', trim($storedCode))) installPage('<p>The private installation code is invalid. Check the private data folder.</p>', 503);
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        if (is_file($data.'/installed') || is_file($data.'/current') || is_file($data.'/account.json') || is_file($data.'/install-in-progress')) throw new RuntimeException('Setup is already complete or was interrupted.');
        $code = $_POST['code'] ?? null;
        if (!is_string($code) || !hash_equals(trim($storedCode), $code)) throw new InvalidArgumentException('The installation code is incorrect.');
        $email = $_POST['email'] ?? null;
        $password = $_POST['password'] ?? null;
        $name = $_POST['name'] ?? null;
        $starter = $_POST['starter'] ?? null;
        if (!is_string($email) || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid administrator email.');
        if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0") || $password !== ($_POST['password_confirm'] ?? null)) throw new InvalidArgumentException('Passwords must match and be 12 to 72 bytes long.');
        if (!is_string($name) || !mb_check_encoding($name, 'UTF-8') || trim($name) === '' || mb_strlen($name) > 100) throw new InvalidArgumentException('Enter a website name of up to 100 characters.');
        if (!in_array($starter, ['blank', 'vita'], true)) throw new InvalidArgumentException('Choose a starter.');
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        if (!preg_match('~^[a-z0-9][a-z0-9.-]*(?::[0-9]{2,5})?$~D', $host)) throw new InvalidArgumentException('Invalid website domain.');
        $origin = (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://').$host;
        $selectedPlugins=$_POST['plugins']??[];if(!is_array($selectedPlugins)||count($selectedPlugins)>2)throw new InvalidArgumentException('Choose valid plugins.');
        foreach($selectedPlugins as $plugin)if(!is_string($plugin)||!in_array($plugin,['events','announcements'],true))throw new InvalidArgumentException('Choose valid plugins.');
        if (file_put_contents($data.'/install-in-progress', "Setup started\n", LOCK_EX) === false) throw new RuntimeException('Cannot start installation.');
        putenv('CARE_FILE_ROOT='.$data);
        putenv('CARE_THEME_MEDIA_ROOT='.$public.'/theme');
        putenv('CARE_FRONTEND_ORIGIN='.$origin);
        putenv('CARE_STATIC_PUBLISH=1');
        require $root.'/app/file-mode/src/bootstrap.php';
        $site = (static function (string $origin, string $starter, string $root): array {
            return require $root.'/app/examples/'.$starter.'/site.php';
        })($origin, $starter, $root);
        $site['name'] = $site['site_title'] = trim($name);
        $selectedPlugins=$_POST['plugins']??[];if(!is_array($selectedPlugins))throw new InvalidArgumentException('Choose valid plugins.');
        $site=\CareFile\Plugins::configure($site,array_values($selectedPlugins));
        $store = new \CareFile\Store($data);
        $store->writeAccount($email, (new \Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher())->hash($password));
        if (file_put_contents($data.'/preview-key', bin2hex(random_bytes(32)), LOCK_EX) === false) throw new RuntimeException('Cannot create preview key.');
        chmod($data.'/preview-key', 0600);
        $store->initialize($site);
        if (is_file($attemptsFile) && !unlink($attemptsFile)) throw new RuntimeException('Cannot finish installation cleanup.');
        if (!unlink($codeFile) || !unlink($data.'/install-in-progress')) throw new RuntimeException('Cannot finish installation cleanup.');
        if (file_put_contents($data.'/installed', "Care CMS installed\n", LOCK_EX) === false) throw new RuntimeException('Cannot finish installation.');
        flock($lock, LOCK_UN);
        fclose($lock);
        header('Location: /manage/login/', true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
        if (str_contains($error, 'installation code')) {
            $attempts = (int)(is_file($attemptsFile) ? file_get_contents($attemptsFile) : 0) + 1;
            if ($attempts >= 10) {
                if (is_file($codeFile)) unlink($codeFile);
                if (is_file($attemptsFile)) unlink($attemptsFile);
                $error = 'Too many incorrect codes. The code was replaced: reload this page and read the new one from data/installation-code.txt.';
            } elseif (file_put_contents($attemptsFile, (string)$attempts, LOCK_EX) === false) {
                $error = 'Cannot record the failed attempt.';
            }
        }
    } catch (Throwable $exception) {
        error_log('Care CMS installation failed: '.get_class($exception));
        $error = 'Installation could not be completed. Check the server log and private data folder.';
    }
}
flock($lock, LOCK_UN);
fclose($lock);
$notice = $error !== '' ? '<p class="error" role="alert">'.htmlspecialchars($error, ENT_QUOTES, 'UTF-8').'</p>' : '';
installPage($notice.'<p>Open the private <code>data/installation-code.txt</code> file in your hosting File Manager and enter its code here.</p><form method="post"><label>Installation code<input name="code" required autocomplete="off"></label><label>Website name<input name="name" maxlength="100" required></label><label>Administrator email<input name="email" type="email" maxlength="254" required></label><label>Password<input name="password" type="password" minlength="12" maxlength="72" required autocomplete="new-password"></label><label>Confirm password<input name="password_confirm" type="password" minlength="12" maxlength="72" required autocomplete="new-password"></label><label>Starter<select name="starter"><option value="blank">Clean website</option><option value="vita">VITA demo</option></select></label><fieldset><legend>Optional plugins</legend><p>Choose only what this website needs. You can change this later under Plugins.</p><label><input type="checkbox" name="plugins[]" value="events"> Events · dates, times and automatic archives</label><label><input type="checkbox" name="plugins[]" value="announcements"> Announcements · banners and closure popups</label></fieldset><button>Install</button></form>');
