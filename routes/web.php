<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\Merchant\ProductController;
use Illuminate\Support\Facades\Route;

/* ----------------------------- Route Guest ---------------------------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.process');
});

/* ------------------------------ Route Auth ---------------------------- */
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/lokasi/otomatis', [CustomerController::class, 'simpanLokasiOtomatis'])->name('lokasi.otomatis');
});

/* ------------------------- Route Role: Merchant ----------------------- */
Route::middleware(['auth', 'role:merchant'])->prefix('merchant')->name('merchant.')->group(function () {
    Route::view('/dashboard', 'merchant.dashboard')->name('dashboard');

    // CRUD produk: index, create, store, edit, update, destroy
    Route::resource('products', ProductController::class)->except('show');

    // Update cepat stok harian
    Route::patch('products/{product}/stock', [ProductController::class, 'updateStock'])->name('products.stock');
});

/* -------------------------- Route Role: Admin ------------------------- */
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/dashboard', 'admin.dashboard')->name('dashboard');
});

require __DIR__.'/admin.php';
require __DIR__.'/mitra.php';
require __DIR__.'/customer.php';