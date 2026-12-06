<?php

namespace App\Http\Controllers\Dosen;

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
        abort_unless(auth()->user()->role === 'dosen', 403);

        $dosen = Dosen::where('user_id', auth()->id())->firstOrFail();

        $pengajuan = PengajuanPembimbing::with('mahasiswa.user')
            ->where('dosen_id', $dosen->id)
            ->latest()
            ->get();

        $kapasitas = $dosen->kapasitasPembimbing;

        $jumlahBimbingan = $dosen->mahasiswaBimbingan()->count();

        return view('dosen.pengajuan-pembimbing.index', compact(
            'pengajuan',
            'kapasitas',
            'jumlahBimbingan'
        ));
    }

    public function approve(int $id): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'dosen', 403);

        $dosen = Dosen::where('user_id', auth()->id())->firstOrFail();

        DB::transaction(function () use ($id, $dosen): void {
            $pengajuan = PengajuanPembimbing::whereKey($id)
                ->where('dosen_id', $dosen->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pengajuan->status !== 'pending') {
                abort(422, 'Pengajuan ini sudah diproses.');
            }

            Mahasiswa::whereKey($pengajuan->mahasiswa_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (PembimbingSkripsi::where('mahasiswa_id', $pengajuan->mahasiswa_id)
                ->where('posisi', $pengajuan->posisi)
                ->exists()) {
                abort(422, "Mahasiswa sudah memiliki {$pengajuan->posisiLabel()}.");
            }

            if (PembimbingSkripsi::where('mahasiswa_id', $pengajuan->mahasiswa_id)
                ->where('dosen_id', $dosen->id)
                ->exists()) {
                abort(422, 'Anda sudah terdaftar sebagai pembimbing untuk mahasiswa ini.');
            }

            Dosen::whereKey($dosen->id)
                ->lockForUpdate()
                ->firstOrFail();

            $kapasitas = KapasitasPembimbing::where('dosen_id', $dosen->id)
                ->lockForUpdate()
                ->first();

            if (! $kapasitas || ! $kapasitas->is_available) {
                abort(422, 'Anda sedang tidak tersedia sebagai pembimbing.');
            }

            $jumlahBimbingan = $dosen->mahasiswaBimbingan()->count();

            if ($jumlahBimbingan >= $kapasitas->kuota_maksimal) {
                abort(422, 'Kuota bimbingan Anda sudah penuh.');
            }

            PembimbingSkripsi::create([
                'mahasiswa_id' => $pengajuan->mahasiswa_id,
                'dosen_id' => $dosen->id,
                'posisi' => $pengajuan->posisi,
                'pengajuan_pembimbing_id' => $pengajuan->id,
                'tanggal_penetapan' => now()->toDateString(),
            ]);

            $pengajuan->update([
                'status' => 'approved',
                'tanggal_keputusan' => now(),
            ]);
        }, attempts: 3);

        return back()->with('success', 'Pengajuan mahasiswa berhasil disetujui.');
    }

    public function reject(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'dosen', 403);

        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:1000'],
        ]);

        $dosen = Dosen::where('user_id', auth()->id())->firstOrFail();

        DB::transaction(function () use ($id, $dosen, $validated): void {
            $pengajuan = PengajuanPembimbing::whereKey($id)
                ->where('dosen_id', $dosen->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pengajuan->status !== 'pending') {
                abort(422, 'Pengajuan ini sudah diproses.');
            }

            $pengajuan->update([
                'status' => 'rejected',
                'alasan_penolakan' => $validated['alasan_penolakan'],
                'tanggal_keputusan' => now(),
            ]);
        }, attempts: 3);

        return back()->with('success', 'Pengajuan mahasiswa berhasil ditolak.');
    }
}
