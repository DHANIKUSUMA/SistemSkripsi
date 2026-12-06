<?php

namespace App\Http\Controllers;

use App\Models\PembimbingSkripsi;
use App\Models\SesiLab;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SesiLabDownloadController extends Controller
{
    public function __invoke(SesiLab $sesi): StreamedResponse
    {
        $user = auth()->user();

        if ($user === null) {
            abort(403);
        }

        if ($user->role === 'mahasiswa') {
            abort_unless(
                $user->mahasiswa !== null && $user->mahasiswa->id === $sesi->mahasiswa_id,
                403
            );
        } elseif ($user->role === 'dosen') {
            $dosenId = $user->dosen?->id;

            $isAssignedAdvisor = $dosenId !== null
                && $dosenId === $sesi->dosen_id
                && PembimbingSkripsi::where('mahasiswa_id', $sesi->mahasiswa_id)
                    ->where('dosen_id', $dosenId)
                    ->exists();

            abort_unless($isAssignedAdvisor, 403);
        } else {
            abort(403);
        }

        if ($sesi->path_file === null || ! Storage::disk(SesiLab::PRIVATE_DISK)->exists($sesi->path_file)) {
            abort(404, 'File log laboratorium tidak ditemukan.');
        }

        return Storage::disk(SesiLab::PRIVATE_DISK)->download(
            $sesi->path_file,
            $sesi->nama_file_asli ?: 'log-lab'
        );
    }
}
