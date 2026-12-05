<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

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
        // ponytail: filters PHP 8.2+ vendor deprecation noise on Laravel 9; remove after upgrading to Laravel 11+
        $vendorPrefix = strtolower(str_replace('\\', '/', base_path('vendor')) . '/');
        $previousHandler = set_error_handler(null);
        set_error_handler(function ($level, $message, $file = '', $line = 0) use ($previousHandler, $vendorPrefix) {
            if (($level & (E_DEPRECATED | E_USER_DEPRECATED))
                && str_starts_with(strtolower(str_replace('\\', '/', (string) $file)), $vendorPrefix)) {
                return true;
            }

            return $previousHandler ? $previousHandler($level, $message, $file, $line) : false;
        });

        Schema::defaultStringLength(191);

        if (!$this->app->runningInConsole() && Schema::hasTable('settings')) {
            $settings = Setting::pluck('value', 'key')->toArray();
            config(['settings' => $settings]);

            if (!empty($settings['app_name'])) {
                config(['app.name' => $settings['app_name']]);
            }
        }

        Paginator::useBootstrap();
    }
}
