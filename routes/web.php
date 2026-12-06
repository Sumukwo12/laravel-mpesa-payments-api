<?php

use App\Http\Controllers\CheckoutController;
use Illuminate\Support\Facades\Route;

Route::controller(CheckoutController::class)->group(function () {
    Route::get('/', 'index')->name('checkout.index');
    Route::post('/checkout', 'store')->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/checkout/{payment}', 'show')->name('checkout.show');
    Route::get('/checkout/{payment}/status', 'status')->middleware('throttle:120,1')->name('checkout.status');
    Route::post('/checkout/{payment}/refresh', 'refresh')->middleware('throttle:10,1')->name('checkout.refresh');
    Route::post('/checkout/{payment}/simulate', 'simulate')->name('checkout.simulate');
});
