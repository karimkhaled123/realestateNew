<?php

use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'root']);
Route::get('robots.txt', [PageController::class, 'robots']);
Route::get('sitemap.xml', [PageController::class, 'sitemap']);
Route::get('admin/{path?}', [PageController::class, 'admin'])->where('path', '.*');

Route::whereIn('locale', config('site.locales'))->prefix('{locale}')->group(function () {
    Route::get('/', [PageController::class, 'home']);
    Route::get('shops/{slug}', [PageController::class, 'shop']);
    Route::get('{page}', [PageController::class, 'content'])->whereIn('page', config('site.pages'));
});

Route::fallback([PageController::class, 'notFound']);
