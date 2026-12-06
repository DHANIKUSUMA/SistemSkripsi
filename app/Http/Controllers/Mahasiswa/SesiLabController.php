<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Models\SesiLab;
use App\Services\Skripsi\InactivityEvaluationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class SesiLabController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()?->role === 'mahasiswa', 403);

        $mahasiswa = Mahasiswa::where('user_id', auth()->id())->firstOrFail();

        $pembimbingList = $mahasiswa->pembimbingSkripsi()
            ->with('dosen.user')
            ->orderBy('posisi')
            ->get();

        $sesiList = $mahasiswa->sesiLab()
            ->with(['dosen.user', 'pembimbingSkripsi', 'verifikator.user'])
            ->get();

        $verifiedCount = $sesiList->where('status', SesiLab::STATUS_VERIFIED)->count();
        $minSessions = max(1, (int) config('skripsi.lab_sessions.min_verified_sessions', 5));

        return view('mahasiswa.sesi-lab.index', compact(
            'mahasiswa',
            'pembimbingList',
            'sesiList',
            'verifiedCount',
            'minSessions'
        ));
    }

    public function store(Request $request, InactivityEvaluationService $inactivityService): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'mahasiswa', 403);

        $validated = $request->validate([
            'pembimbing_skripsi_id' => ['required', 'integer', 'exists:pembimbing_skripsi,id'],
            'tanggal_sesi' => ['required', 'date', 'before_or_equal:today'],
            'waktu_mulai' => ['required', 'date_format:H:i'],
            'waktu_selesai' => ['required', 'date_format:H:i', 'after:waktu_mulai'],
            'ruang_lab' => ['nullable', 'string', 'max:120'],
            'deskripsi_progres' => ['required', 'string', 'max:2000'],
            'file_log' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png,doc,docx',
                'mimetypes:application/pdf,image/jpeg,image/png,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'max:5120',
            ],
        ]);

        $mahasiswa = Mahasiswa::where('user_id', auth()->id())->firstOrFail();
        $storedPath = null;

        try {
            DB::transaction(function () use ($request, $validated, $mahasiswa, $inactivityService, &$storedPath): void {
                $lockedMahasiswa = Mahasiswa::whereKey($mahasiswa->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $pembimbing = PembimbingSkripsi::whereKey((int) $validated['pembimbing_skripsi_id'])
                    ->where('mahasiswa_id', $lockedMahasiswa->id)
                    ->lockForUpdate()
                    ->first();

                if ($pembimbing === null) {
                    abort(403, 'Anda hanya dapat mencatat sesi laboratorium untuk penetapan pembimbing Anda sendiri.');
                }

                $startTime = $validated['waktu_mulai'].':00';
                $endTime = $validated['waktu_selesai'].':00';

                $hasOverlappingSession = SesiLab::where('mahasiswa_id', $lockedMahasiswa->id)
                    ->whereDate('tanggal_sesi', $validated['tanggal_sesi'])
                    ->where('status', '!=', SesiLab::STATUS_REJECTED)
                    ->where('waktu_mulai', '<', $endTime)
                    ->where('waktu_selesai', '>', $startTime)
                    ->lockForUpdate()
                    ->exists();

                if ($hasOverlappingSession) {
                    throw ValidationException::withMessages([
                        'waktu_mulai' => 'Sesi laboratorium pada tanggal dan rentang waktu tersebut sudah tercatat atau bertabrakan.',
                    ]);
                }

                $fileMeta = [
                    'nama_file_asli' => null,
                    'path_file' => null,
                    'mime_type' => null,
                    'ukuran_file' => null,
                ];

                if ($request->hasFile('file_log')) {
                    /** @var UploadedFile $file */
                    $file = $request->file('file_log');
                    $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
                    $storedName = Str::uuid()->toString().'.'.$extension;
                    $storedPath = Storage::disk(SesiLab::PRIVATE_DISK)
                        ->putFileAs("sesi-lab/{$lockedMahasiswa->id}", $file, $storedName);

                    if (! is_string($storedPath) || $storedPath === '') {
                        abort(500, 'Gagal menyimpan file log progres laboratorium.');
                    }

                    $fileMeta = [
                        'nama_file_asli' => basename($file->getClientOriginalName()),
                        'path_file' => $storedPath,
                        'mime_type' => (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream'),
                        'ukuran_file' => (int) ($file->getSize() ?: 0),
                    ];
                }

                SesiLab::create([
                    'mahasiswa_id' => $lockedMahasiswa->id,
                    'pembimbing_skripsi_id' => $pembimbing->id,
                    'dosen_id' => $pembimbing->dosen_id,
                    'tanggal_sesi' => $validated['tanggal_sesi'],
                    'waktu_mulai' => $startTime,
                    'waktu_selesai' => $endTime,
                    'ruang_lab' => isset($validated['ruang_lab']) && trim($validated['ruang_lab']) !== ''
                        ? trim($validated['ruang_lab'])
                        : null,
                    'deskripsi_progres' => trim($validated['deskripsi_progres']),
                    'nama_file_asli' => $fileMeta['nama_file_asli'],
                    'path_file' => $fileMeta['path_file'],
                    'mime_type' => $fileMeta['mime_type'],
                    'ukuran_file' => $fileMeta['ukuran_file'],
                    'status' => SesiLab::STATUS_PENDING,
                ]);

                $now = CarbonImmutable::now();
                $lockedMahasiswa->aktivitas_terakhir_at = $now;
                $lockedMahasiswa->save();

                $inactivityService->evaluateMahasiswa($lockedMahasiswa, $now);
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk(SesiLab::PRIVATE_DISK)->delete($storedPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('mahasiswa.sesi-lab.index')
            ->with('success', 'Sesi laboratorium berhasil dicatat dan menunggu verifikasi dosen pembimbing.');
    }
}
