<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\DrafRevisi;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Models\SesiLab;
use App\Models\SiakadSyncLog;
use App\Models\User;
use App\Services\Skripsi\InactivityThresholdService;
use App\Services\Skripsi\SkripsiProgressService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        SkripsiProgressService $progressService,
        InactivityThresholdService $thresholds
    ): View {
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
            $mahasiswa = $user->mahasiswa;

            $viewData['progress'] = $progressService->calculateForMahasiswa($mahasiswa);
            $viewData['pembimbingList'] = $mahasiswa
                ? $mahasiswa->pembimbingSkripsi()->with('dosen.user')->get()
                : collect();
            $viewData['bimbinganCount'] = $mahasiswa ? $mahasiswa->bimbingan()->count() : 0;
            $viewData['verifiedLabSessions'] = $mahasiswa
                ? $mahasiswa->sesiLab()->where('status', SesiLab::STATUS_VERIFIED)->count()
                : 0;
            $viewData['minLabSessions'] = (int) config('skripsi.lab_sessions.min_verified_sessions', 5);
            $viewData['recentNotifications'] = $user->notifications()->latest()->limit(4)->get();
        } elseif ($user->role === 'dosen') {
            $bimbinganList = $user->dosen
                ? $user->dosen->mahasiswaBimbingan()
                    ->with(['mahasiswa.user'])
                    ->get()
                : collect();

            $isAktif = fn (PembimbingSkripsi $item): bool => in_array(
                $item->mahasiswa?->status_keaktifan,
                [null, Mahasiswa::KEAKTIFAN_AKTIF],
                true
            );

            $viewData['bimbinganList'] = $bimbinganList;
            $viewData['totalBimbingan'] = $bimbinganList->count();
            $viewData['aktifCount'] = $bimbinganList->filter($isAktif)->count();
            $viewData['pasifCount'] = $bimbinganList
                ->filter(fn ($item): bool => $item->mahasiswa?->status_keaktifan === Mahasiswa::KEAKTIFAN_PASIF)
                ->count();
            $viewData['peringatanCount'] = $bimbinganList
                ->filter(fn ($item): bool => $item->mahasiswa?->status_keaktifan === Mahasiswa::KEAKTIFAN_PERINGATAN)
                ->count();
            $viewData['pendingDrafCount'] = DrafRevisi::query()
                ->whereIn('mahasiswa_id', $bimbinganList->pluck('mahasiswa_id'))
                ->where('status', DrafRevisi::STATUS_SUBMITTED)
                ->count();
            $viewData['recentNotifications'] = $user->notifications()->latest()->limit(4)->get();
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
            $viewData['recentNotifications'] = $user->notifications()->latest()->limit(4)->get();
        } elseif ($user->role === 'admin') {
            $viewData['stats'] = [
                'mahasiswa' => Mahasiswa::count(),
                'dosen' => Dosen::count(),
                'users' => User::count(),
                'akun_aktif' => User::where('is_active', true)->count(),
                'akun_nonaktif' => User::where('is_active', false)->count(),
            ];
            $viewData['thresholds'] = $thresholds->current();
            $viewData['recentLogs'] = SiakadSyncLog::query()
                ->latest('occurred_at')
                ->limit(6)
                ->get();
            $viewData['lastSync'] = SiakadSyncLog::query()->latest('occurred_at')->first();
            $viewData['recentNotifications'] = $user->notifications()->latest()->limit(4)->get();
        }

        return view($dashboards[$user->role], $viewData);
    }
}
