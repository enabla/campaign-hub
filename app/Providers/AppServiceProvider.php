<?php

namespace App\Providers;

use App\Support\FormLayout;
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
        FormLayout::register();

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}