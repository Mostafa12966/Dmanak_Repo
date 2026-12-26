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
        // Two limits, not one: the first stops guessing one account's password,
        // the second stops spraying one password across many accounts from the
        // same address. Keying only on ip+email leaves that second door open.
        RateLimiter::for('registration', function (Request $request) {
            $identifier = strtolower((string) $request->input('email', ''));

            return [
                Limit::perMinute(5)->by($request->ip().'|'.$identifier),
                Limit::perMinute(10)->by($request->ip()),
            ];
        });

        RateLimiter::for('login', function (Request $request) {
            $identifier = strtolower((string) $request->input('email', ''));

            return [
                Limit::perMinute(5)->by($request->ip().'|'.$identifier),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        // Guest endpoints that take a code: tracking, warranty lookup and the
        // shop application status. Slows down guessing and scraping.
        RateLimiter::for('public-lookup', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        // Ceiling for the whole API, so one client cannot hammer it. Keyed by the
        // bearer token when there is one, so people sharing one public address
        // (a school network, for example) do not throttle each other.
        RateLimiter::for('api', function (Request $request) {
            $token = (string) $request->bearerToken();
            $key = $token !== ''
                ? 'token:'.hash('sha256', $token)
                : 'ip:'.$request->ip();

            return Limit::perMinute(300)->by($key);
        });
    }
}
