<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\PembimbingSkripsi;
use App\Models\SesiLab;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SesiLabController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()?->role === 'dosen', 403);

        $dosen = Dosen::where('user_id', auth()->id())->firstOrFail();

        $sesiList = $dosen->sesiLab()
            ->with(['mahasiswa.user', 'pembimbingSkripsi', 'verifikator.user'])
            ->whereHas('pembimbingSkripsi', fn ($query) => $query->where('dosen_id', $dosen->id))
            ->get();

        return view('dosen.sesi-lab.index', compact('sesiList'));
    }

    public function verify(Request $request, SesiLab $sesi): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'dosen', 403);

        $validated = $request->validate([
            'keputusan' => [
                'required',
                'string',
                Rule::in([SesiLab::STATUS_VERIFIED, SesiLab::STATUS_REJECTED]),
            ],
            'catatan_verifikasi' => [
                'required_if:keputusan,'.SesiLab::STATUS_REJECTED,
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        DB::transaction(function () use ($validated, $sesi): void {
            $dosen = Dosen::where('user_id', auth()->id())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedSesi = SesiLab::whereKey($sesi->id)
                ->lockForUpdate()
                ->firstOrFail();

            $isAuthorized = $lockedSesi->dosen_id === $dosen->id
                && PembimbingSkripsi::where('mahasiswa_id', $lockedSesi->mahasiswa_id)
                    ->where('dosen_id', $dosen->id)
                    ->exists();

            if (! $isAuthorized) {
                abort(403, 'Anda tidak berwenang memverifikasi sesi laboratorium mahasiswa ini.');
            }

            if ($lockedSesi->status !== SesiLab::STATUS_PENDING) {
                abort(422, 'Sesi laboratorium ini sudah memiliki keputusan verifikasi.');
            }

            $lockedSesi->status = $validated['keputusan'];
            $lockedSesi->catatan_verifikasi = isset($validated['catatan_verifikasi']) && trim($validated['catatan_verifikasi']) !== ''
                ? trim($validated['catatan_verifikasi'])
                : null;
            $lockedSesi->diverifikasi_oleh_dosen_id = $dosen->id;
            $lockedSesi->tanggal_verifikasi = now();
            $lockedSesi->save();
        }, attempts: 3);

        $message = $validated['keputusan'] === SesiLab::STATUS_VERIFIED
            ? 'Sesi laboratorium berhasil diverifikasi.'
            : 'Sesi laboratorium ditolak dan catatan penolakan telah disimpan.';

        return back()->with('success', $message);
    }
}
