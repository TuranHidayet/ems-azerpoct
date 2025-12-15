<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use App\Models\Payment;

class KapitalService
{
    protected string $baseUrl;
    protected string $username;
    protected string $password;
    protected string $returnUrl;
    protected string $callbackUrl;

    public function __construct()
    {
        $this->baseUrl   = config('services.kapital.base_url');
        $this->username  = config('services.kapital.username');
        $this->password  = config('services.kapital.password');
        $this->returnUrl = config('services.kapital.return_url');
        $this->callbackUrl = config('services.kapital.callback_url');
    }

    /**
     * Ödəniş yaratmaq (Purchase)
     */
    public function createPayment(Payment $payment)
    {
        $payload = [
            'order' => [
                'typeRid' => 'Order_SMS',
                'amount' => number_format($payment->amount, 2, '.', ''),
                'currency' => $payment->currency,
                'language' => 'az',
                'description' => 'Sifariş #' . $payment->id,
                'hppRedirectUrl' => $this->returnUrl,
                'hppCofCapturePurposes' => ['Cit']
            ]
        ];

        $response = Http::withBasicAuth($this->username, $this->password)
            ->post($this->baseUrl . '/order', $payload);

        if ($response->failed()) {
            throw new \Exception('Kapital createPayment error: ' . $response->body());
        }

        return $response->json('order');
    }

    /**
     * Redirect URL yaratmaq üçün
     */
    public function getRedirectUrl(array $orderData)
    {
        return $orderData['hppUrl'] . '?id=' . $orderData['id'] . '&password=' . $orderData['password'];
    }

    /**
     * Payment status yoxlama (GET ORDER STATUS)
     */
    public function checkStatus($orderId)
    {
        $response = Http::withBasicAuth($this->username, $this->password)
            ->get($this->baseUrl . '/order/' . $orderId);

        if ($response->failed()) {
            throw new \Exception('Kapital checkStatus error: ' . $response->body());
        }

        return $response->json('order');
    }

    /**
     * Callback verify (sadə yoxlama)
     */
    public function verifyCallback(array $data): bool
    {
        if (!isset($data['ID'], $data['STATUS'])) {
            return false;
        }

        return Payment::where('transaction_id', $data['ID'])->exists();
    }
}
