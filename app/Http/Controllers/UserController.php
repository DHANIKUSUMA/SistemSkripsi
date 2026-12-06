<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\BaseUserRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $search = trim((string) $request->query('search', ''));
        $roleFilter = trim((string) $request->query('role', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $users = User::with(['mahasiswa', 'dosen'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('mahasiswa', fn ($q) => $q->where('nim', 'like', "%{$search}%"))
                        ->orWhereHas('dosen', fn ($q) => $q->where('nidn', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($roleFilter, BaseUserRequest::VALID_ROLES, true), function ($query) use ($roleFilter): void {
                $query->where('role', $roleFilter);
            })
            ->when(in_array($statusFilter, ['active', 'inactive'], true), function ($query) use ($statusFilter): void {
                $query->where('is_active', $statusFilter === 'active');
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $roles = BaseUserRequest::VALID_ROLES;

        return view('admin.users.index', compact(
            'users',
            'roles',
            'search',
            'roleFilter',
            'statusFilter'
        ));
    }

    public function create(): View
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $roles = BaseUserRequest::VALID_ROLES;

        return view('admin.users.create', compact('roles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $user = new User;
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->password = ! empty($validated['password'])
                ? $validated['password']
                : Str::random(64);
            $user->role = $validated['role'];
            $user->is_active = (bool) $validated['is_active'];
            $user->save();

            $this->syncRoleProfile($user, $validated);
        }, attempts: 3);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function show(User $user): View
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $user->load(['mahasiswa', 'dosen']);

        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user): View
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $user->load(['mahasiswa', 'dosen']);
        $roles = BaseUserRequest::VALID_ROLES;

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $validated = $request->validated();
        $actorId = $request->user()?->id;

        DB::transaction(function () use ($user, $validated, $actorId): void {
            $lockedUser = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedUser->id === $actorId) {
                if (! (bool) $validated['is_active']) {
                    throw ValidationException::withMessages([
                        'is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                    ]);
                }

                if ($validated['role'] !== 'admin') {
                    throw ValidationException::withMessages([
                        'role' => 'Anda tidak dapat mengubah role admin akun Anda sendiri.',
                    ]);
                }
            }

            $this->cleanupOldProfilesOnRoleChange($lockedUser, $validated['role']);

            $lockedUser->name = $validated['name'];
            $lockedUser->email = $validated['email'];
            $lockedUser->role = $validated['role'];
            $lockedUser->is_active = (bool) $validated['is_active'];

            if (! empty($validated['password'])) {
                $lockedUser->password = $validated['password'];
            }

            $lockedUser->save();

            $this->syncRoleProfile($lockedUser, $validated);
        }, attempts: 3);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data akun pengguna berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $actorId = $request->user()?->id;

        $newStatus = DB::transaction(function () use ($user, $actorId): bool {
            $lockedUser = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedUser->id === $actorId && $lockedUser->is_active) {
                throw ValidationException::withMessages([
                    'status' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                ]);
            }

            $lockedUser->is_active = ! $lockedUser->is_active;
            $lockedUser->save();

            return $lockedUser->is_active;
        }, attempts: 3);

        return back()->with(
            'success',
            $newStatus ? 'Akun pengguna berhasil diaktifkan.' : 'Akun pengguna berhasil dinonaktifkan.'
        );
    }

    private function cleanupOldProfilesOnRoleChange(User $user, string $targetRole): void
    {
        $mahasiswa = Mahasiswa::where('user_id', $user->id)->lockForUpdate()->first();

        if ($targetRole !== 'mahasiswa' && $mahasiswa !== null) {
            if ($mahasiswa->pengajuanPembimbing()->exists() || $mahasiswa->pembimbingSkripsi()->exists()) {
                throw ValidationException::withMessages([
                    'role' => 'Role tidak dapat diubah karena akun mahasiswa sudah memiliki riwayat pengajuan atau pembimbing skripsi.',
                ]);
            }

            $mahasiswa->delete();
        }

        $dosen = Dosen::where('user_id', $user->id)->lockForUpdate()->first();

        if ($targetRole !== 'dosen' && $dosen !== null) {
            if ($dosen->pengajuanPembimbing()->exists() || $dosen->mahasiswaBimbingan()->exists()) {
                throw ValidationException::withMessages([
                    'role' => 'Role tidak dapat diubah karena akun dosen sudah memiliki riwayat pengajuan atau mahasiswa bimbingan.',
                ]);
            }

            $dosen->kapasitasPembimbing()->delete();
            $dosen->delete();
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncRoleProfile(User $user, array $validated): void
    {
        $user->program_studi = $user->role === 'korprodi'
            ? $validated['program_studi']
            : null;
        $user->save();

        if ($user->role === 'mahasiswa') {
            Mahasiswa::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nim' => $validated['nim'] ?? null,
                    'program_studi' => $validated['program_studi'] ?? null,
                    'angkatan' => $validated['angkatan'] ?? null,
                    'status_registrasi' => $validated['status_registrasi'] ?? 'aktif',
                ]
            );

            return;
        }

        if ($user->role === 'dosen') {
            Dosen::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nidn' => $validated['nidn'] ?? null,
                ]
            );
        }
    }
}
