<?php

use App\Http\Controllers\CheckoutPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', CheckoutPageController::class)->name('home');
