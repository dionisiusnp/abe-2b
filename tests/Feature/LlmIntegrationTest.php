<?php

namespace Tests\Feature;

use App\Models\DiagnosisCase;
use App\Models\LlmSetting;
use App\Models\PaintGuideline;
use App\Models\Recommendation;
use App\Models\User;
use Database\Seeders\DiagnosisChecklistSeeder;
use Database\Seeders\PaintGuidelineSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class LlmIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;

    private User $inspector;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            DiagnosisChecklistSeeder::class,
            PaintGuidelineSeeder::class,
        ]);

        $this->superadmin = User::factory()->create();
        $this->superadmin->assignRole('superadmin');

        $this->inspector = User::factory()->create();
        $this->inspector->assignRole('inspector');

        $this->member = User::factory()->create();
        $this->member->assignRole('member');
    }

    private function configureLlm(bool $active = true): LlmSetting
    {
        $setting = LlmSetting::current();
        $setting->fill([
            'provider' => 'openai',
            'mode' => LlmSetting::MODE_CLOUD,
            'base_url' => 'https://api.example.test/v1',
            'model_name' => 'gpt-4o-mini',
            'is_active' => $active,
        ]);
        $setting->storeApiKey('sk-rahasia-1234');
        $setting->save();

        return $setting->refresh();
    }

    private function caseWithAnswer(): DiagnosisCase
    {
        $case = DiagnosisCase::create([
            'location' => 'Gudang Cat Selatan',
            'symptoms' => ['mold'],
            'status' => DiagnosisCase::STATUS_OPEN,
            'created_by' => $this->inspector->id,
        ]);

        $item = $case->checklistItems()->first();

        $this->actingAs($this->inspector)->post(route('cases.checklist', $case), [
            'answers' => [$item->id => 'yes'],
        ])->assertRedirect();

        return $case->fresh();
    }

    public function test_only_superadmin_can_open_llm_settings(): void
    {
        $this->actingAs($this->superadmin)
            ->get(route('settings.llm.edit'))
            ->assertOk()
            ->assertSee(__('settings.llm.title'));

        $this->actingAs($this->inspector)
            ->get(route('settings.llm.edit'))
            ->assertForbidden();

        $this->actingAs($this->member)
            ->get(route('settings.llm.edit'))
            ->assertForbidden();
    }

    public function test_opening_settings_page_does_not_write_a_row(): void
    {
        $this->assertSame(0, LlmSetting::count());

        $this->actingAs($this->superadmin)
            ->get(route('settings.llm.edit'))
            ->assertOk()
            ->assertSee(__('settings.llm.status_never'));

        $this->assertSame(0, LlmSetting::count());
    }

    public function test_api_key_is_encrypted_and_never_shown_in_full(): void
    {
        $this->actingAs($this->superadmin)->patch(route('settings.llm.update'), [
            'provider' => 'openai',
            'base_url' => 'https://api.example.test/v1',
            'model_name' => 'gpt-4o-mini',
            'api_key' => 'sk-sangat-rahasia-9876',
            'is_active' => '1',
        ])->assertRedirect(route('settings.llm.edit'));

        $setting = LlmSetting::current();

        $raw = DB::table('llm_settings')->where('id', $setting->id)->value('api_key');
        $this->assertStringNotContainsString('sk-sangat-rahasia-9876', (string) $raw);

        $this->assertSame('sk-sangat-rahasia-9876', $setting->apiKeyOrNull());
        $this->assertSame('••••••••9876', $setting->maskedApiKey());
        $this->assertTrue($setting->isAvailable());

        $this->actingAs($this->superadmin)
            ->get(route('settings.llm.edit'))
            ->assertOk()
            ->assertDontSee('sk-sangat-rahasia-9876')
            ->assertSee('••••••••9876');
    }

    public function test_settings_change_is_written_to_the_audit_log(): void
    {
        $this->actingAs($this->superadmin)->patch(route('settings.llm.update'), [
            'provider' => 'openai',
            'base_url' => 'https://api.example.test/v1',
            'model_name' => 'gpt-4o-mini',
            'api_key' => 'sk-uji-0001',
            'is_active' => '1',
        ])->assertRedirect();

        $activity = Activity::query()->where('description', 'settings.llm.updated')->latest('id')->first();

        $this->assertNotNull($activity);
        $this->assertSame($this->superadmin->id, $activity->causer_id);
        $this->assertStringNotContainsString('sk-uji-0001', $activity->properties->toJson());
    }

    public function test_test_connection_records_success(): void
    {
        $this->configureLlm();

        Http::fake([
            'api.example.test/*' => Http::response([
                'choices' => [['message' => ['content' => 'OK']]],
            ]),
        ]);

        $this->actingAs($this->superadmin)
            ->post(route('settings.llm.test'))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $setting = LlmSetting::current();
        $this->assertTrue($setting->last_test_ok);
        $this->assertNotNull($setting->last_tested_at);

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/chat/completions')
            && $request->hasHeader('Authorization', 'Bearer sk-rahasia-1234'));
    }

    public function test_test_connection_reports_invalid_key_without_500(): void
    {
        $this->configureLlm();

        Http::fake(['api.example.test/*' => Http::response(['error' => 'bad key'], 401)]);

        $this->actingAs($this->superadmin)
            ->post(route('settings.llm.test'))
            ->assertRedirect()
            ->assertSessionHasErrors('llm');

        $setting = LlmSetting::current();
        $this->assertFalse($setting->last_test_ok);
        $this->assertSame('invalid_key', $setting->last_test_message);
    }

    public function test_test_connection_reports_timeout(): void
    {
        $this->configureLlm();

        Http::fake(function () {
            throw new ConnectionException('cURL error 28: Operation timed out');
        });

        $this->actingAs($this->superadmin)
            ->post(route('settings.llm.test'))
            ->assertRedirect()
            ->assertSessionHasErrors('llm');

        $this->assertSame('timeout', LlmSetting::current()->last_test_message);
    }

    public function test_test_connection_without_key_is_rejected_clearly(): void
    {
        Http::fake();

        $this->actingAs($this->superadmin)
            ->post(route('settings.llm.test'))
            ->assertRedirect()
            ->assertSessionHasErrors(['llm' => __('settings.llm.errors.key_missing')]);

        Http::assertNothingSent();
    }

    public function test_ai_suggestion_creates_a_draft_with_source_ai(): void
    {
        $this->configureLlm();
        $case = $this->caseWithAnswer();

        Http::fake([
            'api.example.test/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'guideline_slug' => 'moisture-mold-control',
                            'notes' => 'Perbaiki sumber rembes lalu keringkan dinding minimal 7 hari.',
                            'reason' => 'Jamur pada dinding lembap.',
                        ]),
                    ],
                ]],
            ]),
        ]);

        $this->actingAs($this->inspector)
            ->post(route('recommendations.ai', $case))
            ->assertRedirect(route('cases.show', $case));

        $recommendation = $case->latestRecommendation()->firstOrFail();

        $this->assertSame(Recommendation::STATUS_DRAFT, $recommendation->status);
        $this->assertSame(Recommendation::SOURCE_AI, $recommendation->source);
        $this->assertSame(
            PaintGuideline::where('slug', 'moisture-mold-control')->value('id'),
            $recommendation->paint_guideline_id,
        );
        $this->assertStringContainsString('keringkan dinding', (string) $recommendation->notes);
        $this->assertNotNull(Activity::query()->where('description', 'cases.ai.suggested')->first());

        // Gate Fase 2 tetap berlaku: hasil AI belum boleh dikirim.
        $this->actingAs($this->inspector)
            ->post(route('recommendations.send', [$case, $recommendation]), ['_confirmed' => '1'])
            ->assertForbidden();
    }

    public function test_ai_result_still_needs_admin_approval_before_sending(): void
    {
        $this->configureLlm();
        $case = $this->caseWithAnswer();

        Http::fake([
            'api.example.test/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => '{"guideline_slug":"peeling-prevention","notes":"Kikis lalu primer.","reason":"-" }',
                    ],
                ]],
            ]),
        ]);

        $this->actingAs($this->inspector)->post(route('recommendations.ai', $case))->assertRedirect();
        $rec = $case->latestRecommendation()->firstOrFail();

        $this->actingAs($this->inspector)->post(route('recommendations.submit', [$case, $rec]), ['_confirmed' => '1'])->assertRedirect();
        $this->assertSame(Recommendation::STATUS_PENDING, $rec->refresh()->status);

        $admin = User::factory()->create();
        $admin->assignRole('admin_teknis');

        $this->actingAs($admin)
            ->post(route('recommendations.send', [$case, $rec]), ['_confirmed' => '1'])
            ->assertForbidden();

        $this->actingAs($admin)->post(route('recommendations.approve', [$case, $rec]), ['_confirmed' => '1'])->assertRedirect();
        $this->assertSame(Recommendation::STATUS_APPROVED, $rec->refresh()->status);
    }

    public function test_ai_button_is_hidden_when_option_is_off_and_request_is_rejected(): void
    {
        $case = $this->caseWithAnswer();

        $this->actingAs($this->inspector)
            ->get(route('cases.show', $case))
            ->assertOk()
            ->assertDontSee(__('cases.ai.action'));

        $this->actingAs($this->inspector)
            ->post(route('recommendations.ai', $case))
            ->assertRedirect()
            ->assertSessionHasErrors('ai');

        $this->assertSame(0, Recommendation::count());
    }

    public function test_ai_button_appears_when_option_is_ready(): void
    {
        $this->configureLlm();
        $case = $this->caseWithAnswer();

        $this->actingAs($this->inspector)
            ->get(route('cases.show', $case))
            ->assertOk()
            ->assertSee(__('cases.ai.action'));
    }

    public function test_unparseable_ai_reply_returns_a_clear_error(): void
    {
        $this->configureLlm();
        $case = $this->caseWithAnswer();

        Http::fake([
            'api.example.test/*' => Http::response([
                'choices' => [['message' => ['content' => 'Maaf, saya tidak bisa membantu.']]],
            ]),
        ]);

        $this->actingAs($this->inspector)
            ->post(route('recommendations.ai', $case))
            ->assertRedirect()
            ->assertSessionHasErrors(['ai' => __('cases.ai.failed', [
                'reason' => __('settings.llm.reasons.invalid_response'),
            ])]);

        $this->assertSame(0, Recommendation::count());
    }

    public function test_llm_failure_keeps_manual_flow_working(): void
    {
        $this->configureLlm();
        $case = $this->caseWithAnswer();

        Http::fake(function () {
            throw new ConnectionException('cURL error 28: Operation timed out');
        });

        $this->actingAs($this->inspector)
            ->post(route('recommendations.ai', $case))
            ->assertRedirect()
            ->assertSessionHasErrors(['ai' => __('cases.ai.failed', ['reason' => __('settings.llm.reasons.timeout')])]);

        $this->assertSame(0, Recommendation::count());

        // Jalur manual tetap berfungsi penuh setelah AI gagal.
        $this->actingAs($this->inspector)->post(route('recommendations.store', $case), [
            'paint_guideline_id' => PaintGuideline::firstOrFail()->id,
            'notes' => 'Rekomendasi manual.',
        ])->assertRedirect(route('cases.show', $case));

        $this->assertSame(Recommendation::SOURCE_MANUAL, $case->latestRecommendation->source);
    }

    public function test_unreadable_key_is_treated_as_not_configured(): void
    {
        $this->configureLlm();

        // Simulasi APP_KEY berubah: nilai terenkripsi lama tidak bisa dibaca.
        DB::table('llm_settings')->update(['api_key' => 'bukan-payload-enkripsi']);

        $setting = LlmSetting::current();

        $this->assertNull($setting->apiKeyOrNull());
        $this->assertFalse($setting->hasUsableApiKey());
        $this->assertFalse($setting->isAvailable());
        $this->assertSame('missing_key', $setting->unavailableReason());

        $this->actingAs($this->superadmin)
            ->get(route('settings.llm.edit'))
            ->assertOk()
            ->assertSee(__('settings.llm.field_api_key_unreadable'));
    }

    public function test_member_cannot_trigger_ai_analysis(): void
    {
        $this->configureLlm();
        $case = $this->caseWithAnswer();
        Http::fake();

        $this->actingAs($this->member)
            ->post(route('recommendations.ai', $case))
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_ai_rejects_case_with_empty_checklist(): void
    {
        $this->configureLlm();

        $case = DiagnosisCase::create([
            'location' => 'Proyek Tanpa Checklist',
            'symptoms' => ['peeling'],
            'status' => DiagnosisCase::STATUS_OPEN,
            'created_by' => $this->inspector->id,
        ]);

        Http::fake();

        $this->actingAs($this->inspector)
            ->post(route('recommendations.ai', $case))
            ->assertRedirect()
            ->assertSessionHasErrors(['ai' => __('cases.ai.checklist_required')]);

        Http::assertNothingSent();
    }

    public function test_ai_does_not_duplicate_an_active_draft(): void
    {
        $this->configureLlm();
        $case = $this->caseWithAnswer();

        Recommendation::create([
            'diagnosis_case_id' => $case->id,
            'paint_guideline_id' => PaintGuideline::firstOrFail()->id,
            'status' => Recommendation::STATUS_DRAFT,
            'created_by' => $this->inspector->id,
        ]);

        Http::fake();

        $this->actingAs($this->inspector)
            ->post(route('recommendations.ai', $case))
            ->assertRedirect()
            ->assertSessionHasErrors(['ai' => __('cases.errors.rec_locked')]);

        Http::assertNothingSent();
        $this->assertSame(1, Recommendation::count());
    }
}
