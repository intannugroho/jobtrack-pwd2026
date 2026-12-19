<?php

use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\InterviewController;
use App\Http\Controllers\Api\StatisticsController;
use App\Http\Controllers\Api\TagController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::middleware('auth:api')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::put('/password', [AuthController::class, 'updatePassword'])->middleware('throttle:10,1');
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::middleware('auth:api')->group(function () {
    Route::get('/companies', [CompanyController::class, 'index']);

    Route::post('/companies', [CompanyController::class, 'store']);

    Route::get('/companies/{company}', [CompanyController::class, 'show'])
        ->whereNumber('company');

    Route::put('/companies/{company}', [CompanyController::class, 'update'])
        ->whereNumber('company');

    Route::delete('/companies/{company}', [CompanyController::class, 'destroy'])
        ->whereNumber('company');

    Route::get('/applications', [ApplicationController::class, 'index']);

    Route::post('/applications', [ApplicationController::class, 'store']);

    Route::get('/applications/{application}', [ApplicationController::class, 'show'])
        ->whereNumber('application');

    Route::put('/applications/{application}', [ApplicationController::class, 'update'])
        ->whereNumber('application');

    Route::delete('/applications/{application}', [ApplicationController::class, 'destroy'])
        ->whereNumber('application');

    Route::patch('/applications/{application}/status', [ApplicationController::class, 'updateStatus'])
        ->whereNumber('application');
});
Route::middleware('auth:api')
    ->prefix('applications/{application}/interviews')
    ->group(function () {
        Route::get('/', [InterviewController::class, 'index'])
            ->whereNumber('application');

        Route::post('/', [InterviewController::class, 'store'])
            ->whereNumber('application');

        Route::put('/{interview}', [InterviewController::class, 'update'])
            ->whereNumber(['application', 'interview']);

        Route::delete('/{interview}', [InterviewController::class, 'destroy'])
            ->whereNumber(['application', 'interview']);
    });
Route::middleware('auth:api')->group(function () {
    Route::get('/tags', [TagController::class, 'index']);

    Route::post('/tags', [TagController::class, 'store']);
    Route::middleware('role:admin')->group(function () {
        Route::put('/tags/{tag}', [TagController::class, 'update'])->whereNumber('tag');
        Route::delete('/tags/{tag}', [TagController::class, 'destroy'])->whereNumber('tag');
    });

    Route::put(
        '/applications/{application}/tags',
        [TagController::class, 'sync']
    )->whereNumber('application');
});
Route::get('/statistics', [StatisticsController::class, 'index'])
    ->middleware('auth:api');
Route::middleware(['auth:api', 'role:admin'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/users', [AdminUserController::class, 'index']);

        Route::get('/users/{user}', [AdminUserController::class, 'show'])
            ->whereNumber('user');

        Route::put('/users/{user}', [AdminUserController::class, 'update'])
            ->whereNumber('user');

        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])
            ->whereNumber('user');
    });
