<?php

namespace Tests\Feature;

use App\Models\DiagnosisCase;
use App\Models\PaintGuideline;
use App\Models\Recommendation;
use App\Models\User;
use Database\Seeders\DiagnosisChecklistSeeder;
use Database\Seeders\PaintGuidelineSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DiagnosisCaseTest extends TestCase
{
    use RefreshDatabase;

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

        // Klaim teks memakai bahasa Indonesia (label item checklist ganda id/en).
        app()->setLocale('id');

        $this->inspector = User::factory()->create();
        $this->inspector->assignRole('inspector');

        $this->member = User::factory()->create();
        $this->member->assignRole('member');
    }

    private function makeCase(array $attributes = []): DiagnosisCase
    {
        return DiagnosisCase::create(array_merge([
            'location' => 'Gudang A',
            'symptoms' => ['peeling', 'mold'],
            'status' => DiagnosisCase::STATUS_OPEN,
            'created_by' => $this->inspector->id,
        ], $attributes));
    }

    public function test_member_can_view_index_but_cannot_create(): void
    {
        $this->actingAs($this->member)
            ->get(route('cases.index'))
            ->assertOk();

        $this->actingAs($this->member)
            ->get(route('cases.create'))
            ->assertForbidden();

        $this->actingAs($this->member)
            ->post(route('cases.store'), [
                'location' => 'Lokasi',
                'symptoms' => ['peeling'],
            ])
            ->assertForbidden();
    }

    public function test_inspector_creates_case_with_multiple_symptoms(): void
    {
        $response = $this->actingAs($this->inspector)->post(route('cases.store'), [
            'location' => 'Ruang Produksi 2',
            'symptoms' => ['mold', 'peeling'],
            'contractor_phone' => '+6281234567890',
        ]);

        $case = DiagnosisCase::first();

        $this->assertNotNull($case);
        $response->assertRedirect(route('cases.show', $case));
        $this->assertSame(['mold', 'peeling'], $case->symptoms);
        $this->assertSame('+6281234567890', $case->contractor_phone);

        // Detail menampilkan item checklist untuk SEMUA gejala terpilih.
        $this->actingAs($this->inspector)
            ->get(route('cases.show', $case))
            ->assertOk()
            ->assertSee(__('cases.symptoms.mold'))
            ->assertSee(__('cases.symptoms.peeling'))
            ->assertSee('Kelembapan dinding diperiksa (maks. 18%)')
            ->assertSee('Sumber rembes diperbaiki');
    }

    public function test_case_requires_at_least_one_known_symptom(): void
    {
        $this->actingAs($this->inspector)
            ->post(route('cases.store'), ['location' => 'X', 'symptoms' => []])
            ->assertSessionHasErrors('symptoms');

        $this->actingAs($this->inspector)
            ->post(route('cases.store'), ['location' => 'X', 'symptoms' => ['unknown-symptom']])
            ->assertSessionHasErrors('symptoms.0');

        $this->assertSame(0, DiagnosisCase::count());
    }

    public function test_inspector_sees_an_editable_checklist_before_any_recommendation(): void
    {
        $case = $this->makeCase();

        $response = $this->actingAs($this->inspector)->get(route('cases.show', $case));

        $response->assertOk();
        // Regresi: view memakai ability `manage`, bukan `update`.
        $this->assertStringNotContainsString('disabled', (string) $response->getContent());
        $response->assertSee('name="answers['.$case->checklistItems()->first()->id.']"', false);
    }

    public function test_member_sees_a_read_only_checklist(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->member)
            ->get(route('cases.show', $case))
            ->assertOk()
            ->assertSee('disabled', false);
    }

    public function test_form_only_renders_errors_for_fields_that_failed(): void
    {
        $response = $this->actingAs($this->inspector)
            ->from(route('cases.create'))
            ->followingRedirects()
            ->post(route('cases.store'), ['location' => '', 'symptoms' => []]);

        $html = (string) $response->getContent();

        // Field opsional yang lolos validasi tidak boleh merender ikon error kosong.
        $this->assertStringNotContainsString('id="field-contractor-phone-error"', $html);
        $this->assertStringContainsString('id="field-location-error"', $html);
        $this->assertSame(2, substr_count($html, 'class="field__error"'));
    }

    public function test_search_by_location(): void
    {
        $this->makeCase(['location' => 'Gudang Timur']);
        $this->makeCase(['location' => 'Kantor Pusat']);

        $this->actingAs($this->member)
            ->get(route('cases.index', ['q' => 'Timur']))
            ->assertOk()
            ->assertSee('Gudang Timur')
            ->assertDontSee('Kantor Pusat');
    }

    public function test_save_checklist_answers_per_item(): void
    {
        $case = $this->makeCase();
        $items = $case->checklistItems();

        $this->actingAs($this->inspector)->post(route('cases.checklist', $case), [
            'answers' => [
                $items[0]->id => 'yes',
                $items[1]->id => 'no',
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('diagnosis_checklist_answers', [
            'diagnosis_case_id' => $case->id,
            'checklist_item_id' => $items[0]->id,
            'value' => 'yes',
        ]);

        // Simpan ulang mengganti total jawaban (item tak dikirim hilang).
        $this->actingAs($this->inspector)->post(route('cases.checklist', $case), [
            'answers' => [$items[2]->id => 'na'],
        ])->assertRedirect();

        $this->assertSame(1, $case->checklistAnswers()->count());
    }

    public function test_checklist_rejects_unknown_answer_value(): void
    {
        $case = $this->makeCase();
        $items = $case->checklistItems();

        $this->actingAs($this->inspector)->post(route('cases.checklist', $case), [
            'answers' => [$items[0]->id => 'maybe'],
        ])->assertSessionHasErrors('answers.'.$items[0]->id);
    }

    public function test_photo_upload_on_create_and_limits(): void
    {
        Storage::fake('public');

        $this->actingAs($this->inspector)->post(route('cases.store'), [
            'location' => 'Bengkel',
            'symptoms' => ['fading'],
            'photos' => [UploadedFile::fake()->image('a.jpg')],
        ])->assertRedirect();

        $case = DiagnosisCase::firstOrFail();
        $this->assertCount(1, $case->getMedia('photos'));

        // Melebihi jumlah maksimum ditolak.
        $tooMany = collect(range(1, (int) config('cases.max_photos') + 1))
            ->map(fn () => UploadedFile::fake()->image('x.jpg'))
            ->all();

        $this->actingAs($this->inspector)
            ->post(route('cases.store'), [
                'location' => 'Bengkel 2',
                'symptoms' => ['fading'],
                'photos' => $tooMany,
            ])
            ->assertSessionHasErrors('photos');

        // Ukuran melebihi batas aplikasi ditolak.
        $tooBig = UploadedFile::fake()->image('big.jpg', 100, 100)
            ->size((int) config('cases.max_photo_kb') + 1);

        $this->actingAs($this->inspector)
            ->post(route('cases.store'), [
                'location' => 'Bengkel 3',
                'symptoms' => ['fading'],
                'photos' => [$tooBig],
            ])
            ->assertSessionHasErrors('photos.0');

        // Non-gambar ditolak.
        $this->actingAs($this->inspector)
            ->post(route('cases.store'), [
                'location' => 'Bengkel 4',
                'symptoms' => ['fading'],
                'photos' => [UploadedFile::fake()->create('notes.pdf', 10)],
            ])
            ->assertSessionHasErrors('photos.0');
    }

    public function test_member_cannot_save_checklist(): void
    {
        $case = $this->makeCase();

        $this->actingAs($this->member)
            ->post(route('cases.checklist', $case), ['answers' => []])
            ->assertForbidden();
    }

    public function test_checklist_locks_once_recommendation_submitted(): void
    {
        $case = $this->makeCase();
        $items = $case->checklistItems();

        $this->actingAs($this->inspector)->post(route('cases.checklist', $case), [
            'answers' => [$items[0]->id => 'yes'],
        ])->assertRedirect();

        $case->recommendations()->create([
            'paint_guideline_id' => PaintGuideline::firstOrFail()->id,
            'status' => Recommendation::STATUS_PENDING,
            'created_by' => $this->inspector->id,
        ]);

        $this->actingAs($this->inspector)
            ->post(route('cases.checklist', $case), ['answers' => [$items[0]->id => 'no']])
            ->assertForbidden();
    }
}
