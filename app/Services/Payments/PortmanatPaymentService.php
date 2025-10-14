<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PortmanatPaymentService
{
    protected $apiUrl;
    protected $merchantId;
    protected $secretKey;
    protected $useMock;

    public function __construct()
    {
        $this->apiUrl = env('PORTMANAT_API_URL');
        $this->merchantId = env('PORTMANAT_MERCHANT_ID');
        $this->secretKey = env('PORTMANAT_SECRET_KEY');

        $this->useMock = env('APP_ENV') !== 'production';
    }

    /**
     * Ödənişi başlat
     */
    public function createPayment(Payment $payment)
    {
        if ($this->useMock) {
            $mockResponse = [
                'status' => 'success',
                'payment_url' => 'https://sandbox.payment.url/checkout/' . $payment->id,
                'transaction_id' => 'TEST-' . $payment->id
            ];

            $payment->update([
                'transaction_id' => $mockResponse['transaction_id']
            ]);

            Log::info('Portmanat Initiate Mock', [
                'order_id' => $payment->order_id,
                'payment_id' => $payment->id,
                'response' => $mockResponse
            ]);

            return $mockResponse;
        }

        $response = Http::post($this->apiUrl . '/payment/initiate', [
            'merchant_id' => $this->merchantId,
            'amount' => $payment->amount,
            'order_id' => $payment->order_id,
            'callback_url' => route('payments.callback'),
        ]);

        $respData = $response->json();
        if (isset($respData['transaction_id'])) {
            $payment->update(['transaction_id' => $respData['transaction_id']]);
        }

        Log::info('Portmanat Initiate Response', [
            'order_id' => $payment->order_id,
            'payment_id' => $payment->id,
            'response' => $respData
        ]);

        return $respData;
    }

    /**
     * Callback zamanı ödənişi təsdiqlə
     */
    public function verifyPayment($request)
    {
        $payment = Payment::where('transaction_id', $request->transaction_id)
            ->orWhere(function ($q) use ($request) {
                $q->where('order_id', $request->order_id)
                    ->where('payment_status_id', 1); 
            })
            ->first();

        if (!$payment) return null;

        if ($this->useMock) {
            $payment->update([
                'payment_status_id' => 2, 
                'paid_at' => Carbon::now()
            ]);

            Log::info('Portmanat Callback Mock', [
                'order_id' => $payment->order_id,
                'payment_id' => $payment->id,
                'status' => 'success',
            ]);

            return $payment;
        }

        
        $transactionId = $request->transaction_id;
        $status = $request->status;

        if ($status === 'success') {
            $payment->update([
                'payment_status_id' => 2, 
                'paid_at' => Carbon::now()
            ]);
        } else {
            $payment->update([
                'payment_status_id' => 4
            ]);
        }

        Log::info('Portmanat Callback', [
            'order_id' => $payment->order_id,
            'payment_id' => $payment->id,
            'status' => $status,
            'transaction_id' => $transactionId
        ]);

        return $payment;
    }
}
