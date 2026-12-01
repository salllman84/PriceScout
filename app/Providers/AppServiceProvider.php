<?php

namespace App\Providers;

use App\Models\PriceReport;
use App\Services\CatalogNavigationService;
use App\Services\SiteSettingsService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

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

        ResetPassword::createUrlUsing(function (object $user, string $token): string {
            return url(route('admin.password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], false));
        });

        View::composer('layouts.app', function ($view): void {
            $nav = app(CatalogNavigationService::class);
            $settings = app(SiteSettingsService::class);

            try {
                $headerDepartments = $nav->getDepartmentMenuData();
            } catch (Throwable) {
                $headerDepartments = $nav->getStaticFallback();
            }

            $view->with([
                'headerDepartments' => $headerDepartments,
                'siteSettings' => $settings,
            ]);
        });

        View::composer('layouts.admin', function ($view): void {
            try {
                $openReportsCount = PriceReport::query()
                    ->where('status', PriceReport::STATUS_OPEN)
                    ->count();
            } catch (Throwable) {
                $openReportsCount = 0;
            }

            $view->with('openReportsCount', $openReportsCount);
        });
    }
}
