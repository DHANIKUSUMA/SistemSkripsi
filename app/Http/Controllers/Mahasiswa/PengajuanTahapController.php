<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\DrafRevisi;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Models\PengajuanTahapSkripsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PengajuanTahapController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'mahasiswa', 403);

        $validated = $request->validate([
            'pembimbing_skripsi_id' => ['required', 'integer', 'exists:pembimbing_skripsi,id'],
            'tahap' => ['required', 'string', Rule::in(PengajuanTahapSkripsi::VALID_TAHAP)],
            'draf_revisi_id' => ['nullable', 'integer', 'exists:draf_revisi,id'],
            'catatan_mahasiswa' => ['nullable', 'string', 'max:1000'],
        ]);

        $mahasiswa = Mahasiswa::where('user_id', auth()->id())->firstOrFail();

        DB::transaction(function () use ($validated, $mahasiswa): void {
            $lockedMahasiswa = Mahasiswa::whereKey($mahasiswa->id)
                ->lockForUpdate()
                ->firstOrFail();

            $pembimbing = PembimbingSkripsi::whereKey((int) $validated['pembimbing_skripsi_id'])
                ->where('mahasiswa_id', $lockedMahasiswa->id)
                ->lockForUpdate()
                ->first();

            if ($pembimbing === null) {
                abort(403, 'Anda hanya dapat mengajukan persetujuan kepada dosen pembimbing Anda sendiri.');
            }

            $tahap = $validated['tahap'];
            $currentPhase = $lockedMahasiswa->tahap_skripsi ?: Mahasiswa::TAHAP_BIMBINGAN;
            $expectedPhase = $tahap === PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL
                ? Mahasiswa::TAHAP_BIMBINGAN
                : Mahasiswa::TAHAP_ACC_SEMINAR_PROPOSAL;

            if ($currentPhase !== $expectedPhase) {
                abort(422, 'Pengajuan tidak sesuai dengan fase skripsi Anda saat ini.');
            }

            $alreadySubmitted = PengajuanTahapSkripsi::where('mahasiswa_id', $lockedMahasiswa->id)
                ->where('tahap', $tahap)
                ->whereIn('status', [
                    PengajuanTahapSkripsi::STATUS_PENDING,
                    PengajuanTahapSkripsi::STATUS_APPROVED,
                ])
                ->lockForUpdate()
                ->exists();

            if ($alreadySubmitted) {
                abort(422, 'Pengajuan untuk tahap ini masih menunggu persetujuan atau sudah disetujui.');
            }

            $drafId = isset($validated['draf_revisi_id']) ? (int) $validated['draf_revisi_id'] : null;

            if ($drafId !== null) {
                $draf = DrafRevisi::whereKey($drafId)
                    ->where('mahasiswa_id', $lockedMahasiswa->id)
                    ->lockForUpdate()
                    ->first();

                if ($draf === null) {
                    abort(403, 'Draf revisi tidak dimiliki oleh akun Anda.');
                }

                if ($draf->status !== DrafRevisi::STATUS_APPROVED) {
                    abort(422, 'Draf yang dipilih harus sudah diverifikasi/ACC oleh dosen pembimbing.');
                }
            } else {
                $hasApprovedDraft = DrafRevisi::where('mahasiswa_id', $lockedMahasiswa->id)
                    ->where('status', DrafRevisi::STATUS_APPROVED)
                    ->lockForUpdate()
                    ->exists();

                if (! $hasApprovedDraft) {
                    abort(422, 'Minimal harus ada satu draf revisi yang telah diverifikasi/ACC sebelum mengajukan persetujuan tahap.');
                }
            }

            PengajuanTahapSkripsi::create([
                'mahasiswa_id' => $lockedMahasiswa->id,
                'pembimbing_skripsi_id' => $pembimbing->id,
                'dosen_id' => $pembimbing->dosen_id,
                'draf_revisi_id' => $drafId,
                'tahap' => $tahap,
                'status' => PengajuanTahapSkripsi::STATUS_PENDING,
                'catatan_mahasiswa' => isset($validated['catatan_mahasiswa']) && trim($validated['catatan_mahasiswa']) !== ''
                    ? trim($validated['catatan_mahasiswa'])
                    : null,
                'tanggal_pengajuan' => now(),
            ]);
        }, attempts: 3);

        return redirect()
            ->route('mahasiswa.bimbingan.index')
            ->with('success', 'Pengajuan persetujuan tahap berhasil dikirim kepada dosen pembimbing.');
    }
}
