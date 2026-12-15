<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Demo\DemoTicketController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('health', HealthController::class);
Route::post('auth/register', RegisterController::class)->middleware('throttle:register')->name('auth.register');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('auth.login');

Route::middleware('throttle:password-reset')->group(function () {
    Route::post('/auth/forgot-password', [PasswordResetController::class, 'sendLink'])->name('auth.password.email');
    Route::post('/auth/reset-password', [PasswordResetController::class, 'reset'])->name('auth.password.reset');
});
Route::middleware(['auth:sanctum', 'active', 'workspace'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
});

// Practice endpoints for learn/tenancy only (never merged).
// 'web' starts the session on every request, so the URL also works when typed into the browser.
Route::middleware(['web', 'auth:sanctum', 'active', 'workspace'])->group(function () {
    Route::get('/demo-tickets', [DemoTicketController::class, 'index']);
    Route::get('/demo-tickets/{demoTicket:number}', [DemoTicketController::class, 'show']);
    Route::post('/demo-tickets', [DemoTicketController::class, 'store']);
    Route::patch('/demo-tickets/{demoTicket:number}', [DemoTicketController::class, 'update']);
});

// Phase 5: the same list, but this group forgot the 'workspace' middleware.
Route::middleware(['web', 'auth:sanctum', 'active'])->group(function () {
    Route::get('/demo-tickets-forgot-middleware', [DemoTicketController::class, 'index']);
});
