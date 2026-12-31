<?php

use App\Http\Controllers\AccountDeletionController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BabelShipmentController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReturnController;
use Illuminate\Support\Facades\Route;

Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/account-deletion', 'account-deletion')->name('account-deletion');
Route::post('/account-deletion', [AccountDeletionController::class, 'web'])
    ->middleware('throttle:5,1')->name('account-deletion.submit');
Route::view('/', 'welcome');
Route::get('/docs', fn () => response()->file(public_path('docs/index.html')));

Route::prefix('admin')->name('admin.')->group(function () {
    Route::view('/login', 'admin.auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::post('/orders/{order}/babel-shipment', [BabelShipmentController::class, 'store'])->middleware('throttle:5,1')->name('orders.babel.store');
    Route::post('/orders/{order}/babel-shipment/track', [BabelShipmentController::class, 'track'])->middleware('throttle:10,1')->name('orders.babel.track');
    Route::patch('/orders/{order}/items/{item}/return', [ReturnController::class, 'update'])->name('orders.return');
    Route::resource('books', BookController::class);
    Route::get('/categories-authors', [CatalogController::class, 'index'])->name('catalog');
    Route::post('/categories', [CatalogController::class, 'saveCategory'])->name('categories.store');
    Route::patch('/categories/{category}', [CatalogController::class, 'saveCategory'])->name('categories.update');
    Route::delete('/categories/{category}', [CatalogController::class, 'deleteCategory'])->name('categories.destroy');
    Route::post('/authors', [CatalogController::class, 'saveAuthor'])->name('authors.store');
    Route::patch('/authors/{author}', [CatalogController::class, 'saveAuthor'])->name('authors.update');
    Route::delete('/authors/{author}', [CatalogController::class, 'deleteAuthor'])->name('authors.destroy');
    Route::get('/search', [DashboardController::class, 'search'])->name('search');
    Route::get('/borrowers', [DashboardController::class, 'borrowers'])->name('borrowers');
    Route::get('/reports', [DashboardController::class, 'reports'])->name('reports');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
});
