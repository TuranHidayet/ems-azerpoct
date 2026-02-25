<?php

use App\Http\Controllers\MyTestController;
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
    InvoiceItemController,
    LogController,
    FinancialInvoiceController,
    SettingController,
    PaymentController,
    PaymentStatusController,
    LanguageController,
    PermissionLinkController,
    CourierController,
    VehicleController,
    RatingController,
    TariffController,
    ZoneController,
    CourierPaymentController,
    CompanyInvoiceScanController,
    InvoiceNumberController,
    ChatMessageController,
    CorporateRegisterController,
    RequestsController,
    UserDeviceController,
    PromocodeController
};
use App\Http\Controllers\Reports\OrderReportController;
use App\Http\Controllers\Reports\InvoiceReportController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use App\Http\Controllers\Reports\RevenueReportController;

Route::post('test-my', [MyTestController::class, 'index']);

// Public routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register/email', [AuthController::class, 'registerWithEmail']);
    Route::post('register/phone', [AuthController::class, 'registerWithPhone']);
    Route::post('send-otp', [AuthController::class, 'sendOtp']);
    Route::post('verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/register/corporate', [CorporateRegisterController::class, 'store']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPasswordEmail']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    Route::post('/forgot-password-sms', [AuthController::class, 'forgotPasswordOtpSms']);
    Route::post('/reset-password-sms', [AuthController::class, 'resetPasswordWithOtpSms']);
});

// Protected routes
Route::middleware('auth:sanctum')->group(function () {

    Route::post('logout', [AuthController::class, 'logout']);

    Route::post('/payments/initiate', [PaymentController::class, 'create']);
    Route::post('/payment/callback', [PaymentController::class, 'callback']);
    Route::get('/payment/success', [PaymentController::class, 'success']);
    Route::get('/payments/status/{transactionId}', [PaymentController::class, 'status']);

    // Email verification
    Route::prefix('email')->name('verification.')->group(function () {
        Route::get('verify/{id}/{hash}', function (EmailVerificationRequest $request) {
            $request->fulfill();
            return response()->json(['status' => 'success', 'message' => 'Email təsdiqləndi']);
        })->middleware('signed')->name('verify');

        Route::post('verification-notification', function (Request $request) {
            $request->user()->sendEmailVerificationNotification();
            return response()->json(['status' => 'success', 'message' => 'Email təsdiqi yenidən göndərildi']);
        })->name('send');
    });

    // Profile routes
    Route::prefix('profiles')->group(function () {
        Route::get('/me', [ProfileController::class, 'myProfile']);
        Route::apiResource('/', ProfileController::class)->parameters(['' => 'profile']);
    });

    // Order management
    Route::prefix('orders')->group(function () {
        Route::get('/deleted', [OrderController::class, 'deleted']);
        Route::get('/', [OrderController::class, 'index']);
        Route::get('/group-by-company', [OrderController::class, 'ordersGroupedByCompany']);
        Route::post('/', [OrderController::class, 'store']);
        Route::post('{id}/send', [OrderController::class, 'sendOrder']);
        Route::post('{id}/assign-courier', [OrderController::class, 'assignCourier']);
        Route::put('{id}/delivery', [OrderController::class, 'updateDelivery']);
        Route::put('{order}/status', [OrderController::class, 'updateStatus']);
        Route::post('bulk-in-office', [OrderController::class, 'bulkInOffice']);
        Route::post('bulk-assign-courier', [OrderController::class, 'bulkAssignCourierFromOffice']);
        Route::post('{id}/restore', [OrderController::class, 'restore']);
        Route::post('{id}/cancel', [OrderController::class, 'cancel']);
        Route::post('/{order}/cancel-courier', [OrderController::class, 'cancelByCourier']);
        Route::get('{id}', [OrderController::class, 'show']);
        Route::put('{id}', [OrderController::class, 'update']);
        Route::delete('{id}', [OrderController::class, 'destroy']);
    });

    // User management
    Route::prefix('users')->group(function () {
        Route::get('/deleted', [UserController::class, 'deleted']);
        Route::get('/admins', [UserController::class, 'adminUsers']);
        Route::get('/dispatchers', [UserController::class, 'dispatchers']);
        Route::get('/couriers', [UserController::class, 'getCouriers']);
        Route::get('/corporates', [UserController::class, 'getCorporates']);
        Route::get('/individuals', [UserController::class, 'getIndividuals']);
        Route::apiResource('/', UserController::class)->parameters(['' => 'user']);
        Route::post('{id}/assign-role', [UserController::class, 'assignRole']);
        Route::get('{id}/invoices', [UserController::class, 'invoices']);
        Route::post('{id}/restore', [UserController::class, 'restore']);
        Route::get('/corporate/{id}', [CorporateRegisterController::class, 'show']);
        Route::get('/corporate/{id}/edit', [CorporateRegisterController::class, 'edit']);
        Route::post('/corporate/{id}', [CorporateRegisterController::class, 'update']);
        Route::delete('/corporate/{id}', [CorporateRegisterController::class, 'destroy']);
    });

    Route::post('/device-token', [UserController::class, 'saveDeviceToken']);
    Route::get('/corporate-users/search', [UserController::class, 'searchCorporate']);

    // Role & Permission management
    Route::prefix('roles')->group(function () {
        Route::apiResource('/', RoleController::class)->parameters(['roles' => 'role']);
        Route::post('{role}/assign-permission', [RoleController::class, 'assignPermissions']);
        Route::post('{role}/remove-permissions', [RoleController::class, 'removePermission']);
    });
    Route::apiResource('permissions', PermissionController::class);
    Route::apiResource('permission-links', PermissionLinkController::class);
    // Route::apiResource('frontend-links', FrontendLinkController::class);

    // Invoice management
    Route::prefix('invoices')->group(function () {
        Route::apiResource('/', InvoiceController::class)->parameters(['' => 'invoice']);
        Route::get('{invoice}/barcode', [InvoiceController::class, 'generateInvoice']);
        Route::patch('{invoice}/mark-as-processed', [InvoiceController::class, 'markAsProcessed']);
    });
    Route::apiResource('invoice-items', InvoiceItemController::class);

    // System configurations
    Route::apiResource('order-statuses', OrderStatusController::class);
    Route::post('/order-statuses/reorder', [OrderStatusController::class, 'reorder']);
    Route::apiResource('delivery-types', DeliveryTypeController::class);
    Route::apiResource('package-types', PackageTypeController::class);
    Route::apiResource('payment-methods', PaymentMethodController::class);
    Route::apiResource('payment-statuses', PaymentStatusController::class);
    Route::apiResource('extra-services', ExtraServiceController::class);
    Route::apiResource('order-sources', OrderSourceController::class);

    // Logs
    Route::prefix('logs')->group(function () {
        Route::get('/', [LogController::class, 'index']);
        Route::post('/', [LogController::class, 'store']);
    });

    // Settings
    Route::prefix('settings')->group(function () {
        Route::get('/', [SettingController::class, 'index']);
        Route::post('/', [SettingController::class, 'update']);
        Route::delete('/{key}', [SettingController::class, 'destroy']);
    });

    // Languages
    Route::apiResource('languages', LanguageController::class);

    // Financial invoices
    Route::prefix('financial-invoices')->group(function () {
        Route::get('/', [FinancialInvoiceController::class, 'index']);
        Route::post('/', [FinancialInvoiceController::class, 'store']);
        Route::get('/{financialInvoice}', [FinancialInvoiceController::class, 'show']);
        Route::put('/{financialInvoice}/status', [FinancialInvoiceController::class, 'updateStatus']);
        Route::post('/{financialInvoice}/extra-cost', [FinancialInvoiceController::class, 'addExtraCost']);
        Route::delete('{financialInvoice}', [FinancialInvoiceController::class, 'destroy']);
        Route::get('{id}/export', [FinancialInvoiceController::class, 'export']);
        Route::post('/save-pdf', [FinancialInvoiceController::class, 'savePdf']);
        Route::get('{id}/userPdf', [FinancialInvoiceController::class, 'userPdf']);
    });

    // Vehicle
    Route::apiResource('vehicles', VehicleController::class);

    // Couriers
    Route::apiResource('couriers', CourierController::class);

    // Rating
    Route::post('/rating', [RatingController::class, 'store']);
    Route::get('/user/{id}/rating', [RatingController::class, 'userRating']);

    // Tariffs
    Route::apiResource('tariffs', TariffController::class);
    Route::post('/calculate-price', [TariffController::class, 'calculatePrice']);

    // Zones
    Route::apiResource('zones', ZoneController::class);

    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('orders', [OrderReportController::class, 'index']);
        Route::get('top-customers', [OrderReportController::class, 'topCustomers']);
        Route::get('operator-orders', [OrderReportController::class, 'operatorOrders']);
        Route::get('delivery-type-distribution', [OrderReportController::class, 'deliveryTypeReport']);
        Route::get('cancelled-orders', [OrderReportController::class, 'cancelledOrdersReport']);
        Route::get('invoice-payment-status', [InvoiceReportController::class, 'invoicePaymentStatus']);
        Route::get('payment-method', [OrderReportController::class, 'paymentMethodReport']);
        Route::get('invoice-payment', [InvoiceReportController::class, 'invoicePaymentStatus']);
        Route::get('revenue', [RevenueReportController::class, 'index']);
    });

    // Courier Payments
    Route::apiResource('courier-payments', CourierPaymentController::class);

    // Invoices scan
    Route::post('/company-invoice/scan', [CompanyInvoiceScanController::class, 'scan']);
    Route::post('/invoice-numbers/store', [InvoiceNumberController::class, 'store']);
    Route::get('/invoice-numbers/report', [InvoiceNumberController::class, 'report']);
    Route::get('/company-invoices/report/{userId}', [CompanyInvoiceScanController::class, 'report']);

    // Chat
    Route::get('/orders/{order}/chat', [ChatMessageController::class, 'index']);
    Route::get('/chat/all', [ChatMessageController::class, 'userChats']);
    Route::post('/orders/{order}/chat', [ChatMessageController::class, 'store']);

    Route::post('/user/device', [UserDeviceController::class, 'store']);

    // Requests
    Route::get('/requests', [RequestsController::class, 'index']);
    Route::get('/requests/{id}', [RequestsController::class, 'show']);
    Route::post('/requests', [RequestsController::class, 'store']);
    Route::patch('/requests/{id}/status', [RequestsController::class, 'updateStatus']);
    Route::delete('/requests/{id}', [RequestsController::class, 'destroy']);

    //  Promocode
    Route::apiResource('promocodes', PromocodeController::class);
    Route::post('promocode/apply', [PromocodeController::class, 'apply']);
});

Route::get('/test-notification', function () {
    $notification = \App\Models\Notification::create([
        'title' => 'Test',
        'text' => 'Test mesaj',
        'type' => 1,
        'send_status' => 0,
        'arrive_status' => 0,
        'is_deleted' => 0,
        'start_at' => null,
    ]);
    dd($notification);
});

Route::middleware(['apiKey'])->post('/create-api-key', [UserController::class, 'createApiKey']);

Route::middleware('api_key')->prefix('external')->group(function () {
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::put('/orders/{id}', [OrderController::class, 'update']);
    Route::delete('/orders/{id}', [OrderController::class, 'destroy']);
});
