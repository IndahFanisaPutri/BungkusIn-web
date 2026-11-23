<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias: 'admin'  ->  Route::middleware(['auth', 'admin'])
 * Hanya user ber-role 'admin' yang boleh membuka /admin/*.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Belum login -> ke halaman login
        if (! $user) {
            return redirect()->route('login');
        }

        // Login tetapi bukan admin -> kembali ke beranda dengan pesan error
        if ($user->role !== 'admin') {
            return redirect()->route('home')
                ->with('error', 'Anda tidak memiliki akses ke Panel Admin BungkusIn.');
        }

        return $next($request);
    }
}
