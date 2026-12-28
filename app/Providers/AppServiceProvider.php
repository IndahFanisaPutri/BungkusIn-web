<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\ViewServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (! $this->app->bound('view')) {
            $this->app->register(ViewServiceProvider::class);
        }
    }

    public function boot(): void
    {
        if (! $this->app->bound('view')) {
            $this->app->register(ViewServiceProvider::class);
        }

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        View::composer('layouts.mitra', function ($view) {
            $data = $view->getData();
            $user = auth()->user();

            $toko = $data['toko'] ?? null;
            if (! $toko && $user) {
                if (method_exists($user, 'store') && $user->store) {
                    $toko = $user->store;
                } elseif (method_exists($user, 'toko') && $user->toko) {
                    $toko = $user->toko;
                } elseif (Schema::hasTable('stores') && Schema::hasColumn('stores', 'user_id')) {
                    $toko = DB::table('stores')->where('user_id', $user->id)->first();
                }
            }

            $namaToko = $data['namaToko']
                ?? data_get($toko, 'name')
                ?? data_get($toko, 'nama_toko')
                ?? optional($user)->name
                ?? 'Toko Anda';

            $fotoRaw = $data['fotoToko']
                ?? data_get($toko, 'photo')
                ?? data_get($toko, 'foto')
                ?? data_get($toko, 'image')
                ?? data_get($toko, 'avatar');

            $fotoToko = null;
            if (! empty($fotoRaw)) {
                $foto = trim((string) $fotoRaw);
                if (str_starts_with($foto, 'data:image/') || preg_match('#^https?://#i', $foto)) {
                    $fotoToko = $foto;
                } else {
                    $clean = ltrim(str_replace('\\', '/', $foto), '/');
                    if (str_starts_with($clean, 'public/')) {
                        $clean = substr($clean, 7);
                    }
                    $fotoToko = (str_starts_with($clean, 'storage/') || str_starts_with($clean, 'images/') || str_starts_with($clean, 'img/'))
                        ? '/' . $clean
                        : '/storage/' . $clean;
                }
            }

            $tokoBuka = $data['tokoBuka']
                ?? (data_get($toko, 'is_open') ?? data_get($toko, 'is_active') ?? true);

            $perluDiambil = $data['perluDiambil'] ?? null;
            if ($perluDiambil === null && $toko && Schema::hasTable('orders')) {
                $query = DB::table('orders');
                if (Schema::hasColumn('orders', 'store_id')) {
                    $query->where('store_id', data_get($toko, 'id'));
                }
                if (Schema::hasColumn('orders', 'status_ambil')) {
                    $query->where('status_ambil', 'menunggu');
                }
                $perluDiambil = $query->count();
            }

            $view->with([
                'toko' => $toko,
                'namaToko' => (string) $namaToko,
                'fotoToko' => $fotoToko,
                'tokoBuka' => (bool) $tokoBuka,
                'perluDiambil' => (int) ($perluDiambil ?? 0),
            ]);
        });
    }
}