<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;



Route::apiResource('orders', OrderController::class);
Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);