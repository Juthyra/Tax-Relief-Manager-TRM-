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
        // F2 will replace this stand-in with the real list of YAs that have a rule set.
        $this->app->bind(\App\Contracts\RuleSetYears::class, \App\Services\Profile\ConfiguredRuleSetYears::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // SRS-F5-01 item 6: at most 10 sign-up attempts per hour per device. A device is known by its address for now.
        RateLimiter::for('sign-up', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
    }
}
