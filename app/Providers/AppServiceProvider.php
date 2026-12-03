<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $isVercel = ! empty($_ENV['VERCEL'])
            || ! empty($_SERVER['VERCEL'])
            || getenv('VERCEL')
            || str_contains((string) request()->getHost(), 'vercel.app');

        if ($this->app->environment('production') || $isVercel) {
            URL::forceScheme('https');
        }
    }
}
