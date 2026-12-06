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
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengajuanPembimbingController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->role === 'mahasiswa', 403);

        $mahasiswa = Mahasiswa::where('user_id', auth()->id())->firstOrFail();

        $sudahMemilikiPembimbing = PembimbingSkripsi::where('mahasiswa_id', $mahasiswa->id)
            ->exists();

        $pengajuanAktif = PengajuanPembimbing::with('dosen.user')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'pending')
            ->first();

        $dosen = Dosen::with(['kapasitasPembimbing', 'user'])
            ->withCount('mahasiswaBimbingan')
            ->get()
            ->filter(function (Dosen $dosen): bool {
                $kapasitas = $dosen->kapasitasPembimbing;

                return $kapasitas !== null
                    && str_ends_with(strtolower($dosen->user->email), '@trunojoyo.ac.id')
                    && $kapasitas->is_available
                    && $dosen->mahasiswa_bimbingan_count < $kapasitas->kuota_maksimal;
            });

        return view('mahasiswa.pengajuan-pembimbing.index', compact(
            'dosen',
            'pengajuanAktif',
            'sudahMemilikiPembimbing'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'mahasiswa', 403);

        $validated = $request->validate([
            'dosen_id' => ['required', 'exists:dosen,id'],
            'catatan_mahasiswa' => ['nullable', 'string', 'max:1000'],
        ]);

        $mahasiswa = Mahasiswa::where('user_id', auth()->id())->firstOrFail();

        DB::transaction(function () use ($validated, $mahasiswa): void {
            Mahasiswa::whereKey($mahasiswa->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (PembimbingSkripsi::where('mahasiswa_id', $mahasiswa->id)->exists()) {
                abort(422, 'Anda sudah memiliki dosen pembimbing.');
            }

            if (PengajuanPembimbing::where('mahasiswa_id', $mahasiswa->id)
                ->where('status', 'pending')
                ->exists()) {
                abort(422, 'Anda masih memiliki pengajuan yang menunggu persetujuan.');
            }

            $dosen = Dosen::with('user')->findOrFail($validated['dosen_id']);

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

            PengajuanPembimbing::create([
                'mahasiswa_id' => $mahasiswa->id,
                'dosen_id' => $dosen->id,
                'status' => 'pending',
                'catatan_mahasiswa' => $validated['catatan_mahasiswa'] ?? null,
                'tanggal_pengajuan' => now(),
            ]);
        }, attempts: 3);

        return redirect()
            ->route('mahasiswa.pengajuan-pembimbing.index')
            ->with('success', 'Pengajuan dosen pembimbing berhasil dikirim.');
    }
}
