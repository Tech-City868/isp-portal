<?php

use App\Http\Controllers\Api\V1\AppConfigController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\MeController;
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
            // Step 2: bills, payments, usage, tickets ekhane boshbe
        });
    });
});
