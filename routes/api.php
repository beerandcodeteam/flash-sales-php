<?php

use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\EventStatsController;
use App\Http\Controllers\Api\ResetController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Stateless JSON routes loaded with the "api" middleware group and the
| "/api" prefix (no session, no CSRF), consumed by the checkout page
| and by the k6 load test.
|
*/

Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
Route::get('/events/{event}/stats', EventStatsController::class)->name('events.stats');

Route::post('/checkout', CheckoutController::class)->name('checkout');

Route::post('/admin/reset', ResetController::class)->name('admin.reset');
