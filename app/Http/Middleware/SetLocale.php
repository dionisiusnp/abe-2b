<?php

namespace App\Http\Middleware;

use App\Support\Landing;
use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bahasa tampilan (Section 14.3). Urutan prioritas:
 *
 * 1. Awalan URL landing/legal (`/en`, `/en/terms`): URL eksplisit menang
 *    supaya tautan yang dibagikan selalu tampil dalam bahasa yang sama.
 * 2. Pengguna yang login: `users.locale`.
 * 3. Cookie `locale` dari pengalih bahasa.
 * 4. Bahasa platform dari Pengaturan, lalu `APP_LOCALE`.
 *
 * Hanya `id` dan `en` yang diterima; nilai lain diabaikan dan jatuh ke default.
 */
class SetLocale
{
    private const SUPPORTED = ['id', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = null;
        $routeName = $request->route()?->getName();

        // Halaman publik: bahasa murni dari URL (`/` id, `/en` en). Cookie dan
        // preferensi akun tidak boleh membuat `/` tampil dalam bahasa Inggris.
        if ($routeName !== null && Landing::isLandingRoute($routeName)) {
            $locale = Landing::localeFromRoute($routeName);
        }

        if ($locale === null) {
            $locale = $request->user()?->preferredLocale();
        }

        if ($locale === null) {
            $cookie = $request->cookie('locale');
            $locale = is_string($cookie) ? $cookie : null;
        }

        if ($locale === null) {
            $locale = Settings::string('app.locale');
        }

        if (in_array($locale, self::SUPPORTED, true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
