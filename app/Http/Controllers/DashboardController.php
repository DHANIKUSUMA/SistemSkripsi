<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Services\Skripsi\SkripsiProgressService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, SkripsiProgressService $progressService): View
    {
        $user = $request->user();

        if (! $user->is_active) {
            abort(403, 'Akun tidak aktif.');
        }

        $dashboards = [
            'admin' => 'dashboards.admin',
            'korprodi' => 'dashboards.korprodi',
            'dosen' => 'dashboards.dosen',
            'mahasiswa' => 'dashboards.mahasiswa',
        ];

        if (! isset($dashboards[$user->role])) {
            abort(403, 'Role pengguna tidak valid.');
        }

        $viewData = [
            'user' => $user,
        ];

        if ($user->role === 'mahasiswa') {
            $viewData['progress'] = $progressService->calculateForMahasiswa($user->mahasiswa);
        } elseif ($user->role === 'dosen') {
            $bimbinganList = $user->dosen
                ? $user->dosen->mahasiswaBimbingan()
                    ->with(['mahasiswa.user'])
                    ->get()
                : collect();

            $viewData['bimbinganList'] = $bimbinganList;
            $viewData['pasifCount'] = $bimbinganList
                ->filter(fn ($item): bool => $item->mahasiswa?->status_keaktifan === Mahasiswa::KEAKTIFAN_PASIF)
                ->count();
        } elseif ($user->role === 'korprodi') {
            $statusFilter = (string) $request->query('status', '');
            $validStatuses = [
                Mahasiswa::KEAKTIFAN_AKTIF,
                Mahasiswa::KEAKTIFAN_PERINGATAN,
                Mahasiswa::KEAKTIFAN_PASIF,
            ];
            $search = trim((string) $request->query('search', ''));

            $mahasiswaQuery = Mahasiswa::query()
                ->with('user')
                ->when(
                    is_string($user->program_studi) && trim($user->program_studi) !== '',
                    fn (Builder $query) => $query->where('program_studi', $user->program_studi),
                    fn (Builder $query) => $query->whereRaw('1 = 0')
                )
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $filteredQuery) use ($search): void {
                        $filteredQuery->where('nim', 'like', "%{$search}%")
                            ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                                $userQuery->where('name', 'like', "%{$search}%");
                            });
                    });
                });

            if (in_array($statusFilter, $validStatuses, true)) {
                $mahasiswaQuery->where(function (Builder $query) use ($statusFilter): void {
                    $query->where('status_keaktifan', $statusFilter);

                    if ($statusFilter === Mahasiswa::KEAKTIFAN_AKTIF) {
                        $query->orWhereNull('status_keaktifan');
                    }
                });
            } else {
                $statusFilter = '';
            }

            $summary = (clone $mahasiswaQuery)
                ->selectRaw(
                    'SUM(CASE WHEN COALESCE(status_keaktifan, ?) = ? THEN 1 ELSE 0 END) AS aktif',
                    [Mahasiswa::KEAKTIFAN_AKTIF, Mahasiswa::KEAKTIFAN_AKTIF]
                )
                ->selectRaw(
                    'SUM(CASE WHEN status_keaktifan = ? THEN 1 ELSE 0 END) AS peringatan',
                    [Mahasiswa::KEAKTIFAN_PERINGATAN]
                )
                ->selectRaw(
                    'SUM(CASE WHEN status_keaktifan = ? THEN 1 ELSE 0 END) AS pasif',
                    [Mahasiswa::KEAKTIFAN_PASIF]
                )
                ->first();

            $mahasiswaList = $mahasiswaQuery
                ->orderByDesc('hari_inaktif')
                ->orderBy('id')
                ->paginate(15)
                ->withQueryString()
                ->through(function (Mahasiswa $mahasiswa) use ($progressService): Mahasiswa {
                    $progress = $progressService->calculateForMahasiswa($mahasiswa);
                    $mahasiswa->setAttribute('dashboard_active_phase', $progress['active_phase_label']);

                    return $mahasiswa;
                });

            $viewData['keaktifanSummary'] = [
                'aktif' => (int) ($summary->aktif ?? 0),
                'peringatan' => (int) ($summary->peringatan ?? 0),
                'pasif' => (int) ($summary->pasif ?? 0),
            ];
            $viewData['mahasiswaList'] = $mahasiswaList;
            $viewData['statusFilter'] = $statusFilter;
            $viewData['search'] = $search;
        }

        return view($dashboards[$user->role], $viewData);
    }
}
