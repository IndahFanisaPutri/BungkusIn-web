<?php

use App\Http\Controllers\Mitra\DashboardController;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

require __DIR__.'/customer.php';

if (file_exists(__DIR__.'/admin.php')) {
    require __DIR__.'/admin.php';
}

$isAdminUser = static function (?User $user): bool {
    if (! $user) {
        return false;
    }

    if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
        return true;
    }

    if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
        return true;
    }

    $role = strtolower(trim((string) ($user->role ?? '')));

    return in_array($role, ['admin', 'super_admin', 'superadmin', 'administrator'], true)
        || (bool) ($user->is_admin ?? false);
};

// RUTE SEMENTARA: Perbaiki check constraint products_discount_range di MySQL (HAPUS setelah selesai!)
Route::get('/perbaiki-constraint-diskon', function () {
    try {
        $createSebelum = DB::selectOne('SHOW CREATE TABLE `products`');
        $ddlSebelum = $createSebelum->{'Create Table'} ?? '';

        try {
            DB::statement('ALTER TABLE `products` DROP CHECK `products_discount_range`');
        } catch (\Throwable $e) {
            // Lanjutkan jika nama constraint berbeda atau sudah tidak ada
        }

        DB::statement('ALTER TABLE `products` ADD CONSTRAINT `products_discount_range` CHECK (`discount_percentage` BETWEEN 1 AND 99)');

        $createSesudah = DB::selectOne('SHOW CREATE TABLE `products`');
        $ddlSesudah = $createSesudah->{'Create Table'} ?? '';

        return response()->json([
            'status'      => 'success',
            'message'     => 'Check constraint products_discount_range berhasil diperbarui menjadi 1 - 99.',
            'ddl_sebelum' => $ddlSebelum,
            'ddl_sesudah' => $ddlSesudah,
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status'  => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
});

// RUTE SEMENTARA: Cek tipe kolom role & buat akun Super Admin (HAPUS setelah selesai!)
Route::get('/buat-super-admin', function () {
    $email = 'superadmin@bungkusin.test';
    $password = 'SuperAdmin123!';

    $roleColumnInfo = DB::select("SHOW COLUMNS FROM `users` LIKE 'role'");
    $roleType = $roleColumnInfo[0]->Type ?? 'unknown';

    $candidates = ['admin', 'superadmin', 'customer', 'merchant'];
    $insertedRole = null;
    $lastError = null;

    foreach ($candidates as $roleCandidate) {
        try {
            $userData = [
                'name' => 'Super Admin',
                'password' => Hash::make($password),
                'role' => $roleCandidate,
            ];

            if (Schema::hasColumn('users', 'is_admin')) {
                $userData['is_admin'] = true;
            }
            if (Schema::hasColumn('users', 'email_verified_at')) {
                $userData['email_verified_at'] = now();
            }
            if (Schema::hasColumn('users', 'updated_at')) {
                $userData['updated_at'] = now();
            }

            $existing = DB::table('users')->where('email', $email)->first();

            if ($existing) {
                DB::table('users')->where('id', $existing->id)->update($userData);
            } else {
                if (Schema::hasColumn('users', 'created_at')) {
                    $userData['created_at'] = now();
                }
                $userData['email'] = $email;
                DB::table('users')->insert($userData);
            }

            $insertedRole = $roleCandidate;
            break;
        } catch (\Throwable $e) {
            $lastError = $e->getMessage();
        }
    }

    return response()->json([
        'status' => $insertedRole ? 'ok' : 'failed',
        'role_column_type' => $roleType,
        'inserted_role' => $insertedRole,
        'login' => $insertedRole ? [
            'email' => $email,
            'password' => $password,
            'role' => $insertedRole,
        ] : null,
        'last_error' => $insertedRole ? null : $lastError,
        'columns' => Schema::getColumnListing('users'),
    ]);
});

Route::middleware('guest')->group(function () use ($isAdminUser) {
    Route::get('/login', function () {
        if (view()->exists('auth.login')) {
            return view('auth.login');
        }

        if (view()->exists('login')) {
            return view('login');
        }

        return response('Halaman Login — silakan arahkan ke view login Anda.', 200);
    })->name('login');

    Route::post('/login', function (Request $request) use ($isAdminUser) {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();

            if ($isAdminUser($user) && Route::has('admin.dashboard')) {
                return redirect()->intended(route('admin.dashboard'));
            }

            if (in_array(strtolower((string) ($user->role ?? '')), ['mitra', 'merchant', 'toko'], true) && Route::has('mitra.dashboard')) {
                return redirect()->intended(route('mitra.dashboard'));
            }

            return redirect()->intended('/');
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi tidak sesuai.',
        ])->onlyInput('email');
    })->name('login.post');

    Route::get('/register', function () {
        if (view()->exists('auth.register')) {
            return view('auth.register');
        }

        if (view()->exists('register')) {
            return view('register');
        }

        return redirect()->route('login');
    })->name('register');

    Route::post('/register', function (Request $request) {
        $rules = [
            'role' => ['required', Rule::in(['customer', 'merchant'])],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        if ($request->input('role') === 'merchant') {
            $rules['store_name'] = ['required', 'string', 'max:255'];
            $rules['address'] = ['required', 'string', 'max:1000'];
            $rules['google_maps_url'] = ['nullable', 'url', 'max:1000'];
            $rules['latitude'] = ['required', 'numeric', 'between:-90,90'];
            $rules['longitude'] = ['required', 'numeric', 'between:-180,180'];
        }

        $validated = $request->validate($rules);

        $user = DB::transaction(function () use ($validated) {
            $userData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
            ];

            if (Schema::hasColumn('users', 'phone')) {
                $userData['phone'] = $validated['phone'] ?? null;
            }

            if ($validated['role'] === 'merchant') {
                if (Schema::hasColumn('users', 'store_name')) {
                    $userData['store_name'] = $validated['store_name'];
                }
                if (Schema::hasColumn('users', 'address')) {
                    $userData['address'] = $validated['address'];
                }
                if (Schema::hasColumn('users', 'google_maps_url')) {
                    $userData['google_maps_url'] = $validated['google_maps_url'] ?? null;
                }
                if (Schema::hasColumn('users', 'latitude')) {
                    $userData['latitude'] = $validated['latitude'];
                }
                if (Schema::hasColumn('users', 'longitude')) {
                    $userData['longitude'] = $validated['longitude'];
                }
            }

            $createdUser = User::create($userData);

            if ($validated['role'] === 'merchant' && class_exists(Store::class) && Schema::hasTable('stores')) {
                $storeData = [];

                if (Schema::hasColumn('stores', 'user_id')) {
                    $storeData['user_id'] = $createdUser->id;
                }

                $storeNameCol = Schema::hasColumn('stores', 'name')
                    ? 'name'
                    : (Schema::hasColumn('stores', 'store_name') ? 'store_name' : null);
                if ($storeNameCol) {
                    $storeData[$storeNameCol] = $validated['store_name'];
                }

                if (Schema::hasColumn('stores', 'slug')) {
                    $baseSlug = Str::slug($validated['store_name']) ?: 'toko';
                    $slug = $baseSlug;
                    $counter = 1;
                    while (Store::where('slug', $slug)->exists()) {
                        $slug = $baseSlug.'-'.$counter++;
                    }
                    $storeData['slug'] = $slug;
                }

                if (Schema::hasColumn('stores', 'address')) {
                    $storeData['address'] = $validated['address'];
                }
                if (Schema::hasColumn('stores', 'phone') && !empty($validated['phone'])) {
                    $storeData['phone'] = $validated['phone'];
                }
                if (Schema::hasColumn('stores', 'google_maps_url')) {
                    $storeData['google_maps_url'] = $validated['google_maps_url'] ?? null;
                }
                if (Schema::hasColumn('stores', 'latitude')) {
                    $storeData['latitude'] = $validated['latitude'];
                }
                if (Schema::hasColumn('stores', 'longitude')) {
                    $storeData['longitude'] = $validated['longitude'];
                }
                if (Schema::hasColumn('stores', 'is_active')) {
                    $storeData['is_active'] = true;
                }

                Store::create($storeData);
            }

            return $createdUser;
        });

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->role === 'merchant' && Route::has('mitra.dashboard')) {
            return redirect()->route('mitra.dashboard');
        }

        return redirect('/');
    })->name('register.process');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');

Route::middleware(['auth'])->prefix('mitra')->name('mitra.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/index', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/dashboard/sync', [DashboardController::class, 'syncDashboard'])->name('dashboard.sync');
    Route::post('/toko/toggle', [DashboardController::class, 'toggleToko'])->name('toko.toggle');

    Route::get('/produk', [DashboardController::class, 'produk'])->name('produk.index');
    Route::post('/produk', [DashboardController::class, 'produkStore'])->name('produk.store');
    Route::put('/produk/{product}', [DashboardController::class, 'produkUpdate'])->name('produk.update');
    Route::delete('/produk/{product}', [DashboardController::class, 'produkDestroy'])->name('produk.destroy');
    Route::patch('/produk/{product}/stok', [DashboardController::class, 'produkStok'])->name('produk.stok');
    Route::patch('/produk/{product}/tayang', [DashboardController::class, 'produkTayang'])->name('produk.tayang');

    Route::get('/pesanan', [DashboardController::class, 'pesanan'])->name('pesanan.index');
    Route::get('/keuangan', [DashboardController::class, 'keuangan'])->name('keuangan.index');
    Route::get('/ulasan', [DashboardController::class, 'ulasan'])->name('ulasan.index');
    Route::get('/profil', [DashboardController::class, 'profil'])->name('profil.index');
    Route::post('/aksi', [DashboardController::class, 'aksi'])->name('aksi');
});
