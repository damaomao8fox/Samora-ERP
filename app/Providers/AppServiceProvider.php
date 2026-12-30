<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use App\Support\ModuleFlags;
use App\Support\ModuleComponentGuard;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {

        Blade::if('module', static fn (string $key) => ModuleFlags::enabled($key));
        ModuleComponentGuard::boot();

        if (is_running_migration_command()) {
            return;
        }

        share_global_view_data();
    }
}