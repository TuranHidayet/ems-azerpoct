<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\{
    OrderController,
    AuthController,
    OrderStatusController,
    DeliveryTypeController,
    PackageTypeController,
    PaymentMethodController,
    ExtraServiceController,
    OrderSourceController,
    RoleController,
    UserController,
    PermissionController,
    ProfileController,
    InvoiceController,
    InvoiceItemController
};
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register/email', [AuthController::class, 'registerWithEmail']);
Route::post('/register/phone', [AuthController::class, 'registerWithPhone']);
Route::post('/send-otp', [AuthController::class, 'sendOtp']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);

// Routes protected by Sanctum
Route::middleware('auth:sanctum')->group(function () {
    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);

    // Email verification
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();
        return response()->json([
            'status' => 'success',
            'message' => 'Email təsdiqləndi'
        ]);
    })->middleware('signed')->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();
        return response()->json([
            'status' => 'success',
            'message' => 'Email təsdiqi yenidən göndərildi'
        ]);
    })->name('verification.send');

    Route::apiResource('profiles', ProfileController::class);
    Route::get('profile/me', [ProfileController::class, 'myProfile']);

    Route::apiResource('permissions', PermissionController::class);

    // Orders routes
    Route::apiResource('orders', OrderController::class);
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus']);
    Route::put('orders/{id}/delivery', [OrderController::class, 'updateDelivery']);

    // Users routes
    Route::apiResource('users', UserController::class);
    Route::post('users/{id}/assign-role', [UserController::class, 'assignRole']);

    // Other resources
    Route::apiResource('order-statuses', OrderStatusController::class);
    Route::apiResource('delivery-types', DeliveryTypeController::class);
    Route::apiResource('package-types', PackageTypeController::class);
    Route::apiResource('payment-methods', PaymentMethodController::class);
    Route::apiResource('extra-services', ExtraServiceController::class);
    Route::apiResource('order-sources', OrderSourceController::class);
    Route::apiResource('roles', RoleController::class);
    Route::apiResource('invoices', InvoiceController::class);
    Route::patch('invoices/{invoice}/mark-as-processed', [InvoiceController::class, 'markAsProcessed']);
    Route::apiResource('invoice-items', InvoiceItemController::class);
});
