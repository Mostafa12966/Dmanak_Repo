
<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:registration');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/logout-all', [AuthController::class, 'logoutFromAllDevices']);
        Route::get('/me', [AuthController::class, 'me']);
    });

    Route::middleware(['auth:sanctum', 'super-admin'])
        ->prefix('admin')
        ->group(function () {
            Route::get('/dashboard', function () {
                return ApiResponse::success('Welcome Super Admin.');
            });
        });
});
