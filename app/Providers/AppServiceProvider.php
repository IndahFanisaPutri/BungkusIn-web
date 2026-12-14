<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
    }
}

