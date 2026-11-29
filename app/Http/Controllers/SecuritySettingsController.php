<?php

namespace App\Http\Controllers;

use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Activitylog\Facades\Activity;

/**
 * Pengaturan keamanan platform (Fase 4, Section 3.1):
 * panjang minimum password dan masa berlaku sesi.
 */
class SecuritySettingsController extends Controller
{
    public function edit(): View
    {
        return view('settings.security.edit', [
            'passwordMin' => Settings::int('security.password_min'),
            'sessionLifetime' => Settings::int('security.session_lifetime'),
            'activeSessions' => DB::table('sessions')
                ->leftJoin('users', 'users.id', '=', 'sessions.user_id')
                ->whereNotNull('sessions.user_id')
                ->orderByDesc('sessions.last_activity')
                ->limit(20)
                ->get([
                    'sessions.id',
                    'sessions.ip_address',
                    'sessions.last_activity',
                    'users.name as user_name',
                    'users.email as user_email',
                ]),
            'onlineCount' => DB::table('sessions')
                ->where('last_activity', '>=', now()->subMinutes(15)->getTimestamp())
                ->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password_min' => ['required', 'integer', 'min:8', 'max:72'],
            'session_lifetime' => ['required', 'integer', 'min:15', 'max:1440'],
        ]);

        Settings::setMany([
            'security.password_min' => (int) $validated['password_min'],
            'security.session_lifetime' => (int) $validated['session_lifetime'],
        ]);

        Activity::withProperties([
            'action' => 'settings_security_updated',
            'password_min' => (int) $validated['password_min'],
            'session_lifetime' => (int) $validated['session_lifetime'],
        ])
            ->causedBy($request->user())
            ->log('settings.security.updated');

        return redirect()
            ->route('settings.security.edit')
            ->with('status', __('settings.security.toasts.saved'));
    }
}
