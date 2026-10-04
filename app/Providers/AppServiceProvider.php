<?php

namespace App\Providers;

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
        \Illuminate\Auth\Notifications\ResetPassword::createUrlUsing(function ($user, $token) {
            return url('/auth/forgot/password/change').'?'.http_build_query(['token' => $token, 'email' => $user->email]);
        });
        \Illuminate\Support\Facades\RateLimiter::for('auth-login', function ($request) {
            return [
                \Illuminate\Cache\RateLimiting\Limit::perMinute(20)->by($request->ip()),
                \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by(strtolower((string) $request->input('username')).'|'.$request->ip()),
            ];
        });
    }
}
