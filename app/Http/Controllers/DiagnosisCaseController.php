<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveChecklistAnswersRequest;
use App\Http\Requests\StoreDiagnosisCaseRequest;
use App\Models\DiagnosisCase;
use App\Models\DiagnosisChecklistAnswer;
use App\Models\LlmSetting;
use App\Models\PaintGuideline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class DiagnosisCaseController extends Controller
{
    /**
     * Daftar kasus + pencarian lokasi (Section: riwayat per lokasi
     * dapat dicari). Semua pemilik diagnoses.view melihat semua kasus.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', DiagnosisCase::class);

        $status = $request->query('status');
        $statuses = [DiagnosisCase::STATUS_OPEN, DiagnosisCase::STATUS_COMPLETED];

        $cases = DiagnosisCase::query()
            ->search($request->query('q'))
            ->when(in_array($status, $statuses, true), fn ($query) => $query->where('status', $status))
            ->with(['creator', 'latestRecommendation'])
            ->withCount(['recommendations' => fn ($query) => $query->where('status', 'sent')])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('cases.index', [
            'cases' => $cases,
            'q' => (string) $request->query('q', ''),
            'status' => in_array($status, $statuses, true) ? $status : null,
            'statuses' => $statuses,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', DiagnosisCase::class);

        return view('cases.create', $this->formData());
    }

    public function store(StoreDiagnosisCaseRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $case = DiagnosisCase::create([
            'location' => $validated['location'],
            'symptoms' => array_values($validated['symptoms']),
            'contractor_phone' => $validated['contractor_phone'] ?? null,
            'status' => DiagnosisCase::STATUS_OPEN,
            'created_by' => $request->user()->getKey(),
        ]);

        foreach ($request->file('photos', []) as $photo) {
            $case->addMedia($photo)->toMediaCollection(config('cases.photo_collection'));
        }

        return redirect()
            ->route('cases.show', $case)
            ->with('status', __('cases.toasts.case_created'));
    }

    public function show(Request $request, DiagnosisCase $case): View
    {
        $this->authorize('view', $case);

        $answers = $case->checklistAnswers()->get()->keyBy('checklist_item_id');
        $items = $case->checklistItems();
        $llm = LlmSetting::instance();

        return view('cases.show', [
            'case' => $case,
            'items' => $items,
            'answers' => $answers,
            'recommendations' => $case->recommendations()->latest()->get(),
            'latestRecommendation' => $case->latestRecommendation,
            'photos' => $case->getMedia(config('cases.photo_collection')),
            'canManage' => $request->user()->can('manage', $case),
            'aiAvailable' => $llm->isAvailable(),
            'aiReason' => $llm->unavailableReason(),
            ...$this->formData(),
        ]);
    }

    /**
     * Simpan jawaban checklist (ganti total: item yang tidak dikirim
     * dihapus). Kosong diperbolehkan — pengajuan yang akan ditolak.
     */
    public function saveChecklist(SaveChecklistAnswersRequest $request, DiagnosisCase $case): RedirectResponse
    {
        $answers = $request->validated()['answers'] ?? [];

        DB::transaction(function () use ($case, $answers, $request) {
            $validItems = $case->checklistItems()->pluck('id');

            // Force delete: baris soft-deleted tetap memakan unique constraint
            // (case+item) sehingga simpan ulang wajib menghapus baris lama.
            $case->checklistAnswers()->forceDelete();

            foreach ($answers as $itemId => $value) {
                if (! $validItems->contains((int) $itemId)) {
                    continue;
                }

                DiagnosisChecklistAnswer::create([
                    'diagnosis_case_id' => $case->id,
                    'checklist_item_id' => (int) $itemId,
                    'value' => $value,
                    'answered_by' => $request->user()->getKey(),
                ]);
            }
        });

        return back()->with('status', __('cases.toasts.checklist_saved'));
    }

    /** Tambah foto setelah kasus dibuat (hanya selama belum terkunci). */
    public function uploadPhotos(Request $request, DiagnosisCase $case): RedirectResponse
    {
        $this->authorize('managePhotos', $case);

        $maxPhotos = (int) config('cases.max_photos');
        $maxKb = (int) config('cases.max_photo_kb');
        $remaining = $maxPhotos - $case->getMedia(config('cases.photo_collection'))->count();

        if ($remaining < 1) {
            return back()->withErrors(['photos' => __('cases.errors.photos_max', ['count' => $maxPhotos])]);
        }

        $validated = $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:'.$remaining],
            'photos.*' => ['file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:'.$maxKb],
        ], [
            'photos.required' => __('cases.errors.photos_required'),
            'photos.max' => __('cases.errors.photos_max', ['count' => $maxPhotos]),
            'photos.*.max' => __('cases.errors.photo_too_big', ['size' => $maxKb.' KB']),
            'photos.*.image' => __('cases.errors.photo_not_image'),
            'photos.*.mimes' => __('cases.errors.photo_not_image'),
        ]);

        foreach ($request->file('photos') as $photo) {
            $case->addMedia($photo)->toMediaCollection(config('cases.photo_collection'));
        }

        return back()->with('status', __('cases.toasts.photo_uploaded'));
    }

    /** Hapus satu foto kasus (hanya selama checklist belum terkunci). */
    public function destroyPhoto(Request $request, DiagnosisCase $case, Media $media): RedirectResponse
    {
        $this->authorize('managePhotos', $case);

        abort_unless($media->model_id === $case->getKey() && $media->model_type === $case->getMorphClass(), 404);

        $media->delete();

        return back()->with('status', __('cases.toasts.photo_deleted'));
    }

    /**
     * Data bersama form kasus + batas upload yang harus terlihat sebelum
     * submit (Section 7: pesan jelas, bukan error 500).
     *
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'symptoms' => config('cases.symptoms'),
            'activeGuidelines' => PaintGuideline::active()->orderBy('title_id')->get(),
            'maxPhotos' => (int) config('cases.max_photos'),
            'maxPhotoKb' => (int) config('cases.max_photo_kb'),
            'phpUploadLimit' => ini_get('upload_max_filesize') ?: '—',
            'phpPostLimit' => ini_get('post_max_size') ?: '—',
        ];
    }
}
