<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

/**
 * Akses pengaturan global (Fase 4). Nilai disimpan di tabel `settings`
 * sebagai key-value bertipe, di-cache, dan dibaca lewat helper ini —
 * tidak ada `env()` di luar config (Section 12.2).
 *
 * Tipe yang dikenal: `string`, `bool`, `int`, `json`, `secret`.
 * `secret` disimpan terenkripsi (SMTP password); bila APP_KEY berubah,
 * nilainya dibaca sebagai null, bukan error 500 (Section 10.3).
 */
final class Settings
{
    private const CACHE_KEY = 'settings.all';

    /** Definisi default + tipe. Sumber tunggal nilai awal. */
    public const DEFAULTS = [
        'app.name' => ['value' => null, 'type' => 'string'],
        'app.logo_path' => ['value' => null, 'type' => 'string'],
        'app.favicon_path' => ['value' => null, 'type' => 'string'],
        'app.theme_primary' => ['value' => null, 'type' => 'string'],
        'app.theme_accent' => ['value' => null, 'type' => 'string'],
        'app.locale' => ['value' => null, 'type' => 'string'],
        'app.display_timezone' => ['value' => null, 'type' => 'string'],
        'app.help_button_enabled' => ['value' => true, 'type' => 'bool'],
        'security.password_min' => ['value' => 12, 'type' => 'int'],
        'security.session_lifetime' => ['value' => 120, 'type' => 'int'],
        'mail.host' => ['value' => null, 'type' => 'string'],
        'mail.port' => ['value' => 587, 'type' => 'int'],
        'mail.username' => ['value' => null, 'type' => 'string'],
        'mail.password' => ['value' => null, 'type' => 'secret'],
        'mail.encryption' => ['value' => 'tls', 'type' => 'string'],
        'mail.from_address' => ['value' => null, 'type' => 'string'],
        'mail.from_name' => ['value' => null, 'type' => 'string'],
        'maintenance.enabled' => ['value' => false, 'type' => 'bool'],
        'maintenance.message' => ['value' => null, 'type' => 'string'],
    ];

    /** @var array<string, mixed>|null */
    private static ?array $memo = null;

    public static function get(string $key, mixed $fallback = null): mixed
    {
        $all = self::all();

        if (array_key_exists($key, $all) && $all[$key] !== null) {
            return $all[$key];
        }

        return $fallback ?? (self::DEFAULTS[$key]['value'] ?? null);
    }

    public static function bool(string $key): bool
    {
        return (bool) self::get($key);
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    public static function string(string $key, string $fallback = ''): string
    {
        $value = self::get($key);

        return is_string($value) && $value !== '' ? $value : $fallback;
    }

    /** @param array<string, mixed> $values */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            self::write($key, $value);
        }

        self::flush();
    }

    public static function set(string $key, mixed $value): void
    {
        self::write($key, $value);
        self::flush();
    }

    /**
     * Semua nilai efektif: default ← config aplikasi ← database.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        $stored = Cache::rememberForever(self::CACHE_KEY, function (): array {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Setting::query()->get()
                ->mapWithKeys(fn (Setting $row) => [$row->key => $row->typedValue()])
                ->all();
        });

        $merged = [];

        foreach (self::DEFAULTS as $key => $definition) {
            $merged[$key] = $definition['value'];
        }

        // Lapisan tengah: nilai dari config/.env (mis. bahasa awal).
        $merged['app.name'] = config('app.name');
        $merged['app.locale'] = config('app.locale');
        $merged['app.display_timezone'] = config('app.display_timezone');
        $merged['security.session_lifetime'] = (int) config('session.lifetime');
        $merged['security.password_min'] = (int) config('auth.password_min', 12);
        $merged['mail.from_address'] = config('mail.from.address');
        $merged['mail.from_name'] = config('mail.from.name');

        foreach ($stored as $key => $value) {
            if ($value !== null && $value !== '') {
                $merged[$key] = $value;
            }
        }

        return self::$memo = $merged;
    }

    public static function flush(): void
    {
        self::$memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    private static function write(string $key, mixed $value): void
    {
        $type = self::DEFAULTS[$key]['type'] ?? 'string';

        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => self::encode($value, $type), 'type' => $type],
        );
    }

    private static function encode(mixed $value, string $type): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ($type) {
            'bool' => $value ? '1' : '0',
            'int' => (string) (int) $value,
            'json' => json_encode($value, JSON_UNESCAPED_UNICODE),
            'secret' => Crypt::encryptString((string) $value),
            default => (string) $value,
        };
    }
}
