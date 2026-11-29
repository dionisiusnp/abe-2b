<?php

namespace App\Http\Requests;

use App\Support\Settings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Ganti password dari halaman akun sendiri (Fase 4).
 * Panjang minimum mengikuti kebijakan platform (Pengaturan → Keamanan).
 */
class UpdateAccountPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'confirmed',
                Password::min((int) Settings::int('security.password_min'))
                    ->letters()
                    ->mixedCase()
                    ->numbers(),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'current_password.current_password' => __('auth.password_incorrect'),
            'password.min' => __('auth.password_min', [
                'min' => Settings::int('security.password_min'),
            ]),
        ];
    }
}
