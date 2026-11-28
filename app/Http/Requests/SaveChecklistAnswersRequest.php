<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Simpan jawaban checklist kasus. Kosong = boleh (hanya akan
 * menggagalkan pengajuan — Negative Fase 2: checklist kosong hanya draft).
 */
class SaveChecklistAnswersRequest extends FormRequest
{
    public function authorize(): bool
    {
        $case = $this->route('case');

        return $this->user()?->can('saveChecklist', $case) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'answers' => ['nullable', 'array'],
            'answers.*' => [Rule::in(config('cases.answers'))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'answers.*.in' => __('cases.errors.answer_unknown'),
        ];
    }
}
