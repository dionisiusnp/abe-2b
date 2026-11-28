<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRecommendationRequest;
use App\Models\DiagnosisCase;
use App\Models\Recommendation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Facades\Activity;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alur rekomendasi: draft → pending_approval → approved → sent.
 * Gate status dicek di server lewat RecommendationPolicy (Negative Fase 2).
 */
class RecommendationController extends Controller
{
    public function store(StoreRecommendationRequest $request, DiagnosisCase $case): RedirectResponse
    {
        $this->authorize('create', Recommendation::class);

        // Satu draft aktif per kasus; rekomendasi lama yang sudah terkirim
        // tidak menghalangi pengajuan baru.
        $latest = $case->latestRecommendation;

        if ($latest !== null && $latest->status !== Recommendation::STATUS_SENT) {
            return back()->withErrors(['recommendation' => __('cases.errors.rec_locked')]);
        }

        $recommendation = Recommendation::create([
            'diagnosis_case_id' => $case->id,
            'paint_guideline_id' => $request->validated()['paint_guideline_id'],
            'notes' => $request->validated()['notes'] ?? null,
            'status' => Recommendation::STATUS_DRAFT,
            'created_by' => $request->user()->getKey(),
        ]);

        return redirect()
            ->route('cases.show', $case)
            ->with('status', __('cases.toasts.rec_created'));
    }

    public function update(StoreRecommendationRequest $request, DiagnosisCase $case, Recommendation $recommendation): RedirectResponse
    {
        $this->authorize('update', $recommendation);

        $recommendation->update([
            'paint_guideline_id' => $request->validated()['paint_guideline_id'],
            'notes' => $request->validated()['notes'] ?? null,
        ]);

        return redirect()
            ->route('cases.show', $case)
            ->with('status', __('cases.toasts.rec_saved'));
    }

    /**
     * Ajukan ke admin teknis. Snapshot checklist + versi panduan dikunci
     * di titik ini — checklist kosong ditolak (hanya bisa draft).
     */
    public function submit(Request $request, DiagnosisCase $case, Recommendation $recommendation): RedirectResponse
    {
        $this->authorize('submit', $recommendation);

        if ($case->checklistAnswers()->count() === 0) {
            return back()->withErrors(['checklist' => __('cases.errors.checklist_empty')]);
        }

        $guideline = $recommendation->guideline()->firstOrFail();
        $version = $guideline->latestVersion()->first();

        if ($version === null) {
            return back()->withErrors(['recommendation' => __('cases.errors.guideline_no_version')]);
        }

        $recommendation->update([
            'paint_guideline_version_id' => $version->id,
            'checklist_snapshot' => $this->snapshot($case),
            'status' => Recommendation::STATUS_PENDING,
            'review_note' => null,
        ]);

        return redirect()
            ->route('cases.show', $case)
            ->with('status', __('cases.toasts.rec_submitted'));
    }

    public function approve(Request $request, DiagnosisCase $case, Recommendation $recommendation): RedirectResponse
    {
        $this->authorize('approve', $recommendation);

        // Belt & braces: snapshot wajib ada sebelum approved.
        if (empty($recommendation->checklist_snapshot)) {
            return back()->withErrors(['recommendation' => __('cases.errors.checklist_empty')]);
        }

        $recommendation->update([
            'status' => Recommendation::STATUS_APPROVED,
            'approved_by' => $request->user()->getKey(),
            'approved_at' => now(),
        ]);

        return redirect()
            ->route('cases.show', $case)
            ->with('status', __('cases.toasts.rec_approved'));
    }

    public function reject(Request $request, DiagnosisCase $case, Recommendation $recommendation): RedirectResponse
    {
        $this->authorize('reject', $recommendation);

        $recommendation->update([
            'status' => Recommendation::STATUS_DRAFT,
            'review_note' => trim((string) $request->input('review_note')) ?: null,
        ]);

        return redirect()
            ->route('cases.show', $case)
            ->with('status', __('cases.toasts.rec_rejected'));
    }

    /** Tandai terkirim ke tukang — hanya setelah approved (gate server). */
    public function send(Request $request, DiagnosisCase $case, Recommendation $recommendation): RedirectResponse
    {
        $this->authorize('send', $recommendation);

        $recommendation->update([
            'status' => Recommendation::STATUS_SENT,
            'sent_by' => $request->user()->getKey(),
            'sent_at' => now(),
        ]);

        $case->update(['status' => DiagnosisCase::STATUS_COMPLETED]);

        return redirect()
            ->route('cases.show', $case)
            ->with('status', __('cases.toasts.rec_sent'));
    }

    /** Ekspor PDF rekomendasi (teks + foto + checklist penuh) — diaudit. */
    public function pdf(Request $request, DiagnosisCase $case, Recommendation $recommendation): Response
    {
        $this->authorize('pdf', $recommendation);

        Activity::performedOn($recommendation)
            ->causedBy($request->user())
            ->withProperties(['action' => 'export_pdf'])
            ->log('recommendation.exported');

        $pdf = Pdf::loadView('recommendations.pdf', [
            'case' => $case,
            'recommendation' => $recommendation,
            'guideline' => $recommendation->guideline()->first(),
            'version' => $recommendation->guidelineVersion()->first(),
            'photos' => $case->getMedia(config('cases.photo_collection')),
        ]);

        $filename = sprintf('rekomendasi-kasus-%d.pdf', $case->getKey());

        return $pdf->download($filename);
    }

    /**
     * Snapshot penuh: gejala + seluruh item + jawaban saat diajukan.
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
}
