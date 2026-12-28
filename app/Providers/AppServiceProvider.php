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

        // Keep energy_systems.total_costs in step with the component costs
        \App\Support\EnergySystemCost::listen();
        \App\Support\EnergySystemFamilies::listen();
        \App\Support\EnergySystemComponentSerials::listen();

        // Keep community household / people counts and camera service in step with their sources
        \App\Support\CommunityCounts::listen();

        $this->app->bind('path.public', function () {

            if ($this->app->environment('local')) {
                return base_path('public');
            }

            return realpath(base_path() . '/../public_html');
        });
    }
}