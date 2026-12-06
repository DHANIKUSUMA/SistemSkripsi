<?php

namespace App\Http\Controllers\Korprodi;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\KapasitasPembimbing;
use App\Models\PembimbingSkripsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KapasitasPembimbingController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->role === 'korprodi', 403);

        $dosen = Dosen::with(['kapasitasPembimbing', 'user'])
            ->withCount('mahasiswaBimbingan')
            ->get();

        $data = $dosen->map(function (Dosen $item): array {
            $kapasitas = $item->kapasitasPembimbing;
            $jumlah = $item->mahasiswa_bimbingan_count;

            return [
                'dosen' => $item,
                'kapasitas' => $kapasitas,
                'jumlah_bimbingan' => $jumlah,
                'sisa_kuota' => $kapasitas
                    ? max(0, $kapasitas->kuota_maksimal - $jumlah)
                    : 0,
            ];
        });

        return view('korprodi.kapasitas-pembimbing.index', compact('data'));
    }

    public function update(Request $request, Dosen $dosen): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'korprodi', 403);

        $validated = $request->validate([
            'kuota_maksimal' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'is_available' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($dosen, $validated): void {
            Dosen::whereKey($dosen->id)
                ->lockForUpdate()
                ->firstOrFail();

            $kapasitas = KapasitasPembimbing::where('dosen_id', $dosen->id)
                ->lockForUpdate()
                ->first();

            $jumlahBimbingan = PembimbingSkripsi::where('dosen_id', $dosen->id)->count();

            if ($validated['kuota_maksimal'] < $jumlahBimbingan) {
                abort(
                    422,
                    'Kuota maksimal tidak boleh lebih kecil dari jumlah mahasiswa yang sedang dibimbing.'
                );
            }

            if ($kapasitas === null) {
                $kapasitas = new KapasitasPembimbing([
                    'dosen_id' => $dosen->id,
                ]);
            }

            $kapasitas->kuota_maksimal = $validated['kuota_maksimal'];
            $kapasitas->is_available = $validated['is_available'];
            $kapasitas->save();
        }, attempts: 3);

        return back()->with('success', 'Kapasitas dosen berhasil diperbarui.');
    }
}
