<?php

use Illuminate\Support\Facades\Log;

if (! function_exists('app_version')) {    /**
     * Versi aplikasi untuk footer dan halaman panduan (Section 12.2).
     *
     * Nilai dibaca dari config (`APP_VERSION` di `.env`), bukan `env()` langsung
     * agar tetap benar saat config di-cache. Nilai kosong atau tidak sesuai
     * `MAJOR.MINOR.PATCH` (akhiran pra-rilis opsional) jatuh ke `0.0.0` dan
     * dicatat satu kali di log — footer tidak pernah menampilkan teks kosong.
     */
    function app_version(): string
    {
        static $reported = false;

        $version = config('app.version');

        if (is_string($version) && preg_match('/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/', $version) === 1) {
            return $version;
        }

        if (! $reported) {
            $reported = true;
            Log::warning('APP_VERSION kosong atau tidak valid; footer memakai 0.0.0.', [
                'value' => $version,
            ]);
        }

        return '0.0.0';
    }
}
