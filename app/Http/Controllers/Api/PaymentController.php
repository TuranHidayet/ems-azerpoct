<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\KapitalService;
use Illuminate\Support\Facades\Log;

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

        if ($order->payments()->where('payment_status_id', 2)->exists()) {
            return response()->json([
                'message' => 'Order already paid'
            ], 400);
        }

        $payment = Payment::create([
            'order_id' => $order->id,
            'amount' => $order->price,
            'currency' => 'AZN',
            'payment_method_id' => $request->payment_method_id,
            'payment_status_id' => 1,
        ]);

        $orderData = $this->kapital->createPayment($payment);

        $payment->update([
            'merchant_order_id' => $orderData['id'] ?? null,
            'transaction_id' => $orderData['id'] ?? null,
            'meta' => $orderData
        ]);

        return response()->json([
            'payment_url' => $this->kapital->getRedirectUrl($orderData),
            'transaction_id' => $orderData['id'] ?? null
        ]);
    }

    /**
     * Bank callback endpoint
     */
    public function callback(Request $request)
    {
        $data = $request->all();

        if (! $this->kapital->verifyCallback($data)) {
            return response()->json(['message' => 'Invalid callback'], 400);
        }

        $payment = Payment::where('transaction_id', $data['ID'] ?? null)->firstOrFail();

        // idempotent protection
        if ($payment->payment_status_id == 2) {
            return response()->json(['message' => 'Already processed']);
        }

        $status = $data['STATUS'] ?? null;

        if ($status === 'Approved') {
            $payment->update([
                'payment_status_id' => 2,
                'paid_at' => now(),
                'meta' => array_merge($payment->meta ?? [], ['callback' => $data])
            ]);

            $payment->order->update(['status' => 'completed']);

            return response()->json(['message' => 'Payment approved']);
        }

        if (in_array($status, ['Refused', 'Declined', 'Canceled'])) {
            $payment->update([
                'payment_status_id' => 3,
                'meta' => array_merge($payment->meta ?? [], ['callback' => $data])
            ]);

            $payment->order->update(['status' => 'canceled']);

            return response()->json(['message' => 'Payment failed']);
        }

        return response()->json(['message' => 'Payment pending']);
    }

    /**
     * Redirect sonrası success URL
     */
    public function success(Request $request)
    {
        $id = $request->query('ID') ?? $request->query('id');
        $status = $request->query('STATUS') ?? $request->query('status');

        Log::info('Payment success page visited', [
            'id' => $id,
            'status' => $status,
            'all_params' => $request->all()
        ]);

        if (!$id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaction ID is required'
            ], 400);
        }

        $payment = Payment::where('transaction_id', $id)
            ->orWhere('merchant_order_id', $id)
            ->first();

        if (!$payment) {
            Log::warning('Payment not found on success page', [
                'transaction_id' => $id
            ]);

            return response()->json([
                'transaction_id' => $id,
                'status' => 'pending',
                'message' => 'Payment is processing. Please wait...'
            ]);
        }

        if ($status === 'FullyPaid' || $status === 'Approved') {
            return response()->json([
                'transaction_id' => $id,
                'status' => 'paid',
                'message' => 'Payment successful',
                'order_id' => $payment->order_id
            ]);
        }

        return response()->json([
            'transaction_id' => $id,
            'status' => match ($payment->payment_status_id) {
                2 => 'paid',
                3 => 'failed',
                default => 'pending',
            },
            'message' => match ($payment->payment_status_id) {
                2 => 'Payment successful',
                3 => 'Payment declined',
                default => 'Payment is processing',
            },
            'order_id' => $payment->order_id
        ]);
    }

    /**
     * Payment status (frontend üçün)
     */
    public function status($transactionId)
    {
        $payment = Payment::where('transaction_id', $transactionId)->firstOrFail();

        return response()->json([
            'transaction_id' => $transactionId,
            'payment_status_id' => $payment->payment_status_id,
            'status' => match ($payment->payment_status_id) {
                2 => 'paid',
                3 => 'failed',
                default => 'pending',
            }
        ]);
    }
}
