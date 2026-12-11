<?php

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Auto-migrate & seed once on fresh serverless MySQL deployments (e.g. Wasmer Edge)
        if (filter_var(env('AUTO_MIGRATE_ON_EMPTY', false), FILTER_VALIDATE_BOOLEAN)
            && ! $this->app->runningInConsole()
            && ! file_exists('/tmp/alora-db-seeded.flag')
        ) {
            try {
                if (! Schema::hasTable('users')) {
                    Artisan::call('migrate', ['--force' => true]);
                    Artisan::call('db:seed', ['--force' => true]);
                }
                @file_put_contents('/tmp/alora-db-seeded.flag', (string) time());
            } catch (\Throwable $e) {
                // Let Laravel handle DB connectivity errors cleanly without swallowing them
            }
        }
    }
}
