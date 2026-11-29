<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Pengaturan LLM global (Section 3.3). Project `single` → satu baris.
 *
 * `api_key` disimpan terenkripsi lewat cast `encrypted`. Bila APP_KEY berubah
 * atau hilang, dekripsi gagal; model memperlakukannya sebagai "belum
 * dikonfigurasi" supaya tidak menjadi error 500 (Section 10.3).
 */
#[Fillable([
    'provider',
    'mode',
    'api_key',
    'base_url',
    'model_name',
    'is_active',
    'last_tested_at',
    'last_test_ok',
    'last_test_message',
])]
class LlmSetting extends Model
{
    use LogsActivity;

    /** Nilai `mode` yang didukung UI. `local` sengaja tidak ditawarkan. */
    public const MODE_CLOUD = 'cloud';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'is_active' => 'boolean',
            'last_test_ok' => 'boolean',
            'last_tested_at' => 'datetime',
        ];
    }

    /**
     * API key tidak pernah ikut audit log, dan perubahan apa pun pada
     * kredensial dicatat tanpa nilainya (Section 15).
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['provider', 'mode', 'base_url', 'model_name', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /** Satu baris pengaturan global; dibuat dengan nilai default. */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], static::defaults());
    }

    /**
     * Baca pengaturan tanpa menulis ke database (dipakai jalur GET).
     * Bila baris belum ada, kembalikan model sementara berisi default.
     */
    public static function instance(): self
    {
        return static::query()->first() ?? static::make(static::defaults());
    }

    /** @return array<string, mixed> */
    private static function defaults(): array
    {
        return [
            'provider' => config('llm.defaults.provider'),
            'mode' => self::MODE_CLOUD,
            'base_url' => config('llm.defaults.base_url'),
            'model_name' => config('llm.defaults.model_name'),
            'is_active' => false,
        ];
    }

    /**
     * API key terdekripsi, atau null bila kosong/tidak terbaca.
     * Dekripsi gagal bukan error pengguna: tampilkan sebagai belum diisi.
     */
    public function apiKeyOrNull(): ?string
    {
        try {
            $key = $this->getAttributeValue('api_key');
        } catch (\Throwable) {
            return null;
        }

        return is_string($key) && $key !== '' ? $key : null;
    }

    /** true bila kunci ada dan bisa didekripsi. */
    public function hasUsableApiKey(): bool
    {
        return $this->apiKeyOrNull() !== null;
    }

    /**
     * Penanda kunci untuk UI: hanya 4 karakter terakhir yang terlihat
     * (Section 3.3: jangan pernah tampilkan API key penuh).
     */
    public function maskedApiKey(): ?string
    {
        $key = $this->apiKeyOrNull();

        if ($key === null) {
            return null;
        }

        return '••••••••'.substr($key, -4);
    }

    /**
     * AI aktif hanya bila pengaturan diaktifkan, kunci terbaca, dan
     * driver provider dikenali. Selain itu fitur AI dimatikan diam-diam.
     */
    public function isAvailable(): bool
    {
        return $this->is_active
            && $this->hasUsableApiKey()
            && $this->model_name !== null
            && $this->model_name !== ''
            && array_key_exists((string) $this->provider, config('llm.drivers'));
    }

    /** Alasan AI tidak tersedia, dipakai UI sebagai pesan jelas. */
    public function unavailableReason(): ?string
    {
        if (! $this->is_active) {
            return 'inactive';
        }

        if (! array_key_exists((string) $this->provider, config('llm.drivers'))) {
            return 'unsupported_provider';
        }

        if ($this->model_name === null || $this->model_name === '') {
            return 'missing_model';
        }

        if (! $this->hasUsableApiKey()) {
            return 'missing_key';
        }

        return null;
    }

    /**
     * Simpan kunci baru. Null berarti "jangan ubah"; string kosong berarti
     * "hapus kunci". Cast `encrypted` yang melakukan enkripsi.
     */
    public function storeApiKey(?string $key): void
    {
        if ($key === null) {
            return;
        }

        if ($key === '') {
            $this->api_key = null;

            return;
        }

        $this->api_key = $key;
    }
}
