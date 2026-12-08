<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Behind a proxy or on shared hosting with SSL, keep generated links on https.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
