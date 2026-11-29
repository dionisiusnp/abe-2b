<?php

namespace App\Http\Controllers;

use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Spatie\Activitylog\Facades\Activity;
use Throwable;

/**
 * Konfigurasi email/SMTP dari UI (Fase 4, keputusan project).
 *
 * Nilai disimpan di tabel `settings` lalu diterapkan runtime lewat
 * AppServiceProvider — tidak menulis `.env`, aman di shared hosting.
 * Password SMTP disimpan terenkripsi.
 */
class MailSettingsController extends Controller
{
    public function edit(): View
    {
        return view('settings.mail.edit', [
            'host' => Settings::get('mail.host'),
            'port' => Settings::int('mail.port'),
            'username' => Settings::get('mail.username'),
            'hasPassword' => Settings::get('mail.password') !== null,
            'encryption' => Settings::string('mail.encryption', 'tls'),
            'fromAddress' => Settings::get('mail.from_address'),
            'fromName' => Settings::get('mail.from_name'),
            'currentMailer' => config('mail.default'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'min:1', 'max:65535'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'encryption' => ['required', 'in:tls,ssl,none'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:120'],
            'clear_password' => ['nullable', 'boolean'],
        ]);

        $values = [
            'mail.host' => $validated['host'],
            'mail.port' => (int) $validated['port'],
            'mail.username' => $validated['username'] ?? null,
            'mail.encryption' => $validated['encryption'],
            'mail.from_address' => $validated['from_address'],
            'mail.from_name' => $validated['from_name'],
        ];

        if ($request->boolean('clear_password')) {
            $values['mail.password'] = null;
        } elseif (isset($validated['password']) && $validated['password'] !== '') {
            $values['mail.password'] = $validated['password'];
        }

        Settings::setMany($values);

        Activity::withProperties(['action' => 'settings_mail_updated'])
            ->causedBy($request->user())
            ->log('settings.mail.updated');

        return redirect()
            ->route('settings.mail.edit')
            ->with('status', __('settings.mail.toasts.saved'));
    }

    /**
     * Kirim email uji ke alamat pengguna yang sedang masuk.
     * Gagal koneksi → pesan jelas di bawah form, bukan error 500.
     */
    public function test(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'test_address' => ['required', 'email', 'max:255'],
        ]);

        try {
            Mail::raw(
                __('settings.mail.test_body', ['app' => config('app.name')]),
                fn ($message) => $message
                    ->to($validated['test_address'])
                    ->subject(__('settings.mail.test_subject')),
            );
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('settings.mail.edit')
                ->withErrors(['mail' => __('settings.mail.errors.test_failed')]);
        }

        Activity::withProperties([
            'action' => 'settings_mail_tested',
            'to' => $validated['test_address'],
        ])
            ->causedBy($request->user())
            ->log('settings.mail.tested');

        return redirect()
            ->route('settings.mail.edit')
            ->with('status', __('settings.mail.toasts.test_sent', ['email' => $validated['test_address']]));
    }
}
