<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Laravel 11/12. Jika file Anda sudah berisi alias lain (mis. 'role'), cukup TAMBAHKAN baris 'admin'.
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role'  => \App\Http\Middleware\CheckRole::class,           // dari Minggu 6 (hapus jika belum ada)
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,   // <- BARU
            'mitra' => \App\Http\Middleware\EnsureUserIsMitra::class,
        ]);

        // User yang sudah login & membuka /login atau /register diarahkan sesuai role
        $middleware->redirectUsersTo(function () {
            return match (auth()->user()?->role) {
                'admin'    => '/admin/dashboard',
                'merchant' => '/merchant/dashboard',
                default    => '/katalog',
            };
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
