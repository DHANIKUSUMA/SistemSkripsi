<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\KapasitasPembimbing;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Models\PengajuanPembimbing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengajuanPembimbingController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->role === 'mahasiswa', 403);

        $mahasiswa = Mahasiswa::where('user_id', auth()->id())->firstOrFail();

        $pembimbingAktif = PembimbingSkripsi::with('dosen.user')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->orderBy('posisi')
            ->get()
            ->keyBy('posisi');

        $pengajuanPending = PengajuanPembimbing::with('dosen.user')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'pending')
            ->orderBy('posisi')
            ->get()
            ->keyBy('posisi');

        $riwayatPenolakan = PengajuanPembimbing::with('dosen.user')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'rejected')
            ->latest('tanggal_keputusan')
            ->get()
            ->groupBy('posisi');

        $openSlots = $this->resolveOpenSlots($pembimbingAktif, $pengajuanPending);
        $sudahMemilikiDuaPembimbing = $pembimbingAktif->has(1) && $pembimbingAktif->has(2);

        $modePengajuan = match (true) {
            $sudahMemilikiDuaPembimbing => 'complete',
            $openSlots === [] => 'waiting',
            count($openSlots) === 2 => 'package',
            default => 'single_replacement',
        };

        $slotTerbuka = count($openSlots) === 1 ? $openSlots[0] : null;
        $occupiedDosenIds = $this->resolveOccupiedDosenIds($pembimbingAktif, $pengajuanPending);

        $dosen = Dosen::with(['kapasitasPembimbing', 'user'])
            ->withCount('mahasiswaBimbingan')
            ->get()
            ->filter(function (Dosen $item) use ($occupiedDosenIds): bool {
                $kapasitas = $item->kapasitasPembimbing;

                return $kapasitas !== null
                    && ! in_array($item->id, $occupiedDosenIds, true)
                    && str_ends_with(strtolower($item->user->email), '@trunojoyo.ac.id')
                    && $kapasitas->is_available
                    && $item->mahasiswa_bimbingan_count < $kapasitas->kuota_maksimal;
            });

        return view('mahasiswa.pengajuan-pembimbing.index', compact(
            'dosen',
            'pembimbingAktif',
            'pengajuanPending',
            'riwayatPenolakan',
            'modePengajuan',
            'slotTerbuka'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'mahasiswa', 403);

        $mahasiswa = Mahasiswa::where('user_id', auth()->id())->firstOrFail();

        $initialPembimbing = PembimbingSkripsi::where('mahasiswa_id', $mahasiswa->id)
            ->get()
            ->keyBy('posisi');
        $initialPending = PengajuanPembimbing::where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'pending')
            ->get()
            ->keyBy('posisi');

        $initialOpenSlots = $this->resolveOpenSlots($initialPembimbing, $initialPending);

        if ($initialOpenSlots === []) {
            abort(422, 'Anda sudah memiliki 2 pembimbing atau masih memiliki pengajuan yang menunggu persetujuan.');
        }

        if (count($initialOpenSlots) === 2) {
            $validated = $request->validate([
                'dosen_pembimbing_1_id' => ['required', 'exists:dosen,id', 'different:dosen_pembimbing_2_id'],
                'dosen_pembimbing_2_id' => ['required', 'exists:dosen,id', 'different:dosen_pembimbing_1_id'],
                'catatan_mahasiswa' => ['nullable', 'string', 'max:1000'],
            ]);
        } else {
            $validated = $request->validate([
                'dosen_id' => ['required', 'exists:dosen,id'],
                'catatan_mahasiswa' => ['nullable', 'string', 'max:1000'],
            ]);
        }

        DB::transaction(function () use ($validated, $mahasiswa): void {
            Mahasiswa::whereKey($mahasiswa->id)
                ->lockForUpdate()
                ->firstOrFail();

            $pembimbingAktif = PembimbingSkripsi::where('mahasiswa_id', $mahasiswa->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('posisi');

            $pengajuanPending = PengajuanPembimbing::where('mahasiswa_id', $mahasiswa->id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->get()
                ->keyBy('posisi');

            $openSlots = $this->resolveOpenSlots($pembimbingAktif, $pengajuanPending);

            if ($openSlots === []) {
                abort(422, 'Anda sudah memiliki 2 pembimbing atau masih memiliki pengajuan yang menunggu persetujuan.');
            }

            $now = now();
            $catatan = $validated['catatan_mahasiswa'] ?? null;

            if (count($openSlots) === 2) {
                $dosen1Id = (int) ($validated['dosen_pembimbing_1_id'] ?? 0);
                $dosen2Id = (int) ($validated['dosen_pembimbing_2_id'] ?? 0);

                if ($dosen1Id === 0 || $dosen2Id === 0 || $dosen1Id === $dosen2Id) {
                    abort(422, 'Anda wajib memilih 2 dosen pembimbing yang berbeda.');
                }

                $orderedIds = [$dosen1Id, $dosen2Id];
                sort($orderedIds);

                foreach ($orderedIds as $advisorId) {
                    $this->lockAndValidateEligibleAdvisor($advisorId);
                }

                foreach ([1 => $dosen1Id, 2 => $dosen2Id] as $posisi => $advisorId) {
                    PengajuanPembimbing::create([
                        'mahasiswa_id' => $mahasiswa->id,
                        'dosen_id' => $advisorId,
                        'posisi' => $posisi,
                        'status' => 'pending',
                        'catatan_mahasiswa' => $catatan,
                        'tanggal_pengajuan' => $now,
                    ]);
                }

                return;
            }

            $targetPosisi = $openSlots[0];
            $advisorId = (int) ($validated['dosen_id'] ?? 0);

            if ($advisorId === 0) {
                abort(422, 'Silakan pilih dosen pembimbing pengganti.');
            }

            $occupiedDosenIds = $this->resolveOccupiedDosenIds($pembimbingAktif, $pengajuanPending);

            if (in_array($advisorId, $occupiedDosenIds, true)) {
                abort(422, 'Pembimbing 1 dan Pembimbing 2 harus dosen yang berbeda.');
            }

            $this->lockAndValidateEligibleAdvisor($advisorId);

            PengajuanPembimbing::create([
                'mahasiswa_id' => $mahasiswa->id,
                'dosen_id' => $advisorId,
                'posisi' => $targetPosisi,
                'status' => 'pending',
                'catatan_mahasiswa' => $catatan,
                'tanggal_pengajuan' => $now,
            ]);
        }, attempts: 3);

        return redirect()
            ->route('mahasiswa.pengajuan-pembimbing.index')
            ->with('success', 'Pengajuan dosen pembimbing berhasil dikirim.');
    }

    /**
     * @return list<int>
     */
    private function resolveOpenSlots(Collection $pembimbingAktif, Collection $pengajuanPending): array
    {
        $open = [];

        foreach ([1, 2] as $posisi) {
            if (! $pembimbingAktif->has($posisi) && ! $pengajuanPending->has($posisi)) {
                $open[] = $posisi;
            }
        }

        return $open;
    }

    /**
     * @return list<int>
     */
    private function resolveOccupiedDosenIds(Collection $pembimbingAktif, Collection $pengajuanPending): array
    {
        return array_values(array_unique(array_merge(
            $pembimbingAktif->pluck('dosen_id')->map(fn ($id): int => (int) $id)->all(),
            $pengajuanPending->pluck('dosen_id')->map(fn ($id): int => (int) $id)->all()
        )));
    }

    private function lockAndValidateEligibleAdvisor(int $dosenId): void
    {
        $dosen = Dosen::with('user')->findOrFail($dosenId);

        if (! str_ends_with(strtolower($dosen->user->email), '@trunojoyo.ac.id')) {
            abort(422, 'Pengajuan hanya dapat ditujukan kepada dosen kampus.');
        }

        Dosen::whereKey($dosen->id)
            ->lockForUpdate()
            ->firstOrFail();

        $kapasitas = KapasitasPembimbing::where('dosen_id', $dosen->id)
            ->lockForUpdate()
            ->first();

        if (! $kapasitas || ! $kapasitas->is_available) {
            abort(422, 'Dosen tersebut sedang tidak tersedia.');
        }

        $jumlahBimbingan = PembimbingSkripsi::where('dosen_id', $dosen->id)->count();

        if ($jumlahBimbingan >= $kapasitas->kuota_maksimal) {
            abort(422, 'Kuota dosen tersebut sudah penuh.');
        }
    }
}
