<?php

use App\Http\Controllers\Admin\AdminAnalyticsController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminStoreController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\DealsController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\OutboundClickController;
use App\Http\Controllers\PriceReportController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SearchSuggestController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

// Public Shopper Routes (100% Login-Free)
Route::get('/', [SearchController::class, 'home'])->name('home');
Route::get('/search', [SearchController::class, 'search'])->name('search');
Route::get('/deals', [DealsController::class, 'index'])->name('deals');
Route::get('/department/{department}', [DepartmentController::class, 'show'])->name('department.show');
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product.show');
Route::post('/product/{slug}/report', [PriceReportController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('product.report');
Route::get('/out/{listing}', OutboundClickController::class)->name('out');
Route::get('/api/suggest', SearchSuggestController::class)->name('api.suggest');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemaps/pages.xml', [SitemapController::class, 'pages'])->name('sitemaps.pages');
Route::get('/sitemaps/products-{page}.xml', [SitemapController::class, 'products'])
    ->whereNumber('page')
    ->name('sitemaps.products');

// Legacy /ops redirects cleanly to /admin
Route::redirect('/ops', '/admin', 302)->name('ops.redirect');
Route::redirect('/ops/{any}', '/admin', 302)->where('any', '.*');

// Internal Admin Auth & Platform (/admin — never linked in public navigation)
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.store');

    Route::get('/forgot-password', [AdminAuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AdminAuthController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [AdminAuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AdminAuthController::class, 'resetPassword'])->name('password.update');

    // Authenticated Admin Team Routes (all internal roles)
    Route::middleware(['auth', 'role:super_admin,marketer,editor'])->group(function (): void {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::get('/profile', [AdminAuthController::class, 'showProfile'])->name('profile');
        Route::post('/profile', [AdminAuthController::class, 'updateProfile'])->name('profile.update');

        Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
        Route::post('/listings/{listing}/toggle', [AdminProductController::class, 'toggleListingActive'])->name('listings.toggle');

        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::post('/reports/{report}/status', [AdminReportController::class, 'updateStatus'])->name('reports.status');

        // Analytics, Stores, Monetization & Site Settings (Super Admin + Marketer only)
        Route::middleware('role:super_admin,marketer')->group(function (): void {
            Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics.index');
            Route::get('/analytics/export', [AdminAnalyticsController::class, 'export'])->name('analytics.export');

            Route::get('/stores', [AdminStoreController::class, 'index'])->name('stores.index');
            Route::post('/stores/{store}/toggle', [AdminStoreController::class, 'toggle'])->name('stores.toggle');
            Route::post('/stores/{store}/affiliate', [AdminStoreController::class, 'updateAffiliate'])->name('stores.affiliate');

            Route::post('/products/{product}/featured', [AdminProductController::class, 'toggleFeatured'])->name('products.featured');
            Route::post('/listings/{listing}/affiliate', [AdminProductController::class, 'updateListingAffiliate'])->name('listings.affiliate');

            Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
            Route::post('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
            Route::post('/cache/clear', [AdminSettingsController::class, 'clearCache'])->name('cache.clear');
        });

        // Team Management (Super Admin only)
        Route::middleware('role:super_admin')->group(function (): void {
            Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
            Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
            Route::post('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');
            Route::post('/users/{user}/toggle', [AdminUserController::class, 'toggleActive'])->name('users.toggle');
            Route::post('/users/{user}/password', [AdminUserController::class, 'resetPassword'])->name('users.password');
        });
    });
});

// Programmatic SEO Budget Landing Pages (explicit constraints independent of config load timing)
Route::get('/{department}/{category}/under-{budget}', [DepartmentController::class, 'budgetCategory'])
    ->where([
        'department' => 'pc-components|laptops|mobiles|tablets|accessories',
        'category' => 'cpus|gpus|ram|ssds|motherboards|psus|cases|coolers|monitors|laptops|mobiles|tablets|keyboards|mice|headsets|mousepads|controllers|webcams|microphones|speakers|laptop-accessories|mobile-accessories|cables-hubs',
        'budget' => '[1-9][0-9]*',
    ])
    ->name('budget.category');

Route::get('/{department}/under-{budget}', [DepartmentController::class, 'budgetDepartment'])
    ->where([
        'department' => 'pc-components|laptops|mobiles|tablets|accessories',
        'budget' => '[1-9][0-9]*',
    ])
    ->name('budget.department');
