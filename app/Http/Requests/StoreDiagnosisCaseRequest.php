<?php

namespace App\Http\Requests;

use App\Models\DiagnosisCase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDiagnosisCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', DiagnosisCase::class) ?? false;
    }

    /**
     * Gejala berupa array kunci dari config('cases.symptoms') — gejala
     * ganda wajib didukung (Edge Fase 2). Foto: batas jumlah + ukuran
     * dari config, pesan jelas sebelum submit (Section 7).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxPhotos = (int) config('cases.max_photos');
        $maxKb = (int) config('cases.max_photo_kb');

        return [
            'location' => ['required', 'string', 'max:255'],
            'symptoms' => ['required', 'array', 'min:1'],
            'symptoms.*' => [Rule::in(config('cases.symptoms'))],
            'contractor_phone' => ['nullable', 'string', 'regex:/^\+?[0-9\s\-()]{6,20}$/'],
            'photos' => ['nullable', 'array', 'max:'.$maxPhotos],
            'photos.*' => ['file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:'.$maxKb],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'symptoms.required' => __('cases.errors.symptoms_required'),
            'symptoms.min' => __('cases.errors.symptoms_required'),
            'symptoms.*.in' => __('cases.errors.symptom_unknown'),
            'contractor_phone.regex' => __('cases.errors.phone_invalid'),
            'photos.max' => __('cases.errors.photos_max', ['count' => config('cases.max_photos')]),
            'photos.*.max' => __('cases.errors.photo_too_big', ['size' => config('cases.max_photo_kb').' KB']),
            'photos.*.image' => __('cases.errors.photo_not_image'),
            'photos.*.mimes' => __('cases.errors.photo_not_image'),
        ];
    }
}
