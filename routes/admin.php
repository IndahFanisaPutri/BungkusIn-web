<?php

use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/dashboard');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/mitra', [DashboardController::class, 'mitra'])->name('mitra.index');
    Route::get('/katalog', [DashboardController::class, 'katalog'])->name('katalog.index');
    Route::get('/users', [DashboardController::class, 'users'])->name('users.index');
    Route::get('/transaksi', [DashboardController::class, 'transaksi'])->name('transaksi.index');
    Route::get('/keuangan', [DashboardController::class, 'keuangan'])->name('keuangan.index');
    Route::get('/konten', [DashboardController::class, 'konten'])->name('konten.index');

    // ---- Aksi NYATA (Database) ----
    Route::patch('/mitra/{store}/status', [DashboardController::class, 'ubahStatusMitra'])->name('mitra.status');
    Route::patch('/katalog/produk/{product}/moderasi', [DashboardController::class, 'moderasiProduk'])->name('katalog.moderasi');
    Route::patch('/keuangan/payout/{payout}/status', [DashboardController::class, 'ubahStatusPayout'])->name('payout.status');

    // ---- Kontrol Komisi & CRUD Promo Beranda ----
    Route::post('/pengaturan/komisi', [DashboardController::class, 'simpanKomisi'])->name('komisi.update');
    Route::post('/promo', [DashboardController::class, 'storePromo'])->name('promo.store');
    Route::patch('/promo/{promo}', [DashboardController::class, 'updatePromo'])->name('promo.update');
    Route::patch('/promo/{promo}/toggle', [DashboardController::class, 'togglePromo'])->name('promo.toggle');
    Route::delete('/promo/{promo}', [DashboardController::class, 'destroyPromo'])->name('promo.destroy');

    // ---- Aksi lainnya ----
    Route::post('/aksi/{aksi}', [DashboardController::class, 'aksi'])
        ->where('aksi', '[a-z\-]+')
        ->name('aksi');
});