<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OwnerRequestController;
use App\Http\Controllers\PriceReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:public')->group(function () {
    Route::get('config', [SiteController::class, 'config']);
    Route::get('content/{page}/{locale}', [SiteController::class, 'content']);
    Route::get('search', SearchController::class);
    Route::get('shops/{slug}', [ShopController::class, 'show']);
});

Route::post('items/{item}/reports', [PriceReportController::class, 'store'])->middleware('throttle:reports');

Route::post('owner-requests', [OwnerRequestController::class, 'store'])->middleware('throttle:owner-requests');

Route::prefix('auth')->middleware('same-origin')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('refresh', [AuthController::class, 'refresh'])->middleware('throttle:public');
    Route::post('logout', [AuthController::class, 'logout'])->middleware('throttle:public');
});

Route::prefix('admin')->middleware(['auth:token', 'admin', 'throttle:public'])->group(function () {
    Route::apiResource('shops', Admin\ShopController::class);
    Route::apiResource('shops.items', Admin\ItemController::class)->only(['store', 'update', 'destroy'])->scoped();
    Route::get('reports', [Admin\ReportController::class, 'index']);
    Route::post('reports/{report}/resolve', [Admin\ReportController::class, 'resolve']);
    Route::get('owner-requests', [Admin\OwnerRequestController::class, 'index']);
    Route::post('owner-requests/{ownerRequest}/handled', [Admin\OwnerRequestController::class, 'handled']);
});

Route::fallback(fn () => abort(404));
