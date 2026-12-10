<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Support\Tenant::class, fn () => new \App\Support\Tenant());
    }

    public function boot(): void
    {
        Paginator::useTailwind();
        RateLimiter::for('login', function (Request $request) {
            $key = strtolower((string) $request->input('login')).'|'.$request->ip();
            return [Limit::perMinute(5)->by($key), Limit::perMinute(30)->by($request->ip())];
        });
        RateLimiter::for('public-forms', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
    }
}
