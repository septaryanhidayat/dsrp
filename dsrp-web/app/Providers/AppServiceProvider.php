<?php

namespace App\Providers;

use App\Services\DonationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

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
        ViewFacade::composer('layouts.portal', function (View $view): void {
            if (! Auth::check()) {
                return;
            }

            if (! array_key_exists('portalUserStats', $view->getData())) {
                $summary = app(DonationService::class)->getDashboardSummary(Auth::user());
                $view->with('portalUserStats', $summary['user_stats']);
            }
        });
    }
}
