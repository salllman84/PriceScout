<?php

namespace App\Providers;

use App\Domain\System\SystemDiagnosticsService;
use App\Domain\Widgets\CatalogHealthWidget;
use App\Domain\Widgets\ClickVelocityWidget;
use App\Domain\Widgets\CompetitorLeaderWidget;
use App\Domain\Widgets\DashboardWidgetRegistry;
use App\Domain\Widgets\DirectCommerceWidget;
use App\Domain\Widgets\OpenReportsQueueWidget;
use App\Domain\Widgets\RecentAuditActivityWidget;
use App\Domain\Widgets\RevenueEstimateWidget;
use App\Domain\Widgets\ScraperFleetSlaWidget;
use App\Domain\Widgets\SystemHealthWidget;
use App\Domain\Widgets\ZeroResultSearchWidget;
use App\Models\PriceReport;
use App\Models\Store;
use App\Services\CatalogNavigationService;
use App\Services\SiteSettingsService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Auth;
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
        $this->app->singleton(\App\Domain\Catalog\CatalogGuardrailService::class);
        $this->app->singleton(\App\Domain\Currency\CurrencyRateService::class);

        $this->app->singleton(DashboardWidgetRegistry::class, function ($app): DashboardWidgetRegistry {
            $registry = new DashboardWidgetRegistry();
            $registry->register($app->make(CatalogHealthWidget::class));
            $registry->register($app->make(DirectCommerceWidget::class));
            $registry->register($app->make(ClickVelocityWidget::class));
            $registry->register($app->make(RevenueEstimateWidget::class));
            $registry->register($app->make(ScraperFleetSlaWidget::class));
            $registry->register($app->make(CompetitorLeaderWidget::class));
            $registry->register($app->make(OpenReportsQueueWidget::class));
            $registry->register($app->make(ZeroResultSearchWidget::class));
            $registry->register($app->make(RecentAuditActivityWidget::class));
            $registry->register($app->make(SystemHealthWidget::class));

            return $registry;
        });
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
                $activeStoreCount = $nav->getActiveStoreCount();
            } catch (Throwable) {
                $headerDepartments = $nav->getStaticFallback();
                $activeStoreCount = 12;
            }

            $view->with([
                'headerDepartments' => $headerDepartments,
                'activeStoreCount' => $activeStoreCount,
                'siteSettings' => $settings,
            ]);
        });

        View::composer('layouts.admin', function ($view): void {
            try {
                $openReportsCount = PriceReport::query()
                    ->where('status', PriceReport::STATUS_OPEN)
                    ->count();

                $impersonationStores = Auth::user()?->baseRoleProfile()->can('roles.impersonate')
                    ? Store::query()->orderBy('name')->get(['id', 'name'])
                    : collect();
            } catch (Throwable) {
                $openReportsCount = 0;
                $impersonationStores = collect();
            }

            $view->with([
                'openReportsCount' => $openReportsCount,
                'impersonationStores' => $impersonationStores,
            ]);
        });

        View::composer('layouts.partner', function ($view): void {
            try {
                $storeId = Auth::user()?->scopedStoreId();
                $openPartnerReportsCount = $storeId !== null
                    ? PriceReport::query()
                        ->where('status', PriceReport::STATUS_OPEN)
                        ->whereHas('listing', fn ($q) => $q->where('store_id', $storeId))
                        ->count()
                    : 0;
            } catch (Throwable) {
                $openPartnerReportsCount = 0;
            }

            $view->with('openPartnerReportsCount', $openPartnerReportsCount);
        });
    }
}
