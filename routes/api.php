<?php

use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\IncomeController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PerformanceController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserGroupController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/register', [AuthController::class, 'register']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        Route::get('/dashboard', DashboardController::class);
        Route::get('/reports', ReportController::class);
        Route::get('/performance', [PerformanceController::class, 'index']);

        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::get('/users/{user}/periods', [UserController::class, 'periods']);

        Route::get('/user-groups', [UserGroupController::class, 'index']);
        Route::post('/user-groups', [UserGroupController::class, 'store']);
        Route::get('/user-groups/{userGroup}', [UserGroupController::class, 'show']);
        Route::put('/user-groups/{userGroup}', [UserGroupController::class, 'update']);
        Route::delete('/user-groups/{userGroup}', [UserGroupController::class, 'destroy']);
        Route::put('/user-groups/{userGroup}/members', [UserGroupController::class, 'syncMembers']);

        Route::get('/payments', [PaymentController::class, 'index']);
        Route::post('/payments', [PaymentController::class, 'store']);
        Route::post('/payments/{payment}/approve', [PaymentController::class, 'approve']);
        Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject']);

        Route::get('/incomes', [IncomeController::class, 'index']);
        Route::post('/incomes', [IncomeController::class, 'store']);
        Route::get('/incomes/{income}', [IncomeController::class, 'show']);

        Route::get('/expenses', [ExpenseController::class, 'index']);
        Route::post('/expenses', [ExpenseController::class, 'store']);

        Route::get('/announcements', [AnnouncementController::class, 'index']);
        Route::post('/announcements/read', [AnnouncementController::class, 'markRead']);
        Route::post('/announcements', [AnnouncementController::class, 'store']);

        Route::get('/settings', [SettingsController::class, 'show']);
        Route::put('/settings', [SettingsController::class, 'update']);
    });
});
