<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun nonaktif kehilangan sesi aktifnya (Fase 4).
 *
 * Halaman legal dan logout tetap terbuka supaya pengguna bisa membaca
 * dokumen dan keluar dengan rapi (Section 7).
 */
class EnsureAccountIsActive
{
    /** @var array<int, string> */
    private array $allowed = [
        'legal.*',
        'logout',
        'terms',
        'privacy',
        'sla',
        'en.terms',
        'en.privacy',
        'en.sla',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active && ! $this->allowed($request)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['email' => __('auth.account_inactive')]);
        }

        return $next($request);
    }

    private function allowed(Request $request): bool
    {
        foreach ($this->allowed as $pattern) {
            if ($request->routeIs($pattern)) {
                return true;
            }
        }

        return false;
    }
}
