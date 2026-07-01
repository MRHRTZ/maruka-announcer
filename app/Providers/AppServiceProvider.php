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

        // Override public path for cPanel root deployment if index.php is in base path
        if (file_exists(base_path('index.php')) && file_exists(base_path('bootstrap/app.php'))) {
            $app = $this->app;
            if ($app instanceof \Illuminate\Foundation\Application) {
                $app->usePublicPath(base_path());
            }
        }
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
