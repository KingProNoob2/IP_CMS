<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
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
        // Return resources directly without wrapping them in an extra {"data": ...} key
        JsonResource::withoutWrapping();

        // Key login throttling by both username+IP and IP to resist credential stuffing & brute force
        RateLimiter::for('login', function (Request $request): array {
            $username = strtolower(trim((string) $request->input('username', '')));

            return [
                Limit::perMinute(10)->by($username.'|'.$request->ip()),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        // Bound expensive outbound scraping requests per user/IP
        RateLimiter::for('scrape', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?: $request->ip();

            return Limit::perMinute(5)->by('scrape|'.$key);
        });

        // Bound file upload volume per user/IP
        RateLimiter::for('uploads', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?: $request->ip();

            return Limit::perMinute(30)->by('uploads|'.$key);
        });
    }
}
