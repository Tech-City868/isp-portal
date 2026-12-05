<?php

use App\Http\Controllers\Api\V1\AppConfigController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\PayController;
use App\Http\Controllers\Api\V1\ReferralController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\UsageController;
use App\Http\Middleware\CustomerOnly;
use App\Http\Middleware\ForceJson;
use App\Http\Middleware\PasswordChanged;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware([ForceJson::class, 'throttle:90,1'])->group(function () {
    Route::get('app/config', [AppConfigController::class, 'show']);
    Route::post('auth/login', [AuthController::class, 'login']);

    Route::middleware(['auth:sanctum', CustomerOnly::class])->group(function () {
        Route::get('me', [MeController::class, 'show']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::post('auth/refresh', [AuthController::class, 'refresh']);
        Route::post('auth/change-password', [AuthController::class, 'changePassword']);
        Route::get('auth/devices', [AuthController::class, 'devices']);
        Route::delete('auth/devices/{id}', [AuthController::class, 'revokeDevice'])->whereNumber('id');
        Route::put('device/fcm', [AuthController::class, 'fcm']);

        Route::middleware([PasswordChanged::class])->group(function () {
            Route::get('invoices', [BillingController::class, 'index']);
            Route::get('invoices/{id}', [BillingController::class, 'show'])->whereNumber('id');
            Route::get('payments', [BillingController::class, 'payments']);

            Route::get('payments/methods', [PayController::class, 'methods']);
            Route::post('invoices/{id}/pay', [PayController::class, 'pay'])->whereNumber('id')->middleware('throttle:10,1');
            Route::get('payments/online/{id}', [PayController::class, 'status'])->whereNumber('id');

            Route::get('usage', [UsageController::class, 'show']);

            Route::get('referrals', [ReferralController::class, 'summary']);
            Route::post('referrals/apply', [ReferralController::class, 'apply'])->middleware('throttle:20,1');
            Route::post('referrals/redeem-bill', [ReferralController::class, 'redeemBill'])->middleware('throttle:15,1');
            Route::get('referrals/leaderboard', [ReferralController::class, 'leaderboard']);

            Route::get('ticket-categories', [TicketController::class, 'categories']);
            Route::get('tickets', [TicketController::class, 'index']);
            Route::post('tickets', [TicketController::class, 'store'])->middleware('throttle:10,1');
            Route::get('tickets/{id}', [TicketController::class, 'show'])->whereNumber('id');
            Route::post('tickets/{id}/replies', [TicketController::class, 'reply'])->whereNumber('id')->middleware('throttle:20,1');
        });
    });
});
