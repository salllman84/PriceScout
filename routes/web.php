<?php

use App\Http\Controllers\Admin\AdminAnalyticsController;
use App\Http\Controllers\Admin\AdminAuditLogController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminCatalogRuleController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminDirectOrderController;
use App\Http\Controllers\Admin\AdminDirectProductController;
use App\Http\Controllers\Admin\AdminGuideController;
use App\Http\Controllers\Admin\AdminImpersonationController;
use App\Http\Controllers\Admin\AdminPartnerController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminSearchIntelligenceController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminStoreController;
use App\Http\Controllers\Admin\AdminSystemController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\DealsController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DirectStorefrontController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\OutboundClickController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PartnerPortal\PartnerAnalyticsController;
use App\Http\Controllers\PartnerPortal\PartnerOverviewController;
use App\Http\Controllers\PartnerPortal\PartnerProfileController;
use App\Http\Controllers\PartnerPortal\PartnerReportController;
use App\Http\Controllers\PriceAlertController;
use App\Http\Controllers\PriceReportController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SearchSuggestController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TrustPageController;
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
Route::post('/product/{slug}/alert', [PriceAlertController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('product.alert');
Route::get('/alerts/unsubscribe/{token}', [PriceAlertController::class, 'unsubscribe'])->name('alerts.unsubscribe');
Route::get('/compare', [CompareController::class, 'index'])->name('compare.index');
Route::get('/compare/{slugA}-vs-{slugB}', [CompareController::class, 'versus'])
    ->where([
        'slugA' => '[a-z0-9][a-z0-9\-]*',
        'slugB' => '[a-z0-9][a-z0-9\-]*',
    ])
    ->name('compare.versus');
Route::get('/guides', [GuideController::class, 'index'])->name('guides.index');
Route::get('/guides/{slug}', [GuideController::class, 'show'])->name('guides.show');
Route::get('/wholesale', [DirectStorefrontController::class, 'index'])->name('wholesale.index');
Route::get('/wholesale/bag', [DirectStorefrontController::class, 'bag'])->name('wholesale.bag');
Route::get('/wholesale/bag-quote', [DirectStorefrontController::class, 'bagQuote'])->name('wholesale.bag.quote');
Route::post('/wholesale/bag/order', [DirectStorefrontController::class, 'placeBagOrder'])
    ->middleware('throttle:5,1')
    ->name('wholesale.bag.order');
Route::get('/wholesale/order-confirmed/{orderNumber}', [DirectStorefrontController::class, 'confirmation'])->name('wholesale.confirmation');
Route::get('/wholesale/{slug}', [DirectStorefrontController::class, 'show'])->name('wholesale.show');
Route::post('/wholesale/{slug}/order', [DirectStorefrontController::class, 'placeOrder'])
    ->middleware('throttle:5,1')
    ->name('wholesale.order');
Route::get('/track-order', [DirectStorefrontController::class, 'trackForm'])->name('order.track');
Route::post('/track-order', [DirectStorefrontController::class, 'trackLookup'])
    ->middleware('throttle:10,1')
    ->name('order.track.lookup');
Route::get('/about', [TrustPageController::class, 'about'])->name('trust.about');
Route::get('/privacy', [TrustPageController::class, 'privacy'])->name('trust.privacy');
Route::get('/warranty-and-returns', [TrustPageController::class, 'warranty'])->name('trust.warranty');
Route::get('/out/{listing}', OutboundClickController::class)->name('out');
Route::get('/api/suggest', SearchSuggestController::class)->name('api.suggest');
Route::get('/partner-with-us', [PartnerController::class, 'show'])->name('partners.public');
Route::post('/partner-with-us', [PartnerController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('partners.public.store');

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

    // Logout & Super Admin preview exit stay reachable across both staff and merchant preview sessions
    Route::middleware('auth')->group(function (): void {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::post('/impersonate/stop', [AdminImpersonationController::class, 'stop'])
            ->name('impersonate.stop');
    });

    // Authenticated Admin Team Routes guarded via polymorphic permissions (blocked for Merchant accounts)
    Route::middleware(['auth', 'permission:overview.view'])->group(function (): void {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('/profile', [AdminAuthController::class, 'showProfile'])->name('profile');
        Route::post('/profile', [AdminAuthController::class, 'updateProfile'])->name('profile.update');
        Route::post('/profile/sessions/revoke-others', [AdminAuthController::class, 'revokeOtherSessions'])
            ->name('profile.sessions.revoke-others');

        // Role impersonation
        Route::post('/impersonate', [AdminImpersonationController::class, 'start'])
            ->middleware('permission:roles.impersonate')
            ->name('impersonate.start');

        // Catalog & Price Reports
        Route::get('/products', [AdminProductController::class, 'index'])
            ->middleware('permission:catalog.view')
            ->name('products.index');
        Route::post('/listings/{listing}/toggle', [AdminProductController::class, 'toggleListingActive'])
            ->middleware('permission:catalog.moderate')
            ->name('listings.toggle');
        Route::post('/products/{product}/merge', [AdminProductController::class, 'merge'])
            ->middleware('permission:catalog.moderate')
            ->name('products.merge');
        Route::post('/listings/{listing}/split', [AdminProductController::class, 'splitListing'])
            ->middleware('permission:catalog.moderate')
            ->name('listings.split');
        Route::post('/listings/{listing}/unlock', [AdminProductController::class, 'unlockListing'])
            ->middleware('permission:catalog.moderate')
            ->name('listings.unlock');

        // Brand Aliases & Spam Quarantine Guardrails
        Route::get('/catalog-rules', [AdminCatalogRuleController::class, 'index'])
            ->middleware('permission:catalog.moderate')
            ->name('catalog-rules.index');
        Route::middleware('permission:catalog.moderate')->group(function (): void {
            Route::post('/catalog-rules/aliases', [AdminCatalogRuleController::class, 'storeAlias'])->name('catalog-rules.aliases.store');
            Route::post('/catalog-rules/aliases/{alias}/toggle', [AdminCatalogRuleController::class, 'toggleAlias'])->name('catalog-rules.aliases.toggle');
            Route::delete('/catalog-rules/aliases/{alias}', [AdminCatalogRuleController::class, 'destroyAlias'])->name('catalog-rules.aliases.destroy');
            Route::post('/catalog-rules/quarantine', [AdminCatalogRuleController::class, 'storeRule'])->name('catalog-rules.quarantine.store');
            Route::post('/catalog-rules/quarantine/{rule}/toggle', [AdminCatalogRuleController::class, 'toggleRule'])->name('catalog-rules.quarantine.toggle');
            Route::delete('/catalog-rules/quarantine/{rule}', [AdminCatalogRuleController::class, 'destroyRule'])->name('catalog-rules.quarantine.destroy');
        });

        // Search Intelligence & Synonym Dictionary
        Route::get('/search-intelligence', [AdminSearchIntelligenceController::class, 'index'])
            ->middleware('permission:search.view')
            ->name('search.index');
        Route::post('/search-intelligence/synonyms', [AdminSearchIntelligenceController::class, 'storeSynonym'])
            ->middleware('permission:search.manage')
            ->name('search.synonyms.store');
        Route::post('/search-intelligence/synonyms/{synonym}/toggle', [AdminSearchIntelligenceController::class, 'toggleSynonym'])
            ->middleware('permission:search.manage')
            ->name('search.synonyms.toggle');
        Route::delete('/search-intelligence/synonyms/{synonym}', [AdminSearchIntelligenceController::class, 'destroySynonym'])
            ->middleware('permission:search.manage')
            ->name('search.synonyms.destroy');

        Route::get('/reports', [AdminReportController::class, 'index'])
            ->middleware('permission:reports.view')
            ->name('reports.index');
        Route::post('/reports/{report}/status', [AdminReportController::class, 'updateStatus'])
            ->middleware('permission:reports.manage')
            ->name('reports.status');

        // Analytics
        Route::get('/analytics', [AdminAnalyticsController::class, 'index'])
            ->middleware('permission:analytics.view')
            ->name('analytics.index');
        Route::get('/analytics/export', [AdminAnalyticsController::class, 'export'])
            ->middleware('permission:analytics.export')
            ->name('analytics.export');
        Route::get('/analytics/statement/{store}', [AdminAnalyticsController::class, 'statement'])
            ->middleware('permission:analytics.export')
            ->name('analytics.statement');

        // B2B Partner Lead Pipeline (State Machine)
        Route::get('/partners', [AdminPartnerController::class, 'index'])
            ->middleware('permission:partners.view')
            ->name('partners.index');
        Route::post('/partners/{lead}/transition', [AdminPartnerController::class, 'transition'])
            ->middleware('permission:partners.manage')
            ->name('partners.transition');

        // First-Party Direct Commerce & Wholesale Cables
        Route::get('/direct-products', [AdminDirectProductController::class, 'index'])
            ->middleware('permission:commerce.view,commerce.stock.manage')
            ->name('direct-products.index');
        Route::post('/direct-products/{directProduct}/stock', [AdminDirectProductController::class, 'updateStock'])
            ->middleware('permission:commerce.stock.manage,commerce.manage')
            ->name('direct-products.stock');
        Route::middleware('permission:commerce.manage')->group(function (): void {
            Route::get('/direct-products/{directProduct}/edit', [AdminDirectProductController::class, 'edit'])->name('direct-products.edit');
            Route::post('/direct-products', [AdminDirectProductController::class, 'store'])->name('direct-products.store');
            Route::post('/direct-products/{directProduct}', [AdminDirectProductController::class, 'update'])->name('direct-products.update');
            Route::post('/direct-products/{directProduct}/selling-mode', [AdminDirectProductController::class, 'updateSellingMode'])->name('direct-products.selling-mode');
            Route::post('/direct-products/{directProduct}/toggle', [AdminDirectProductController::class, 'toggleActive'])->name('direct-products.toggle');
        });

        // Direct Commerce Order Fulfillment & Exporters (Phase 16B)
        Route::get('/orders', [AdminDirectOrderController::class, 'index'])
            ->middleware('permission:commerce.orders.view')
            ->name('orders.index');
        Route::get('/orders/export-dispatch', [AdminDirectOrderController::class, 'exportDispatch'])
            ->middleware('permission:commerce.invoices.export')
            ->name('orders.export-dispatch');
        Route::get('/orders/{order}/invoice', [AdminDirectOrderController::class, 'invoice'])
            ->middleware('permission:commerce.invoices.export')
            ->name('orders.invoice');
        Route::post('/orders/{order}/transition', [AdminDirectOrderController::class, 'transition'])
            ->middleware('permission:commerce.orders.manage')
            ->name('orders.transition');
        Route::post('/orders/{order}/update', [AdminDirectOrderController::class, 'updateDetails'])
            ->middleware('permission:commerce.orders.manage')
            ->name('orders.update');

        // Stores & Scrapers
        Route::get('/stores', [AdminStoreController::class, 'index'])
            ->middleware('permission:stores.view')
            ->name('stores.index');
        Route::post('/stores/trigger-scrape', [AdminStoreController::class, 'triggerScrape'])
            ->middleware('permission:stores.manage')
            ->name('stores.trigger-scrape');
        Route::post('/stores/{store}/toggle', [AdminStoreController::class, 'toggle'])
            ->middleware('permission:stores.manage')
            ->name('stores.toggle');
        Route::post('/stores/{store}/affiliate', [AdminStoreController::class, 'updateAffiliate'])
            ->middleware('permission:stores.manage')
            ->name('stores.affiliate');
        Route::post('/stores/{store}/commercial', [AdminStoreController::class, 'updateCommercial'])
            ->middleware('permission:stores.manage')
            ->name('stores.commercial');
        Route::post('/stores/{store}/test-url', [AdminStoreController::class, 'testUrl'])
            ->middleware('permission:stores.manage')
            ->name('stores.test-url');

        // Monetization & Site Settings
        Route::post('/products/{product}/featured', [AdminProductController::class, 'toggleFeatured'])
            ->middleware('permission:featured.manage')
            ->name('products.featured');
        Route::post('/listings/{listing}/affiliate', [AdminProductController::class, 'updateListingAffiliate'])
            ->middleware('permission:affiliates.manage')
            ->name('listings.affiliate');

        // Editorial Buying Guides CMS
        Route::get('/guides', [AdminGuideController::class, 'index'])
            ->middleware('permission:guides.view')
            ->name('guides.index');
        Route::middleware('permission:guides.manage')->group(function (): void {
            Route::get('/guides/{guide}/edit', [AdminGuideController::class, 'edit'])->name('guides.edit');
            Route::post('/guides', [AdminGuideController::class, 'store'])->name('guides.store');
            Route::post('/guides/{guide}/toggle', [AdminGuideController::class, 'toggleStatus'])->name('guides.toggle');
            Route::post('/guides/{guide}', [AdminGuideController::class, 'update'])->name('guides.update');
            Route::delete('/guides/{guide}', [AdminGuideController::class, 'destroy'])->name('guides.destroy');
        });

        Route::get('/settings', [AdminSettingsController::class, 'index'])
            ->middleware('permission:settings.manage')
            ->name('settings.index');
        Route::post('/settings', [AdminSettingsController::class, 'update'])
            ->middleware('permission:settings.manage')
            ->name('settings.update');
        Route::post('/settings/currency', [AdminSettingsController::class, 'updateCurrency'])
            ->middleware('permission:settings.manage')
            ->name('settings.currency.update');
        Route::post('/settings/currency/sync', [AdminSettingsController::class, 'syncCurrency'])
            ->middleware('permission:settings.manage')
            ->name('settings.currency.sync');
        Route::post('/cache/clear', [AdminSettingsController::class, 'clearCache'])
            ->middleware('permission:settings.manage')
            ->name('cache.clear');

        // Super Admin Governance (Team Management, Security, Audit Log & DevOps System Plane)
        Route::middleware('permission:users.manage')->group(function (): void {
            Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
            Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
            Route::post('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');
            Route::post('/users/{user}/toggle', [AdminUserController::class, 'toggleActive'])->name('users.toggle');
            Route::post('/users/{user}/password', [AdminUserController::class, 'resetPassword'])->name('users.password');
            Route::post('/users/{user}/revoke-sessions', [AdminUserController::class, 'revokeSessions'])->name('users.revoke-sessions');
        });

        Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])
            ->middleware('permission:audit.view')
            ->name('audit.index');

        Route::middleware('permission:system.view')->group(function (): void {
            Route::get('/system', [AdminSystemController::class, 'index'])->name('system.index');
        });
        Route::middleware('permission:system.manage')->group(function (): void {
            Route::post('/system/cache', [AdminSystemController::class, 'flushCache'])->name('system.cache');
            Route::post('/system/prune', [AdminSystemController::class, 'pruneTelemetry'])->name('system.prune');
            Route::post('/system/webhooks', [AdminSystemController::class, 'storeWebhook'])->name('system.webhooks.store');
            Route::post('/system/webhooks/{webhook}/toggle', [AdminSystemController::class, 'toggleWebhook'])->name('system.webhooks.toggle');
            Route::post('/system/webhooks/{webhook}/ping', [AdminSystemController::class, 'pingWebhook'])->name('system.webhooks.ping');
            Route::delete('/system/webhooks/{webhook}', [AdminSystemController::class, 'destroyWebhook'])->name('system.webhooks.destroy');
        });
    });
});

// Multi-Tenant B2B Merchant Self-Service Portal (/partner — strictly store-scoped via EnsureMerchantScoped)
Route::prefix('partner')
    ->middleware(['auth', 'merchant'])
    ->name('partner.')
    ->group(function (): void {
        Route::get('/', PartnerOverviewController::class)
            ->middleware('merchant:partner.overview')
            ->name('overview');
        Route::get('/analytics', [PartnerAnalyticsController::class, 'index'])
            ->middleware('merchant:partner.analytics')
            ->name('analytics');
        Route::get('/statement', [PartnerAnalyticsController::class, 'statement'])
            ->middleware('merchant:partner.statement')
            ->name('statement');
        Route::get('/profile', [PartnerProfileController::class, 'show'])
            ->middleware('merchant:partner.profile')
            ->name('profile');
        Route::post('/profile', [PartnerProfileController::class, 'update'])
            ->middleware('merchant:partner.profile')
            ->name('profile.update');
        Route::get('/reports', [PartnerReportController::class, 'index'])
            ->middleware('merchant:partner.reports')
            ->name('reports');
        Route::post('/reports/{report}/respond', [PartnerReportController::class, 'respond'])
            ->middleware('merchant:partner.reports')
            ->name('reports.respond');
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
