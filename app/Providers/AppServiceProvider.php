<?php

namespace App\Providers;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->commands([
            \App\Console\Commands\BackupDatabaseCommand::class,
        ]);

        $this->app->singleton(\App\Tenancy\TenantManager::class, function ($app) {
            return new \App\Tenancy\TenantManager();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // if (config('app.env') === 'production') {
        // URL::forceScheme('https');
        // }
    }
}
