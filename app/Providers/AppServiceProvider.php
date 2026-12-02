<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {
        Paginator::useBootstrap();

        $this->app->bind('path.public', function () {

            if ($this->app->environment('local')) {
                return base_path('public');
            }

            return realpath(base_path() . '/../public_html');
        });
    }
}