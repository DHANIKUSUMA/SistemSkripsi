@php
    $selectedRole = old('role', $user?->role ?? 'mahasiswa');
    $selectedActive = (string) old('is_active', $user ? ($user->is_active ? '1' : '0') : '1');
@endphp

<div x-data="{ role: @js($selectedRole) }" class="space-y-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="name" value="Nama Lengkap" />
            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1 block w-full"
                :value="old('name', $user?->name)"
                required
            />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" value="Email Institusional" />
            <x-text-input
                id="email"
                name="email"
                type="email"
                class="mt-1 block w-full"
                :value="old('email', $user?->email)"
                required
            />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="role" value="Role / Hak Akses" />
            <select
                id="role"
                name="role"
                x-model="role"
                class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            >
                @foreach ($roles as $roleOption)
                    <option value="{{ $roleOption }}" @selected($selectedRole === $roleOption)>
                        {{ ucfirst($roleOption) }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('role')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="is_active" value="Status Akun" />
            <select
                id="is_active"
                name="is_active"
                class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            >
                <option value="1" @selected($selectedActive === '1')>Aktif</option>
                <option value="0" @selected($selectedActive === '0')>Nonaktif</option>
            </select>
            <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
        </div>

        <div>
            <x-input-label
                for="password"
                :value="$user ? 'Password Baru (Opsional)' : 'Password Lokal (Opsional untuk Google OAuth)'"
            />
            <x-text-input
                id="password"
                name="password"
                type="password"
                class="mt-1 block w-full"
                autocomplete="new-password"
            />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Konfirmasi Password" />
            <x-text-input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                class="mt-1 block w-full"
                autocomplete="new-password"
            />
        </div>
    </div>

    <div x-show="role === 'mahasiswa'" x-cloak class="rounded-md border border-gray-200 bg-gray-50 p-4">
        <h4 class="text-sm font-semibold text-gray-800">Profil Mahasiswa</h4>
        <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="nim" value="NIM" />
                <x-text-input
                    id="nim"
                    name="nim"
                    type="text"
                    class="mt-1 block w-full"
                    :value="old('nim', $user?->mahasiswa?->nim)"
                />
                <x-input-error :messages="$errors->get('nim')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="program_studi" value="Program Studi" />
                <x-text-input
                    id="program_studi"
                    name="program_studi"
                    type="text"
                    class="mt-1 block w-full"
                    :value="old('program_studi', $user?->mahasiswa?->program_studi)"
                />
                <x-input-error :messages="$errors->get('program_studi')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="angkatan" value="Angkatan" />
                <x-text-input
                    id="angkatan"
                    name="angkatan"
                    type="number"
                    min="1950"
                    max="2100"
                    class="mt-1 block w-full"
                    :value="old('angkatan', $user?->mahasiswa?->angkatan)"
                />
                <x-input-error :messages="$errors->get('angkatan')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="status_registrasi" value="Status Registrasi" />
                <x-text-input
                    id="status_registrasi"
                    name="status_registrasi"
                    type="text"
                    class="mt-1 block w-full"
                    :value="old('status_registrasi', $user?->mahasiswa?->status_registrasi ?? 'aktif')"
                />
                <x-input-error :messages="$errors->get('status_registrasi')" class="mt-2" />
            </div>
        </div>
    </div>

    <div x-show="role === 'dosen'" x-cloak class="rounded-md border border-gray-200 bg-gray-50 p-4">
        <h4 class="text-sm font-semibold text-gray-800">Profil Dosen</h4>
        <div class="mt-3 max-w-md">
            <x-input-label for="nidn" value="NIDN" />
            <x-text-input
                id="nidn"
                name="nidn"
                type="text"
                class="mt-1 block w-full"
                :value="old('nidn', $user?->dosen?->nidn)"
            />
            <x-input-error :messages="$errors->get('nidn')" class="mt-2" />
        </div>
    </div>

    <div x-show="role === 'korprodi'" x-cloak class="rounded-md border border-gray-200 bg-gray-50 p-4">
        <h4 class="text-sm font-semibold text-gray-800">Program Studi yang Dikelola</h4>
        <div class="mt-3 max-w-md">
            <x-input-label for="korprodi_program_studi" value="Program Studi" />
            <x-text-input
                id="korprodi_program_studi"
                name="korprodi_program_studi"
                type="text"
                class="mt-1 block w-full"
                :value="old('korprodi_program_studi', $user?->program_studi)"
            />
            <x-input-error :messages="$errors->get('program_studi')" class="mt-2" />
        </div>
    </div>
</div>
