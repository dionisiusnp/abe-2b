<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLlmSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'provider' => ['required', 'string', Rule::in(array_keys(config('llm.drivers')))],
            'base_url' => ['required', 'url', 'max:255'],
            'model_name' => ['required', 'string', 'max:120'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'clear_api_key' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'provider.required' => __('settings.llm.errors.provider_required'),
            'provider.in' => __('settings.llm.errors.provider_unsupported'),
            'base_url.required' => __('settings.llm.errors.base_url_required'),
            'base_url.url' => __('settings.llm.errors.base_url_invalid'),
            'model_name.required' => __('settings.llm.errors.model_required'),
        ];
    }
}
