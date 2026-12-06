<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateInactivityConfigurationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'warning_days' => ['required', 'integer', 'min:1', 'lt:passive_days'],
            'passive_days' => ['required', 'integer', 'min:1', 'gt:warning_days'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'warning_days.required' => 'Threshold Peringatan wajib diisi.',
            'warning_days.integer' => 'Threshold Peringatan harus berupa bilangan hari bulat.',
            'warning_days.min' => 'Threshold Peringatan harus lebih dari 0 hari.',
            'warning_days.lt' => 'Threshold Peringatan harus lebih kecil daripada threshold Pasif.',
            'passive_days.required' => 'Threshold Pasif wajib diisi.',
            'passive_days.integer' => 'Threshold Pasif harus berupa bilangan hari bulat.',
            'passive_days.min' => 'Threshold Pasif harus lebih dari 0 hari.',
            'passive_days.gt' => 'Threshold Pasif harus lebih besar daripada threshold Peringatan.',
        ];
    }
}
