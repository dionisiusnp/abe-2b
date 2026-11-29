<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Butir keamanan yang bisa diperiksa otomatis (Section 7 dan 10.1).
 * Pemeriksaan yang butuh cPanel tetap manual dan dicatat di
 * docs/deployment.md.
 */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_send_the_security_headers(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'geolocation=(), microphone=(), camera=(), payment=(), usb=()');
        $response->assertHeaderMissing('X-Powered-By');

        $csp = (string) $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
    }

    public function test_csp_nonce_matches_the_rendered_inline_script(): void
    {
        $response = $this->actingAs($this->makeUser())
            ->get(route('panel'));

        $response->assertOk();

        $csp = (string) $response->headers->get('Content-Security-Policy');
        preg_match("/'nonce-([^']+)'/", $csp, $matches);

        $this->assertNotEmpty($matches[1] ?? null, 'CSP harus memuat nonce untuk script inline.');

        $html = (string) $response->getContent();

        // Script inline window.i18n wajib membawa nonce yang sama dengan CSP,
        // kalau tidak panel kehilangan seluruh teks terjemahan di klien.
        $this->assertStringContainsString('nonce="'.$matches[1].'"', $html);
        $this->assertStringContainsString('window.i18n', $html);
    }

    public function test_each_request_gets_a_fresh_nonce(): void
    {
        $first = (string) $this->get(route('home'))->headers->get('Content-Security-Policy');
        $second = (string) $this->get(route('home'))->headers->get('Content-Security-Policy');

        preg_match("/'nonce-([^']+)'/", $first, $a);
        preg_match("/'nonce-([^']+)'/", $second, $b);

        $this->assertNotSame($a[1] ?? null, $b[1] ?? null);
    }

    public function test_hsts_only_appears_on_secure_requests(): void
    {
        $this->get(route('home'))->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/'.ltrim(route('home', absolute: false), '/'))
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    private function makeUser(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
            'must_change_password' => false,
            'terms_version' => config('legal.version'),
            'terms_accepted_at' => now(),
        ]);
    }
}
