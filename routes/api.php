
<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\MerchantController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\UsageController;
use App\Http\Middleware\EnsureMerchantTenant;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:5,1');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/merchants', [MerchantController::class, 'store']);

    Route::middleware(EnsureMerchantTenant::class)->group(function () {
        // Merchant APIs
        Route::apiResource('merchants', MerchantController::class)
            ->except(['store']);

        // Customer APIs
        Route::apiResource('customers', CustomerController::class);

        // Plan APIs
        Route::apiResource('plans', PlanController::class);

        Route::apiResource('subscriptions', SubscriptionController::class)
            ->except(['update']);

        Route::put(
            '/subscriptions/{subscription}',
            [SubscriptionController::class, 'update']
        );

        Route::post(
            '/subscriptions/{subscription}/cancel',
            [SubscriptionController::class, 'cancel']
        );

        Route::apiResource('invoices', InvoiceController::class)
            ->only(['index', 'show']);

        // Usage Metering API
        Route::post('/usage', [UsageController::class, 'store'])
            ->middleware('throttle:'.config('usage.rate_limit').','.config(
                'usage.rate_limit_window_minutes',
            ));
    });
});
