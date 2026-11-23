<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    /* ------------------------------ REGISTER ------------------------------ */

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'email'           => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone'           => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'password'        => ['required', 'confirmed', Password::min(8)],
            // Admin TIDAK boleh mendaftar lewat form publik -> hanya customer/merchant
            'role'            => ['required', 'in:customer,merchant'],
            // Data toko & titik lokasi wajib hanya jika mendaftar sebagai merchant
            'store_name'      => ['required_if:role,merchant', 'nullable', 'string', 'max:255'],
            'address'         => ['required_if:role,merchant', 'nullable', 'string', 'max:500'],
            'google_maps_url' => ['nullable', 'url', 'max:500'],
            'latitude'        => ['required_if:role,merchant', 'nullable', 'numeric', 'between:-90,90'],
            'longitude'       => ['required_if:role,merchant', 'nullable', 'numeric', 'between:-180,180'],
        ], [
            'email.unique'              => 'Email ini sudah terdaftar.',
            'password.confirmed'        => 'Konfirmasi password tidak cocok.',
            'store_name.required_if'    => 'Nama toko wajib diisi untuk akun merchant.',
            'address.required_if'       => 'Alamat toko wajib diisi untuk akun merchant.',
            'google_maps_url.url'       => 'Format tautan Google Maps tidak valid.',
            'latitude.required_if'      => 'Silakan tentukan titik lokasi toko pada peta sebelum mendaftar.',
            'longitude.required_if'     => 'Titik koordinat bujur (longitude) toko wajib ditentukan pada peta.',
            'latitude.between'          => 'Nilai latitude harus berada di antara -90 dan 90.',
            'longitude.between'         => 'Nilai longitude harus berada di antara -180 dan 180.',
        ]);

        // Transaksi: user & profil toko harus sukses bersama-sama
        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name'     => $validated['name'],
                'email'    => $validated['email'],
                'phone'    => $validated['phone'] ?? null,
                'role'     => $validated['role'],
                'password' => $validated['password'], // di-hash otomatis oleh cast 'hashed' di model User
            ]);

            if ($user->role === 'merchant') {
                Store::create([
                    'user_id'             => $user->id,
                    'name'                => $validated['store_name'],
                    'address'             => $validated['address'],
                    'latitude'            => isset($validated['latitude']) ? (float) $validated['latitude'] : null,
                    'longitude'           => isset($validated['longitude']) ? (float) $validated['longitude'] : null,
                    'google_maps_url'     => $validated['google_maps_url'] ?? null,
                    'phone'               => $user->phone,
                    'verification_status' => 'pending', // menunggu verifikasi admin
                ]);
            }

            return $user;
        });

        // Auto-login setelah register
        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectUserByRole($user);
    }

    /* ------------------------------- LOGIN -------------------------------- */

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            // Cegah session fixation
            $request->session()->regenerate();

            return $this->redirectUserByRole(Auth::user());
        }

        // Pesan error generik (tidak membocorkan apakah email terdaftar atau tidak)
        return back()
            ->withErrors(['email' => 'Email atau password salah.'])
            ->onlyInput('email');
    }

    /* ------------------------------- LOGOUT ------------------------------- */

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();      // hapus semua data session
        $request->session()->regenerateToken(); // token CSRF baru

        return redirect('/');
    }

    /* ------------------------------ HELPER -------------------------------- */

    // Pengalihan halaman berdasarkan role user
    private function redirectUserByRole(User $user): RedirectResponse
    {
        return match ($user->role) {
            'admin'             => redirect('/admin/dashboard'),
            'merchant', 'mitra' => redirect('/mitra/dashboard'),
            default             => redirect('/'), // customer langsung masuk ke halaman Home
        };
    }
}