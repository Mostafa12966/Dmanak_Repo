
<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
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
                return response()->json([
                    'success' => true,
                    'message' => 'Welcome Super Admin.',
                    'data' => null,
                ]);
            });
        });
});

// Keep the previous admin URL available while platform routes move to /api/v1.
Route::middleware(['auth:sanctum', 'super-admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', function () {
        return response()->json([
            'success' => true,
            'message' => 'Welcome Super Admin.',
            'data' => null,
        ]);
    });
});
