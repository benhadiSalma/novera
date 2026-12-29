<?php

use App\Http\Controllers\NoveraController;
use Illuminate\Support\Facades\Route;

Route::controller(NoveraController::class)->group(function () {

    Route::get('/', 'dashboard')
        ->name('dashboard');

    Route::get('/new-order', 'create')
        ->name('submissions.create');

    Route::post('/submissions', 'store')
        ->name('submissions.store');

    Route::get('/history', 'history')
        ->name('submissions.index');

    Route::get('/submissions/{submission}', 'show')
        ->name('submissions.show');

    Route::get('/orders', 'orders')
        ->name('orders.index');

    Route::get('/reviews', 'reviews')
        ->name('reviews.index');

    Route::post('/submissions/{submission}/approve', 'approve')
        ->name('submissions.approve');

    Route::post('/submissions/{submission}/reject', 'reject')
        ->name('submissions.reject');

    Route::get('/benchmark', [NoveraController::class, 'benchmark'])
    ->name('benchmark');
});
