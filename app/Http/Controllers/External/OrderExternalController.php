<?php

namespace App\Http\Controllers\External;

use App\Http\Controllers\Api\TariffController;
use App\Http\Controllers\Controller;
use App\Http\Requests\ExternalOrderStoreRequest;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\OrderSource;
use App\Models\User;
use App\Models\UserPasswordLog;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use App\Services\OrderFilterService;
use App\Services\CacheService;
use App\Events\OrderCreated;
use Carbon\Carbon;

class OrderExternalController extends Controller
{
    public function index()
    {
        $orders = Order::with(['status', 'source', 'extraServices'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'External sifarişlər uğurla götürüldü',
            'data' => $orders
        ]);
    }

    public function store(ExternalOrderStoreRequest $request)
    {
        $lockKey = 'external_order_create_' . auth()->id();
        $lock = Cache::lock($lockKey, 10);

        if (!$lock->get()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sifariş göndərilir. Bir neçə saniyə sonra yenidən yoxlayın.'
            ], 429);
        }

        try {
            $data = $request->validated();
            $plainPassword = null;

            $isCorporate = $request->filled('company_name');
            $hasEmail = $request->filled('sender_email');

            if ($request->filled('user_code')) {
                $user = User::where('user_code', $request->user_code)->firstOrFail();
                $data = array_merge($data, [
                    'sender_name' => $user->name,
                    'sender_phone' => $user->phone,
                    'sender_email' => $user->email,
                    'sender_address' => $user->address,
                    'sender_building' => $user->building,
                    'sender_floor' => $user->floor,
                    'sender_apartment' => $user->apartment,
                    'company_name' => $user->type === 'corporate' ? $user->name : null,
                    'user_id' => $user->id,
                ]);
            } elseif ($isCorporate || $hasEmail) {
                $user = User::firstOrCreate(
                    ['email' => $data['sender_email']],
                    [
                        'name' => $isCorporate ? $data['company_name'] : ($data['sender_name'] ?? 'İstifadəçi'),
                        'phone' => $data['sender_phone'] ?? null,
                        'password' => Hash::make($plainPassword = Str::random(10)),
                        'type' => $isCorporate ? 'corporate' : 'individual',
                        'address' => $data['sender_address'] ?? null,
                        'building' => $data['sender_building'] ?? null,
                        'floor' => $data['sender_floor'] ?? null,
                        'apartment' => $data['sender_apartment'] ?? null,
                    ]
                );

                if ($user->wasRecentlyCreated) {
                    UserPasswordLog::create([
                        'user_id' => $user->id,
                        'password' => $plainPassword,
                    ]);
                }

                $data['user_id'] = $user->id;
                if ($isCorporate) $data['company_name'] = $user->name;
            } else {
                $user = null;
                $data['user_id'] = null;
            }

            // Status
            $status = OrderStatus::where('key', 'new')->firstOrFail();
            $data['status_id'] = $status->id;

            // Source
            $data['source_id'] = OrderSource::where('name', 'api')->value('id');

            // Coordinates (nullable)
            $data['sender_lat'] = $request->sender_lat;
            $data['sender_lng'] = $request->sender_lng;
            $data['receiver_lat'] = $request->receiver_lat;
            $data['receiver_lng'] = $request->receiver_lng;

            if (!$request->filled('sender_lat') || !$request->filled('receiver_lat')) {
                $data['distance_km'] = null;
            }

            $order = Order::create($data);

            if ($request->has('extra_services')) {
                $order->extraServices()->sync($request->extra_services);
            }

            $priceData = app(TariffController::class)->calculatePriceInternal($order);

            $order->update([
                'price' => $priceData['price'],
                'zone_name' => $priceData['zone_name'] ?? null
            ]);

            CacheService::clearByPrefix('orders');

            event(new OrderCreated($order));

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
}
