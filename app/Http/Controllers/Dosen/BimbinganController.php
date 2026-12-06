<?php

namespace App\Http\Controllers\Dosen;

use App\Events\DrafRevisiDiverifikasi;
use App\Events\PengajuanTahapDiputuskan;
use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\DrafRevisi;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Models\PengajuanTahapSkripsi;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BimbinganController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()?->role === 'dosen', 403);

        $dosen = Dosen::where('user_id', auth()->id())->firstOrFail();

        $riwayatBimbingan = $dosen->bimbingan()
            ->with(['mahasiswa.user', 'pembimbingSkripsi', 'drafRevisi'])
            ->whereHas('pembimbingSkripsi', fn ($query) => $query->where('dosen_id', $dosen->id))
            ->get();

        $riwayatDraf = $dosen->drafRevisi()
            ->with(['mahasiswa.user', 'pembimbingSkripsi', 'bimbingan', 'verifikator.user'])
            ->whereHas('pembimbingSkripsi', fn ($query) => $query->where('dosen_id', $dosen->id))
            ->get();

        $pengajuanTahap = $dosen->pengajuanTahapSkripsi()
            ->with(['mahasiswa.user', 'pembimbingSkripsi', 'drafRevisi', 'diputuskanOleh.user'])
            ->whereHas('pembimbingSkripsi', fn ($query) => $query->where('dosen_id', $dosen->id))
            ->get();

        return view('dosen.bimbingan.index', compact(
            'riwayatBimbingan',
            'riwayatDraf',
            'pengajuanTahap'
        ));
    }

    public function verifyDraf(Request $request, DrafRevisi $draf): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'dosen', 403);

        $validated = $request->validate([
            'keputusan' => [
                'required',
                'string',
                Rule::in([DrafRevisi::STATUS_APPROVED, DrafRevisi::STATUS_NEEDS_REVISION]),
            ],
            'catatan_revisi' => [
                'required_if:keputusan,'.DrafRevisi::STATUS_NEEDS_REVISION,
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        DB::transaction(function () use ($validated, $draf): void {
            $dosen = Dosen::where('user_id', auth()->id())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedDraf = DrafRevisi::whereKey($draf->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureAssignedAdvisor($lockedDraf->mahasiswa_id, $lockedDraf->dosen_id, $dosen->id);

            if ($lockedDraf->status !== DrafRevisi::STATUS_SUBMITTED) {
                abort(422, 'Draf ini sudah memiliki keputusan verifikasi.');
            }

            $lockedDraf->status = $validated['keputusan'];
            $lockedDraf->catatan_revisi = isset($validated['catatan_revisi']) && trim($validated['catatan_revisi']) !== ''
                ? trim($validated['catatan_revisi'])
                : null;
            $lockedDraf->diverifikasi_oleh_dosen_id = $dosen->id;
            $lockedDraf->tanggal_verifikasi = now();
            $lockedDraf->save();

            $mahasiswa = Mahasiswa::whereKey($lockedDraf->mahasiswa_id)->firstOrFail();

            DB::afterCommit(function () use ($lockedDraf, $mahasiswa, $dosen): void {
                event(new DrafRevisiDiverifikasi(
                    drafRevisi: $lockedDraf,
                    mahasiswa: $mahasiswa,
                    dosen: $dosen,
                    occurredAt: CarbonImmutable::now(),
                ));
            });
        }, attempts: 3);

        $message = $validated['keputusan'] === DrafRevisi::STATUS_APPROVED
            ? 'Draf revisi berhasil diverifikasi dan disetujui (ACC).'
            : 'Catatan revisi untuk draf mahasiswa berhasil disimpan.';

        return back()->with('success', $message);
    }

    public function approveTahap(PengajuanTahapSkripsi $pengajuan): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'dosen', 403);

        DB::transaction(function () use ($pengajuan): void {
            $dosen = Dosen::where('user_id', auth()->id())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPengajuan = PengajuanTahapSkripsi::whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureAssignedAdvisor($lockedPengajuan->mahasiswa_id, $lockedPengajuan->dosen_id, $dosen->id);

            if ($lockedPengajuan->status !== PengajuanTahapSkripsi::STATUS_PENDING) {
                abort(422, 'Pengajuan tahap ini sudah diputuskan sebelumnya.');
            }

            $mahasiswa = Mahasiswa::whereKey($lockedPengajuan->mahasiswa_id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentPhase = $mahasiswa->tahap_skripsi ?: Mahasiswa::TAHAP_BIMBINGAN;
            $expectedPhase = $lockedPengajuan->tahap === PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL
                ? Mahasiswa::TAHAP_BIMBINGAN
                : Mahasiswa::TAHAP_ACC_SEMINAR_PROPOSAL;

            if ($currentPhase !== $expectedPhase) {
                abort(422, 'Pengajuan tidak dapat disetujui karena mahasiswa berada pada fase yang tidak sesuai.');
            }

            if ($lockedPengajuan->draf_revisi_id !== null) {
                $draf = DrafRevisi::whereKey($lockedPengajuan->draf_revisi_id)
                    ->where('mahasiswa_id', $mahasiswa->id)
                    ->lockForUpdate()
                    ->first();

                if ($draf === null || $draf->status !== DrafRevisi::STATUS_APPROVED) {
                    abort(422, 'Pengajuan belum memenuhi prasyarat karena draf terlampir belum disetujui (ACC).');
                }
            } else {
                $hasApprovedDraft = DrafRevisi::where('mahasiswa_id', $mahasiswa->id)
                    ->where('status', DrafRevisi::STATUS_APPROVED)
                    ->lockForUpdate()
                    ->exists();

                if (! $hasApprovedDraft) {
                    abort(422, 'Pengajuan belum memenuhi prasyarat karena belum ada draf revisi yang disetujui (ACC).');
                }
            }

            $lockedPengajuan->status = PengajuanTahapSkripsi::STATUS_APPROVED;
            $lockedPengajuan->diputuskan_oleh_dosen_id = $dosen->id;
            $lockedPengajuan->tanggal_keputusan = now();
            $lockedPengajuan->save();

            $mahasiswa->tahap_skripsi = $lockedPengajuan->tahap === PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL
                ? Mahasiswa::TAHAP_ACC_SEMINAR_PROPOSAL
                : Mahasiswa::TAHAP_ACC_SIDANG;
            $mahasiswa->save();

            DB::afterCommit(function () use ($lockedPengajuan, $mahasiswa, $dosen): void {
                event(new PengajuanTahapDiputuskan(
                    pengajuan: $lockedPengajuan,
                    mahasiswa: $mahasiswa,
                    dosen: $dosen,
                    occurredAt: CarbonImmutable::now(),
                ));
            });
        }, attempts: 3);

        return back()->with('success', 'Pengajuan persetujuan tahap berhasil disetujui (ACC).');
    }

    public function rejectTahap(Request $request, PengajuanTahapSkripsi $pengajuan): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'dosen', 403);

        $validated = $request->validate([
            'catatan_dosen' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($validated, $pengajuan): void {
            $dosen = Dosen::where('user_id', auth()->id())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPengajuan = PengajuanTahapSkripsi::whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureAssignedAdvisor($lockedPengajuan->mahasiswa_id, $lockedPengajuan->dosen_id, $dosen->id);

            if ($lockedPengajuan->status !== PengajuanTahapSkripsi::STATUS_PENDING) {
                abort(422, 'Pengajuan tahap ini sudah diputuskan sebelumnya.');
            }

            $lockedPengajuan->status = PengajuanTahapSkripsi::STATUS_REJECTED;
            $lockedPengajuan->catatan_dosen = trim($validated['catatan_dosen']);
            $lockedPengajuan->diputuskan_oleh_dosen_id = $dosen->id;
            $lockedPengajuan->tanggal_keputusan = now();
            $lockedPengajuan->save();

            $mahasiswa = Mahasiswa::whereKey($lockedPengajuan->mahasiswa_id)->firstOrFail();

            DB::afterCommit(function () use ($lockedPengajuan, $mahasiswa, $dosen): void {
                event(new PengajuanTahapDiputuskan(
                    pengajuan: $lockedPengajuan,
                    mahasiswa: $mahasiswa,
                    dosen: $dosen,
                    occurredAt: CarbonImmutable::now(),
                ));
            });
        }, attempts: 3);

        return back()->with('success', 'Pengajuan tahap ditolak dan catatan revisi telah disimpan.');
    }

    private function ensureAssignedAdvisor(int $mahasiswaId, int $targetDosenId, int $actingDosenId): void
    {
        $isAssigned = $targetDosenId === $actingDosenId
            && PembimbingSkripsi::where('mahasiswa_id', $mahasiswaId)
                ->where('dosen_id', $actingDosenId)
                ->exists();

        if (! $isAssigned) {
            abort(403, 'Anda tidak tercatat sebagai dosen pembimbing tujuan untuk mahasiswa ini.');
        }
    }
}
