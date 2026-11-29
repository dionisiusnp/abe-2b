<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * I-01 di docs/test_scenarios.md: pesan validasi mengikuti bahasa pengguna,
 * bukan selalu bahasa di `.env`.
 */
class ValidationLocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_validation_message_follows_the_indonesian_locale(): void
    {
        $this->actingAs($this->makeUser('id'))
            ->from(route('cases.create'))
            ->post(route('cases.store'), ['location' => '', 'symptoms' => []])
            ->assertSessionHasErrors([
                'location' => 'Field lokasi wajib diisi.',
                'symptoms' => 'Pilih minimal satu gejala.',
            ]);
    }

    public function test_validation_message_follows_the_english_locale(): void
    {
        $errors = $this->actingAs($this->makeUser('en'))
            ->from(route('cases.create'))
            ->post(route('cases.store'), ['location' => '', 'symptoms' => []])
            ->assertSessionHasErrors('location')
            ->getSession()
            ->get('errors');

        $message = (string) $errors->first('location');

        $this->assertSame('The location field is required.', $message);
        $this->assertStringNotContainsString('wajib diisi', $message);
    }

    public function test_locale_cookie_applies_before_sign_in(): void
    {
        $this->withCookie('locale', 'en')
            ->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in to the app', false);
    }

    private function makeUser(string $locale): User
    {
        $user = User::factory()->create([
            'locale' => $locale,
            'email_verified_at' => now(),
            'must_change_password' => false,
            'terms_version' => config('legal.version'),
            'terms_accepted_at' => now(),
        ]);

        $user->assignRole('inspector');

        return $user;
    }
}
