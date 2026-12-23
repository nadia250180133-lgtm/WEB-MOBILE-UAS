<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\AppNotification;
use App\Observers\AppNotificationObserver;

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
        AppNotification::observe(AppNotificationObserver::class);
    }
}
