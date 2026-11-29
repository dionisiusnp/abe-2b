<?php

namespace App\Http\Middleware;

use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Maintenance mode dari UI (Fase 4, Section 3.1).
 *
 * Superadmin tetap bisa masuk untuk mematikan mode. Halaman legal dan
 * logout tetap terbuka supaya pengguna bisa membaca dokumen dan keluar
 * dengan rapi (Section 7). State disimpan di tabel `settings`, bukan
 * berkas `storage/framework/down`, agar bisa dikendalikan tanpa akses SSH.
 */
class EnsureNotInMaintenance
{
    /** @var array<int, string> */
    private array $allowed = [
        'logout',
        'password.*',
        'legal.*',
        'terms',
        'privacy',
        'sla',
        'en.terms',
        'en.privacy',
        'en.sla',
        'verification.*',
        'two-factor.*',
    ];

    /**
     * Jalur yang tetap terbuka tanpa nama route: form login (POST tanpa
     * nama) wajib lolos agar superadmin bisa masuk dan mematikan mode.
     *
     * @var array<int, string>
     */
    private array $allowedPaths = [
        'login',
        'two-factor-challenge',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! Settings::bool('maintenance.enabled')) {
            return $next($request);
        }

        if ($request->user()?->hasRole('superadmin')) {
            return $next($request);
        }

        if ($this->isAllowed($request)) {
            return $next($request);
        }

        return response()
            ->view('errors.maintenance', [
                'message' => Settings::string('maintenance.message'),
            ], 503);
    }

    private function isAllowed(Request $request): bool
    {
        if ($request->is(...$this->allowedPaths)) {
            return true;
        }

        foreach ($this->allowed as $pattern) {
            if ($request->routeIs($pattern)) {
                return true;
            }
        }

        return false;
    }
}
