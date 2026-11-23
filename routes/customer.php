<?php

use App\Http\Controllers\CustomerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Publik & Customer (Pembeli)
|--------------------------------------------------------------------------
| Dimuat dari routes/web.php dengan:  require __DIR__.'/customer.php';
| HAPUS route lama di web.php yang bernama 'home', 'katalog', dan 'kategori'
| agar tidak bentrok dengan route di bawah ini.
*/

// ---------- Halaman (GET) ----------
Route::get('/', [CustomerController::class, 'home'])->name('home');
Route::get('/katalog', [CustomerController::class, 'katalog'])->name('katalog.index');
Route::get('/kategori', [CustomerController::class, 'kategori'])->name('kategori.index');
Route::get('/toko/{store}', [CustomerController::class, 'tokoDetail'])->where('store', '[0-9]+')->name('toko.show');
Route::get('/produk/{slug}', [CustomerController::class, 'produk'])->where('slug', '[a-z0-9\-]+')->name('produk.show');
Route::get('/keranjang', [CustomerController::class, 'keranjang'])->name('keranjang.index');
Route::get('/tiket-saya', [CustomerController::class, 'tiket'])->name('tiket.index');
Route::get('/favorit', [CustomerController::class, 'favorit'])->name('favorit.index');
Route::get('/bantuan', [CustomerController::class, 'bantuan'])->name('bantuan.index');
Route::get('/profil', [CustomerController::class, 'profil'])->name('profil.index');

// ---------- Aksi simulasi berbasis session & profil (POST) ----------
Route::post('/profil', [CustomerController::class, 'profilUpdate'])->name('profil.update');
Route::post('/keranjang/tambah', [CustomerController::class, 'keranjangTambah'])->name('keranjang.tambah');
Route::post('/keranjang/hapus', [CustomerController::class, 'keranjangHapus'])->name('keranjang.hapus');
Route::post('/keranjang/hapus-terpilih', [CustomerController::class, 'keranjangHapusTerpilih'])->name('keranjang.hapus-terpilih');
Route::post('/keranjang/voucher', [CustomerController::class, 'voucherPakai'])->name('keranjang.voucher');
Route::post('/keranjang/voucher/hapus', [CustomerController::class, 'voucherHapus'])->name('keranjang.voucher.hapus');
Route::post('/favorit/toggle', [CustomerController::class, 'favoritToggle'])->name('favorit.toggle');
Route::post('/newsletter', [CustomerController::class, 'newsletter'])->name('newsletter.subscribe');

// Pembayaran wajib login (tamu akan diarahkan ke halaman login; isi keranjang tetap tersimpan di session)
Route::post('/checkout', [CustomerController::class, 'checkout'])->middleware('auth')->name('checkout.proses');