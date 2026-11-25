<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class MediaLibrary
{
    private const FOLDERS = ['optimized-images', 'demo-media', 'assets/starters', 'uploads/library', 'uploads/editor', 'uploads/variants'];
    private const IMAGES = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    private const FILES = [
        'mp4' => ['video', 'video/mp4', ['video/mp4']],
        'webm' => ['video', 'video/webm', ['video/webm']],
        'pdf' => ['pdf', 'application/pdf', ['application/pdf']],
        'csv' => ['spreadsheet', 'text/csv', ['text/csv', 'text/plain']],
        'xlsx' => ['spreadsheet', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip']],
        'ods' => ['spreadsheet', 'application/vnd.oasis.opendocument.spreadsheet', ['application/vnd.oasis.opendocument.spreadsheet', 'application/zip']],
    ];
    public const PRIVATE_PREFIX = '/media-files/';

    public function __construct(#[Autowire('%kernel.project_dir%')] private string $root) {}

    public static function isPrivateFilename(string $name): bool
    {
        return preg_match('/^[a-f0-9]{32}-[a-zA-Z0-9_-]{1,100}\.[a-z0-9]+$/D', $name) === 1
            && isset(self::FILES[pathinfo($name, PATHINFO_EXTENSION)]);
    }

    public static function privateUploadName(string $original, string $detectedMime, string $path): ?string
    {
        $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $definition = self::FILES[$extension] ?? null;
        if (!$definition || !in_array($detectedMime, $definition[2], true)) return null;

        if (in_array($extension, ['xlsx', 'ods'], true)) {
            if (!class_exists(\ZipArchive::class)) return null;
            $zip = new \ZipArchive();
            if ($zip->open($path, \ZipArchive::RDONLY) !== true) return null;
            try {
                $valid = $extension === 'xlsx'
                    ? $zip->locateName('[Content_Types].xml') !== false && $zip->locateName('xl/workbook.xml') !== false
                    : ($zip->statName('mimetype')['size'] ?? 0) === strlen($definition[1])
                        && $zip->getFromName('mimetype', 128) === $definition[1];
                if (!$valid) return null;
            } finally {
                $zip->close();
            }
        }

        $name = trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', pathinfo($original, PATHINFO_FILENAME)), '-_');
        return bin2hex(random_bytes(16)).'-'.(substr($name, 0, 100) ?: 'file').'.'.$extension;
    }

    public function find(string $source): ?array
    {
        if (strlen($source) > 2048 || str_contains($source, "\0") || str_contains($source, '\\')) return null;

        if (str_starts_with($source, self::PRIVATE_PREFIX)) {
            $name = substr($source, strlen(self::PRIVATE_PREFIX));
            if (!self::isPrivateFilename($name)) return null;
            $directory = $this->root.'/var/media-files';
            $path = $directory.'/'.$name;
            if (!is_file($path) || is_link($directory) || is_link($path)) return null;
            [$type, $mime] = self::FILES[pathinfo($name, PATHINFO_EXTENSION)];

            return $this->entry($source, $path, substr($name, 33), $type, $mime, 'media-files', true);
        }

        foreach (self::FOLDERS as $folder) {
            $prefix = '/'.$folder.'/';
            if (!str_starts_with($source, $prefix)) continue;
            $segments = explode('/', substr($source, strlen($prefix)));
            $directory = $this->root.'/public/'.$folder;
            if (is_link($directory)) return null;
            $directory = realpath($directory);
            if ($directory === false) return null;
            $path = $directory;
            foreach ($segments as $segment) {
                if ($segment === '' || $segment === '.' || $segment === '..' || str_contains($segment, ':')) return null;
                $path .= DIRECTORY_SEPARATOR.$segment;
                if (is_link($path)) return null;
            }
            $real = realpath($path);
            if (!$real || !str_starts_with($real, $directory.DIRECTORY_SEPARATOR) || !is_file($real)) return null;
            if (!in_array(strtolower(pathinfo($real, PATHINFO_EXTENSION)), self::IMAGES, true)) return null;
            $info = @getimagesize($real);
            if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) return null;

            return $this->entry($source, $real, end($segments), 'image', $info['mime'], $folder, in_array($folder, ['uploads/editor', 'uploads/variants', 'uploads/library'], true))
                + ['width' => $info[0], 'height' => $info[1]];
        }

        return null;
    }

    public function images(): array
    {
        return $this->scan(false);
    }

    public function files(): array
    {
        return $this->scan(true);
    }

    public function path(array $entry): string
    {
        return $this->root.($entry['type'] === 'image' ? '/public' : '/var').$entry['src'];
    }

    private function entry(string $source, string $path, string $name, string $type, string $mime, string $folder, bool $removable): array
    {
        return [
            'src' => $source, 'name' => $name, 'type' => $type, 'mime' => $mime,
            'bytes' => filesize($path), 'date' => filemtime($path), 'folder' => $folder, 'removable' => $removable,
        ];
    }

    private function scan(bool $includePrivate): array
    {
        $entries = [];
        $folders = array_combine(self::FOLDERS, array_map(fn ($folder) => '/public/'.$folder, self::FOLDERS));
        if ($includePrivate) $folders['media-files'] = '/var/media-files';
        foreach ($folders as $folder => $relative) {
            $directory = $this->root.$relative;
            if (!is_dir($directory) || is_link($directory)) continue;
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file->isLink() || !$file->isFile()) continue;
                $source = '/'.$folder.'/'.str_replace('\\', '/', substr($file->getPathname(), strlen($directory) + 1));
                $entry = $this->find($source);
                if (!$entry) continue;
                $entries[] = $entry;
                if (count($entries) >= 2000) break 2;
            }
        }
        usort($entries, $includePrivate
            ? static fn ($a, $b) => ($b['date'] <=> $a['date']) ?: strnatcasecmp($a['name'], $b['name'])
            : static fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));

        return $entries;
    }
}
