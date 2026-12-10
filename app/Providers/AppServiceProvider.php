<?php

namespace App\Providers;

use App\Auth\GatewayUser;
use App\Auth\GatewayUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Gate::define('dashboard-operational', fn (GatewayUser $user): bool => in_array($user->role, [null, 'admin', 'super-admin'], true));
        Gate::define('manage-oauth-clients', fn (GatewayUser $user): bool => in_array($user->role, ['admin', 'super-admin'], true));
        Gate::define('manage-user-roles', fn (GatewayUser $user): bool => $user->role === 'super-admin');
        Gate::define('manage-webhook-keys', fn (GatewayUser $user): bool => $user->role === 'super-admin');

        RateLimiter::for('login', function (Request $request): Limit {
            $emailInput = $request->input('email');
            $email = is_string($emailInput) ? Str::transliterate(Str::lower(mb_substr($emailInput, 0, 255))) : '';

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        Auth::provider('gateway-eloquent', function (Application $app, array $config): UserProvider {
            return new GatewayUserProvider($app['hash'], $config['model']);
        });
    }
}
