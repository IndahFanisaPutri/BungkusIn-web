<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $userRole = strtolower((string) ($user->role ?? ''));

        // Jika dipanggil tanpa parameter (misalnya 'mitra' atau 'admin')
        if (empty($roles)) {
            $path = $request->path();
            $allowed = str_starts_with($path, 'admin')
                ? ['admin']
                : ['mitra', 'merchant'];
        } else {
            $allowed = array_map('strtolower', $roles);
        }

        if (! in_array($userRole, $allowed, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}