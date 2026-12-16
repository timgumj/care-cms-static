<?php
declare(strict_types=1);

namespace App\Service;

/** Administration messages only: never translate stored website content. */
final class AdminTranslations
{
    public const LANGUAGES = [
        'en' => 'English', 'de' => 'Deutsch', 'es' => 'Español',
        'fr' => 'Français', 'ar' => 'العربية', 'zh-Hans' => '简体中文',
    ];
    private static array $catalogs = [];

    public static function aliases(): array
    {
        return self::$catalogs['aliases'] ??= json_decode((string)file_get_contents(dirname(__DIR__,2).'/resources/admin-languages/aliases.json'),true,512,JSON_THROW_ON_ERROR);
    }

    public static function supported(mixed $locale): bool
    {
        return is_string($locale) && isset(self::LANGUAGES[$locale]);
    }

    public static function normalize(mixed $locale): string
    {
        return self::supported($locale) ? $locale : 'en';
    }

    public static function direction(string $locale): string
    {
        return $locale === 'ar' ? 'rtl' : 'ltr';
    }

    public static function catalog(string $locale): array
    {
        $locale = self::normalize($locale);
        return self::$catalogs[$locale] ??= json_decode(
            (string)file_get_contents(dirname(__DIR__, 2).'/resources/admin-languages/'.$locale.'.json'),
            true, 512, JSON_THROW_ON_ERROR
        );
    }

    public static function text(string $english, string $german = '', string $locale = 'en'): string
    {
        $locale = self::normalize($locale);
        // Keep contextual German wording at existing call sites.
        if ($locale === 'de' && $german !== '') return $german;
        $key=self::aliases()[$english]??$english;
        if ($locale==='en') return self::catalog('en')[$key]??$key;
        return self::catalog($locale)[$english] ?? self::catalog($locale)[$key] ?? $key;
    }
}
