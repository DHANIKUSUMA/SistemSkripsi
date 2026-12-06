<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Services\Siakad\Data\SyncResultData;
use App\Services\Siakad\Exceptions\SiakadException;
use App\Services\Siakad\SiakadSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiakadSyncController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $configStatus = [
            'base_url_configured' => filled(config('siakad.base_url')),
            'token_configured' => filled(config('siakad.token')),
            'endpoints' => [
                'mahasiswa' => filled(config('siakad.endpoints.mahasiswa')),
                'dosen' => filled(config('siakad.endpoints.dosen')),
                'registrasi_akademik' => filled(config('siakad.endpoints.registrasi_akademik')),
            ],
        ];

        $stats = [
            'mahasiswa_count' => Mahasiswa::count(),
            'dosen_count' => Dosen::count(),
        ];

        return view('admin.siakad-sync.index', compact('configStatus', 'stats'));
    }

    public function store(Request $request, SiakadSyncService $syncService): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $validated = $request->validate([
            'sync_type' => ['required', 'in:all,mahasiswa,dosen,registrasi_akademik'],
            'identifier' => ['nullable', 'string', 'max:100'],
        ]);

        $identifier = isset($validated['identifier']) && trim($validated['identifier']) !== ''
            ? trim($validated['identifier'])
            : null;
        $userId = $request->user()?->id;

        try {
            $results = match ($validated['sync_type']) {
                'mahasiswa' => [$syncService->syncMahasiswa($identifier, $userId)],
                'dosen' => [$syncService->syncDosen($identifier, $userId)],
                'registrasi_akademik' => [$syncService->syncRegistrasiAkademik($identifier, $userId)],
                'all' => array_values($syncService->syncAll($identifier, $userId)),
            };
        } catch (SiakadException $exception) {
            return redirect()
                ->route('admin.siakad-sync.index')
                ->withInput()
                ->withErrors([
                    'sync' => $this->sanitizeMessage($exception->getMessage()),
                ]);
        }

        $serializedResults = array_map(
            fn (SyncResultData $result): array => $result->toArray(),
            $results
        );

        return redirect()
            ->route('admin.siakad-sync.index')
            ->with('success', 'Sinkronisasi SISRI/SIAKAD berhasil dijalankan.')
            ->with('sync_results', $serializedResults);
    }

    private function sanitizeMessage(string $message): string
    {
        $token = trim((string) config('siakad.token', ''));

        if ($token === '') {
            return $message;
        }

        return str_replace($token, '[REDACTED]', $message);
    }
}
