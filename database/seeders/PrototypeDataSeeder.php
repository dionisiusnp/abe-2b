<?php

namespace Database\Seeders;

use App\Models\DiagnosisCase;
use App\Models\DiagnosisChecklistAnswer;
use App\Models\PaintGuideline;
use App\Models\Recommendation;
use App\Models\User;
use App\Models\UserInvitation;
use App\Support\Settings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Spatie\Permission\PermissionRegistrar;

/**
 * Data prototipe statis untuk keperluan demo dan pengembangan UI.
 *
 * Seeder ini **tidak dipanggil** oleh `DatabaseSeeder` karena produksi
 * tidak boleh berisi data contoh. Jalankan manual di mesin pengembang:
 *
 *     php artisan db:seed --class=PrototypeDataSeeder
 *
 * Sifat: idempoten dan aditif. Baris dicari dengan kunci alami
 * (`location` + `created_by`, `diagnosis_case_id` + `checklist_item_id`)
 * sehingga menjalankan seeder dua kali tidak menggandakan data dan tidak
 * menghapus kasus buatan tangan. Rekomendasi hanya dibuat bila kasus
 * belum punya rekomendasi sama sekali.
 *
 * Isi: sepuluh kasus yang mewakili kedelapan gejala dan seluruh status
 * rekomendasi (draft, pending_approval, approved, sent, plus satu draft
 * hasil penolakan dengan catatan review), satu undangan yang masih
 * menggantung, dan tanpa foto (tidak ada berkas biner di repo).
 */
class PrototypeDataSeeder extends Seeder
{
    private const INVITATION_TOKEN = 'prototipe-undangan-2026';

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('PrototypeDataSeeder menolak berjalan di produksi.');

            return;
        }

        $this->call([
            RolesAndPermissionsSeeder::class,
            SuperadminSeeder::class,
            DemoAccountsSeeder::class,
            DiagnosisChecklistSeeder::class,
            PaintGuidelineSeeder::class,
        ]);

        $inspector = User::query()->where('email', 'inspector@example.test')->firstOrFail();
        $adminTeknis = User::query()->where('email', 'admin.teknis@example.test')->firstOrFail();

        $created = 0;

        foreach ($this->cases() as $data) {
            if ($this->seedCase($data, $inspector, $adminTeknis)) {
                $created++;
            }
        }

        $this->seedPendingInvitation($inspector);
        $this->flushCaches();

        $this->command?->info(sprintf(
            'Data prototipe siap: %d kasus baru dari %d data (kasus total: %d, rekomendasi total: %d).',
            $created,
            count($this->cases()),
            DiagnosisCase::query()->count(),
            Recommendation::query()->count(),
        ));
        $this->command?->line('Undangan contoh: '.route('invitations.show', self::INVITATION_TOKEN));
    }

    /**
     * Definisi kasus prototipe. `days_ago` menentukan waktu dibuat agar
     * daftar kasus tampil tersebar, bukan seragam hari ini.
     *
     * @return array<int, array{
     *     location: string,
     *     symptoms: array<int, string>,
     *     contractor_phone: ?string,
     *     case_status: string,
     *     days_ago: int,
     *     answers: string,
     *     recommendation: ?array<string, mixed>
     * }>
     */
    private function cases(): array
    {
        return [
            [
                'location' => 'Gedung Kantor Pusat — Sayap Timur',
                'symptoms' => ['peeling', 'mold'],
                'contractor_phone' => '+6281234567801',
                'case_status' => DiagnosisCase::STATUS_COMPLETED,
                'days_ago' => 96,
                'answers' => 'all_yes',
                'recommendation' => [
                    'status' => Recommendation::STATUS_SENT,
                    'source' => Recommendation::SOURCE_MANUAL,
                    'guideline' => 'peeling-prevention',
                    'notes' => 'Rembesan plafon sudah diperbaiki. Cat ulang dua lapis setelah dinding kering.',
                    'created_by' => 'inspector',
                    'approved_by' => 'admin_teknis',
                    'sent_by' => 'admin_teknis',
                ],
            ],
            [
                'location' => 'Villa Bukit Mas — Dinding Kamar Utama',
                'symptoms' => ['cracking'],
                'contractor_phone' => '+6281234567802',
                'case_status' => DiagnosisCase::STATUS_OPEN,
                'days_ago' => 54,
                'answers' => 'all_yes',
                'recommendation' => [
                    'status' => Recommendation::STATUS_APPROVED,
                    'source' => Recommendation::SOURCE_MANUAL,
                    'guideline' => 'peeling-prevention',
                    'notes' => 'Retak rambut pada sambungan dinding. Tunggu keputusan tukang sebelum dikirim.',
                    'created_by' => 'inspector',
                    'approved_by' => 'admin_teknis',
                ],
            ],
            [
                'location' => 'Pabrik Kemasan — Gudang Bahan Baku',
                'symptoms' => ['bubbling', 'chalking'],
                'contractor_phone' => '+6281234567803',
                'case_status' => DiagnosisCase::STATUS_OPEN,
                'days_ago' => 21,
                'answers' => 'mixed',
                'recommendation' => [
                    'status' => Recommendation::STATUS_PENDING,
                    'source' => Recommendation::SOURCE_MANUAL,
                    'guideline' => 'moisture-mold-control',
                    'notes' => 'Gelembung muncul setelah hujan deras. Periksa kelembapan sebelum aplikasi ulang.',
                    'created_by' => 'inspector',
                ],
            ],
            [
                'location' => 'Ruko Pahlawan 21 — Fasad Depan',
                'symptoms' => ['fading'],
                'contractor_phone' => '+6281234567804',
                'case_status' => DiagnosisCase::STATUS_OPEN,
                'days_ago' => 12,
                'answers' => 'mixed',
                'recommendation' => [
                    'status' => Recommendation::STATUS_PENDING,
                    'source' => Recommendation::SOURCE_AI,
                    'guideline' => 'peeling-prevention',
                    'notes' => 'Warna fasad pudar merata sejak musim kemarau. Usulan AI, menunggu persetujuan admin teknis.',
                    'created_by' => 'inspector',
                ],
            ],
            [
                'location' => 'SDN Sukamaju — Ruang Kelas 3',
                'symptoms' => ['stain'],
                'contractor_phone' => '+6281234567805',
                'case_status' => DiagnosisCase::STATUS_OPEN,
                'days_ago' => 6,
                'answers' => 'mostly_yes',
                'recommendation' => [
                    'status' => Recommendation::STATUS_DRAFT,
                    'source' => Recommendation::SOURCE_MANUAL,
                    'guideline' => 'moisture-mold-control',
                    'notes' => 'Noda air pada dinding belakang kelas. Draft, belum diajukan.',
                    'created_by' => 'inspector',
                ],
            ],
            [
                'location' => 'Gedung Serbaguna — Plafon Aula',
                'symptoms' => ['wrinkling'],
                'contractor_phone' => null,
                'case_status' => DiagnosisCase::STATUS_OPEN,
                'days_ago' => 3,
                'answers' => 'mixed',
                'recommendation' => [
                    'status' => Recommendation::STATUS_DRAFT,
                    'source' => Recommendation::SOURCE_AI,
                    'guideline' => 'peeling-prevention',
                    'notes' => 'Keriput pada plafon area panggung. Usulan AI belum ditinjau.',
                    'created_by' => 'inspector',
                ],
            ],
            [
                'location' => 'Masjid Al-Ikhlas — Dinding Sisi Utara',
                'symptoms' => ['mold'],
                'contractor_phone' => '+6281234567807',
                'case_status' => DiagnosisCase::STATUS_OPEN,
                'days_ago' => 34,
                'answers' => 'mostly_yes',
                'recommendation' => [
                    'status' => Recommendation::STATUS_DRAFT,
                    'source' => Recommendation::SOURCE_MANUAL,
                    'guideline' => 'moisture-mold-control',
                    'notes' => 'Jamur kambuh setelah musim hujan. Perlu pengecekan sumber rembes.',
                    'review_note' => 'Lengkapi hasil pemeriksaan kelembapan dinding sebelum diajukan ulang.',
                    'created_by' => 'inspector',
                    'rejected' => true,
                ],
            ],
            [
                'location' => 'Klinik Sehat Bersama — Ruang Tunggu',
                'symptoms' => ['peeling', 'cracking', 'fading'],
                'contractor_phone' => '+6281234567808',
                'case_status' => DiagnosisCase::STATUS_OPEN,
                'days_ago' => 1,
                'answers' => 'mixed',
                'recommendation' => null,
            ],
            [
                'location' => 'Apartemen Green Park Unit 12B — Kamar Mandi',
                'symptoms' => ['bubbling', 'wrinkling', 'mold'],
                'contractor_phone' => null,
                'case_status' => DiagnosisCase::STATUS_OPEN,
                'days_ago' => 0,
                'answers' => 'none',
                'recommendation' => null,
            ],
            [
                'location' => 'Gudang Distribusi — Dinding Selatan',
                'symptoms' => ['peeling', 'cracking', 'fading', 'chalking', 'bubbling', 'wrinkling', 'mold', 'stain'],
                'contractor_phone' => '+6281234567810',
                'case_status' => DiagnosisCase::STATUS_OPEN,
                'days_ago' => 5,
                'answers' => 'all_na',
                'recommendation' => null,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return bool true bila kasus benar-benar baru dibuat
     */
    private function seedCase(array $data, User $inspector, User $adminTeknis): bool
    {
        $case = DiagnosisCase::query()->firstOrCreate(
            ['location' => $data['location'], 'created_by' => $inspector->getKey()],
            [
                'symptoms' => $data['symptoms'],
                'status' => $data['case_status'],
                'contractor_phone' => $data['contractor_phone'],
            ],
        );

        $created = $case->wasRecentlyCreated;
        $createdAt = Carbon::now()->subDays($data['days_ago'])->setTime(9, 15);

        if ($created) {
            $case->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
        }

        $this->seedAnswers($case, $data['answers'], $inspector);

        if ($data['recommendation'] !== null) {
            $this->seedRecommendation($case, $data['recommendation'], $inspector, $adminTeknis, $createdAt);
        }

        return $created;
    }

    private function seedAnswers(DiagnosisCase $case, string $pattern, User $inspector): void
    {
        $values = $this->answerValues($pattern);

        if ($values === []) {
            return;
        }

        foreach ($case->checklistItems() as $index => $item) {
            $answer = DiagnosisChecklistAnswer::withTrashed()->firstOrNew([
                'diagnosis_case_id' => $case->getKey(),
                'checklist_item_id' => $item->getKey(),
            ]);

            // Baris lama bisa tersisa ter-soft-delete; unique (case, item)
            // membuat insert baru gagal, jadi baris itu dipulihkan saja.
            $answer->forceFill([
                'value' => $values[$index % count($values)],
                'answered_by' => $inspector->getKey(),
                'deleted_at' => null,
            ])->save();
        }
    }

    /** @return array<int, string> */
    private function answerValues(string $pattern): array
    {
        return match ($pattern) {
            'all_yes' => ['yes'],
            'mostly_yes' => ['yes', 'yes', 'yes', 'na'],
            'mixed' => ['yes', 'no', 'yes', 'na'],
            'all_na' => ['na'],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedRecommendation(
        DiagnosisCase $case,
        array $data,
        User $inspector,
        User $adminTeknis,
        Carbon $caseCreatedAt,
    ): void {
        if ($case->recommendations()->exists()) {
            return;
        }

        $guideline = PaintGuideline::query()->where('slug', $data['guideline'])->first();
        $version = $guideline?->latestVersion()->first();

        if ($guideline === null || $version === null) {
            $this->command?->warn("Panduan '{$data['guideline']}' tidak ditemukan; rekomendasi dilewati.");

            return;
        }

        $status = $data['status'];
        $needsSnapshot = $status !== Recommendation::STATUS_DRAFT || ($data['rejected'] ?? false);

        $recommendation = Recommendation::query()->create([
            'diagnosis_case_id' => $case->getKey(),
            'paint_guideline_id' => $guideline->getKey(),
            'paint_guideline_version_id' => $needsSnapshot ? $version->getKey() : null,
            'status' => $status,
            'source' => $data['source'],
            'checklist_snapshot' => $needsSnapshot ? $this->snapshot($case) : null,
            'notes' => $data['notes'] ?? null,
            'review_note' => $data['review_note'] ?? null,
            'created_by' => $inspector->getKey(),
            'approved_by' => isset($data['approved_by']) ? $adminTeknis->getKey() : null,
            'approved_at' => isset($data['approved_by']) ? $caseCreatedAt->copy()->addDays(2) : null,
            'sent_by' => isset($data['sent_by']) ? $adminTeknis->getKey() : null,
            'sent_at' => isset($data['sent_by']) ? $caseCreatedAt->copy()->addDays(3) : null,
        ]);

        $recommendation->forceFill([
            'created_at' => $caseCreatedAt->copy()->addDay(),
            'updated_at' => $caseCreatedAt->copy()->addDays(isset($data['sent_by']) ? 3 : 1),
        ])->saveQuietly();
    }

    /**
     * Bentuk snapshot sama dengan RecommendationController::snapshot()
     * supaya halaman detail dan PDF prototipe konsisten.
     *
     * @return array{symptoms: array<int, string>, answers: array<int, array<string, mixed>>}
     */
    private function snapshot(DiagnosisCase $case): array
    {
        $answers = $case->checklistAnswers()->get()->keyBy('checklist_item_id');

        return [
            'symptoms' => $case->symptoms ?? [],
            'answers' => $case->checklistItems()
                ->map(fn ($item) => [
                    'symptom' => $item->symptom,
                    'label_id' => $item->label_id,
                    'label_en' => $item->label_en,
                    'value' => $answers->get($item->id)?->value,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Undangan yang masih menggantung untuk menampilkan status "pending"
     * di Manajemen User. Token tetap supaya tautannya bisa dibuka ulang.
     */
    private function seedPendingInvitation(User $inviter): void
    {
        $email = 'calon.inspector@example.test';

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Calon Inspektur Baru',
                'password' => str()->random(40),
                'email_verified_at' => now(),
                'must_change_password' => true,
            ],
        );

        UserInvitation::query()->updateOrCreate(
            ['token_hash' => hash('sha256', self::INVITATION_TOKEN)],
            [
                'user_id' => $user->getKey(),
                'email' => $email,
                'role' => 'inspector',
                'invited_by' => $inviter->getKey(),
                'expires_at' => now()->addDays((int) config('auth.invitation_ttl_days', 7)),
                'accepted_at' => null,
            ],
        );
    }

    private function flushCaches(): void
    {
        Settings::flush();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->command?->info('Cache pengaturan dan izin dibersihkan.');
    }
}
