<?php

namespace App\Services\Auth;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * 2FA TOTP (Fase 4, Section 3.2 "2FA opsional").
 *
 * Secret dan kode pemulihan disimpan terenkripsi lewat cast model User.
 * QR hanya berisi otpauth:// URI, tidak pernah dikirim ke pihak ketiga.
 */
class TwoFactorService
{
    public function __construct(private readonly Google2FA $google2fa) {}

    /** Secret baru (belum aktif sampai dikonfirmasi kode). */
    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function qrCodeSvg(User $user, string $secret): string
    {
        $uri = $this->google2fa->getQRCodeUrl(
            (string) config('app.name'),
            (string) $user->email,
            $secret,
        );

        $renderer = new ImageRenderer(
            new RendererStyle(192, 1),
            new SvgImageBackEnd,
        );

        return (new Writer($renderer))->writeString($uri);
    }

    /** Verifikasi kode 6 digit terhadap secret. */
    public function verify(string $secret, string $code): bool
    {
        return $this->google2fa->verifyKey($secret, preg_replace('/\D/', '', $code));
    }

    /**
     * Kode pemulihan sekali pakai.
     *
     * @return array<int, string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $codes[] = Str::upper(Str::random(5).'-'.Str::random(5));
        }

        return $codes;
    }

    /**
     * Pakai satu kode pemulihan; kode yang dipakai dihapus dari daftar.
     *
     * @param  array<int, string>  $codes
     * @return array<int, string>|null Sisa kode, atau null bila tidak cocok.
     */
    public function consumeRecoveryCode(array $codes, string $input): ?array
    {
        $normalized = Str::upper(trim($input));

        $index = array_search($normalized, array_map('strtoupper', $codes), true);

        if ($index === false) {
            return null;
        }

        unset($codes[$index]);

        return array_values($codes);
    }
}
