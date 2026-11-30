<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Akun demo untuk pengembangan (Fase 8). Seeder ini tidak boleh ikut
 * `DatabaseSeeder` karena produksi tidak boleh punya akun berkata sandi
 * yang tertulis di repo.
 */
class DemoAccountsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_inspector_technical_admin_and_member_accounts(): void
    {
        $this->seed(DemoAccountsSeeder::class);

        $inspector = User::where('email', 'inspector@example.test')->first();
        $technical = User::where('email', 'admin.teknis@example.test')->first();
        $member = User::where('email', 'member@example.test')->first();

        $this->assertNotNull($inspector);
        $this->assertNotNull($technical);
        $this->assertNotNull($member);

        $this->assertTrue($inspector->hasRole('inspector'));
        $this->assertTrue($technical->hasRole('admin_teknis'));
        $this->assertTrue($member->hasRole('member'));

        $this->assertTrue($inspector->can('diagnoses.manage'));
        $this->assertFalse($inspector->can('diagnoses.approve'));

        $this->assertTrue($technical->can('diagnoses.approve'));
        $this->assertFalse($technical->can('diagnoses.manage'));

        // Role member hanya membaca: satu permission, tanpa hak menulis
        // dan tanpa hak menyetujui.
        $this->assertTrue($member->can('diagnoses.view'));
        $this->assertFalse($member->can('diagnoses.manage'));
        $this->assertFalse($member->can('diagnoses.approve'));

        foreach ([$inspector, $technical, $member] as $user) {
            $this->assertTrue($user->is_active);
            $this->assertFalse($user->must_change_password);
            $this->assertNotNull($user->terms_accepted_at);
            $this->assertNotNull($user->email_verified_at);
            $this->assertFalse($user->can('users.manage'));
            $this->assertFalse($user->can('settings.manage'));
        }
    }

    public function test_it_can_log_in_with_the_documented_password(): void
    {
        $this->seed(DemoAccountsSeeder::class);

        $credentials = [
            ['inspector@example.test', 'Inspektur-Kuat-2026!'],
            ['admin.teknis@example.test', 'Teknis-Kuat-2026!'],
            ['member@example.test', 'Member-Kuat-2026!'],
        ];

        foreach ($credentials as [$email, $password]) {
            $this->post('/login', ['email' => $email, 'password' => $password])
                ->assertRedirect(route('panel'));

            $this->assertAuthenticated();

            auth()->logout();
        }
    }

    public function test_member_can_read_cases_but_cannot_write(): void
    {
        $this->seed(DemoAccountsSeeder::class);

        $member = User::where('email', 'member@example.test')->first();

        $this->actingAs($member)->get(route('cases.index'))->assertOk();
        $this->actingAs($member)->get(route('cases.create'))->assertForbidden();
        $this->actingAs($member)->post(route('cases.store'), [])->assertForbidden();
    }

    public function test_running_it_twice_does_not_duplicate_accounts(): void
    {
        $this->seed(DemoAccountsSeeder::class);
        $this->seed(DemoAccountsSeeder::class);

        $this->assertSame(3, User::count());
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        // Dipanggil langsung, bukan lewat `seed()`, karena `seed()` meminta
        // konfirmasi interaktif di lingkungan produksi.
        (new DemoAccountsSeeder)->run();

        $this->assertSame(0, User::count());
    }

    public function test_it_is_not_part_of_the_default_seeder(): void
    {
        $seeder = file_get_contents(database_path('seeders/DatabaseSeeder.php'));

        $this->assertStringNotContainsString('DemoAccountsSeeder', $seeder);
    }
}
