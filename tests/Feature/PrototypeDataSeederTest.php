<?php

namespace Tests\Feature;

use App\Models\DiagnosisCase;
use App\Models\DiagnosisChecklistAnswer;
use App\Models\Recommendation;
use App\Models\User;
use App\Models\UserInvitation;
use Database\Seeders\PrototypeDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Data prototipe untuk demo. Seeder ini aditif dan idempoten: dua kali
 * jalan tidak menggandakan kasus, jawaban, atau rekomendasi, dan data
 * kasus buatan tangan tidak dihapus.
 */
class PrototypeDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_every_symptom_and_recommendation_status(): void
    {
        $this->seed(PrototypeDataSeeder::class);

        $symptoms = DiagnosisCase::query()->get()
            ->flatMap(fn (DiagnosisCase $case) => $case->symptoms)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $this->assertSame(
            collect(config('cases.symptoms'))->sort()->values()->all(),
            $symptoms,
        );

        $statuses = Recommendation::query()->pluck('status')->unique()->sort()->values()->all();

        $this->assertSame(
            collect([
                Recommendation::STATUS_DRAFT,
                Recommendation::STATUS_PENDING,
                Recommendation::STATUS_APPROVED,
                Recommendation::STATUS_SENT,
            ])->sort()->values()->all(),
            $statuses,
        );

        $this->assertSame(2, Recommendation::query()->where('source', Recommendation::SOURCE_AI)->count());
        $this->assertTrue(
            Recommendation::query()->where('status', Recommendation::STATUS_PENDING)->exists(),
            'Dashboard butuh minimal satu rekomendasi pending.',
        );
        $this->assertTrue(
            Recommendation::query()->whereNotNull('review_note')->exists(),
            'Butuh satu contoh rekomendasi yang ditolak.',
        );
    }

    public function test_it_is_idempotent_and_keeps_manual_cases(): void
    {
        $manual = DiagnosisCase::create([
            'location' => 'Kasus Buatan Tangan',
            'symptoms' => ['stain'],
            'status' => DiagnosisCase::STATUS_OPEN,
            'created_by' => User::factory()->create()->id,
        ]);

        $this->seed(PrototypeDataSeeder::class);

        $counts = [
            'cases' => DiagnosisCase::query()->count(),
            'answers' => DiagnosisChecklistAnswer::query()->count(),
            'recommendations' => Recommendation::query()->count(),
            'invitations' => UserInvitation::query()->count(),
        ];

        $this->seed(PrototypeDataSeeder::class);

        $this->assertSame($counts['cases'], DiagnosisCase::query()->count());
        $this->assertSame($counts['answers'], DiagnosisChecklistAnswer::query()->count());
        $this->assertSame($counts['recommendations'], Recommendation::query()->count());
        $this->assertSame($counts['invitations'], UserInvitation::query()->count());
        $this->assertModelExists($manual);
    }

    public function test_completed_case_has_sent_recommendation_and_snapshot(): void
    {
        $this->seed(PrototypeDataSeeder::class);

        $case = DiagnosisCase::query()
            ->where('status', DiagnosisCase::STATUS_COMPLETED)
            ->with('latestRecommendation')
            ->firstOrFail();

        $recommendation = $case->latestRecommendation;

        $this->assertNotNull($recommendation);
        $this->assertSame(Recommendation::STATUS_SENT, $recommendation->status);
        $this->assertNotNull($recommendation->paint_guideline_version_id);
        $this->assertNotNull($recommendation->approved_at);
        $this->assertNotNull($recommendation->sent_at);
        $this->assertNotEmpty($recommendation->checklist_snapshot['answers']);
    }

    public function test_pending_invitation_is_usable(): void
    {
        $this->seed(PrototypeDataSeeder::class);

        $invitation = UserInvitation::query()->whereNull('accepted_at')->firstOrFail();

        $this->get(route('invitations.show', 'prototipe-undangan-2026'))->assertOk();
        $this->assertTrue($invitation->expires_at->isFuture());
        $this->assertSame('inspector', $invitation->role);
    }

    public function test_it_is_not_part_of_the_default_seeder(): void
    {
        $seeder = file_get_contents(database_path('seeders/DatabaseSeeder.php'));

        $this->assertStringNotContainsString('PrototypeDataSeeder', $seeder);
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        (new PrototypeDataSeeder)->run();

        $this->assertSame(0, DiagnosisCase::query()->count());
        $this->assertSame(0, User::query()->count());
    }
}
