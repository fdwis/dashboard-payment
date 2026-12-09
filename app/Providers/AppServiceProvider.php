<?php

namespace App\Providers;

use App\Auth\GatewayUserProvider;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Auth;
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
        Auth::provider('gateway-eloquent', function (Application $app, array $config): UserProvider {
            return new GatewayUserProvider($app['hash'], $config['model']);
        });
    }
}
