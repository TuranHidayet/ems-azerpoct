<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentStatus;
use App\Services\Payments\PortmanatPaymentService;
use Illuminate\Container\Attributes\Log;

class PaymentController extends Controller
{
    protected $kapital;

    public function __construct(\App\Services\Payments\KapitalService $kapital)
    {
        $this->kapital = $kapital;
    }

    public function create(Request $request)
    {
        // 1) order və ya payment yaradılır
        $payment = Payment::create([
            'order_id' => $request->order_id,
            'merchant_order_id' => 'ORD-' . time() . rand(100, 999),
            'amount' => $request->amount,
            'currency' => 'AZN',
            'status' => 'pending'
        ]);

        // 2) banka sorgu atıb redirect məlumatı alırıq
        $data = $this->kapital->createPayment($payment);

        // 3) redirect url bankdan gəlirsə istifadəçini ora yönləndir
        return redirect()->away($data['redirect_url']);
    }

    // Bankın callback endpoint-i
    public function callback(Request $request)
    {
        $data = $request->all();

        // 1) verify signature
        if (! $this->kapital->verifyCallback($data)) {
            Log::warning('Kapital callback signature mismatch', $data);
            return response('Signature invalid', 400);
        }

        // 2) transaction id və merchant_order_id ilə payment tap
        $payment = Payment::where('merchant_order_id', $data['merchant_order_id'])->first();
        if (! $payment) {
            Log::error('Kapital callback: payment not found', $data);
            return response('Payment not found', 404);
        }

        // 3) status-a görə update et
        if ($data['status'] === 'paid') {
            $payment->update([
                'status' => 'paid',
                'transaction_id' => $data['transaction_id'] ?? null,
                'paid_at' => now(),
                'meta' => $data
            ]);
            // sifarişi də update et, email göndər, stock update və s.
        } else {
            $payment->update([
                'status' => 'failed',
                'meta' => $data
            ]);
        }

        // 4) bankın tələb etdiyi response formatı ilə cavab ver
        return response('OK', 200);
    }
}
