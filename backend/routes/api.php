<?php

use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::middleware('auth:api')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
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
