<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentStatus;
use App\Services\Payments\PortmanatPaymentService;

class PaymentController extends Controller
{
    protected $service;

    public function __construct(PortmanatPaymentService $service)
    {
        $this->service = $service;
    }

    /**
     * Ödənişi başlat
     */
    public function initiate(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'payment_method_id' => 'required|exists:payment_methods,id'
        ]);

        $order = Order::with('extraServices')->findOrFail($request->order_id);

        $amount = $order->price + $order->extraServices->sum('price');
        if ($amount <= 0) {
            return response()->json([
                'status' => false,
                'message' => 'Order-un total_amount hesablanmayıb',
                'data' => null
            ], 422);
        }

        $status = PaymentStatus::where('key', 'pending')->firstOrFail();

        $payment = Payment::create([
            'order_id' => $order->id,
            'amount' => $amount,
            'payment_method_id' => $request->payment_method_id,
            'payment_status_id' => $status->id,
        ]);

        $response = $this->service->createPayment($payment);

        return response()->json([
            'status' => true,
            'message' => 'Ödəniş başlatıldı',
            'data' => $response
        ]);
    }

    /**
     * Callback URL
     */
    public function callback(Request $request)
    {
        $payment = $this->service->verifyPayment($request);

        if (!$payment) {
            return response()->json([
                'status' => false,
                'message' => 'Ödəniş tapılmadı və ya uğursuz oldu',
                'data' => null
            ], 404);
        }

        $paymentStatus = $payment->paymentStatus;

        if ($paymentStatus && $paymentStatus->key === 'paid') {
            return response()->json([
                'status' => true,
                'message' => 'Ödəniş təsdiqləndi',
                'data' => [
                    'order_id' => $payment->order_id,
                    'payment_status_id' => $payment->payment_status_id,
                    'paid_at' => $payment->paid_at
                ]
            ]);
        }

        return response()->json([
            'status' => false,
            'message' => 'Ödəniş uğursuz oldu',
            'data' => null
        ]);
    }
}
