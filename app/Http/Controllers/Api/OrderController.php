<?php

namespace App\Http\Controllers\Api;

use App\Events\OrderCreated;
use App\Events\OrderStatusChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateDeliveryRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Models\CompanyInvoice;
use App\Models\InvoiceNumber;
use App\Models\Order;
use App\Models\OrderSource;
use App\Models\OrderStatus;
use App\Models\Role;
use App\Models\User;
use App\Models\UserPasswordLog;
use App\Services\CacheService;
use App\Services\FirebaseService;
use App\Services\NotificationService;
use App\Services\OrderCancelService;
use App\Services\OrderFilterService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);
        $page = $request->get('page', 1);
        $filters = $request->all();

        $userId = auth()->id();
        $isApiRequest = $request->has('api_user_id');
        if ($isApiRequest) {
            $apiUserId = $request->api_user_id;
            $filters['api_user_filter'] = $apiUserId;
        }

        $cacheKey = "orders_user_{$userId}_perPage_{$perPage}_page_{$page}_filters_" . md5(json_encode($filters));
        CacheService::trackKey('orders', $cacheKey);

        $ordersArray = Cache::remember($cacheKey, 60, function () use ($filters, $perPage, $isApiRequest) {

            $filters['per_page'] = $perPage;

            $paginator = (new OrderFilterService())->filter($filters);

            $paginator->load(['courier.courierDetail']);

            $collection = $paginator->getCollection()
                ->filter(fn($order) => $order->is_deleted == 0)
                ->map(function ($order) {
                    $delivered = $order->status?->key === 'delivered';
                    $order['rating'] = $delivered ? $order->rating?->rating : null;
                    $order['courier_phone'] = $order->courier?->courierDetail?->phone ?? null;

                    return $order;
                });

            $paginator->setCollection($collection);

            return $paginator->toArray();
        });

        if ($isApiRequest && isset($filters['api_user_filter'])) {
            $ordersArray['data'] = array_filter($ordersArray['data'], fn($order) => $order['user_id'] == $filters['api_user_filter']);
            $ordersArray['data'] = array_values($ordersArray['data']);
        }

        foreach ($ordersArray['data'] as &$order) {
            $order['created_at'] = Carbon::parse($order['created_at'])->format('d.m.Y H:i');
        }

        return response()->json([
            'status'  => true,
            'message' => 'Sifarişlər siyahısı',
            'data'    => $ordersArray,
        ]);
    }

    public function ordersGroupedByCompany()
    {
        $cacheKey = "orders_grouped_by_company";

        $orders = Cache::remember($cacheKey, 3600, function () {
            return Order::with([
                "user:id,name",
                "courier:id,name",
                "deliveryType.translations:id,delivery_type_id,name",
                "packageType.translations:id,package_type_id,name",
                "paymentMethod.translations:id,payment_method_id,name",
                "status.translations:id,order_status_id,title",
            ])
                ->whereNotNull('company_name')
                ->orderBy('company_name')
                ->get()
                ->groupBy('company_name');
        });

        CacheService::trackKey('orders', $cacheKey);

        return response()->json([
            "status" => true,
            "message" => "Sifarişlər şirkətlərə görə",
            "data" => $orders
        ]);
    }

    public function show($id, Request $request)
    {
        $order = Order::with([
            'status',
            'source',
            'extraServices.translations',
            'deliveryType.translations',
            'paymentMethod.translations',
            'packageType.translations',
            'rating',
            'courier',
            'courier.courierDetail',
        ])->find($id);

        if (!$order) {
            Log::warning("Sifariş tapılmadı: #{$id}");
            return response()->json([
                'status' => false,
                'message' => 'Sifariş tapılmadı',
                'data' => null
            ], 404);
        }

        if ($request->has('api_user_id')) {
            $apiUserId = $request->api_user_id;

            if ($order->user_id != $apiUserId) {
                Log::warning("İcazəsiz sifariş baxışı cəhdi (API): User #{$apiUserId} → Order #{$id}");
                return response()->json([
                    'status' => false,
                    'message' => 'Bu sifarişə baxmaq icazəniz yoxdur',
                    'data' => null
                ], 403);
            }
        }

        Log::info("Sifariş göstərildi: #{$id}");

        $orderData = $order->toArray();

        if ($order->status?->key === 'delivered') {
            $orderData['rating'] = $order->rating?->rating;
        } else {
            $orderData['rating'] = null;
        }

        return response()->json([
            'status' => true,
            'message' => 'Sifariş məlumatları',
            'data' => $orderData
        ]);
    }

    public function store(StoreOrderRequest $request)
    {
        $lockKey = 'order_create_' . (auth()->id() ?? 'guest');
        $lock = Cache::lock($lockKey, 10);

        if (!$lock->get()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sifariş göndərilir. Zəhmət olmasa, bir neçə saniyə sonra yenidən yoxlayın.'
            ], 429);
        }

        try {
            sleep(1);

            $data = $request->validated();
            $plainPassword = null;
            $isCorporate = $request->filled('company_name');
            $hasEmail = $request->filled('sender_email');
            if ($isCorporate && !$hasEmail) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Korporativ sifariş üçün email doldurulmalıdır.'
                ], 422);
            }

            $userRoleId = Role::where('name', 'user')->value('id');
            $corporateRoleId = Role::where('name', 'corporate')->value('id');

            $user = null;

            if ($request->has('api_user_id')) {
                $user = User::findOrFail($request->api_user_id);
                if ($hasEmail && $data['sender_email'] !== $user->email) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'API key ilə yalnız öz emailinizə sifariş yarada bilərsiniz.'
                    ], 403);
                }
            } elseif ($request->filled('user_code')) {
                $user = User::where('user_code', $request->user_code)->firstOrFail();
            } elseif ($hasEmail) {
                $user = User::where('email', $data['sender_email'])->first();
                if (!$user && $isCorporate) {
                    $user = User::where('type', 'corporate')
                        ->where('name', $data['company_name'])
                        ->first();
                }
                if (!$user) {
                    $user = User::create([
                        'name'      => $isCorporate ? $data['company_name'] : ($data['sender_name'] ?? 'İstifadəçi'),
                        'email'     => $data['sender_email'],
                        'phone'     => $data['sender_phone'] ?? null,
                        'password'  => Hash::make($plainPassword = Str::random(10)),
                        'role_id'   => $isCorporate ? $corporateRoleId : $userRoleId,
                        'address'   => $data['sender_address'] ?? null,
                        'building'  => $data['sender_building'] ?? null,
                        'floor'     => $data['sender_floor'] ?? null,
                        'apartment' => $data['sender_apartment'] ?? null,
                        'type'      => $isCorporate ? 'corporate' : 'individual',
                    ]);
                    UserPasswordLog::create([
                        'user_id' => $user->id,
                        'password' => $plainPassword,
                    ]);
                }
            }

            if ($user) {
                $data = array_merge($data, [
                    'sender_name' => $user->name,
                    'sender_phone' => $user->phone,
                    'sender_email' => $data['sender_email'] ?? $user->email,
                    'sender_address' => $user->address ?? $data['sender_address'] ?? $request->sender_address,
                    'sender_building' => $user->building ?? $data['sender_building'] ?? null,
                    'sender_floor' => $user->floor ?? $data['sender_floor'] ?? null,
                    'sender_apartment' => $user->apartment ?? $data['sender_apartment'] ?? null,
                    'company_name' => $user->role?->name === 'corporate' || $user->type === 'corporate' ? $user->name : $data['company_name'] ?? null,
                    'user_id' => $user->id,
                ]);
            } else {
                $data['sender_address'] = $data['sender_address'] ?? $request->sender_address;
                $data['user_id'] = null;
            }

            if (!$data['sender_address']) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Göndərənin ünvanı daxil edilməyib.'
                ], 422);
            }

            $status = OrderStatus::where('key', 'new')->firstOrFail();
            $data['status_id'] = $status->id;

            $data['sender_lat'] = $request->sender_lat;
            $data['sender_lng'] = $request->sender_lng;
            $data['receiver_lat'] = $request->receiver_lat;
            $data['receiver_lng'] = $request->receiver_lng;

            $sourceName = match (true) {
                request()->routeIs('admin.*') => 'dashboard',
                    $request->isFromExcel ?? false => 'excel',
                    $request->isFromApi ?? false => 'api',
                $request->has('api_user_id') => 'api',
                default => 'mobile_app',
            };

            $data['source_id'] = OrderSource::where('name', $sourceName)->value('id');
            $data['created_by'] = auth()->id() ?? $request->api_user_id ?? null;

            if (!$request->filled('distance_km')) {
                $distanceKm = \App\Services\DistanceService::calculateDistance(
                    $request->sender_lat,
                    $request->sender_lng,
                    $request->receiver_lat,
                    $request->receiver_lng
                );
                if (!$distanceKm) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Məsafə hesablana bilmədi. Xahiş olunur koordinatları yoxlayın.'
                    ], 422);
                }
                $data['distance_km'] = $distanceKm;
            } else {
                $data['distance_km'] = $request->distance_km;
            }

            $order = Order::create($data);

            if ($request->has('extra_services')) {
                $order->extraServices()->sync($request->extra_services);
            }

            $order = Order::with(['deliveryType', 'packageType', 'extraServices'])->find($order->id);

            $priceData = app(TariffController::class)->calculatePriceInternal($order);
            $totalPrice = $priceData['price'] + $order->extraServices->sum('price');

            $order->update([
                'price' => $totalPrice,
                'zone_id' => $priceData['zone_id'] ?? null,
                'zone_name' => $priceData['zone_name'] ?? null
            ]);

            CacheService::clearByPrefix('orders');
            event(new OrderCreated($order));

            if (app()->bound(FirebaseService::class)) {
                app(FirebaseService::class)->sendOrderNotification($order);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Sifariş uğurla yaradıldı',
                'data' => [
                    'order' => $order->load(['status', 'source', 'extraServices']),
                    'user_code' => $user->user_code ?? null,
                    'user_email' => $user->email ?? null,
                    'user_password' => $plainPassword,
                ],
            ], 201);
        } finally {
            $lock->release();
        }
    }

    public function update(UpdateOrderRequest $request, $id)
    {
        $order = Order::with(['status', 'extraServices'])->find($id);

        if (!$order) {
            Log::warning("Sifariş tapılmadı (update): #{$id}");
            return response()->json([
                'status' => false,
                'message' => 'Sifariş tapılmadı',
                'data' => null
            ], 404);
        }

        if ($request->has('api_user_id')) {
            $apiUserId = $request->api_user_id;

            if ($order->user_id != $apiUserId) {
                Log::warning("İcazəsiz sifariş update cəhdi (API): User #{$apiUserId} → Order #{$id}");
                return response()->json([
                    'status' => false,
                    'message' => 'Bu sifarişi yeniləmək icazəniz yoxdur',
                    'data' => null
                ], 403);
            }
        }

        $blockedStatuses = ['assigned', 'picked_up', 'in_transit', 'delivered'];
        if ($order->status && in_array($order->status->key, $blockedStatuses)) {
            return response()->json([
                'status' => false,
                'message' => 'Sifariş "' . $order->status->key . '" statusundadır, dəyişiklik etmək mümkün deyil.'
            ], 403);
        }

        $data = $request->validated();

        $addressFields = [
            'sender_lat', 'sender_lng',
            'receiver_lat', 'receiver_lng'
        ];

        $addressChanged = false;
        $priceAffectingFieldsChanged = false;

        foreach ($addressFields as $field) {
            if ($request->filled($field) && $request->$field != $order->$field) {
                $addressChanged = true;
                $priceAffectingFieldsChanged = true;
                break;
            }
        }

        if ($addressChanged && !$request->filled('distance_km')) {
            return response()->json([
                'status' => false,
                'message' => 'Ünvan dəyişilib, distance_km göndərilməlidir.'
            ], 422);
        }

        foreach ($addressFields as $field) {
            if ($request->filled($field)) {
                $data[$field] = $request->$field;
            } else {
                $data[$field] = $order->$field;
            }
        }

        if ($request->filled('distance_km')) {
            $data['distance_km'] = $request->distance_km;
            $priceAffectingFieldsChanged = true;
        }

        if ($request->filled('delivery_type_id') && $request->delivery_type_id != $order->delivery_type_id) {
            $priceAffectingFieldsChanged = true;
        }
        if ($request->filled('package_type_id') && $request->package_type_id != $order->package_type_id) {
            $priceAffectingFieldsChanged = true;
        }
        if ($request->filled('weight') && $request->weight != $order->weight) {
            $priceAffectingFieldsChanged = true;
        }

        if ($request->has('extra_services')) {
            $oldExtraServices = $order->extraServices->pluck('id')->sort()->values()->toArray();
            $newExtraServices = collect($request->extra_services)->sort()->values()->toArray();

            if ($oldExtraServices != $newExtraServices) {
                $priceAffectingFieldsChanged = true;
            }

            $order->extraServices()->sync($request->extra_services);
        }

        $order->update($data);

        if ($priceAffectingFieldsChanged) {
            $order = Order::with(['deliveryType', 'packageType', 'extraServices'])->find($order->id);

            $priceData = app(TariffController::class)->calculatePriceInternal($order);

            $basePrice = $priceData['price'];
            $extraServicesPrice = $order->extraServices->sum('price');
            $totalPrice = $basePrice + $extraServicesPrice;

            $order->update([
                'price' => $totalPrice,
                'zone_id' => $priceData['zone_id'] ?? null,
                'zone_name' => $priceData['zone_name'] ?? null
            ]);

            Log::info("Sifariş price yeniləndi: #{$order->id}", [
                'base_price' => $basePrice,
                'extra_services_price' => $extraServicesPrice,
                'total_price' => $totalPrice,
                'zone_id' => $priceData['zone_id'],
                'zone_name' => $priceData['zone_name']
            ]);
        }

        CacheService::clearByPrefix('orders');

        Log::info("Sifariş yeniləndi: #{$order->id}");

        return response()->json([
            'status' => true,
            'message' => 'Sifariş uğurla yeniləndi',
            'data' => $order->load(['status', 'source', 'extraServices'])
        ], 200);
    }

    public function assignCourier(Request $request, $id)
    {
        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'status'  => false,
                'message' => 'Sifariş tapılmadı',
                'data'    => null
            ], 404);
        }

        $validated = $request->validate([
            'courier_id' => 'required|integer|exists:users,id',
        ]);

        $courier = User::where('id', $validated['courier_id'])
            ->whereHas('role', fn ($q) => $q->where('name', 'courier'))
            ->first();

        if (!$courier) {
            return response()->json([
                'status'  => false,
                'message' => 'Seçilən istifadəçi kuryer deyil',
                'data'    => null
            ], 422);
        }

        $oldStatus = $order->status?->key;

        $order->courier_id = $courier->id;
        $order->status_id = OrderStatus::where('key', 'assigned')->value('id');
        $order->save();

        if ($oldStatus !== $order->status?->key) {

            app(NotificationService::class)->sendToUsers(
                [$courier->id],
                'Yeni sifariş təyin olundu',
                "Sizə yeni sifariş təyin edildi. Sifariş №{$order->id}",
                2
            );

//            event(new \App\Events\OrderStatusChanged(
//                $order,
//                $oldStatus,
//                $order->status?->key
//            ));
        }

        CacheService::clearByPrefix('orders');

        Log::info("Sifarişə kuryer təyin olundu: Order #{$order->id} → Courier #{$courier->id}");

        return response()->json([
            'status'  => true,
            'message' => "Kuryer (#{$courier->id}) sifarişə (#{$order->id}) uğurla təyin olundu",
            'data'    => $order->load([
                'status',
                'source',
                'extraServices',
                'courier'
            ])
        ]);
    }

    public function sendOrder(Request $request, $id)
    {
        $order = Order::findOrFail($id);

        $validated = $request->validate([
            'invoice_number'   => 'nullable|string|max:255',
            'invoice_image'    => 'nullable|string',
            'sms_notification' => 'nullable|boolean',
            'courier_id'       => 'nullable|exists:users,id',
        ]);

        if (auth()->user()->role === 'courier') {
            unset($validated['courier_id'], $validated['status_id'], $validated['sms_notification']);
        }

        if (!empty($validated['invoice_number'])) {
            $barcode = $validated['invoice_number'];

            CompanyInvoice::where('used_order_id', $order->id)
                ->update(['status' => false, 'used_order_id' => null, 'used_at' => null]);

            InvoiceNumber::where('used_order_id', $order->id)
                ->update(['status' => false, 'used_order_id' => null, 'used_at' => null]);

            $companyInvoice = CompanyInvoice::where('barcode', $barcode)->first();
            if ($companyInvoice) {
                if ($companyInvoice->used_order_id && $companyInvoice->used_order_id != $order->id) {
                    return response()->json([
                        'status'  => false,
                        'message' => 'Bu barcode artıq istifadə olunub (CompanyInvoice).',
                    ], 422);
                }

                $companyInvoice->update([
                    'status'        => true,
                    'used_order_id' => $order->id,
                    'used_at'       => now(),
                ]);
            } else {
                $invoiceNumber = InvoiceNumber::where('number', $barcode)->first();

                if (!$invoiceNumber) {
                    return response()->json([
                        'status'  => false,
                        'message' => 'Bu invoice nömrəsi sistemdə yoxdur.',
                    ], 422);
                }

                if ($invoiceNumber->used_order_id && $invoiceNumber->used_order_id != $order->id) {
                    return response()->json([
                        'status'  => false,
                        'message' => 'Bu invoice artıq başqa orderdə istifadə olunub.',
                    ], 422);
                }

                $invoiceNumber->update([
                    'status'        => true,
                    'used_order_id' => $order->id,
                    'used_at'       => now(),
                ]);
            }
        }

        if ($request->filled('invoice_image')) {
            $imageData = preg_replace('/^data:image\/\w+;base64,/', '', $request->invoice_image);
            $imageData = str_replace(' ', '+', $imageData);
            $imageName = 'invoice_' . time() . '_' . uniqid() . '.png';

            Storage::disk('public')->put('invoices/' . $imageName, base64_decode($imageData));

            $validated['invoice_image'] = asset("storage/invoices/$imageName");
        }

        $oldStatus = $order->status?->key;

        if (!empty($validated['courier_id']) && !empty($validated['invoice_number'])) {
            $validated['status_id'] = OrderStatus::where('key', 'picked_up')->value('id');
            $validated['picked_up_date'] = now()->toDateString();
            $validated['picked_up_time'] = now()->format('H:i');
        }
        elseif (!empty($validated['courier_id'])) {
            $validated['status_id'] = OrderStatus::where('key', 'assigned')->value('id');
        }

        $order->update($validated);

        $order->refresh();

        $newStatus = $order->status?->key;

        Log::info('DEBUG sendOrder', [
            'validated' => $validated,
            'has_status_id' => isset($validated['status_id']),
            'oldStatus' => $oldStatus,
            'newStatus' => $order->status?->key,
        ]);

        if ($order->wasChanged('status_id')) {
            app(NotificationService::class)->sendToUsers(
                [$order->user_id],
                'Sifariş statusu dəyişdi',
                "Sifariş #{$order->id} statusu {$oldStatus} → {$newStatus}",
                1
            );
        }

        CacheService::clearByPrefix('orders');

        return response()->json([
            'status'  => true,
            'message' => 'Sifariş məlumatları yeniləndi.',
            'data'    => $order->fresh()->load([
                'courier:id,name',
                'status.translations',
                'courier.courierDetail:id,user_id,plate_number',
            ]),
        ]);
    }

    public function updateDelivery(UpdateDeliveryRequest $request, $id)
    {
        $order = Order::with('status')->find($id);

        if (!$order) {
            return response()->json([
                'status' => false,
                'message' => 'Sifariş tapılmadı',
                'data' => null
            ], 404);
        }

        $oldStatus = $order->status?->key;

        $validated = $request->validated();

        if ($request->filled('receiver_signature')) {
            $imageData = preg_replace('/^data:image\/\w+;base64,/', '', $request->receiver_signature);
            $imageData = str_replace(' ', '+', $imageData);
            $imageName = 'signature_' . time() . '_' . uniqid() . '.png';

            Storage::disk('public')->put('uploads/orders/signatures/' . $imageName, base64_decode($imageData));
            $validated['receiver_signature'] = asset('storage/uploads/orders/signatures/' . $imageName);
        }

        if ($order->status?->key !== 'delivered') {
            $validated['status_id'] = OrderStatus::where('key', 'delivered')->value('id');
            $validated['delivered_at'] = now();
        }

        $order->update($validated);

        if ($oldStatus !== 'delivered') {
            app(\App\Services\NotificationService::class)->sendToUsers(
                [$order->user_id],
                'Sifariş statusu dəyişdi',
                "Sifariş #{$order->id} statusu {$oldStatus} → delivered",
                1
            );
        }

        CacheService::clearByPrefix('orders');

        return response()->json([
            'status' => true,
            'message' => 'Sifariş çatdırıldı',
            'data' => $order->fresh()
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $oldStatus = $order->status?->key;

        $validated = $request->validate([
            'status_id' => 'required|integer|exists:order_statuses,id',
            'not_delivered_reason' => [
                'required_if:status_id,' . OrderStatus::where('key', 'not_delivered')->value('id'),
                'nullable',
                'string',
                'min:5',
            ],
        ]);

        $newStatus = OrderStatus::findOrFail($validated['status_id']);

        $order->status_id = $newStatus->id;

        if ($newStatus->key === 'not_delivered') {
            $order->not_delivered_reason = $validated['not_delivered_reason'];
        } else {
            $order->not_delivered_reason = null;
        }

        $order->save();

        CacheService::clearByPrefix('orders');

        if ($oldStatus !== $newStatus->key) {
            app(NotificationService::class)->sendToUsers(
                [$order->user_id],
                'Sifariş statusu dəyişdi',
                "Sifariş #{$order->id} statusu {$oldStatus} → {$newStatus->key}",
                1 // type: order status
            );
        }

        Log::info("Sifariş statusu yeniləndi: #{$order->id} {$oldStatus} → {$newStatus->key}");

        return response()->json([
            'status' => true,
            'message' => "Order #{$order->id} statusu {$oldStatus} → {$newStatus->key} oldu.",
            'data' => $order->load('status')
        ]);
    }

    public function bulkInOffice(Request $request)
    {
        $validated = $request->validate([
            'barcodes'   => 'required|array|min:1',
            'barcodes.*' => 'string'
        ]);

        $inOfficeStatus = OrderStatus::where('key', 'in_office')->firstOrFail();

        $orders = Order::whereIn('invoice_number', $validated['barcodes'])
            ->with('status')
            ->get();

        if ($orders->isEmpty()) {
            return response()->json([
                'status'  => false,
                'message' => 'Heç bir sifariş tapılmadı'
            ], 404);
        }

        $updated = [];
        $skipped = [];

        DB::transaction(function () use ($orders, $inOfficeStatus, &$updated, &$skipped) {
            foreach ($orders as $order) {
                $oldStatus = $order->status?->key;

                if (!in_array($oldStatus, ['picked_up', 'assigned'])) {
                    $skipped[] = [
                        'order_id' => $order->id,
                        'invoice'  => $order->invoice_number,
                        'reason'   => "Status uyğun deyil: {$oldStatus}"
                    ];
                    continue;
                }

                $order->update([
                    'status_id' => $inOfficeStatus->id,
                    'courier_id' => null,
                ]);

                event(new OrderStatusChanged(
                    $order,
                    $oldStatus,
                    $inOfficeStatus->key
                ));

                Log::info("Sifariş ofisə qəbul edildi", [
                    'order_id' => $order->id,
                    'old' => $oldStatus,
                    'new' => 'in_office',
                    'by' => auth()->id(),
                ]);

                $updated[] = $order->id;
            }
        });

        CacheService::clearByPrefix('orders');

        return response()->json([
            'status'  => true,
            'message' => 'Toplu ofisə qəbul tamamlandı',
            'data' => [
                'updated_orders' => $updated,
                'skipped' => $skipped
            ]
        ]);
    }

    public function bulkAssignCourierFromOffice(Request $request)
    {
        $validated = $request->validate([
            'barcodes'   => 'required|array|min:1',
            'barcodes.*' => 'string',
            'courier_id' => 'required|exists:users,id',
        ]);

        $deliveringStatus = OrderStatus::where('key', 'order_delivering')->firstOrFail();

        $orders = Order::whereIn('invoice_number', $validated['barcodes'])
            ->with('status')
            ->get();

        if ($orders->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'Sifariş tapılmadı'
            ], 404);
        }

        $updated = [];
        $skipped = [];

        DB::transaction(function () use (
            $orders,
            $validated,
            $deliveringStatus,
            &$updated,
            &$skipped
        ) {
            foreach ($orders as $order) {
                $oldStatus = $order->status?->key;

                if ($oldStatus !== 'in_office') {
                    $skipped[] = [
                        'order_id' => $order->id,
                        'invoice'  => $order->invoice_number,
                        'reason'   => "Status uyğun deyil: {$oldStatus}"
                    ];
                    continue;
                }

                $order->update([
                    'courier_id' => $validated['courier_id'],
                    'status_id'  => $deliveringStatus->id,
                ]);

                event(new OrderStatusChanged(
                    $order,
                    $oldStatus,
                    $deliveringStatus->key
                ));

                Log::info('Ofisdən kuryerə verildi', [
                    'order_id'  => $order->id,
                    'invoice'   => $order->invoice_number,
                    'courier_id'=> $validated['courier_id'],
                    'by'        => auth()->id(),
                ]);

                $updated[] = $order->id;
            }
        });

        CacheService::clearByPrefix('orders');

        return response()->json([
            'status' => true,
            'message' => 'Sifarişlər kuryerə verildi və çatdırılmaya çıxarıldı',
            'data' => [
                'updated_orders' => $updated,
                'skipped' => $skipped
            ]
        ]);
    }

    public function destroy($id)
    {
        $order = Order::find($id);

        if (!$order) {
            Log::warning("Sifariş tapılmadı (destroy): #{$id}");
            return response()->json([
                'status' => false,
                'message' => 'Sifariş tapılmadı',
                'data' => null
            ], 404);
        }

        $order->update(['is_deleted' => 1]);

        CacheService::clearByPrefix('orders');

        Log::info("Sifariş silindi (is_deleted = 1): #{$id}");

        return response()->json([
            'status'  => true,
            'message' => 'Sifariş uğurla silindi',
            'data'    => null
        ]);
    }

    public function deleted()
    {
        $orders = Order::withoutGlobalScope('not_deleted')
            ->with([
                'user:id,name',
                'courier:id,name',
                'deliveryType.translations:id,delivery_type_id,name',
                'packageType.translations:id,package_type_id,name',
                'paymentMethod.translations:id,payment_method_id,name',
                'status.translations:id,order_status_id,title',
            ])
            ->where('is_deleted', 1)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Silinmiş sifarişlər',
            'data' => $orders
        ]);
    }

    public function restore($id)
    {
        $order = Order::withoutGlobalScope('not_deleted')->findOrFail($id);

        $order->update(['is_deleted' => 0]);

        CacheService::clearByPrefix('orders');

        Log::info("Sifariş bərpa edildi: #{$order->id}");

        return response()->json([
            'status' => true,
            'message' => 'Sifariş uğurla bərpa edildi',
            'data' => $order->fresh()
        ]);
    }

    public function cancel(Request $request, $id, OrderCancelService $service)
    {
        $request->validate([
            'reason' => 'nullable|string|min:3',
        ]);

        $order = Order::with('status')->findOrFail($id);

        $user = auth()->user();

        $actor = in_array(optional($user->role)->name, ['user', 'corporate'])
            ? 'customer'
            : 'staff';

        $service->cancel(
            $order,
            $user,
            $request->reason,
            $actor
        );

        return response()->json([
            'status' => true,
            'message' => 'Sifariş ləğv edildi',
        ]);
    }

    public function cancelByCourier(Request $request, $orderId)
    {
        $courier = auth()->user();
        $order = Order::findOrFail($orderId);

        if ($order->courier_id !== $courier->id) {
            return response()->json(['message' => 'Bu sifariş sizin üzərinizdə deyil.'], 403);
        }

        if (in_array($order->status->key, ['completed', 'cancelled'])) {
            return response()->json(['message' => 'Bu sifariş artıq tamamlanıb və ya ləğv olunub.'], 400);
        }

        $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        $cancelStatus = OrderStatus::where('key', 'courier_cancel')->firstOrFail();

        $order->status_id = $cancelStatus->id;
        $order->courier_cancel_reason = $request->reason;
        $order->courier_id = null;
        $order->save();

        CacheService::clearByPrefix('orders');

        return response()->json([
            'message' => 'Sifariş uğurla kuryer tərəfindən ləğv olundu.',
            'order' => $order->load('status')
        ]);
    }
}
