<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();

        // 2FA aktif → sesi belum dianggap selesai sampai kode benar (Fase 4).
        if ($user->hasTwoFactorEnabled()) {
            $request->session()->put('auth.two_factor_pending', $user->getKey());

            Auth::guard('web')->logout();

            return redirect()->route('two-factor.challenge');
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('panel', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    /** Layar verifikasi kode 2FA setelah password benar. */
    public function challenge(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('auth.two_factor_pending')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    /** Verifikasi kode TOTP atau kode pemulihan. */
    public function verify(
        Request $request,
        TwoFactorService $twoFactor,
    ): RedirectResponse {
        $userId = (int) $request->session()->get('auth.two_factor_pending');

        $user = $userId > 0 ? User::find($userId) : null;

        if ($user === null || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget('auth.two_factor_pending');

            return redirect()->route('login');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $code = $validated['code'];
        $secret = (string) $user->two_factor_secret;
        $recovery = (array) $user->two_factor_recovery_codes;

        $ok = strlen(preg_replace('/\D/', '', $code)) === 6
            ? $twoFactor->verify($secret, $code)
            : false;

        if (! $ok) {
            $remaining = $twoFactor->consumeRecoveryCode($recovery, $code);

            if ($remaining === null) {
                throw ValidationException::withMessages([
                    'code' => __('auth.two_factor_invalid'),
                ]);
            }

            $user->forceFill(['two_factor_recovery_codes' => $remaining])->save();
            $ok = true;
        }

        if (! $ok) {
            throw ValidationException::withMessages([
                'code' => __('auth.two_factor_invalid'),
            ]);
        }

        $request->session()->forget('auth.two_factor_pending');
        $request->session()->regenerate();

        Auth::login($user, $request->boolean('remember'));

        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('panel', absolute: false));
    }
}
