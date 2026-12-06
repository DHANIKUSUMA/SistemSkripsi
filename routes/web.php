
<?php

use App\Http\Controllers\Admin\InactivityConfigurationController;
use App\Http\Controllers\Admin\SiakadSyncController;
use App\Http\Controllers\Admin\SiakadSyncLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dosen\BimbinganController as DosenBimbinganController;
use App\Http\Controllers\Dosen\PengajuanPembimbingController as DosenPengajuanController;
use App\Http\Controllers\Dosen\SesiLabController as DosenSesiLabController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\DrafRevisiDownloadController;
use App\Http\Controllers\Korprodi\KapasitasPembimbingController;
use App\Http\Controllers\Korprodi\RekapSesiLabController;
use App\Http\Controllers\Mahasiswa\BimbinganController as MahasiswaBimbinganController;
use App\Http\Controllers\Mahasiswa\PengajuanPembimbingController as MahasiswaPengajuanController;
use App\Http\Controllers\Mahasiswa\PengajuanTahapController as MahasiswaPengajuanTahapController;
use App\Http\Controllers\Mahasiswa\SesiLabController as MahasiswaSesiLabController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SesiLabDownloadController;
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

    // Pusat Notifikasi
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');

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

            Route::get('/inactivity-configuration', [InactivityConfigurationController::class, 'index'])
                ->name('inactivity-configuration.index');
            Route::put('/inactivity-configuration', [InactivityConfigurationController::class, 'update'])
                ->name('inactivity-configuration.update');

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

        Route::get('/bimbingan', [MahasiswaBimbinganController::class, 'index'])
            ->name('bimbingan.index');

        Route::post('/bimbingan', [MahasiswaBimbinganController::class, 'store'])
            ->name('bimbingan.store');

        Route::post('/bimbingan/draf', [MahasiswaBimbinganController::class, 'storeDraf'])
            ->name('bimbingan.draf.store');

        Route::post('/pengajuan-tahap', [MahasiswaPengajuanTahapController::class, 'store'])
            ->name('pengajuan-tahap.store');

        Route::get('/sesi-lab', [MahasiswaSesiLabController::class, 'index'])
            ->name('sesi-lab.index');

        Route::post('/sesi-lab', [MahasiswaSesiLabController::class, 'store'])
            ->name('sesi-lab.store');
    });

    // DOSEN
    Route::middleware('role:dosen')->prefix('dosen')->name('dosen.')->group(function () {
        Route::get('/pengajuan-pembimbing', [DosenPengajuanController::class, 'index'])
            ->name('pengajuan-pembimbing.index');

        Route::patch('/pengajuan-pembimbing/{id}/approve', [DosenPengajuanController::class, 'approve'])
            ->name('pengajuan-pembimbing.approve');

        Route::patch('/pengajuan-pembimbing/{id}/reject', [DosenPengajuanController::class, 'reject'])
            ->name('pengajuan-pembimbing.reject');

        Route::get('/bimbingan', [DosenBimbinganController::class, 'index'])
            ->name('bimbingan.index');

        Route::patch('/draf-revisi/{draf}/verify', [DosenBimbinganController::class, 'verifyDraf'])
            ->name('draf-revisi.verify');

        Route::patch('/pengajuan-tahap/{pengajuan}/approve', [DosenBimbinganController::class, 'approveTahap'])
            ->name('pengajuan-tahap.approve');

        Route::patch('/pengajuan-tahap/{pengajuan}/reject', [DosenBimbinganController::class, 'rejectTahap'])
            ->name('pengajuan-tahap.reject');

        Route::get('/sesi-lab', [DosenSesiLabController::class, 'index'])
            ->name('sesi-lab.index');

        Route::patch('/sesi-lab/{sesi}/verify', [DosenSesiLabController::class, 'verify'])
            ->name('sesi-lab.verify');
    });

    // UNDUH DRAF & LOG LAB PRIVAT (MAHASISWA PEMILIK & DOSEN PEMBIMBING TUJUAN)
    Route::middleware('role:mahasiswa,dosen')->group(function () {
        Route::get('/draf-revisi/{draf}/download', DrafRevisiDownloadController::class)
            ->name('draf-revisi.download');

        Route::get('/sesi-lab/{sesi}/download', SesiLabDownloadController::class)
            ->name('sesi-lab.download');
    });

    // KORPRODI
    Route::middleware('role:korprodi')->prefix('korprodi')->name('korprodi.')->group(function () {
        Route::get('/kapasitas-pembimbing', [KapasitasPembimbingController::class, 'index'])
            ->name('kapasitas-pembimbing.index');

        Route::put('/kapasitas-pembimbing/{dosen}', [KapasitasPembimbingController::class, 'update'])
            ->name('kapasitas-pembimbing.update');

        Route::get('/rekap-sesi-lab', [RekapSesiLabController::class, 'index'])
            ->name('rekap-sesi-lab.index');

        Route::get('/rekap-sesi-lab/{mahasiswa}', [RekapSesiLabController::class, 'show'])
            ->name('rekap-sesi-lab.show');
    });

});
