<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MerchantDashboardController;
use App\Http\Middleware\EnsureMerchantTenant;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLoginForm'])
        ->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])
        ->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/merchants/{merchant}/dashboard', [MerchantDashboardController::class, 'show'])
    ->middleware(['auth:sanctum', EnsureMerchantTenant::class])
    ->name('merchants.dashboard');
