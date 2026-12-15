<?php

use App\Modules\Payments\Http\Controllers\PayAgainController;
use App\Modules\Payments\Http\Controllers\PaymentReturnController;
use App\Modules\Payments\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Payments team - Payments

Route::post('/payments/webhook', WebhookController::class)->name('payments.webhook');

Route::middleware('auth')->group(function () {
    Route::get('/payments/success/{order}', [PaymentReturnController::class, 'success'])->name('payments.success');
    Route::get('/payments/failed/{order}', [PaymentReturnController::class, 'failed'])->name('payments.failed');
    Route::get('/payments/pending', [PayAgainController::class, 'index'])->name('payments.pending');
    Route::post('/payments/orders/{order}/retry', [PayAgainController::class, 'retry'])->name('payments.retry');
});
