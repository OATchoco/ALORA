<?php

namespace App\Providers;

use App\Models\AppNotification;
use App\Services\NavigationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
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

        // Wasmer Edge has no deploy hook, so the first request after a deployment migrates the database
        if (filter_var(env('AUTO_MIGRATE_ON_EMPTY', false), FILTER_VALIDATE_BOOLEAN)
            && ! $this->app->runningInConsole()
        ) {
            $this->migrateDeployedDatabase();
        }

        // Share live in-app notifications with the main layout top bar & pop-up toast, and the side bar menu
        View::composer('layouts.app', function ($view): void {
            $view->with(AppNotification::summaryFor(auth()->user()));
            $view->with(app(NavigationService::class)->for(auth()->user()));
        });
    }

    /**
     * Runs pending migrations once per instance. The MySQL lock stops two instances from migrating together.
     */
    private function migrateDeployedDatabase(): void
    {
        $files = array_map('basename', glob(database_path('migrations/*.php')) ?: []);
        $flag = '/tmp/alora-db-'.md5(implode('|', $files)).'.flag';

        if (file_exists($flag)) {
            return;
        }

        try {
            $isEmpty = ! Schema::hasTable('users');
            $isPending = $isEmpty || DB::table('migrations')->count() < count($files);

            if ($isPending && DB::scalar("SELECT GET_LOCK('alora-migrate', 30)")) {
                try {
                    $isEmpty = ! Schema::hasTable('users');
                    Artisan::call('migrate', ['--force' => true]);

                    if ($isEmpty) {
                        Artisan::call('db:seed', ['--force' => true]);
                    }
                } finally {
                    DB::scalar("SELECT RELEASE_LOCK('alora-migrate')");
                }
            }

            @file_put_contents($flag, (string) time());
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
