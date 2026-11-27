<?php

use App\Modules\Payments\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;
use App\Modules\Payments\Http\Controllers\PaymentReturnController;

Route::post('/payments/webhook', WebhookController::class)->name('payments.webhook');

Route::middleware('auth')->group(function () {
    Route::get('/payments/success', [PaymentReturnController::class, 'success'])->name('payments.success');
    Route::get('/payments/failed', [PaymentReturnController::class, 'failed'])->name('payments.failed');
});

// Payments team - Payments

Route::post('/payments/webhook', WebhookController::class)->name('payments.webhook');

// TODO (Payments team): pages the gateway sends the customer back to
// Route::middleware('auth')->group(function () {
//     Route::get('/payments/success', ...)->name('payments.success');
//     Route::get('/payments/failed', ...)->name('payments.failed');
// });
