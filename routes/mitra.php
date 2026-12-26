<?php

use App\Http\Controllers\Mitra\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Panel Penjual / Mitra Toko  ->  /mitra/...
|--------------------------------------------------------------------------
| Dimuat dari routes/web.php dengan:  require __DIR__.'/mitra.php';
*/
Route::middleware(['auth', 'mitra'])->prefix('mitra')->name('mitra.')->group(function () {
    Route::redirect('/', '/mitra/dashboard');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/index', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/dashboard/sync', [DashboardController::class, 'syncDashboard'])->name('dashboard.sync');

    Route::get('/produk', [DashboardController::class, 'produk'])->name('produk.index');
    Route::get('/pesanan', [DashboardController::class, 'pesanan'])->name('pesanan.index');
    Route::get('/keuangan', [DashboardController::class, 'keuangan'])->name('keuangan.index');
    Route::get('/ulasan', [DashboardController::class, 'ulasan'])->name('ulasan.index');
    Route::get('/profil', [DashboardController::class, 'profil'])->name('profil.index');

    // ---- Aksi NYATA (database) ----
    Route::post('/toko/status', [DashboardController::class, 'toggleToko'])->name('toko.status');
    Route::post('/toko/toggle', [DashboardController::class, 'toggleToko'])->name('toko.toggle');
    Route::post('/produk', [DashboardController::class, 'produkStore'])->name('produk.store');
    Route::put('/produk/{product}', [DashboardController::class, 'produkUpdate'])->name('produk.update');
    Route::delete('/produk/{product}', [DashboardController::class, 'produkDestroy'])->name('produk.destroy');
    Route::patch('/produk/{product}/stok', [DashboardController::class, 'produkStok'])->name('produk.stok');
    Route::patch('/produk/{product}/tayang', [DashboardController::class, 'produkTayang'])->name('produk.tayang');

    // ---- Aksi simulasi (pesanan, keuangan, ulasan, profil) ----
    Route::post('/aksi', [DashboardController::class, 'aksi'])->name('aksi');
});
