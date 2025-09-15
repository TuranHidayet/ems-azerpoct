<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderStatusController;
use App\Http\Controllers\Api\DeliveryTypeController;
use App\Http\Controllers\Api\PackageTypeController;
use App\Http\Controllers\Api\PaymentMethodController;
use App\Http\Controllers\Api\ExtraServiceController;
use App\Http\Controllers\Api\OrderSourceController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;



Route::apiResource('orders', OrderController::class);
Route::middleware('auth:sanctum')->group(function () {
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus']);
});

Route::put('orders/{id}/delivery', [OrderController::class, 'updateDelivery']);

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::apiResource('users', UserController::class);
Route::post('users/{id}/assign-role', [UserController::class, 'assignRole']);

Route::apiResource('order-statuses', OrderStatusController::class);

Route::apiResource('delivery-types', DeliveryTypeController::class);

Route::apiResource('package-types', PackageTypeController::class);

Route::apiResource('payment-methods', PaymentMethodController::class);

Route::apiResource('extra-services', ExtraServiceController::class);

Route::apiResource('order-sources', OrderSourceController::class);

Route::apiResource('roles', RoleController::class);
