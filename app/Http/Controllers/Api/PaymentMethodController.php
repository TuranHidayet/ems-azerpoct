<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentMethodRequest;
use App\Http\Requests\UpdatePaymentMethodRequest;
use App\Models\PaymentMethod;
use Illuminate\Support\Facades\Log;

class PaymentMethodController extends Controller
{
    public function index()
    {
        $methods = PaymentMethod::all();
        return response()->json($methods);
    }

    public function show(PaymentMethod $paymentMethod)
    {
        return response()->json($paymentMethod);
    }

    public function store(StorePaymentMethodRequest $request)
    {
        $method = PaymentMethod::create($request->validated());

        Log::info("Yeni ödəniş üsulu yaradıldı", ['id' => $method->id, 'key' => $method->key]);

        return response()->json([
            'message' => 'Ödəniş üsulu uğurla yaradıldı',
            'data' => $method,
        ], 201);
    }

    public function update(UpdatePaymentMethodRequest $request, PaymentMethod $paymentMethod)
    {
        $paymentMethod->update($request->validated());

        Log::info("Ödəniş üsulu yeniləndi", ['id' => $paymentMethod->id, 'key' => $paymentMethod->key]);

        return response()->json([
            'message' => 'Ödəniş üsulu uğurla yeniləndi',
            'data' => $paymentMethod,
        ]);
    }

    public function destroy(PaymentMethod $paymentMethod)
    {
        $paymentMethod->delete();

        Log::warning("Ödəniş üsulu silindi", ['id' => $paymentMethod->id]);

        return response()->json(['message' => 'Ödəniş üsulu uğurla silindi']);
    }
}
