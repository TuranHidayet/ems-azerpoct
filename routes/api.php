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
    FrontendLinkController
};
use App\Http\Controllers\Reports\OrderReportController;
use App\Http\Controllers\Reports\InvoiceReportController;

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

// Public routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register/email', [AuthController::class, 'registerWithEmail']);
    Route::post('register/phone', [AuthController::class, 'registerWithPhone']);
    Route::post('send-otp', [AuthController::class, 'sendOtp']);
    Route::post('verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/register/corporate', [CorporateRegisterController::class, 'store']);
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

        Route::get('/deleted', [OrderController::class, 'deleted'])
            ->middleware('permission:Sifarişler');

        Route::get('/', [OrderController::class, 'index'])
            ->middleware('permission:Sifarişler');

        Route::get('/group-by-company', [OrderController::class, 'ordersGroupedByCompany'])
            ->middleware('permission:Sifarişler');

        Route::post('/', [OrderController::class, 'store'])
            ->middleware('permission:Sifariş yaratmaq');

        Route::post('{id}/send', [OrderController::class, 'sendOrder'])
            ->middleware('permission:Sifariş teyini');

        Route::post('{id}/assign-courier', [OrderController::class, 'assignCourier'])
            ->middleware('permission:Sifarişi kuryerə təyin etmək');

        Route::put('{id}/delivery', [OrderController::class, 'updateDelivery'])
            ->middleware('permission:Sifariş statusunu dəyişmək');

        Route::put('{order}/status', [OrderController::class, 'updateStatus'])
            ->middleware('permission:Sifariş statusunu dəyişmək');

        Route::post('{id}/restore', [OrderController::class, 'restore'])
            ->middleware('permission:Sifarişler');

        Route::post('{id}/cancel', [OrderController::class, 'cancel'])
            ->middleware('permission:Sifariş statusunu dəyişmək');

        Route::get('{id}', [OrderController::class, 'show'])
            ->middleware('permission:Sifarişler');

        Route::put('{id}', [OrderController::class, 'update'])
            ->middleware('permission:Sifariş statusunu dəyişmək');

        Route::delete('{id}', [OrderController::class, 'destroy'])
            ->middleware('permission:Sifariş silmək');
    });

    // User management
    Route::prefix('users')->group(function () {

        Route::get('/deleted', [UserController::class, 'deleted'])
            ->middleware('permission:istifadeciler');

        Route::get('/admins', [UserController::class, 'adminUsers'])
            ->middleware('permission:admins');

        Route::get('/dispatchers', [UserController::class, 'dispatchers'])
            ->middleware('permission:Dispetcherlər');

        Route::get('/couriers', [UserController::class, 'getCouriers'])
            ->middleware('permission:courier');

        Route::get('/corporates', [UserController::class, 'getCorporates'])
            ->middleware('permission:istifadeciler');

        Route::get('/individuals', [UserController::class, 'getIndividuals'])
            ->middleware('permission:istifadeciler');

        Route::get('/', [UserController::class, 'index'])
            ->middleware('permission:istifadeciler');

        Route::post('/', [UserController::class, 'store'])
            ->middleware('permission:istifadeciler');

        Route::get('{user}', [UserController::class, 'show'])
            ->middleware('permission:istifadeciler');

        Route::put('{user}', [UserController::class, 'update'])
            ->middleware('permission:istifadeciler');

        Route::delete('{user}', [UserController::class, 'destroy'])
            ->middleware('permission:delete-user');

        Route::post('{id}/assign-role', [UserController::class, 'assignRole'])
            ->middleware('permission:Roles');

        Route::get('{id}/invoices', [UserController::class, 'invoices'])
            ->middleware('permission:Invoyslar');

        Route::post('{id}/restore', [UserController::class, 'restore'])
            ->middleware('permission:istifadeciler');

        Route::get('/corporate/{id}', [CorporateRegisterController::class, 'show'])
            ->middleware('permission:istifadeciler');

        Route::get('/corporate/{id}/edit', [CorporateRegisterController::class, 'edit'])
            ->middleware('permission:istifadeciler');

        Route::post('/corporate/{id}', [CorporateRegisterController::class, 'update'])
            ->middleware('permission:istifadeciler');

        Route::delete('/corporate/{id}', [CorporateRegisterController::class, 'destroy'])
            ->middleware('permission:istifadeciler');

    });

    Route::get('/corporate-users/search', [UserController::class, 'searchCorporate']);

    // Role & Permission management
    Route::prefix('roles')->group(function () {
        Route::apiResource('/', RoleController::class)->parameters(['roles' => 'role']);
        Route::post('{role}/assign-permission', [RoleController::class, 'assignPermissions']);
        Route::post('{role}/remove-permissions', [RoleController::class, 'removePermission']);
    });
    Route::apiResource('permissions', PermissionController::class);
    Route::apiResource('permission-links', PermissionLinkController::class);

    // Invoice management
    Route::prefix('invoices')->group(function () {
        Route::apiResource('/', InvoiceController::class)->parameters(['' => 'invoice']);
        Route::get('{invoice}/barcode', [InvoiceController::class, 'generateInvoice']);
        Route::patch('{invoice}/mark-as-processed', [InvoiceController::class, 'markAsProcessed']);
    });
    Route::apiResource('invoice-items', InvoiceItemController::class);

    // System configurations
    Route::apiResource('order-statuses', OrderStatusController::class)
        ->middleware('permission:order-statuses');
    Route::post('/order-statuses/reorder', [OrderStatusController::class, 'reorder'])
        ->middleware('permission:reorder');
    Route::apiResource('delivery-types', DeliveryTypeController::class)
        ->middleware('permission:delivery-type');
    Route::apiResource('package-types', PackageTypeController::class)
        ->middleware('permission:package-types');
    Route::apiResource('payment-methods', PaymentMethodController::class)
        ->middleware('permission:payment-type');
    Route::apiResource('payment-statuses', PaymentStatusController::class)
        ->middleware('permission:payment-type');
    Route::apiResource('extra-services', ExtraServiceController::class)
        ->middleware('permission:extra-servis');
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


    // Zona
    Route::apiResource('zones', ZoneController::class);

    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('orders', [OrderReportController::class, 'index']);

        Route::get('payment-method', [OrderReportController::class, 'paymentMethodReport']);
        Route::get('invoice-payment', [InvoiceReportController::class, 'invoicePaymentStatus']);


        Route::get('revenue', [\App\Http\Controllers\Reports\RevenueReportController::class, 'index']);
    });

    //  Courier Payments
    Route::apiResource('courier-payments', CourierPaymentController::class);

    //   invoices scan
    Route::post('/company-invoice/scan', [CompanyInvoiceScanController::class, 'scan']);
    Route::post('/invoice-numbers/store', [InvoiceNumberController::class, 'store']);
    Route::get('/invoice-numbers/report', [InvoiceNumberController::class, 'report']);
    Route::get('/company-invoices/report/{userId}', [CompanyInvoiceScanController::class, 'report']);


    //  Chat
    Route::get('/orders/{order}/chat', [ChatMessageController::class, 'index']);
    Route::get('/chat/all', [ChatMessageController::class, 'userChats']);
    Route::post('/orders/{order}/chat', [ChatMessageController::class, 'store']);
});


Route::middleware(['apiKey'])->post('/create-api-key', [UserController::class, 'createApiKey']);

Route::middleware('api_key')->prefix('external')->group(function () {
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::put('/orders/{id}', [OrderController::class, 'update']);
    Route::delete('/orders/{id}', [OrderController::class, 'destroy']);
});
