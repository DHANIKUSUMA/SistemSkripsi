<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Events\DrafRevisiDiunggah;
use App\Http\Controllers\Controller;
use App\Models\Bimbingan;
use App\Models\DrafRevisi;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Services\Skripsi\InactivityEvaluationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class BimbinganController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()?->role === 'mahasiswa', 403);

        $mahasiswa = Mahasiswa::where('user_id', auth()->id())->firstOrFail();

        $pembimbingList = $mahasiswa->pembimbingSkripsi()
            ->with('dosen.user')
            ->orderBy('posisi')
            ->get();

        $riwayatBimbingan = $mahasiswa->bimbingan()
            ->with(['dosen.user', 'pembimbingSkripsi', 'drafRevisi'])
            ->get();

        $riwayatDraf = $mahasiswa->drafRevisi()
            ->with(['dosen.user', 'pembimbingSkripsi', 'bimbingan', 'verifikator.user'])
            ->get();

        $drafApprovedList = $riwayatDraf
            ->where('status', DrafRevisi::STATUS_APPROVED)
            ->values();

        $pengajuanTahapList = $mahasiswa->pengajuanTahapSkripsi()
            ->with(['dosen.user', 'pembimbingSkripsi', 'drafRevisi', 'diputuskanOleh.user'])
            ->get();

        return view('mahasiswa.bimbingan.index', compact(
            'mahasiswa',
            'pembimbingList',
            'riwayatBimbingan',
            'riwayatDraf',
            'drafApprovedList',
            'pengajuanTahapList'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'mahasiswa', 403);

        $validated = $request->validate([
            'pembimbing_skripsi_id' => ['required', 'integer', 'exists:pembimbing_skripsi,id'],
            'tanggal_bimbingan' => ['required', 'date', 'before_or_equal:today'],
            'topik' => ['required', 'string', 'max:255'],
            'keterangan' => ['required', 'string', 'max:2000'],
            'file_draf' => [
                'nullable',
                'file',
                'mimes:pdf,doc,docx',
                'mimetypes:application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'max:10240',
            ],
        ]);

        $mahasiswa = Mahasiswa::where('user_id', auth()->id())->firstOrFail();
        $storedPath = null;

        try {
            DB::transaction(function () use ($request, $validated, $mahasiswa, &$storedPath): void {
                $lockedMahasiswa = Mahasiswa::whereKey($mahasiswa->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $pembimbing = $this->resolveOwnedPembimbing(
                    (int) $validated['pembimbing_skripsi_id'],
                    $lockedMahasiswa->id
                );

                $bimbingan = Bimbingan::create([
                    'mahasiswa_id' => $lockedMahasiswa->id,
                    'pembimbing_skripsi_id' => $pembimbing->id,
                    'dosen_id' => $pembimbing->dosen_id,
                    'tanggal_bimbingan' => $validated['tanggal_bimbingan'],
                    'topik' => trim($validated['topik']),
                    'keterangan' => trim($validated['keterangan']),
                    'status' => 'submitted',
                ]);

                if ($request->hasFile('file_draf')) {
                    /** @var UploadedFile $file */
                    $file = $request->file('file_draf');
                    $storedPath = $this->createDrafVersion(
                        mahasiswa: $lockedMahasiswa,
                        pembimbing: $pembimbing,
                        file: $file,
                        bimbinganId: $bimbingan->id,
                        catatan: trim($validated['keterangan'])
                    );
                }

                $this->touchLastActivity($lockedMahasiswa);
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk(DrafRevisi::PRIVATE_DISK)->delete($storedPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('mahasiswa.bimbingan.index')
            ->with('success', 'Catatan bimbingan berhasil disimpan.');
    }

    public function storeDraf(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'mahasiswa', 403);

        $validated = $request->validate([
            'pembimbing_skripsi_id' => ['required', 'integer', 'exists:pembimbing_skripsi,id'],
            'bimbingan_id' => ['nullable', 'integer', 'exists:bimbingan,id'],
            'file_draf' => [
                'required',
                'file',
                'mimes:pdf,doc,docx',
                'mimetypes:application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'max:10240',
            ],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $mahasiswa = Mahasiswa::where('user_id', auth()->id())->firstOrFail();
        $storedPath = null;

        try {
            DB::transaction(function () use ($request, $validated, $mahasiswa, &$storedPath): void {
                $lockedMahasiswa = Mahasiswa::whereKey($mahasiswa->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $pembimbing = $this->resolveOwnedPembimbing(
                    (int) $validated['pembimbing_skripsi_id'],
                    $lockedMahasiswa->id
                );

                $bimbinganId = isset($validated['bimbingan_id']) ? (int) $validated['bimbingan_id'] : null;

                if ($bimbinganId !== null) {
                    $ownedBimbingan = Bimbingan::whereKey($bimbinganId)
                        ->where('mahasiswa_id', $lockedMahasiswa->id)
                        ->exists();

                    if (! $ownedBimbingan) {
                        abort(403, 'Catatan bimbingan tidak dimiliki oleh akun Anda.');
                    }
                }

                /** @var UploadedFile $file */
                $file = $request->file('file_draf');
                $catatan = isset($validated['catatan']) && trim($validated['catatan']) !== ''
                    ? trim($validated['catatan'])
                    : null;

                $storedPath = $this->createDrafVersion(
                    mahasiswa: $lockedMahasiswa,
                    pembimbing: $pembimbing,
                    file: $file,
                    bimbinganId: $bimbinganId,
                    catatan: $catatan
                );

                $this->touchLastActivity($lockedMahasiswa);
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk(DrafRevisi::PRIVATE_DISK)->delete($storedPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('mahasiswa.bimbingan.index')
            ->with('success', 'Draf revisi berhasil diunggah sebagai versi baru.');
    }

    private function resolveOwnedPembimbing(int $pembimbingSkripsiId, int $mahasiswaId): PembimbingSkripsi
    {
        $pembimbing = PembimbingSkripsi::with('dosen')
            ->whereKey($pembimbingSkripsiId)
            ->where('mahasiswa_id', $mahasiswaId)
            ->lockForUpdate()
            ->first();

        if ($pembimbing === null) {
            abort(403, 'Anda hanya dapat mencatat bimbingan untuk penetapan pembimbing Anda sendiri.');
        }

        return $pembimbing;
    }

    private function createDrafVersion(
        Mahasiswa $mahasiswa,
        PembimbingSkripsi $pembimbing,
        UploadedFile $file,
        ?int $bimbinganId,
        ?string $catatan
    ): string {
        $latestVersion = (int) (DrafRevisi::where('mahasiswa_id', $mahasiswa->id)
            ->lockForUpdate()
            ->max('versi') ?? 0);
        $nextVersion = $latestVersion + 1;

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $storedName = Str::uuid()->toString().'.'.$extension;
        $directory = "bimbingan-draf/{$mahasiswa->id}";
        $storedPath = Storage::disk(DrafRevisi::PRIVATE_DISK)->putFileAs($directory, $file, $storedName);

        if (! is_string($storedPath) || $storedPath === '') {
            abort(500, 'Gagal menyimpan file draf ke penyimpanan privat.');
        }

        $now = CarbonImmutable::now();

        $draf = DrafRevisi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'pembimbing_skripsi_id' => $pembimbing->id,
            'dosen_id' => $pembimbing->dosen_id,
            'bimbingan_id' => $bimbinganId,
            'versi' => $nextVersion,
            'nama_file_asli' => basename($file->getClientOriginalName()),
            'path_file' => $storedPath,
            'mime_type' => (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream'),
            'ukuran_file' => (int) ($file->getSize() ?: 0),
            'catatan' => $catatan,
            'tanggal_unggah' => $now,
            'status' => 'submitted',
        ]);

        $dosen = $pembimbing->dosen;

        DB::afterCommit(function () use ($draf, $mahasiswa, $dosen, $now): void {
            event(new DrafRevisiDiunggah(
                drafRevisi: $draf,
                mahasiswa: $mahasiswa,
                dosen: $dosen,
                occurredAt: $now,
            ));
        });

        return $storedPath;
    }

    private function touchLastActivity(Mahasiswa $mahasiswa): void
    {
        $now = CarbonImmutable::now();
        $mahasiswa->aktivitas_terakhir_at = $now;
        $mahasiswa->save();

        app(InactivityEvaluationService::class)->evaluateMahasiswa($mahasiswa, $now);
    }
}
