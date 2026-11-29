<?php

namespace Tests\Feature;

use App\Models\LlmSetting;
use App\Models\User;
use App\Support\Guides;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Panduan pengguna (Section 13): topik terfilter di server, isi Markdown
 * dirender aman, dan topik tanpa hak dijawab 404.
 */
class GuideTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superadmin = User::factory()->create([
            'help_button_visible' => true,
            'email_verified_at' => now(),
        ]);
        $this->superadmin->assignRole('superadmin');

        $this->member = User::factory()->create([
            'help_button_visible' => true,
            'email_verified_at' => now(),
        ]);
        $this->member->assignRole('member');
    }

    public function test_guide_page_lists_only_permitted_topics(): void
    {
        $response = $this->actingAs($this->member)->get(route('guides.index'));

        $response->assertOk();
        $response->assertSee(__('guides.topics.memulai'));
        $response->assertSee(__('guides.topics.diagnosis-kasus'));
        $response->assertDontSee(__('guides.topics.pengguna'));
        $response->assertDontSee(__('guides.topics.maintenance'));
    }

    public function test_superadmin_sees_administration_topics(): void
    {
        $response = $this->actingAs($this->superadmin)->get(route('guides.index'));

        $response->assertOk();
        $response->assertSee(__('guides.topics.pengguna'));
        $response->assertSee(__('guides.topics.audit-log'));
        $response->assertSee(__('guides.topics.maintenance'));
    }

    public function test_topic_without_permission_returns_not_found(): void
    {
        $this->actingAs($this->member)
            ->get(route('guides.show', ['key' => 'pengguna']))
            ->assertNotFound();
    }

    public function test_topic_payload_is_served_as_json_for_the_modal(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->getJson(route('guides.index', ['format' => 'json']));

        $response->assertOk()
            ->assertJsonPath('topics.0.key', 'memulai')
            ->assertJsonStructure([
                'topics' => [['key', 'title', 'group', 'group_key', 'keywords', 'fallback', 'url']],
                'groups',
            ]);
    }

    public function test_topic_json_contains_rendered_markdown(): void
    {
        $response = $this->actingAs($this->member)
            ->getJson(route('guides.show', ['key' => 'diagnosis-kasus']));

        $response->assertOk()
            ->assertJsonPath('key', 'diagnosis-kasus');
        $this->assertStringContainsString('<h1', (string) $response->json('html'));
        $this->assertStringContainsString('<ol', (string) $response->json('html'));
    }

    public function test_guide_topic_links_are_rewritten_to_panel_urls(): void
    {
        $html = (string) Guides::content('memulai');

        $this->assertStringContainsString(route('guides.show', ['key' => 'akun-keamanan']), $html);
        $this->assertStringNotContainsString('guide:', $html);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('guides.index'))->assertRedirect(route('login'));
    }

    public function test_llm_topic_is_hidden_while_ai_is_inactive(): void
    {
        LlmSetting::query()->create([
            'provider' => 'openai',
            'mode' => 'cloud',
            'base_url' => 'https://api.openai.com/v1',
            'model_name' => 'gpt-4o-mini',
            'is_active' => false,
        ]);

        $this->actingAs($this->superadmin)
            ->get(route('guides.index'))
            ->assertOk()
            ->assertDontSee(__('guides.topics.integrasi-llm'));
    }

    public function test_help_button_is_hidden_when_the_user_turns_it_off(): void
    {
        $this->member->forceFill(['help_button_visible' => false])->save();

        $this->actingAs($this->member)
            ->get(route('panel'))
            ->assertOk()
            ->assertDontSee('data-help-trigger', false);
    }

    public function test_help_button_is_rendered_by_default(): void
    {
        $this->actingAs($this->member)
            ->get(route('panel'))
            ->assertOk()
            ->assertSee('data-help-trigger', false);
    }

    public function test_route_mapping_selects_the_matching_topic(): void
    {
        $this->assertSame(
            'rekomendasi-sistem-cat',
            Guides::forRoute('recommendations.update', $this->member),
        );

        $this->assertSame(
            'diagnosis-kasus',
            Guides::forRoute('cases.show', $this->member),
        );

        $this->assertNull(Guides::forRoute('unknown.route', $this->member));
    }

    public function test_locale_switches_the_guide_content(): void
    {
        $this->member->forceFill(['locale' => 'en'])->save();

        $response = $this->actingAs($this->member->fresh())
            ->get(route('guides.show', ['key' => 'diagnosis-kasus']));

        $response->assertOk();
        $response->assertSee('Diagnosing a case in the field', false);
        $response->assertDontSee('Diagnosis kasus di lapangan', false);
    }

    public function test_panel_renders_the_help_widget_without_loading_topics(): void
    {
        $response = $this->actingAs($this->member)->get(route('panel'));

        $response->assertOk();
        $response->assertSee('data-help-trigger', false);
        $response->assertSee('help-modal', false);
        // Atribut Alpine tetap sah: @js menghasilkan JSON.parse('…') tanpa kutip ganda.
        $response->assertSee('x-data="helpWidget(', false);
        $response->assertDontSee('x-data="helpWidget({"', false);
        // Tombol tidak memuat isi panduan saat halaman dimuat (Section 13.2).
        $response->assertDontSee('data-help-topic-list', false);
    }
}
