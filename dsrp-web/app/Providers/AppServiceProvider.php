<?php

namespace App\Providers;

use App\Services\DonationService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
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
        RateLimiter::for('login', function (Request $request): Limit {
            $identifier = Str::lower(trim((string) $request->input('email')));

            return Limit::perMinute(10)->by($identifier . '|' . $request->ip());
        });

        RateLimiter::for('public-donation', function (Request $request): Limit {
            return Limit::perMinute(8)->by((string) $request->ip());
        });

        RateLimiter::for('ai-action', function (Request $request): Limit {
            return Limit::perMinute(12)->by((string) ($request->user()?->id ?: $request->ip()));
        });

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
