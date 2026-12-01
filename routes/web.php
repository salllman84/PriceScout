<?php

use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\OutboundClickController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SearchSuggestController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SearchController::class, 'home'])->name('home');
Route::get('/search', [SearchController::class, 'search'])->name('search');
Route::get('/department/{department}', [DepartmentController::class, 'show'])->name('department.show');
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product.show');
Route::get('/out/{listing}', OutboundClickController::class)->name('out');
Route::get('/api/suggest', SearchSuggestController::class)->name('api.suggest');
