<?php

namespace App\Http\Requests;

use App\Models\Recommendation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRecommendationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Recommendation::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'paint_guideline_id' => [
                'required',
                Rule::exists('paint_guidelines', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_active', true),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'paint_guideline_id.required' => __('cases.errors.guideline_required'),
            'paint_guideline_id.exists' => __('cases.errors.guideline_unknown'),
            'notes.max' => __('cases.errors.notes_too_long'),
        ];
    }
}
