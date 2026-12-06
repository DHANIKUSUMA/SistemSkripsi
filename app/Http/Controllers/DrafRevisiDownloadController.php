<?php

namespace App\Http\Controllers;

use App\Models\DrafRevisi;
use App\Models\PembimbingSkripsi;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DrafRevisiDownloadController extends Controller
{
    public function __invoke(DrafRevisi $draf): StreamedResponse
    {
        $user = auth()->user();

        if ($user === null) {
            abort(403);
        }

        if ($user->role === 'mahasiswa') {
            abort_unless(
                $user->mahasiswa !== null && $user->mahasiswa->id === $draf->mahasiswa_id,
                403
            );
        } elseif ($user->role === 'dosen') {
            $dosenId = $user->dosen?->id;

            $isAssignedAdvisor = $dosenId !== null
                && $dosenId === $draf->dosen_id
                && PembimbingSkripsi::where('mahasiswa_id', $draf->mahasiswa_id)
                    ->where('dosen_id', $dosenId)
                    ->exists();

            abort_unless($isAssignedAdvisor, 403);
        } else {
            abort(403);
        }

        $disk = Storage::disk(DrafRevisi::PRIVATE_DISK);

        if (! $disk->exists($draf->path_file)) {
            abort(404, 'File draf revisi tidak ditemukan.');
        }

        return $disk->download($draf->path_file, $draf->nama_file_asli);
    }
}
