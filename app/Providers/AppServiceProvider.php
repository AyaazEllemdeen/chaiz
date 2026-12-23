<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // One quote makes 3 requests (submit, store, session), so this allows 10 quotes a minute per IP
        RateLimiter::for('lead-forms', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });
    }
}
