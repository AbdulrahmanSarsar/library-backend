<?php

use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\DeployHookController;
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

    Route::middleware('auth:sanctum')->group(function () {
        // auth/logout, auth/me
        // profile (GET, POST multipart), profile/password, profile/locale, profile/fcm-token
        // categories, categories/{category}/books, books, books/{book}, search
        // orders (GET, POST), orders/{order}, orders/{order}/status
        // borrowings
        // favorites, favorites/{book} (POST, DELETE)
        // notifications, notifications/unread-count, notifications/{id}/read, notifications/read-all
        // stats
    });
});

// Not part of the API contract: post-upload hook for the deploy workflow (see docs/DEPLOY.md).
Route::post('_deploy', DeployHookController::class)->middleware('throttle:5,1');
