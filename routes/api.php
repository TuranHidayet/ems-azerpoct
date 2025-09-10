<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderStatusController;
use App\Http\Controllers\Api\DeliveryTypeController;
use App\Http\Controllers\Api\PackageTypeController;



Route::apiResource('orders', OrderController::class);
Route::middleware('auth:sanctum')->group(function () {
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus']);
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->group(function() {
    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::apiResource('order-statuses', OrderStatusController::class);

Route::apiResource('delivery-types', DeliveryTypeController::class);

Route::apiResource('package-types', PackageTypeController::class);