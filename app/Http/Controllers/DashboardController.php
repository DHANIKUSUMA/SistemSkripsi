<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if (!$user->is_active) {
            abort(403, 'Akun tidak aktif.');
        }

        $dashboards = [
            'admin' => 'dashboards.admin',
            'korprodi' => 'dashboards.korprodi',
            'dosen' => 'dashboards.dosen',
            'mahasiswa' => 'dashboards.mahasiswa',
        ];

        if (!isset($dashboards[$user->role])) {
            abort(403, 'Role pengguna tidak valid.');
        }

        return view($dashboards[$user->role], [
            'user' => $user,
        ]);
    }
}
