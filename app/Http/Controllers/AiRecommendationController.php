<?php

namespace App\Http\Controllers;

use App\Models\DiagnosisCase;
use App\Models\LlmSetting;
use App\Models\Recommendation;
use App\Services\Llm\LlmException;
use App\Services\Llm\LlmSuggestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Facades\Activity;

/**
 * Opsi AI (Fase 3): baca foto + checklist kasus, usulkan rekomendasi.
 * Hasil selalu berstatus draft dan tetap lewat gate approval Fase 2.
 *
 * Kegagalan LLM dikembalikan sebagai pesan, bukan 500, dan tidak
 * memengaruhi fitur manual.
 */
class AiRecommendationController extends Controller
{
    public function suggest(
        Request $request,
        DiagnosisCase $case,
        LlmSuggestionService $service,
    ): RedirectResponse {
        $this->authorize('create', Recommendation::class);

        $setting = LlmSetting::instance();

        if (! $setting->isAvailable()) {
            return back()->withErrors([
                'ai' => __('cases.ai.unavailable_'.($setting->unavailableReason() ?? 'missing_key')),
            ]);
        }

        // Satu draft aktif per kasus — sama seperti jalur manual.
        $latest = $case->latestRecommendation;

        if ($latest !== null && $latest->status !== Recommendation::STATUS_SENT) {
            return back()->withErrors(['ai' => __('cases.errors.rec_locked')]);
        }

        if ($case->checklistAnswers()->count() === 0) {
            return back()->withErrors(['ai' => __('cases.ai.checklist_required')]);
        }

        try {
            $suggestion = $service->suggest($setting, $case);
        } catch (LlmException $exception) {
            Activity::performedOn($case)
                ->causedBy($request->user())
                ->withProperties(['action' => 'ai_suggestion_failed', 'reason' => $exception->reason])
                ->log('cases.ai.failed');

            return back()->withErrors([
                'ai' => __('cases.ai.failed', [
                    'reason' => __('settings.llm.reasons.'.$exception->reason),
                ]),
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'ai' => __('cases.ai.failed', [
                    'reason' => __('settings.llm.reasons.'.LlmException::UNREACHABLE),
                ]),
            ]);
        }

        DB::transaction(function () use ($case, $suggestion, $request) {
            $recommendation = Recommendation::create([
                'diagnosis_case_id' => $case->id,
                'paint_guideline_id' => $suggestion['guideline']->id,
                'notes' => $suggestion['notes'],
                'status' => Recommendation::STATUS_DRAFT,
                'source' => Recommendation::SOURCE_AI,
                'created_by' => $request->user()->getKey(),
            ]);

            Activity::performedOn($recommendation)
                ->causedBy($request->user())
                ->withProperties([
                    'action' => 'ai_suggestion_created',
                    'guideline_id' => $suggestion['guideline']->id,
                    'reason' => $suggestion['reason'],
                ])
                ->log('cases.ai.suggested');
        });

        return redirect()
            ->route('cases.show', $case)
            ->with('status', __('cases.ai.toasts.created', [
                'guideline' => $suggestion['guideline']->title(),
            ]));
    }
}
