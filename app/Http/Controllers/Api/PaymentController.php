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
        $order = Order::findOrFail($request->order_id);

        $payment = Payment::create([
            'order_id' => $order->id,
            'amount'   => $order->price, // orders cədvəlinizdəki qiymət
            'currency' => 'AZN',
            'status'   => 'pending',
        ]);

        $data = $this->kapital->createPayment($payment);

        $payment->update([
            'transaction_id' => $data['id'] ?? null,
        ]);

        return redirect()->away($this->kapital->getRedirectUrl($data));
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

        $payment = Payment::where('transaction_id', $data['ID'] ?? null)->first();

        if (! $payment) {
            return response('Payment not found', 404);
        }

        if (($data['STATUS'] ?? '') === 'FullyPaid') {
            $payment->update([
                'status' => 'paid',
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

    /**
     * Redirect sonrası success URL
     */
    public function success(Request $request)
    {
        $id = $request->query('ID');
        $status = $request->query('STATUS');

        $payment = Payment::where('transaction_id', $id)->first();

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
