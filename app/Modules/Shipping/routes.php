<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Shipping\Http\Controllers\AdminShipmentController;
use App\Modules\Shipping\Http\Controllers\TrackingController;

// Shipping team - Shipping & Tracking

Route::middleware('auth')->get('/orders/{order}/tracking', [TrackingController::class, 'show'])->name('shipping.tracking');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/shipments', [AdminShipmentController::class, 'index'])->name('shipments.index');
    Route::post('/shipments/{shipment}/ship', [AdminShipmentController::class, 'ship'])->name('shipments.ship');
});
