<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\KapitalService;

class PaymentController extends Controller
{
    protected $kapital;

    public function __construct(KapitalService $kapital)
    {
        $this->kapital = $kapital;
    }

    /**
     * Ödəniş yaratmaq və bank redirect URL
     */
    public function create(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'payment_method_id' => 'required|exists:payment_methods,id',
        ]);

        $order = Order::findOrFail($request->order_id);

        // Payment yarat
        $payment = Payment::create([
            'order_id' => $order->id,
            'amount' => $order->price,
            'currency' => 'AZN',
            'payment_method_id' => $request->payment_method_id,
            'payment_status_id' => 1, // Pending
        ]);

        // Banka sorğu göndər
        $orderData = $this->kapital->createPayment($payment);

        // Bank ID əlavə et
        $payment->update([
            'merchant_order_id' => $orderData['id'] ?? null,
            'transaction_id' => $orderData['id'] ?? null,
            'meta' => $orderData
        ]);

        // Bank redirect
        return redirect()->away($this->kapital->getRedirectUrl($orderData));
    }

    /**
     * Bank callback endpoint
     */
    public function callback(Request $request)
    {
        $data = $request->all();

        if (! $this->kapital->verifyCallback($data)) {
            return response('Invalid callback', 400);
        }

        $payment = Payment::where('transaction_id', $data['ID'] ?? null)->firstOrFail();

        if (($data['STATUS'] ?? '') === 'FullyPaid') {
            $payment->update([
                'payment_status_id' => 2, // Paid
                'paid_at' => now(),
                'meta' => $data
            ]);
        } else {
            $payment->update([
                'payment_status_id' => 3, // Failed
                'meta' => $data
            ]);
        }

        return response('OK', 200);
    }

    /**
     * Redirect sonrası success URL
     */
    public function success(Request $request)
    {
        $id = $request->query('ID');
        $status = $request->query('STATUS');

        $payment = Payment::where('transaction_id', $id)->firstOrFail();

        if ($status === 'FullyPaid') {
            $payment->update([
                'payment_status_id' => 2,
                'paid_at' => now(),
            ]);
            return "Payment successful!";
        }

        if ($status === 'Declined') {
            $payment->update(['payment_status_id' => 3]);
            return "Payment declined!";
        }

        return "Payment status: " . $status;
    }
}
