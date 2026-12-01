<?php

use App\Http\Controllers\DealsController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\OpsController;
use App\Http\Controllers\OutboundClickController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SearchSuggestController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SearchController::class, 'home'])->name('home');
Route::get('/search', [SearchController::class, 'search'])->name('search');
Route::get('/deals', [DealsController::class, 'index'])->name('deals');
Route::get('/department/{department}', [DepartmentController::class, 'show'])->name('department.show');
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product.show');
Route::get('/out/{listing}', OutboundClickController::class)->name('out');
Route::get('/api/suggest', SearchSuggestController::class)->name('api.suggest');

Route::middleware('ops.auth')
    ->prefix('ops')
    ->name('ops.')
    ->group(function (): void {
        Route::get('/', [OpsController::class, 'index'])->name('index');
        Route::post('/stores/{store}/toggle', [OpsController::class, 'toggleStore'])->name('stores.toggle');
        Route::post('/stores/{store}/affiliate', [OpsController::class, 'updateAffiliate'])->name('stores.affiliate');
        Route::post('/cache/clear', [OpsController::class, 'clearCache'])->name('cache.clear');
    });

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemaps/pages.xml', [SitemapController::class, 'pages'])->name('sitemaps.pages');
Route::get('/sitemaps/products-{page}.xml', [SitemapController::class, 'products'])
    ->whereNumber('page')
    ->name('sitemaps.products');

// Programmatic SEO budget landing pages
Route::get('/{department}/under-{budget}', [DepartmentController::class, 'budgetDepartment'])
    ->whereIn('department', array_keys(config('categories.departments', [])))
    ->where('budget', '[1-9][0-9]*')
    ->name('budget.department');

Route::get('/{department}/{category}/under-{budget}', [DepartmentController::class, 'budgetCategory'])
    ->whereIn('department', array_keys(config('categories.departments', [])))
    ->whereIn('category', array_keys(config('categories.items', [])))
    ->where('budget', '[1-9][0-9]*')
    ->name('budget.category');
