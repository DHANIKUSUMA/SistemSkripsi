<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class BaseUserRequest extends FormRequest
{
    public const VALID_ROLES = ['admin', 'korprodi', 'dosen', 'mahasiswa'];

    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $programStudi = $this->input('role') === 'korprodi'
            ? $this->input('korprodi_program_studi')
            : $this->input('program_studi');

        $this->merge([
            'email' => is_string($this->email) ? strtolower(trim($this->email)) : $this->email,
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
            'nim' => is_string($this->nim) && trim($this->nim) !== '' ? trim($this->nim) : null,
            'program_studi' => is_string($programStudi) && trim($programStudi) !== ''
                ? trim($programStudi)
                : null,
            'angkatan' => ($this->angkatan === '' || $this->angkatan === null) ? null : $this->angkatan,
            'status_registrasi' => is_string($this->status_registrasi) && trim($this->status_registrasi) !== ''
                ? strtolower(trim($this->status_registrasi))
                : null,
            'nidn' => is_string($this->nidn) && trim($this->nidn) !== '' ? trim($this->nidn) : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function sharedProfileRules(?int $userId = null, ?int $mahasiswaId = null, ?int $dosenId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', Rule::in(self::VALID_ROLES)],
            'is_active' => ['required', 'boolean'],
            'nim' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('mahasiswa', 'nim')->ignore($mahasiswaId),
            ],
            'program_studi' => ['required_if:role,korprodi', 'nullable', 'string', 'max:100'],
            'angkatan' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'status_registrasi' => ['nullable', 'string', 'max:50'],
            'nidn' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('dosen', 'nidn')->ignore($dosenId),
            ],
        ];
    }
}
