<?php

namespace App\Providers;

use App\Http\Controllers\AdminBellController;
use App\Models\ScheduledNotification;
use App\Services\RemembranceTickerService;
use App\Services\ScheduledNotificationService;
use Illuminate\Support\Facades\Schema;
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
        View::composer('admin.include.header', function ($view) {
            $view->with('adminBell', AdminBellController::buildBellPayload());
        });

        View::composer('admin.include.remembrance_ticker', function ($view) {
            if (!array_key_exists('remembranceTicker', $view->getData())) {
                $view->with('remembranceTicker', RemembranceTickerService::buildTickerPayload());
            }
        });

        View::composer('admin.include.sidebar', function ($view) {
            $pendingSchedCount = 0;
            try {
                if (Schema::hasTable('scheduled_notifications')) {
                    $pendingSchedCount = ScheduledNotification::where('status', 'pending')->count();
                }
            } catch (\Throwable $e) {
                $pendingSchedCount = 0;
            }
            $view->with('sidebarScheduledCount', $pendingSchedCount);
        });

        // Post-response opportunistic check (runs after response is flushed, throttled once per 30s)
        if (!$this->app->runningInConsole()) {
            $this->app->terminating(function () {
                ScheduledNotificationService::opportunisticBackgroundTick();
            });
        }
    }
}
