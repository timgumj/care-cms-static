<?php
declare(strict_types=1);

$options = getopt('', ['output:']);
$output = $options['output'] ?? '';
if (!is_string($output) || $output === '' || file_exists($output)) {
    fwrite(STDERR, "Choose a new ZIP path with --output.\n");
    exit(1);
}
$root = dirname(__DIR__, 2);
foreach (['vendor/autoload.php', 'public/assets/studio-pilot/.vite/manifest.json', 'examples/blank/site.php', 'examples/vita/site.php'] as $required) {
    if (!is_file($root.'/'.$required)) {
        fwrite(STDERR, "Missing release dependency: $required. Install dependencies and build assets first.\n");
        exit(1);
    }
}
$temporary = $output.'.'.bin2hex(random_bytes(6)).'.tmp';
$zip = new ZipArchive();
try {
    if ($zip->open($temporary, ZipArchive::CREATE | ZipArchive::EXCL) !== true) throw new RuntimeException('Cannot create installer ZIP.');
    $add = static function (string $file, string $name) use ($zip): void {
        if (is_link($file) || !is_file($file) || !$zip->addFile($file, $name)) throw new RuntimeException('Cannot add package file: '.$name);
    };
    $tree = static function (string $directory, string $prefix) use ($add): void {
        $base = realpath($directory);
        if ($base === false) throw new RuntimeException('Missing package directory.');
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->isLink()) throw new RuntimeException('Symbolic links are not allowed in the installer package.');
            if ($file->isFile()) {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1));
                $add($file->getPathname(), $prefix.'/'.$relative);
            }
        }
    };
    foreach (['plugins', 'vendor', 'src', 'resources', 'templates', 'translations', 'file-mode/src', 'file-mode/templates', 'file-mode/public', 'examples/blank', 'examples/vita'] as $directory) {
        $tree($root.'/'.$directory, 'app/'.$directory);
    }
    $tree($root.'/public/assets', 'app/public/assets');
    $tree($root.'/public/assets', 'public/assets');
    $tree($root.'/examples/vita/theme', 'public/theme');
    foreach (['composer.json', 'composer.lock', 'LICENSE', 'file-mode/private.htaccess', 'file-mode/hosting.htaccess'] as $file) $add($root.'/'.$file, 'app/'.$file);
    $add($root.'/file-mode/private.htaccess', 'app/.htaccess');
    $add($root.'/file-mode/private.htaccess', 'data/.htaccess');
    $add($root.'/file-mode/hosting.htaccess', 'public/.htaccess');
    $settings = "<?php\nreturn [\n 'origin'=>'auto',\n 'dataRoot'=>dirname(__DIR__,2).'/data',\n 'themeRoot'=>dirname(__DIR__,2).'/public/theme',\n 'discourageIndexing'=>true,\n];\n";
    if (!$zip->addFromString('app/file-mode/config.php', $settings)) throw new RuntimeException('Cannot add installation settings.');
    if (!$zip->addFromString('public/index.php', "<?php\n\$root=dirname(__DIR__);\nif(!is_file(\$root.'/data/installed')) require \$root.'/app/file-mode/public/install.php';\nrequire \$root.'/app/file-mode/public/index.php';\n")) throw new RuntimeException('Cannot add installer entry point.');
    $instructions = "Care CMS installation\n\n1. Extract the package into a new directory using your hosting File Manager.\n2. Set the domain document root to the public/ directory and enable HTTPS.\n3. Make the private data/ directory writable by PHP.\n4. Open your domain, retrieve the installation code from data/installation-code.txt in File Manager and follow the setup screen.\n5. Keep app/ and data/ outside every public web root. Remove the uploaded ZIP from the server after extraction.\n6. Back up app/ and data/ regularly. Never overwrite data/ during updates.\n\nThe included .htaccess requires Apache URL rewriting; other web servers need equivalent routing.\n";
    if (!$zip->addFromString('INSTALLATION.txt', $instructions) || !$zip->close()) throw new RuntimeException('Cannot finish installer ZIP.');
    if (!rename($temporary, $output)) throw new RuntimeException('Cannot save installer ZIP.');
    echo "Created installer ZIP: $output\n";
} catch (Throwable $error) {
    $zip->close();
    if (is_file($temporary)) unlink($temporary);
    fwrite(STDERR, $error->getMessage()."\n");
    exit(1);
}
