<?php

use App\Http\Controllers\AsprakAccountController;
use App\Http\Controllers\AsprakAuthController;
use App\Http\Controllers\AsprakWorkspaceController;
use App\Http\Controllers\Auth\AsprakEmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BahanHabisPakaiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InspeksiController;
use App\Http\Controllers\InventarisController;
use App\Http\Controllers\PemakaianBhpController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PermohonanPeminjamanController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');

    Route::get('/{broker}/lupa-kata-sandi', [PasswordResetController::class, 'requestForm'])
        ->whereIn('broker', ['asisten', 'asprak'])
        ->name('password.request');
    Route::post('/{broker}/lupa-kata-sandi', [PasswordResetController::class, 'sendLink'])
        ->whereIn('broker', ['asisten', 'asprak'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/{broker}/atur-ulang-kata-sandi/{token}', [PasswordResetController::class, 'resetForm'])
        ->whereIn('broker', ['asisten', 'asprak'])
        ->name('password.reset');
    Route::post('/{broker}/atur-ulang-kata-sandi', [PasswordResetController::class, 'reset'])
        ->whereIn('broker', ['asisten', 'asprak'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::get('/asprak/verifikasi-email', [AsprakEmailVerificationController::class, 'create'])
    ->name('asprak.verify-email');
Route::post('/asprak/verifikasi-email', [AsprakEmailVerificationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('asprak.verify-email.store');
Route::post('/asprak/verifikasi-email/kirim-ulang', [AsprakEmailVerificationController::class, 'resend'])
    ->middleware('throttle:3,1')
    ->name('asprak.verify-email.resend');

Route::get('/asprak/login', [AsprakAuthController::class, 'create'])->name('asprak.login');
Route::post('/asprak/login', [AsprakAuthController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('asprak.login.store');

Route::get('/ajukan-peminjaman', [PermohonanPeminjamanController::class, 'create'])
    ->name('peminjaman.permohonan.create');
Route::post('/ajukan-peminjaman', [PermohonanPeminjamanController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('peminjaman.permohonan.store');

Route::middleware('auth:web')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/asprak-akun', [AsprakAccountController::class, 'index'])->name('asprak-akun.index');
    Route::get('/asprak-akun/tambah', [AsprakAccountController::class, 'create'])->name('asprak-akun.create');
    Route::post('/asprak-akun', [AsprakAccountController::class, 'store'])->name('asprak-akun.store');
    Route::get('/asprak-akun/{asprak}/kata-sandi', [AsprakAccountController::class, 'editPassword'])
        ->name('asprak-akun.password.edit');
    Route::put('/asprak-akun/{asprak}/kata-sandi', [AsprakAccountController::class, 'updatePassword'])
        ->name('asprak-akun.password.update');
    Route::delete('/asprak-akun/{asprak}', [AsprakAccountController::class, 'destroy'])
        ->name('asprak-akun.destroy');

    Route::get('/inventaris', [InventarisController::class, 'index'])->name('inventaris.index');
    Route::get('/inventaris/tambah', [InventarisController::class, 'create'])->name('inventaris.create');
    Route::post('/inventaris', [InventarisController::class, 'store'])->name('inventaris.store');
    Route::get('/inventaris/{alatInventaris}/ubah', [InventarisController::class, 'edit'])->name('inventaris.edit');
    Route::put('/inventaris/{alatInventaris}', [InventarisController::class, 'update'])->name('inventaris.update');
    Route::get('/label-qr', [InventarisController::class, 'labels'])->name('inventaris.labels');

    Route::get('/inspeksi/scan', [InspeksiController::class, 'scan'])->name('inspeksi.scan');
    Route::post('/inspeksi/pilih-alat', [InspeksiController::class, 'create'])->name('inspeksi.create');
    Route::post('/inspeksi', [InspeksiController::class, 'store'])->name('inspeksi.store');

    Route::get('/peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
    Route::get('/peminjaman/tambah', [PeminjamanController::class, 'create'])->name('peminjaman.create');
    Route::post('/peminjaman', [PeminjamanController::class, 'store'])->name('peminjaman.store');
    Route::post('/peminjaman/alat/{peminjamanAlat}/kembalikan', [PeminjamanController::class, 'returnItem'])
        ->name('peminjaman-alat.return');
    Route::get('/permohonan-peminjaman', [PermohonanPeminjamanController::class, 'index'])
        ->name('peminjaman.permohonan.index');
    Route::post('/permohonan-peminjaman/{permohonanPeminjaman}/setujui', [PermohonanPeminjamanController::class, 'approve'])
        ->name('peminjaman.permohonan.approve');
    Route::post('/permohonan-peminjaman/{permohonanPeminjaman}/tolak', [PermohonanPeminjamanController::class, 'reject'])
        ->name('peminjaman.permohonan.reject');

    Route::get('/bahan-habis-pakai', [BahanHabisPakaiController::class, 'index'])->name('bahan-habis-pakai.index');
    Route::post('/bahan-habis-pakai', [BahanHabisPakaiController::class, 'store'])->name('bahan-habis-pakai.store');
    Route::post('/bahan-habis-pakai/{bahanHabisPakai}/stok', [BahanHabisPakaiController::class, 'restock'])
        ->name('bahan-habis-pakai.restock');
    Route::get('/pemakaian-bhp/tambah', [PemakaianBhpController::class, 'create'])->name('pemakaian-bhp.create');
    Route::post('/pemakaian-bhp', [PemakaianBhpController::class, 'store'])->name('pemakaian-bhp.store');
});

Route::prefix('asprak')->name('asprak.')->middleware('auth:asprak')->group(function (): void {
    Route::post('/logout', [AsprakAuthController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [AsprakWorkspaceController::class, 'index'])->name('dashboard');
    Route::get('/peminjaman/tambah', [AsprakWorkspaceController::class, 'createLoan'])->name('peminjaman.create');
    Route::post('/peminjaman', [AsprakWorkspaceController::class, 'storeLoan'])->name('peminjaman.store');
    Route::post('/peminjaman/alat/{peminjamanAlat}/kembalikan', [AsprakWorkspaceController::class, 'returnItem'])
        ->name('peminjaman-alat.return');
    Route::post('/permohonan/{permohonanPeminjaman}/setujui', [PermohonanPeminjamanController::class, 'approve'])
        ->name('permohonan.approve');
    Route::post('/permohonan/{permohonanPeminjaman}/tolak', [PermohonanPeminjamanController::class, 'reject'])
        ->name('permohonan.reject');
});
