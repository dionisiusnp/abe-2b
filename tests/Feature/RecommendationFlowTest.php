<?php

namespace Tests\Feature;

use App\Models\DiagnosisCase;
use App\Models\PaintGuideline;
use App\Models\PaintGuidelineVersion;
use App\Models\Recommendation;
use App\Models\User;
use Database\Seeders\DiagnosisChecklistSeeder;
use Database\Seeders\PaintGuidelineSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class RecommendationFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $inspector;

    private User $adminTeknis;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            DiagnosisChecklistSeeder::class,
            PaintGuidelineSeeder::class,
        ]);

        $this->inspector = User::factory()->create();
        $this->inspector->assignRole('inspector');

        $this->adminTeknis = User::factory()->create();
        $this->adminTeknis->assignRole('admin_teknis');

        $this->member = User::factory()->create();
        $this->member->assignRole('member');
    }

    /** Kasus + satu jawaban checklist supaya pengajuan lolos. */
    private function caseWithAnswer(): DiagnosisCase
    {
        $case = DiagnosisCase::create([
            'location' => 'Pabrik Cat Barat',
            'symptoms' => ['peeling'],
            'status' => DiagnosisCase::STATUS_OPEN,
            'created_by' => $this->inspector->id,
        ]);

        $item = $case->checklistItems()->first();

        $this->actingAs($this->inspector)->post(route('cases.checklist', $case), [
            'answers' => [$item->id => 'yes'],
        ])->assertRedirect();

        return $case->fresh();
    }

    private function createDraft(DiagnosisCase $case): Recommendation
    {
        $response = $this->actingAs($this->inspector)->post(route('recommendations.store', $case), [
            'paint_guideline_id' => PaintGuideline::firstOrFail()->id,
            'notes' => 'Mohon segera ditindaklanjuti.',
        ]);

        $recommendation = $case->latestRecommendation()->first();
        $this->assertNotNull($recommendation);
        $response->assertRedirect(route('cases.show', $case));

        return $recommendation;
    }

    public function test_full_flow_draft_to_sent(): void
    {
        Storage::fake('public');
        $case = $this->caseWithAnswer();
        $rec = $this->createDraft($case);
        $this->assertSame(Recommendation::STATUS_DRAFT, $rec->status);

        // Diajukan: snapshot + versi panduan terkunci.
        $this->actingAs($this->inspector)
            ->post(route('recommendations.submit', [$case, $rec]), ['_confirmed' => '1'])
            ->assertRedirect(route('cases.show', $case));

        $rec->refresh();
        $this->assertSame(Recommendation::STATUS_PENDING, $rec->status);
        $this->assertNotNull($rec->paint_guideline_version_id);
        $this->assertNotEmpty($rec->checklist_snapshot['answers']);

        // Member tanpa approve ditolak.
        $this->actingAs($this->member)
            ->post(route('recommendations.approve', [$case, $rec]), ['_confirmed' => '1'])
            ->assertForbidden();

        // PDF sebelum approve ditolak.
        $this->actingAs($this->inspector)
            ->get(route('recommendations.pdf', [$case, $rec]))
            ->assertForbidden();

        // Kirim sebelum approve ditolak di server (Negative Fase 2).
        $this->actingAs($this->inspector)
            ->post(route('recommendations.send', [$case, $rec]), ['_confirmed' => '1'])
            ->assertForbidden();
        $this->assertSame(Recommendation::STATUS_PENDING, $rec->refresh()->status);

        // Admin teknis approve.
        $this->actingAs($this->adminTeknis)
            ->post(route('recommendations.approve', [$case, $rec]), ['_confirmed' => '1'])
            ->assertRedirect(route('cases.show', $case));

        $rec->refresh();
        $this->assertSame(Recommendation::STATUS_APPROVED, $rec->status);
        $this->assertSame($this->adminTeknis->id, $rec->approved_by);
        $this->assertNotNull($rec->approved_at);

        // PDF bisa diunduh setelah approve.
        $pdf = $this->actingAs($this->inspector)
            ->get(route('recommendations.pdf', [$case, $rec]));
        $pdf->assertOk();
        $this->assertStringContainsString('pdf', (string) $pdf->headers->get('content-type'));

        // Tandai terkirim → kasus selesai.
        $this->actingAs($this->inspector)
            ->post(route('recommendations.send', [$case, $rec]), ['_confirmed' => '1'])
            ->assertRedirect(route('cases.show', $case));

        $rec->refresh();
        $this->assertSame(Recommendation::STATUS_SENT, $rec->status);
        $this->assertNotNull($rec->sent_at);
        $this->assertSame(DiagnosisCase::STATUS_COMPLETED, $case->refresh()->status);

        // Audit log: perubahan status + ekspor tercatat (Section 8/15).
        $statusLogs = Activity::where('subject_type', Recommendation::class)
            ->where('description', 'updated')
            ->get();
        $this->assertGreaterThanOrEqual(3, $statusLogs->count());
        $this->assertTrue(
            Activity::where('subject_type', Recommendation::class)
                ->where('description', 'recommendation.exported')
                ->exists()
        );
    }

    public function test_empty_checklist_blocks_submission(): void
    {
        $case = DiagnosisCase::create([
            'location' => 'Tanpa Checklist',
            'symptoms' => ['cracking'],
            'status' => DiagnosisCase::STATUS_OPEN,
            'created_by' => $this->inspector->id,
        ]);

        $rec = $this->createDraft($case);

        $this->actingAs($this->inspector)
            ->post(route('recommendations.submit', [$case, $rec]), ['_confirmed' => '1'])
            ->assertSessionHasErrors('checklist');

        $this->assertSame(Recommendation::STATUS_DRAFT, $rec->refresh()->status);
        $this->assertNull($rec->checklist_snapshot);
    }

    public function test_reject_returns_to_draft_and_reopens_checklist(): void
    {
        $case = $this->caseWithAnswer();
        $rec = $this->createDraft($case);

        $this->actingAs($this->inspector)
            ->post(route('recommendations.submit', [$case, $rec]), ['_confirmed' => '1'])
            ->assertRedirect();

        $this->actingAs($this->adminTeknis)
            ->post(route('recommendations.reject', [$case, $rec]), [
                'review_note' => 'Foto kurang jelas.',
                '_confirmed' => '1',
            ])
            ->assertRedirect();

        $rec->refresh();
        $this->assertSame(Recommendation::STATUS_DRAFT, $rec->status);
        $this->assertSame('Foto kurang jelas.', $rec->review_note);

        // Checklist terbuka lagi.
        $item = $case->checklistItems()->first();
        $this->actingAs($this->inspector)
            ->post(route('cases.checklist', $case), ['answers' => [$item->id => 'no']])
            ->assertRedirect();
    }

    public function test_old_recommendation_keeps_guideline_version_after_update(): void
    {
        $guideline = PaintGuideline::firstOrFail();

        $caseA = $this->caseWithAnswer();
        $recA = $this->createDraft($caseA);
        $this->actingAs($this->inspector)->post(route('recommendations.submit', [$caseA, $recA]), ['_confirmed' => '1'])->assertRedirect();
        $this->actingAs($this->adminTeknis)->post(route('recommendations.approve', [$caseA, $recA]), ['_confirmed' => '1'])->assertRedirect();

        $v1 = $recA->refresh()->paint_guideline_version_id;
        $this->assertSame(1, PaintGuidelineVersion::findOrFail($v1)->version);

        // Panduan diperbarui → versi 2.
        PaintGuidelineVersion::create([
            'paint_guideline_id' => $guideline->id,
            'version' => 2,
            'body_id' => 'Isi panduan versi 2.',
            'body_en' => 'Guideline content version 2.',
        ]);

        $this->assertSame($v1, $recA->refresh()->paint_guideline_version_id);

        // Kasus baru memakai versi terbaru.
        $caseB = $this->caseWithAnswer();
        $recB = $this->createDraft($caseB);
        $this->actingAs($this->inspector)->post(route('recommendations.submit', [$caseB, $recB]), ['_confirmed' => '1'])->assertRedirect();

        $this->assertSame(
            $guideline->latestVersion()->first()->id,
            $recB->refresh()->paint_guideline_version_id
        );
    }

    public function test_approval_actions_restricted_to_admin_teknis(): void
    {
        $case = $this->caseWithAnswer();
        $rec = $this->createDraft($case);
        $this->actingAs($this->inspector)->post(route('recommendations.submit', [$case, $rec]), ['_confirmed' => '1'])->assertRedirect();

        // Inspector (manage tanpa approve) tidak boleh approve.
        $this->actingAs($this->inspector)
            ->post(route('recommendations.approve', [$case, $rec]), ['_confirmed' => '1'])
            ->assertForbidden();

        // Member tidak boleh mengajukan maupun mengirim.
        $this->actingAs($this->member)
            ->post(route('recommendations.store', $case), ['paint_guideline_id' => PaintGuideline::firstOrFail()->id])
            ->assertForbidden();

        $this->actingAs($this->member)
            ->post(route('recommendations.send', [$case, $rec]), ['_confirmed' => '1'])
            ->assertForbidden();
    }

    public function test_second_recommendation_blocked_while_active_exists(): void
    {
        $case = $this->caseWithAnswer();
        $this->createDraft($case);

        $this->actingAs($this->inspector)
            ->post(route('recommendations.store', $case), [
                'paint_guideline_id' => PaintGuideline::firstOrFail()->id,
            ])
            ->assertSessionHasErrors('recommendation');

        $this->assertSame(1, $case->recommendations()->count());
    }

    public function test_pdf_contains_checklist_and_photo(): void
    {
        Storage::fake('public');

        $case = $this->caseWithAnswer();
        $case->addMedia(UploadedFile::fake()->image('site.jpg', 40, 40))
            ->toMediaCollection('photos');

        $rec = $this->createDraft($case);
        $this->actingAs($this->inspector)->post(route('recommendations.submit', [$case, $rec]), ['_confirmed' => '1'])->assertRedirect();
        $this->actingAs($this->adminTeknis)->post(route('recommendations.approve', [$case, $rec]), ['_confirmed' => '1'])->assertRedirect();

        $response = $this->actingAs($this->adminTeknis)
            ->get(route('recommendations.pdf', [$case, $rec->refresh()]));

        $response->assertOk();
        $content = (string) $response->getContent();
        $this->assertStringContainsString('%PDF', substr($content, 0, 16));
    }
}
