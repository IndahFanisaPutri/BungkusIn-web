<?php

use App\Http\Controllers\CustomerController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Publik & Customer (Pembeli)
|--------------------------------------------------------------------------
| Dimuat dari routes/web.php dengan:  require __DIR__.'/customer.php';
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

// ---------- Aksi berbasis session & profil (POST) ----------
Route::post('/profil', [CustomerController::class, 'profilUpdate'])->name('profil.update');
Route::post('/toko/{store}/rating', [CustomerController::class, 'tokoRatingStore'])->where('store', '[0-9]+')->name('toko.rating.store');
Route::post('/lokasi/otomatis', function (Request $request) {
    $data = $request->validate([
        'lat'       => ['nullable', 'numeric', 'between:-90,90'],
        'lng'       => ['nullable', 'numeric', 'between:-180,180'],
        'latitude'  => ['nullable', 'numeric', 'between:-90,90'],
        'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        'label'     => ['nullable', 'string', 'max:255'],
        'alamat'    => ['nullable', 'string', 'max:500'],
    ]);

    $lat = $data['lat'] ?? ($data['latitude'] ?? null);
    $lng = $data['lng'] ?? ($data['longitude'] ?? null);
    $label = $data['label'] ?? ($data['alamat'] ?? 'Lokasi Terdeteksi');

    $lokasi = [
        'lat'       => $lat,
        'lng'       => $lng,
        'latitude'  => $lat,
        'longitude' => $lng,
        'label'     => $label,
        'alamat'    => $data['alamat'] ?? $label,
    ];

    $request->session()->put('lokasi_customer', $lokasi);

    return response()->json([
        'ok'     => true,
        'lokasi' => $lokasi,
    ]);
})->middleware('auth')->name('lokasi.otomatis');

Route::post('/keranjang/tambah', [CustomerController::class, 'keranjangTambah'])->name('keranjang.tambah');
Route::post('/keranjang/hapus', [CustomerController::class, 'keranjangHapus'])->name('keranjang.hapus');
Route::post('/keranjang/hapus-terpilih', [CustomerController::class, 'keranjangHapusTerpilih'])->name('keranjang.hapus-terpilih');
Route::post('/keranjang/voucher', [CustomerController::class, 'voucherPakai'])->name('keranjang.voucher');
Route::post('/keranjang/voucher/hapus', [CustomerController::class, 'voucherHapus'])->name('keranjang.voucher.hapus');
Route::post('/favorit/toggle', [CustomerController::class, 'favoritToggle'])->name('favorit.toggle');
Route::post('/newsletter', [CustomerController::class, 'newsletter'])->name('newsletter.subscribe');

// Checkout & Pembayaran Midtrans Snap + Status Pesanan
Route::post('/checkout', [CustomerController::class, 'checkout'])->middleware('auth')->name('checkout.proses');
Route::get('/pembayaran/{orderId}', [CustomerController::class, 'pembayaran'])->middleware('auth')->name('pembayaran.show');
Route::post('/pembayaran/{orderId}/sinkron', [CustomerController::class, 'pembayaranSinkron'])->middleware('auth')->name('pembayaran.sinkron');
Route::post('/tiket/{kode}/selesai', [CustomerController::class, 'tiketSelesai'])->middleware('auth')->name('tiket.selesai');
Route::post('/pembayaran/{orderId}/ganti-metode', [CustomerController::class, 'pembayaranGantiMetode'])->middleware('auth')->name('pembayaran.ganti-metode');

// Webhook Notifikasi Midtrans (tanpa auth)
Route::post('/midtrans/notification', [CustomerController::class, 'midtransNotification'])->name('midtrans.notification');