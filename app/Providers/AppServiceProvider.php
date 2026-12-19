<?php

namespace App\Providers;

use App\Http\Controllers\AdminBellController;
use App\Services\RemembranceTickerService;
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
    }
}
