<?php

use App\Http\Controllers\Api\MpesaCallbackController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Middleware\EnsureApiKey;
use Illuminate\Support\Facades\Route;

Route::middleware([EnsureApiKey::class, 'throttle:60,1'])->group(function () {
    Route::get('payments', [PaymentController::class, 'index']);
    Route::post('payments', [PaymentController::class, 'store'])->middleware('throttle:10,1');
    Route::get('payments/{payment}', [PaymentController::class, 'show']);
    Route::post('payments/{payment}/refresh', [PaymentController::class, 'refresh']);
});

// Called by Safaricom, not by API clients: protected by the secret path token.
Route::post('mpesa/callback/{token}', MpesaCallbackController::class)
    ->name('mpesa.callback');
