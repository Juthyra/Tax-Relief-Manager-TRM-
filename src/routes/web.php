<?php

use App\Http\Controllers\SignUpController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Home', ['appName' => config('app.name')]));

// SRS-F5-01: sign-up by invitation, 10 attempts per hour per device.
Route::post('/sign-up', [SignUpController::class, 'store'])->middleware('throttle:sign-up');
