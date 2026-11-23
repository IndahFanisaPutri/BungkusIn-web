<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias: 'mitra'  ->  Route::middleware(['auth', 'mitra'])
 * Di UI istilahnya "mitra", sedangkan di database role-nya "merchant" -> keduanya diterima.
 */
class EnsureUserIsMitra
{
    private const ROLES = ['mitra', 'merchant'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Belum login -> ke halaman login
        if (! $user) {
            return redirect()->route('login');
        }

        // Login tetapi bukan mitra -> kembali ke beranda dengan pesan error
        if (! in_array($user->role, self::ROLES, true)) {
            return redirect()->route('home')
                ->with('error', 'Halaman ini khusus untuk Mitra Toko BungkusIn.');
        }

        return $next($request);
    }
}
