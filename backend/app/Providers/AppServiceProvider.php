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
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(5)
            ->by(mb_strtolower($request->string('email')->trim()->toString()).'|'.$request->ip()));
        RateLimiter::for('token-refresh', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('register', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('otp-verify', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('otp-resend', fn (Request $request): Limit => Limit::perMinute(3)->by($request->ip()));
        RateLimiter::for('checkout', fn (Request $request): Limit => Limit::perMinute(10)
            ->by($request->user()?->getKey() ?: $request->ip()));
        RateLimiter::for('order-lookup', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));
    }
}
