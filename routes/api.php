<?php

use App\Http\Controllers\AccountDeletionController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\EmailAuthController;
use App\Http\Controllers\Api\V1\FavoriteController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\SearchController;
use Illuminate\Support\Facades\Route;

/*
| Every route here must match docs/api/openapi.yaml.
| Change the contract first (PR on openapi.yaml), then add the route.
*/

Route::prefix('v1')->middleware(['force.json', 'locale'])->group(function () {
    Route::get('/categories', [CategoryController::class, 'index']);
    // عرض كل التصنيفات اللي بالمكتبة
    Route::get('/categories/{id}/books', [CategoryController::class, 'books']);
    // بيجيب قائمة الكتب التابعة لتصنيف معين
    // (حسب رقم التصنيف {id} اللي بتحطه بالرابط)،
    // مع تقسيم صفحات (meta — 20 كتاب بكل صفحة)، وبيدعم الفلترة حسب التوفر والترتيب
    Route::get('/books', [BookController::class, 'index']);
    // يجيب كل الكتب الموجودة بالمكتبة مع تقسيم صفحات (meta — 20 كتاب بكل صفحة)،
    // وبنفس الوقت هو راوت الفلترة الرئيسي بالتطبيق
    // ؛ يعني بتقدر تفلتر فيه حسب التصنيف، المؤلف، التوفر، الترتيب، أو حتى كلمة بحث
    Route::get('/books/{id}', [BookController::class, 'show']);
    // بيجيب التفاصيل الكاملة لكتاب واحد محدد حسب رقم الكتاب ({id})
    // اللي بتحطه بالرابط (لما المستخدم يضغط على كتاب بالتطبيق ليفتح صفحته)،
    // وإذا الرقم مو موجود بقاعدة البيانات بيرجع خطأ 404 تلقائياً.
    Route::get('/search', SearchController::class);
    // في SearchController عندك، الراوت GET /api/v1/search?q=... بيبحث بنفس الطلب في
    // التصنيفات والكتب والمؤلفين مع بعض وبيرجعهم مقسّمين (categories و books):

    Route::get('health', HealthController::class);

    // ---- public ----
    // POST auth/register  -> AuthController@register   throttle:10,1
    // POST auth/login     -> AuthController@login      throttle:5,1

    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('auth/password/forgot', [EmailAuthController::class, 'forgot'])->middleware('throttle:10,1');
    Route::post('auth/password/reset', [EmailAuthController::class, 'reset'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        // auth/logout, auth/me

        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::delete('auth/account', [AccountDeletionController::class, 'api'])->middleware('throttle:5,1');
        // profile (GET, POST multipart), profile/password, profile/locale, profile/fcm-token
        // categories, categories/{category}/books, books, books/{book}, search
        // orders (GET, POST), orders/{order}, orders/{order}/status
        // borrowings
        // favorites, favorites/{book} (POST, DELETE)
        // notifications, notifications/unread-count, notifications/{id}/read, notifications/read-all
        // stats

        Route::get('favorites', [FavoriteController::class, 'index']);
        Route::post('favorites/{book}', [FavoriteController::class, 'store']);
        Route::delete('favorites/{book}', [FavoriteController::class, 'destroy']);

        // B3 & B4: Orders
        Route::get('orders', [OrderController::class, 'index']);
        Route::post('orders', [OrderController::class, 'store']);
        Route::get('orders/{order}', [OrderController::class, 'show']);
        Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus']);
        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel']);
        // Profile FCM Token
        Route::post('profile/fcm-token', [ProfileController::class, 'updateFcmToken']);
        Route::post('profile/email/request', [EmailAuthController::class, 'request'])->middleware('throttle:5,1');
        Route::post('profile/email/confirm', [EmailAuthController::class, 'confirm'])->middleware('throttle:10,1');

        // Notifications
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::patch('notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::match(['patch', 'post'], 'notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    });
});
