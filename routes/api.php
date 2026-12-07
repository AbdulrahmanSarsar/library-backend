<?php

use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

/*
| Every route here must match docs/api/openapi.yaml.
| Change the contract first (PR on openapi.yaml), then add the route.
*/

Route::prefix('v1')->group(function () {
    Route::get('health', HealthController::class);

    // ---- public ----
    // POST auth/register  -> AuthController@register   throttle:10,1
    // POST auth/login     -> AuthController@login      throttle:5,1
    Route::prefix('v1')->middleware(['force.json', 'locale'])->group(function () {
        Route::post('auth/register', [AuthController::class,  'register'])->middleware('throttle:10,1');
        Route::post('auth/login', [AuthController::class,  'login'])->middleware('throttle:5,1');

        Route::middleware('auth:sanctum')->group(function () {
            // auth/logout, auth/me
            Route::middleware('auth:sanctum')->group(function () {
                Route::post('auth/logout', [AuthController::class, 'logout']);
                Route::get('auth/me', [AuthController::class, 'me']);
                // profile (GET, POST multipart), profile/password, profile/locale, profile/fcm-token
                // categories, categories/{category}/books, books, books/{book}, search
                // orders (GET, POST), orders/{order}, orders/{order}/status
                // borrowings
                // favorites, favorites/{book} (POST, DELETE)
                // notifications, notifications/unread-count, notifications/{id}/read, notifications/read-all
                // stats
            });
        });

    });
});
