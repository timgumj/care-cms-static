<?php

namespace App\Service;

final class UploadedImage
{
    public const MAX_EDGE = 3840;
    public const MAX_FILE_SIZE = 25 * 1024 * 1024;
    public const MAX_PROCESSED_SIZE = 5 * 1024 * 1024;

    public function save(string $source, string $target, string $extension): array
    {
        $image = @imagecreatefromstring(file_get_contents($source));
        if (!$image) {
            throw new \InvalidArgumentException('The image could not be processed.');
        }

        $orientation = 1;
        if ($extension === 'jpg' && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($source)['Orientation'] ?? 1);
        }

        $longest = max(imagesx($image), imagesy($image));
        if ($longest > self::MAX_EDGE) {
            imagepalettetotruecolor($image);
            imagealphablending($image, false);
            imagesavealpha($image, true);
            $image = imagescale($image, max(1, (int) round(imagesx($image) * self::MAX_EDGE / $longest)), max(1, (int) round(imagesy($image) * self::MAX_EDGE / $longest)));
            if (!$image) {
                throw new \InvalidArgumentException('The image could not be resized.');
            }
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }
        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };
        if ($angle !== 0) {
            $image = imagerotate($image, $angle, 0);
            if (!$image) {
                throw new \InvalidArgumentException('The image could not be rotated.');
            }
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        $saved = match ($extension) {
            'jpg' => imagejpeg($image, $target, 82),
            'png' => imagepng($image, $target, 7),
            'webp' => imagewebp($image, $target, max(imagesx($image), imagesy($image))>=1920?90:82),
            'gif' => imagegif($image, $target),
        };
        if (!$saved || !is_file($target) || filesize($target) === 0) {
            throw new \RuntimeException('Could not save processed image.');
        }
        if (filesize($target) > self::MAX_PROCESSED_SIZE) {
            throw new \InvalidArgumentException('The processed image exceeds the 5 MB limit.');
        }

        return ['width' => imagesx($image), 'height' => imagesy($image)];
    }
}
