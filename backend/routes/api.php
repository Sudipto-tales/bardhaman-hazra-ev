<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\CheckinRequestController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\HeartbeatController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\VisitController;
use App\Http\Middleware\TouchLastContact;
use Illuminate\Support\Facades\Route;

Route::domain(config('app.api_domain'))->middleware('api.app-version')->group(function () {
    Route::get('/ping', fn () => ['ok' => true, 'time' => now()->toIso8601String()]);

    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', TouchLastContact::class])->group(function () {
        // Allowed before the first password change
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/password', [AuthController::class, 'changePassword']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/consent', [AuthController::class, 'consent']);

        // Everything else — later steps add their routes inside this group
        Route::middleware('api.password-changed')->group(function () {
            Route::put('/fcm-token', [AuthController::class, 'fcmToken']);
            Route::post('/locations/batch', [LocationController::class, 'batch'])->middleware('throttle:60,1');

            Route::get('/customers/sync', [CustomerController::class, 'sync']);
            Route::get('/customers/{customer}', [CustomerController::class, 'show'])->whereNumber('customer');
            Route::get('/products', [ProductController::class, 'index']);
            Route::post('/visits', [VisitController::class, 'store'])->middleware('throttle:30,1');
            Route::post('/attendance', [AttendanceController::class, 'store'])->middleware('throttle:20,1');
            Route::post('/attendance/requests', [CheckinRequestController::class, 'store'])->middleware('throttle:10,1');
            Route::get('/attendance/history', [AttendanceController::class, 'history']);   // app Attendance tab
            Route::get('/notifications', [NotificationController::class, 'index']);         // app bell
            Route::post('/heartbeat', [HeartbeatController::class, 'store'])->middleware('throttle:30,1');
        });
    });
});
