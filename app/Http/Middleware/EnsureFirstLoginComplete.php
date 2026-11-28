<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Wajibkan ganti password & persetujuan syarat pada login pertama
 * (Section 12.4). Berlaku juga saat LEGAL_VERSION naik: layar
 * persetujuan tampil sebelum user memakai panel.
 *
 * Selama layar tampil, user tetap boleh membaca dokumen legal,
 * memverifikasi email, dan keluar (logout).
 */
class EnsureFirstLoginComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->mustCompleteFirstLogin() && ! $this->isAllowed($request)) {
            return redirect()->route('first-login.show');
        }

        return $next($request);
    }

    private function isAllowed(Request $request): bool
    {
        return $request->routeIs([
            'first-login.*',
            'logout',
            'terms',
            'privacy',
            'sla',
            'verification.*',
        ]);
    }
}
