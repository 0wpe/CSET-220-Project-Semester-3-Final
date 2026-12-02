<?php

namespace App\Providers;

use Illuminate\Support\Str;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('server.boot_id', function () {
            $path = storage_path('framework/server_boot_id');

            if (! file_exists($path)) {
                file_put_contents($path, (string) Str::uuid());
            }

            return trim((string) file_get_contents($path));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
