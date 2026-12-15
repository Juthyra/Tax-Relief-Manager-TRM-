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
        // F2 will replace this stand-in with the real list of YAs that have a rule set.
        $this->app->bind(\App\Contracts\RuleSetYears::class, \App\Services\Profile\ConfiguredRuleSetYears::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
