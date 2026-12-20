<?php

use App\Modules\Reviews\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->post('/products/{product:slug}/reviews', [ReviewController::class, 'store'])
    ->name('reviews.store');
