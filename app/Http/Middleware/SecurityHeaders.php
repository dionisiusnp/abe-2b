<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua respons web (Section 7 dan 10.1).
 *
 * CSP memakai nonce per respons: `@vite` menyisipkan nonce ke setiap tag
 * script yang dihasilkannya, dan script inline di layout memakai
 * `@cspNonce`. Alpine membutuhkan `'unsafe-eval'` karena evaluator-nya
 * memakai `new Function`; tanpa itu seluruh panel berhenti bekerja.
 *
 * `style-src` tetap mengizinkan `'unsafe-inline'` karena warna tema dari
 * Pengaturan dikirim sebagai blok `<style>` dan beberapa view memakai atribut
 * `style` untuk jarak kecil. Tidak ada aset dari CDN, jadi semua direktif
 * lain cukup `'self'`.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Str::random(32);

        Vite::useCspNonce($nonce);
        $request->attributes->set('csp_nonce', $nonce);

        $response = $next($request);

        // Saat `npm run dev` berjalan, aset datang dari server Vite di port
        // lain (public/hot). Origin itu harus diizinkan, kalau tidak CSS dan
        // JS diblokir dan panel tampil tanpa gaya. Berkas `hot` tidak pernah
        // ikut ter-upload ke produksi.
        $devOrigin = $this->devServer();

        $scriptSrc = "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'";
        $styleSrc = "style-src 'self' 'unsafe-inline'";
        $fontSrc = "font-src 'self'";
        $connectSrc = "connect-src 'self'";

        if ($devOrigin !== null) {
            $scriptSrc .= " {$devOrigin['http']}";
            $styleSrc .= " {$devOrigin['http']}";
            $fontSrc .= " {$devOrigin['http']}";
            $connectSrc .= " {$devOrigin['http']} {$devOrigin['ws']}";
        }

        $headers = [
            // Jangan biarkan browser menebak tipe berkas unggahan.
            'X-Content-Type-Options' => 'nosniff',
            // Kerangka lama yang belum mengenal frame-ancestors.
            'X-Frame-Options' => 'DENY',
            // Alamat halaman internal tidak ikut ke situs luar.
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            // Fitur perangkat yang tidak dipakai aplikasi ini.
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=(), payment=(), usb=()',
            'Content-Security-Policy' => implode('; ', [
                "default-src 'self'",
                $scriptSrc,
                $styleSrc,
                "img-src 'self' data: blob:",
                $fontSrc,
                $connectSrc,
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "object-src 'none'",
            ]),
        ];

        foreach ($headers as $name => $value) {
            $response->headers->set($name, $value);
        }

        // Versi PHP tidak perlu dibagikan ke publik. `expose_php=On` menambah
        // header ini di lapisan SAPI, jadi harus dihapus dari daftar header
        // PHP sendiri, bukan hanya dari objek Response.
        $response->headers->remove('X-Powered-By');
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        // HSTS hanya bermakna di atas HTTPS; header ini membuat browser
        // menolak kembali ke HTTP selama masa berlaku.
        if ($request->isSecure()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains',
            );
        }

        return $response;
    }

    /**
     * Origin server Vite saat mode pengembangan. `null` di produksi karena
     * berkas `public/hot` tidak pernah ikut ter-upload.
     *
     * CSP tidak menerima literal IPv6 (`http://[::1]:5173`), jadi bagian
     * host:port diambil dan skema diizinkan terpisah.
     *
     * @return array{http: string, ws: string}|null
     */
    private function devServer(): ?array
    {
        $hot = public_path('hot');

        if (! is_file($hot)) {
            return null;
        }

        $url = trim((string) @file_get_contents($hot));

        if ($url === '' || preg_match('#^https?://(.+)$#', $url, $matches) !== 1) {
            return null;
        }

        $authority = rtrim($matches[1], '/');

        return [
            'http' => 'http://'.$authority,
            'ws' => 'ws://'.$authority,
        ];
    }
}
