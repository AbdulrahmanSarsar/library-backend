<?php

use App\Http\Controllers\AccountDeletionController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\OrderController;
use Illuminate\Support\Facades\Route;

Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/account-deletion', 'account-deletion')->name('account-deletion');
Route::post('/account-deletion', [AccountDeletionController::class, 'web'])
    ->middleware('throttle:5,1')->name('account-deletion.submit');

Route::get('/', function () {
    return view('welcome');
});

Route::get('/docs', function () {
    return response()->file(public_path('docs/index.html'));
});

Route::prefix('admin')->name('admin.')->group(function () {

    Route::get('/login', function () {
        return view('admin.auth.login');
    })->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.submit');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/dashboard', function () {
        return view('admin.dashboard');
    })->name('dashboard');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    Route::get('/orders', [OrderController::class, 'index'])
        ->name('orders.index');
    Route::patch('/orders/{order}', [OrderController::class, 'update'])
        ->name('orders.update');
});
