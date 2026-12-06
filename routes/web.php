
<?php

use App\Http\Controllers\Admin\SiakadSyncController;
use App\Http\Controllers\Admin\SiakadSyncLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dosen\PengajuanPembimbingController as DosenPengajuanController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\Korprodi\KapasitasPembimbingController;
use App\Http\Controllers\Mahasiswa\PengajuanPembimbingController as MahasiswaPengajuanController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Halaman utama
Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {

    Route::get('/login', function () {
        return view('auth.login');
    })->name('login');

    if (app()->environment(['local', 'testing'])) {
        Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    }

    Route::get('/auth/google/redirect', [
        GoogleAuthController::class,
        'redirect',
    ])->name('google.redirect');

    Route::get('/auth/google/callback', [
        GoogleAuthController::class,
        'callback',
    ])->name('google.callback');

});

// Halaman yang membutuhkan autentikasi.
Route::middleware(['auth', 'active'])->group(function () {

    Route::get('/dashboard', [
        DashboardController::class,
        'index',
    ])->name('dashboard');

    // Profile Breeze
    Route::get('/profile', [
        ProfileController::class,
        'edit',
    ])->name('profile.edit');

    Route::patch('/profile', [
        ProfileController::class,
        'update',
    ])->name('profile.update');

    // Logout
    Route::post('/logout', function () {
        Auth::logout();

        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    // CRUD Admin
    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::resource('users', UserController::class)->except(['destroy']);
            Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
                ->name('users.toggle-status');
            Route::resource('mahasiswa', MahasiswaController::class);
            Route::resource('dosen', DosenController::class);

            Route::get('/siakad-sync', [SiakadSyncController::class, 'index'])
                ->name('siakad-sync.index');
            Route::post('/siakad-sync', [SiakadSyncController::class, 'store'])
                ->name('siakad-sync.store');

            Route::get('/siakad-logs', [SiakadSyncLogController::class, 'index'])
                ->name('siakad-logs.index');
            Route::get('/siakad-logs/{log}', [SiakadSyncLogController::class, 'show'])
                ->name('siakad-logs.show');

        });
});
Route::middleware(['auth', 'active'])->group(function () {

    // MAHASISWA
    Route::middleware('role:mahasiswa')->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        Route::get('/pengajuan-pembimbing', [MahasiswaPengajuanController::class, 'index'])
            ->name('pengajuan-pembimbing.index');

        Route::post('/pengajuan-pembimbing', [MahasiswaPengajuanController::class, 'store'])
            ->name('pengajuan-pembimbing.store');
    });

    // DOSEN
    Route::middleware('role:dosen')->prefix('dosen')->name('dosen.')->group(function () {
        Route::get('/pengajuan-pembimbing', [DosenPengajuanController::class, 'index'])
            ->name('pengajuan-pembimbing.index');

        Route::patch('/pengajuan-pembimbing/{id}/approve', [DosenPengajuanController::class, 'approve'])
            ->name('pengajuan-pembimbing.approve');

        Route::patch('/pengajuan-pembimbing/{id}/reject', [DosenPengajuanController::class, 'reject'])
            ->name('pengajuan-pembimbing.reject');
    });

    // KORPRODI
    Route::middleware('role:korprodi')->prefix('korprodi')->name('korprodi.')->group(function () {
        Route::get('/kapasitas-pembimbing', [KapasitasPembimbingController::class, 'index'])
            ->name('kapasitas-pembimbing.index');

        Route::put('/kapasitas-pembimbing/{dosen}', [KapasitasPembimbingController::class, 'update'])
            ->name('kapasitas-pembimbing.update');
    });

});
