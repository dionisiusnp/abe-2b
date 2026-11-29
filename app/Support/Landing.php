<?php

namespace App\Support;

/**
 * Nama dan URL halaman publik per bahasa (Section 14.4).
 *
 * Indonesia tanpa awalan URL, Inggris dengan `/en`. Semua nama route
 * diturunkan dari satu peta di sini supaya layout, footer, dan pengalih
 * bahasa tidak menebak-nebak struktur nama route.
 */
final class Landing
{
    /** @var array<string, array{id: string, en: string, path_id: string, path_en: string}> */
    private const PAGES = [
        'home' => ['id' => 'home', 'en' => 'en.home', 'path_id' => '/', 'path_en' => '/en'],
        'terms' => ['id' => 'terms', 'en' => 'en.terms', 'path_id' => '/terms', 'path_en' => '/en/terms'],
        'privacy' => ['id' => 'privacy', 'en' => 'en.privacy', 'path_id' => '/privacy', 'path_en' => '/en/privacy'],
        'sla' => ['id' => 'sla', 'en' => 'en.sla', 'path_id' => '/sla', 'path_en' => '/en/sla'],
    ];

    /** Nama route untuk halaman dan bahasa tertentu. */
    public static function routeName(string $page, string $locale): string
    {
        $entry = self::PAGES[$page] ?? self::PAGES['home'];

        return $locale === 'en' ? $entry['en'] : $entry['id'];
    }

    /** URL untuk halaman dan bahasa tertentu. */
    public static function url(string $page, string $locale): string
    {
        return route(self::routeName($page, $locale));
    }

    /** Halaman dari nama route aktif, mis. `en.terms` → `terms`. */
    public static function pageFromRoute(?string $routeName): string
    {
        $routeName = (string) $routeName;

        foreach (self::PAGES as $page => $entry) {
            if ($routeName === $entry['id'] || $routeName === $entry['en']) {
                return $page;
            }
        }

        return 'home';
    }

    /** Apakah nama route milik halaman publik (landing atau legal)? */
    public static function isLandingRoute(?string $routeName): bool
    {
        $routeName = (string) $routeName;

        foreach (self::PAGES as $entry) {
            if ($routeName === $entry['id'] || $routeName === $entry['en']) {
                return true;
            }
        }

        return false;
    }

    /** Bahasa dari nama route aktif. */
    public static function localeFromRoute(?string $routeName): string
    {
        return str_starts_with((string) $routeName, 'en.') ? 'en' : 'id';
    }
}
