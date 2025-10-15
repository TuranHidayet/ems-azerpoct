<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentStatus;
use App\Services\Payments\KapitalService;
use App\Services\Payments\PortmanatPaymentService;
use Illuminate\Container\Attributes\Log;

class PaymentController extends Controller
{
    protected $kapital;

    public function __construct(KapitalService $kapital)
    {
        $this->kapital = $kapital;
    }

    public function create(Request $request)
    {
        $payment = Payment::create([
            'order_id' => $request->order_id,
            'merchant_order_id' => 'ORD-' . time(),
            'amount' => $request->amount,
            'currency' => 'AZN',
            'status' => 'pending'
        ]);

        $orderData = $this->kapital->createPayment($payment);

        $redirectUrl = $this->kapital->getRedirectUrl($orderData);

        return redirect()->away($redirectUrl);
    }


    public function callback(Request $request)
    {
        $data = $request->all();

        if (! $this->kapital->verifyCallback($data)) {
            return response('Invalid callback', 400);
        }

        $payment = Payment::where('merchant_order_id', $data['ID'] ?? null)->first();
        if (! $payment) {
            return response('Payment not found', 404);
        }

        // STATUS: Preparing | FullyPaid | Closed | Rejected
        if (($data['STATUS'] ?? '') === 'FullyPaid') {
            $payment->update([
                'status' => 'paid',
                'transaction_id' => $data['ID'] ?? null,
                'paid_at' => now(),
                'meta' => $data
            ]);
        } else {
            $payment->update([
                'status' => 'failed',
                'meta' => $data
            ]);
        }

        return response('OK', 200);
    }

    public function success(Request $request)
    {
        $id = $request->query('ID');
        $status = $request->query('STATUS');

        $payment = Payment::where('merchant_order_id', $id)->first();

        if (!$payment) {
            return "Payment not found";
        }

        if ($status === 'FullyPaid') {
            $payment->update(['status' => 'paid', 'paid_at' => now()]);
            return "Payment successful!";
        }

        if ($status === 'Declined') {
            $payment->update(['status' => 'failed']);
            return "Payment declined!";
        }

        return "Payment status: " . $status;
    }
}
