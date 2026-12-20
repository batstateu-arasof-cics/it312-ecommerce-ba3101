<?php

use App\Modules\Reviews\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::post('/products/{product:slug}/reviews', [ReviewController::class, 'store'])
        ->name('reviews.store');
    Route::patch('/products/{product:slug}/reviews/{review}', [ReviewController::class, 'update'])
        ->name('reviews.update');
    Route::delete('/products/{product:slug}/reviews/{review}', [ReviewController::class, 'destroy'])
        ->name('reviews.destroy');
});
