<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateUserRequest extends BaseUserRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|string|null $routeUser */
        $routeUser = $this->route('user');
        $targetUser = $routeUser instanceof User
            ? $routeUser->loadMissing(['mahasiswa', 'dosen'])
            : User::with(['mahasiswa', 'dosen'])->find($routeUser);

        return $this->sharedProfileRules(
            userId: $targetUser?->id,
            mahasiswaId: $targetUser?->mahasiswa?->id,
            dosenId: $targetUser?->dosen?->id,
        );
    }
}
