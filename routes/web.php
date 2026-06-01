<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CurrencyController;
use App\Http\Controllers\Admin\ExchangeRateController;
use App\Http\Middleware\SimpleAdminAuth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.rates.index');
});

Route::get('/admin/login', [AuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'login']);
Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');

Route::middleware(SimpleAdminAuth::class)->prefix('admin')->as('admin.')->group(function () {
    Route::get('/rates', [ExchangeRateController::class, 'index'])->name('rates.index');
    Route::resource('currencies', CurrencyController::class)->except(['show']);
});
