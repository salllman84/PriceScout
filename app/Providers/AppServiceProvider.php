<?php

namespace App\Providers;

use App\Services\CatalogNavigationService;
use Illuminate\Support\Facades\URL;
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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        View::composer('layouts.app', function ($view): void {
            $nav = app(CatalogNavigationService::class);

            try {
                $headerDepartments = $nav->getDepartmentMenuData();
            } catch (\Throwable) {
                $headerDepartments = $nav->getStaticFallback();
            }

            $view->with('headerDepartments', $headerDepartments);
        });
    }
}
