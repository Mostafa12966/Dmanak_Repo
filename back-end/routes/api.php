<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\MembershipController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\RepairOrderController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\ShopController;
use App\Http\Controllers\Api\V1\TechnicianInvitationController;
use App\Http\Controllers\Api\V1\WarrantyController;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:registration');
    Route::post('/shops/register', [ShopController::class, 'register'])
        ->middleware('throttle:registration');
    Route::get('/shop-applications/{shop}/status', [ShopController::class, 'applicationStatus'])
        ->middleware('throttle:public-lookup');
    Route::post('/technician-invitations/{token}/activate', [TechnicianInvitationController::class, 'activate'])
        ->middleware('throttle:public-lookup');
    Route::middleware(['auth:sanctum', 'active-account'])->post('/technician-invitations/{token}/accept', [TechnicianInvitationController::class, 'accept']);

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'active-account'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/logout-all', [AuthController::class, 'logoutFromAllDevices']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::patch('/profile', [ProfileController::class, 'update']);
        Route::put('/profile/password', [ProfileController::class, 'changePassword']);

        Route::get('/repairs/history', [RepairOrderController::class, 'customerHistory']);
        Route::get('/warranties', [WarrantyController::class, 'customerIndex']);
        Route::get('/warranties/{warranty}', [WarrantyController::class, 'customerShow']);
        Route::post('/warranties/claim', [WarrantyController::class, 'claim'])
            ->middleware('throttle:10,1');
        Route::post('/repair-orders/{repairOrder}/reviews', [ReviewController::class, 'store']);
        Route::get('/reviews', [ReviewController::class, 'index']);
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/{notification}', [NotificationController::class, 'show']);
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    });

    Route::get('/tracking/{trackingCode}', [RepairOrderController::class, 'track'])
        ->middleware('throttle:public-lookup');
    Route::post('/warranties/lookup', [WarrantyController::class, 'publicLookup'])
        ->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'active-account', 'super-admin'])
        ->prefix('admin')
        ->group(function () {
            Route::get('/dashboard', function () {
                return ApiResponse::success('Welcome Super Admin.');
            });
            Route::get('/shops', [ShopController::class, 'index']);
            Route::get('/shops/pending', [ShopController::class, 'pending']);
            Route::get('/shops/{shop}', [ShopController::class, 'show']);
            Route::post('/shops/{shop}/approve', [ShopController::class, 'approve']);
            Route::post('/shops/{shop}/reject', [ShopController::class, 'reject']);
            Route::post('/shops/{shop}/suspend', [ShopController::class, 'suspend']);
            Route::post('/shops/{shop}/reactivate', [ShopController::class, 'reactivate']);
        });

    Route::middleware(['auth:sanctum', 'active-account', 'shop-context'])
        ->prefix('shops/{shop}')
        ->group(function () {
            Route::get('/', [ShopController::class, 'show']);
            Route::patch('/', [ShopController::class, 'update']);

            Route::get('/memberships', [MembershipController::class, 'index']);
            Route::post('/memberships', [MembershipController::class, 'store']);
            Route::patch('/memberships/{membership}', [MembershipController::class, 'update']);
            Route::post('/technicians/invitations', [TechnicianInvitationController::class, 'invite']);
            Route::get('/technicians/invitations', [TechnicianInvitationController::class, 'index']);

            Route::get('/devices', [DeviceController::class, 'index']);
            Route::post('/devices', [DeviceController::class, 'store']);
            Route::get('/devices/{device}', [DeviceController::class, 'show']);
            Route::patch('/devices/{device}', [DeviceController::class, 'update']);
            Route::delete('/devices/{device}', [DeviceController::class, 'destroy']);

            Route::get('/repair-orders', [RepairOrderController::class, 'index']);
            Route::post('/repair-orders', [RepairOrderController::class, 'store']);
            Route::get('/repair-orders/{repairOrder}', [RepairOrderController::class, 'show']);
            Route::patch('/repair-orders/{repairOrder}', [RepairOrderController::class, 'update']);
            Route::post('/repair-orders/{repairOrder}/status', [RepairOrderController::class, 'updateStatus']);
            Route::post('/repair-orders/{repairOrder}/warranties', [WarrantyController::class, 'store']);
            Route::patch('/repair-orders/{repairOrder}/warranty', [WarrantyController::class, 'update']);
        });
});
