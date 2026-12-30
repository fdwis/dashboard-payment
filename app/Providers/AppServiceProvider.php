<?php

namespace App\Providers;

use App\Auth\GatewayUserProvider;
use App\Services\Sandbox\SandboxBannerService;
use App\Support\Migration\DashboardMigrationRepository;
use App\Support\RoleMatrix;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Database\MigrationServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->register(MigrationServiceProvider::class);

        $this->app->singleton('migration.repository', function ($app) {
            return new DashboardMigrationRepository(
                $app['db'],
                (string) $app['config']->get('dashboard.migrations.table', 'dashboard_migrations'),
            );
        });

        $this->app->singleton('migrator', function ($app) {
            return new Migrator(
                $app['migration.repository'],
                $app['db'],
                $app['files'],
                $app['events'],
            );
        });

        $this->app->bind(Migrator::class, fn ($app) => $app['migrator']);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('gateway', function ($app, array $config) {
            return new GatewayUserProvider($app['hash'], $config['model']);
        });

        Blade::if('canCapability', function (string $capability): bool {
            return app(RoleMatrix::class)->allows(auth()->user(), $capability);
        });

        View::composer('layouts.partials.sandbox-banner', function ($view): void {
            $view->with('sandboxBanner', app(SandboxBannerService::class)->forCurrentUser());
        });
    }
}
