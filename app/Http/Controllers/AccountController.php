<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountPasswordRequest;
use App\Services\Auth\TwoFactorService;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Activitylog\Facades\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengaturan Akun per pengguna untuk project `single` (Section 3.2):
 * profil, keamanan (password + 2FA), preferensi, sesi aktif, dan ekspor data.
 */
class AccountController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function edit(Request $request): View
    {
        $user = $request->user();
        $pendingSecret = (string) $request->session()->get('account.two_factor_pending_secret');

        return view('account.edit', [
            'user' => $user,
            'pendingSecret' => $pendingSecret !== '' ? $pendingSecret : null,
            'pendingQr' => $pendingSecret !== '' ? $this->twoFactor->qrCodeSvg($user, $pendingSecret) : null,
            'recoveryCodes' => (array) $request->session()->get('account.two_factor_recovery_codes', []),
            'passwordMin' => Settings::int('security.password_min'),
            'locales' => config('app.supported_locales', ['id', 'en']),
            'timezones' => config('app.timezone_choices', []),
            'sessions' => DB::table('sessions')
                ->where('user_id', $user->getKey())
                ->orderByDesc('last_activity')
                ->get(),
            'currentSessionId' => $request->session()->getId(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email,'.$user->getKey()],
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Activity::performedOn($user)
            ->causedBy($user)
            ->withProperties(['action' => 'account_profile_updated'])
            ->log('account.profile.updated');

        return redirect()
            ->route('account.edit')
            ->with('status', __('account.toasts.profile_saved'));
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['nullable', 'in:id,en'],
            'timezone' => ['nullable', 'timezone:all'],
            'help_button_visible' => ['nullable', 'boolean'],
            'notify_invitation' => ['nullable', 'boolean'],
            'notify_recommendation' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();

        $user->forceFill([
            'locale' => $validated['locale'] ?? null,
            'timezone' => $validated['timezone'] ?? null,
            'help_button_visible' => $request->boolean('help_button_visible'),
            'notify_invitation' => $request->boolean('notify_invitation'),
            'notify_recommendation' => $request->boolean('notify_recommendation'),
        ])->save();

        return redirect()
            ->route('account.edit')
            ->with('status', __('account.toasts.preferences_saved'));
    }

    public function updatePassword(UpdateAccountPasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password' => $request->validated()['password'],
            'must_change_password' => false,
        ])->save();

        // Sesi lain dicabut setelah password berubah.
        DB::table('sessions')
            ->where('user_id', $user->getKey())
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        Activity::performedOn($user)
            ->causedBy($user)
            ->withProperties(['action' => 'account_password_changed'])
            ->log('account.password.changed');

        return redirect()
            ->route('account.edit')
            ->with('status', __('account.toasts.password_saved'));
    }

    /** Tampilkan QR + secret sementara; belum aktif sampai kode dikonfirmasi. */
    public function startTwoFactor(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('account.edit')
                ->withErrors(['two_factor' => __('account.errors.two_factor_already')]);
        }

        $request->session()->put('account.two_factor_pending_secret', $this->twoFactor->generateSecret());

        return redirect()->route('account.edit');
    }

    public function confirmTwoFactor(Request $request): RedirectResponse
    {
        $user = $request->user();
        $secret = (string) $request->session()->get('account.two_factor_pending_secret');

        if ($secret === '') {
            return redirect()->route('account.edit')
                ->withErrors(['two_factor' => __('account.errors.two_factor_expired')]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:8'],
        ]);

        if (! $this->twoFactor->verify($secret, $validated['code'])) {
            return redirect()->route('account.edit')
                ->withErrors(['code' => __('account.errors.two_factor_code')]);
        }

        $codes = $this->twoFactor->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $codes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('account.two_factor_pending_secret');
        $request->session()->flash('account.two_factor_recovery_codes', $codes);

        Activity::performedOn($user)
            ->causedBy($user)
            ->withProperties(['action' => 'two_factor_enabled'])
            ->log('account.two_factor.enabled');

        return redirect()
            ->route('account.edit')
            ->with('status', __('account.toasts.two_factor_enabled'));
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        Activity::performedOn($user)
            ->causedBy($user)
            ->withProperties(['action' => 'two_factor_disabled'])
            ->log('account.two_factor.disabled');

        return redirect()
            ->route('account.edit')
            ->with('status', __('account.toasts.two_factor_disabled'));
    }

    /** Cabut sesi selain sesi ini. */
    public function revokeOtherSessions(Request $request): RedirectResponse
    {
        DB::table('sessions')
            ->where('user_id', $request->user()->getKey())
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        return redirect()
            ->route('account.edit')
            ->with('status', __('account.toasts.sessions_revoked'));
    }

    /**
     * Ekspor data pribadi sebagai JSON (Section 3.2). Tanpa password dan
     * tanpa rahasia 2FA; audit log milik pengguna ikut disertakan.
     */
    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'locale' => $user->locale,
                'timezone' => $user->timezone,
                'created_at' => $user->created_at?->toIso8601String(),
                'terms_accepted_at' => $user->terms_accepted_at?->toIso8601String(),
                'terms_version' => $user->terms_version,
            ],
            'cases_created' => $user->cases()->count(),
            'recommendations_created' => $user->recommendations()->count(),
            'invitations' => $user->invitations()
                ->get(['email', 'role', 'expires_at', 'accepted_at'])
                ->toArray(),
            'activity' => \Spatie\Activitylog\Models\Activity::query()
                ->where('causer_type', $user->getMorphClass())
                ->where('causer_id', $user->getKey())
                ->get(['log_name', 'description', 'created_at'])
                ->toArray(),
        ];

        Activity::performedOn($user)
            ->causedBy($user)
            ->withProperties(['action' => 'account_data_exported'])
            ->log('account.data.exported');

        $filename = 'data-akun-'.$user->getKey().'-'.now()->format('Ymd-His').'.json';

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }, $filename, ['Content-Type' => 'application/json']);
    }
}
