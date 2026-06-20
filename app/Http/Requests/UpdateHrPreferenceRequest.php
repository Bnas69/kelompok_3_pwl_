<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHrPreferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->session()->get('hr_role') === 'admin';
    }

    public function rules(): array
    {
        return [
            'theme' => ['required', Rule::in(['light', 'dark'])],
            'theme_color' => ['required', Rule::in(['blue', 'green', 'amber'])],
        ];
    }

    public function messages(): array
    {
        return [
            'theme.required' => 'Mode tampilan wajib dipilih.',
            'theme.in' => 'Mode tampilan tidak tersedia.',
            'theme_color.required' => 'Warna tema wajib dipilih.',
            'theme_color.in' => 'Warna tema tidak tersedia.',
        ];
    }
}
