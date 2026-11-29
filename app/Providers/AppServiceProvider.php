<?php

namespace App\Providers;

use App\Support\Settings;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * Pengaturan global (Fase 4) diterapkan saat boot: nama aplikasi,
     * bahasa, zona tampil, dan SMTP. Nilai dari database hanya menimpa
     * config bila sudah diisi, sehingga `.env` tetap menjadi default.
     */
    public function boot(): void
    {
        $this->registerCspNonceDirective();
        $this->applyBranding();
        $this->applyMail();
        $this->applySession();
    }

    /**
     * `@cspNonce` mencetak atribut `nonce="..."` untuk script inline di
     * layout. Nilainya dibuat middleware SecurityHeaders; di luar konteks
     * request web (mis. email atau PDF) direktif ini mencetak kosong.
     */
    private function registerCspNonceDirective(): void
    {
        Blade::directive('cspNonce', function (): string {
            return '<?php echo ($cspNonce = request()->attributes->get(\'csp_nonce\')) ? \'nonce="\'.e($cspNonce).\'"\' : \'\'; ?>';
        });
    }

    private function applyBranding(): void
    {
        $name = Settings::get('app.name');

        if (is_string($name) && $name !== '') {
            config(['app.name' => $name]);
        }

        $locale = Settings::get('app.locale');

        if (is_string($locale) && in_array($locale, ['id', 'en'], true)) {
            config(['app.locale' => $locale]);
        }

        $timezone = Settings::get('app.display_timezone');

        if (is_string($timezone) && $timezone !== '') {
            config(['app.display_timezone' => $timezone]);
        }
    }

    /**
     * SMTP dari database diterapkan runtime — shared hosting tidak perlu
     * izin tulis `.env` (keputusan Fase 4). Password SMTP disimpan terenkripsi.
     */
    private function applyMail(): void
    {
        $host = Settings::get('mail.host');

        if (! is_string($host) || $host === '') {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => Settings::int('mail.port'),
            'mail.mailers.smtp.username' => Settings::get('mail.username'),
            'mail.mailers.smtp.password' => Settings::get('mail.password'),
            'mail.mailers.smtp.timeout' => 15,
        ]);

        $encryption = Settings::get('mail.encryption');

        config([
            'mail.mailers.smtp.scheme' => match ($encryption) {
                'ssl' => 'smtps',
                'tls' => 'smtp',
                default => null,
            },
        ]);

        $from = Settings::get('mail.from_address');

        if (is_string($from) && $from !== '') {
            config(['mail.from.address' => $from]);
        }

        $fromName = Settings::get('mail.from_name');

        if (is_string($fromName) && $fromName !== '') {
            config(['mail.from.name' => $fromName]);
        }
    }

    /** Masa berlaku sesi dari Pengaturan → Keamanan (menit). */
    private function applySession(): void
    {
        $lifetime = Settings::int('security.session_lifetime');

        if ($lifetime > 0) {
            config(['session.lifetime' => $lifetime]);
        }
    }
}
