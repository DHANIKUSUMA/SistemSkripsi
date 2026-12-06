<?php

namespace App\Http\Controllers\Korprodi;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\SesiLab;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RekapSesiLabController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(auth()->user()?->role === 'korprodi', 403);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status_capaian' => ['nullable', 'string', Rule::in(['met', 'unmet'])],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $statusCapaian = (string) ($validated['status_capaian'] ?? '');
        $korprodiProdi = trim((string) $request->user()?->program_studi);
        $minSessions = max(1, (int) config('skripsi.lab_sessions.min_verified_sessions', 5));

        $mahasiswaList = Mahasiswa::query()
            ->with('user:id,name,email')
            ->withCount([
                'sesiLab as sesi_terverifikasi_count' => fn ($query) => $query->where('status', SesiLab::STATUS_VERIFIED),
                'sesiLab as sesi_pending_count' => fn ($query) => $query->where('status', SesiLab::STATUS_PENDING),
                'sesiLab as sesi_ditolak_count' => fn ($query) => $query->where('status', SesiLab::STATUS_REJECTED),
            ])
            ->when(
                $korprodiProdi !== '',
                fn ($query) => $query->where('program_studi', $korprodiProdi),
                fn ($query) => $query->whereRaw('1 = 0')
            )
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('nim', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search): void {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($statusCapaian === 'met', function ($query) use ($minSessions): void {
                $query->whereHas(
                    'sesiLab',
                    fn ($sesiQuery) => $sesiQuery->where('status', SesiLab::STATUS_VERIFIED),
                    '>=',
                    $minSessions
                );
            })
            ->when($statusCapaian === 'unmet', function ($query) use ($minSessions): void {
                $query->whereHas(
                    'sesiLab',
                    fn ($sesiQuery) => $sesiQuery->where('status', SesiLab::STATUS_VERIFIED),
                    '<',
                    $minSessions
                );
            })
            ->orderByDesc('sesi_terverifikasi_count')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('korprodi.rekap-sesi-lab.index', compact(
            'mahasiswaList',
            'minSessions',
            'search',
            'statusCapaian',
            'korprodiProdi'
        ));
    }

    public function show(Mahasiswa $mahasiswa): View
    {
        abort_unless(auth()->user()?->role === 'korprodi', 403);

        $korprodiProdi = trim((string) auth()->user()?->program_studi);

        if ($korprodiProdi === '' || ! Mahasiswa::whereKey($mahasiswa->id)
            ->where('program_studi', $korprodiProdi)
            ->exists()) {
            abort(403, 'Anda tidak berwenang melihat rekap sesi mahasiswa dari program studi lain.');
        }

        $mahasiswa->load(['user:id,name,email', 'pembimbingSkripsi.dosen.user']);

        $sesiList = $mahasiswa->sesiLab()
            ->with(['dosen.user', 'pembimbingSkripsi', 'verifikator.user'])
            ->get();

        $minSessions = max(1, (int) config('skripsi.lab_sessions.min_verified_sessions', 5));
        $verifiedCount = $sesiList->where('status', SesiLab::STATUS_VERIFIED)->count();
        $pendingCount = $sesiList->where('status', SesiLab::STATUS_PENDING)->count();
        $rejectedCount = $sesiList->where('status', SesiLab::STATUS_REJECTED)->count();

        return view('korprodi.rekap-sesi-lab.show', compact(
            'mahasiswa',
            'sesiList',
            'minSessions',
            'verifiedCount',
            'pendingCount',
            'rejectedCount'
        ));
    }
}
