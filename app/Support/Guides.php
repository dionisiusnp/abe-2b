<?php

namespace App\Support;

use App\Models\LlmSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Registri dan penyaji panduan pengguna (Section 13.4 dan 13.7).
 *
 * Daftar topik disaring di server: permission, kondisi project, dan fitur
 * yang aktif. Topik yang tidak lolos tidak pernah dikirim ke browser dan
 * tidak bisa dibuka lewat URL.
 */
final class Guides
{
    /** Bahasa sumber: dipakai sebagai fallback bila berkas locale kosong. */
    public const SOURCE_LOCALE = 'id';

    /**
     * Daftar topik yang boleh dilihat pengguna, sudah diurutkan.
     *
     * @return array<int, array{key: string, title: string, group: string, group_key: string, order: int, keywords: array<int, string>, fallback: bool, routes: array<int, string>}>
     */
    public static function topics(?User $user = null, ?string $locale = null): array
    {
        $locale = self::locale($locale);
        $topics = [];

        foreach (self::registry() as $topic) {
            if (! self::visible($topic, $user)) {
                continue;
            }

            $file = self::fileFor($topic, $locale);

            if ($file === null) {
                Log::warning('Panduan tanpa berkas Markdown, topik disembunyikan.', [
                    'key' => $topic['key'],
                    'locale' => $locale,
                ]);

                continue;
            }

            $topics[] = [
                'key' => $topic['key'],
                'title' => __($topic['title']),
                'group' => __($topic['group']),
                'group_key' => $topic['group_key'] ?? 'lainnya',
                'order' => (int) ($topic['order'] ?? 0),
                'keywords' => array_values($topic['keywords'] ?? []),
                'fallback' => ! self::hasLocaleFile($topic, $locale),
                'routes' => array_values($topic['routes'] ?? []),
            ];
        }

        $groupOrder = array_flip(config('guides.group_order', []));

        usort($topics, function (array $a, array $b) use ($groupOrder): int {
            $left = $groupOrder[$a['group_key']] ?? PHP_INT_MAX;
            $right = $groupOrder[$b['group_key']] ?? PHP_INT_MAX;

            return [$left, $a['order'], $a['key']] <=> [$right, $b['order'], $b['key']];
        });

        return $topics;
    }

    /**
     * Kelompok terpakai dalam urutan tampil.
     *
     * @param  array<int, array<string, mixed>>  $topics
     * @return array<int, array{key: string, label: string}>
     */
    public static function groups(array $topics): array
    {
        $groups = [];

        foreach ($topics as $topic) {
            $groups[$topic['group_key']] ??= [
                'key' => $topic['group_key'],
                'label' => $topic['group'],
            ];
        }

        return array_values($groups);
    }

    /**
     * Satu topik yang boleh dilihat pengguna, atau null bila tidak berhak.
     *
     * @return array{key: string, title: string, group: string, group_key: string, order: int, keywords: array<int, string>, fallback: bool, routes: array<int, string>}|null
     */
    public static function find(string $key, ?User $user = null, ?string $locale = null): ?array
    {
        foreach (self::topics($user, $locale) as $topic) {
            if ($topic['key'] === $key) {
                return $topic;
            }
        }

        return null;
    }

    /** Topik yang paling cocok dengan nama route halaman saat ini. */
    public static function forRoute(?string $route, ?User $user = null): ?string
    {
        if ($route === null || $route === '') {
            return null;
        }

        $best = null;
        $bestScore = 0;

        foreach (self::topics($user) as $topic) {
            foreach ($topic['routes'] as $pattern) {
                if (! Str::is($pattern, $route)) {
                    continue;
                }

                // Pola paling spesifik menang (`settings.llm.*` > `settings.*`).
                $score = mb_strlen(str_replace('*', '', $pattern));

                if ($score > $bestScore) {
                    $best = $topic['key'];
                    $bestScore = $score;
                }
            }
        }

        return $best;
    }

    /**
     * Isi topik sebagai HTML, atau null bila berkasnya tidak ada.
     *
     * Render di-cache dengan kunci yang memuat locale dan waktu modifikasi
     * berkas, sehingga panduan yang diperbarui langsung ter-refresh.
     */
    public static function content(string $key, ?string $locale = null): ?string
    {
        $locale = self::locale($locale);
        $topic = self::entry($key);

        if ($topic === null) {
            return null;
        }

        $file = self::fileFor($topic, $locale);

        if ($file === null) {
            return null;
        }

        $mtime = (int) @filemtime($file);
        $cacheKey = sprintf('guides.%s.%s.%d.%s', $locale, $key, $mtime, sha1($file));

        return Cache::remember($cacheKey, now()->addDay(), function () use ($file): string {
            $markdown = (string) file_get_contents($file);

            $html = Str::markdown($markdown, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ]);

            return self::rewriteLinks($html);
        });
    }

    /** @return array<string, mixed>|null */
    private static function entry(string $key): ?array
    {
        foreach (self::registry() as $topic) {
            if ($topic['key'] === $key) {
                return $topic;
            }
        }

        return null;
    }

    /** @return array<int, array<string, mixed>> */
    private static function registry(): array
    {
        return config('guides.topics', []);
    }

    /** @param array<string, mixed> $topic */
    private static function visible(array $topic, ?User $user): bool
    {
        if (! self::matchesProject((string) ($topic['project_type'] ?? '*'))) {
            return false;
        }

        if (! self::matchesMonetization((string) ($topic['monetization'] ?? '*'))) {
            return false;
        }

        if (($topic['feature'] ?? null) === 'llm' && ! self::llmAvailable()) {
            return false;
        }

        $ability = $topic['can'] ?? null;

        if ($ability === null || $user === null) {
            return true;
        }

        return $user->can($ability) || $user->hasRole($ability);
    }

    private static function matchesProject(string $condition): bool
    {
        return $condition === '*' || $condition === config('guides.project_type', 'single');
    }

    /** Apakah fitur AI opsional sedang aktif (dipakai filter topik). */
    private static function llmAvailable(): bool
    {
        return LlmSetting::instance()->isAvailable();
    }

    private static function matchesMonetization(string $condition): bool
    {
        return $condition === '*' || $condition === config('guides.monetization', 'free');
    }

    private static function locale(?string $locale): string
    {
        $locale = $locale ?? app()->getLocale();

        return in_array($locale, ['id', 'en'], true) ? $locale : self::SOURCE_LOCALE;
    }

    /** @param array<string, mixed> $topic */
    private static function hasLocaleFile(array $topic, string $locale): bool
    {
        return is_file(self::path($topic, $locale));
    }

    /** @param array<string, mixed> $topic */
    private static function fileFor(array $topic, string $locale): ?string
    {
        if (self::hasLocaleFile($topic, $locale)) {
            return self::path($topic, $locale);
        }

        if (self::hasLocaleFile($topic, self::SOURCE_LOCALE)) {
            return self::path($topic, self::SOURCE_LOCALE);
        }

        return null;
    }

    /** @param array<string, mixed> $topic */
    private static function path(array $topic, string $locale): string
    {
        return resource_path('guides/'.$locale.'/'.basename((string) ($topic['file'] ?? '')));
    }

    /**
     * Tautan antar topik ditulis `guide:kunci` di Markdown; di sini diubah
     * menjadi URL panel. Kunci yang tidak terlihat dihapus tautannya supaya
     * keberadaan fitur lain tidak bocor.
     */
    private static function rewriteLinks(string $html): string
    {
        return (string) preg_replace_callback(
            '/href="guide:([a-z0-9-]+)"/i',
            function (array $match): string {
                $url = self::url($match[1]);

                return $url === null ? 'href="#"' : 'href="'.$url.'"';
            },
            $html,
        );
    }

    /** URL halaman panduan untuk satu topik, atau null bila tidak ada. */
    public static function url(string $key): ?string
    {
        if (self::entry($key) === null) {
            return null;
        }

        return route('guides.show', ['key' => $key]);
    }
}
