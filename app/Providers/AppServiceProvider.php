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
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));

        // A feed shows twenty pictures at once
        RateLimiter::for('fan-images', fn (Request $request) => Limit::perMinute(600)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('fan-search', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('fan-writes', fn (Request $request) => Limit::perHour(60)->by($request->user()?->id ?: $request->ip()));

        // Nobody finds a code by trying them all
        RateLimiter::for('codes', fn (Request $request) => [
            Limit::perMinute(5)->by('account:'.$request->user()?->id),
            Limit::perMinute(20)->by('ip:'.$request->ip()),
        ]);

        // Slow down whoever tries passwords or codes, from one place or on one account
        RateLimiter::for('auth', function (Request $request): array {
            $limits = [Limit::perMinute(10)->by('ip:'.$request->ip())];
            $target = $request->user()->id ?? mb_strtolower($request->string('email')->toString());

            // Google, Facebook and TikTok send no address: they must not share one limit
            if ($target) {
                $limits[] = Limit::perMinute(5)->by('account:'.$target);
            }

            return $limits;
        });
    }
}
