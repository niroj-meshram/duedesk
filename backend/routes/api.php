<?php

use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', HealthController::class);
    Route::post('auth/register', RegisterController::class)->name('auth.register');
});
