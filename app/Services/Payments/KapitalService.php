<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use App\Models\Payment;

class KapitalService
{
    protected $baseUrl;
    protected $hppUrl;
    protected $username;
    protected $password;
    protected $returnUrl;
    protected $callbackUrl;

    public function __construct()
    {
        $this->baseUrl     = config('services.kapital.base_url');
        $this->hppUrl      = config('services.kapital.hpp_url');
        $this->username    = config('services.kapital.username');
        $this->password    = config('services.kapital.password');
        $this->returnUrl   = config('services.kapital.return_url');
        $this->callbackUrl = config('services.kapital.callback_url');
    }

    /**
     * Ödəniş yaratmaq (Purchase)
     */
    public function createPayment(Payment $payment)
    {
        $payload = [
            'order' => [
                'typeRid'       => 'Order_SMS', // Postmanda istifadə etdiyin type
                'amount'        => (string)$payment->amount,
                'currency'      => $payment->currency ?? 'AZN',
                'language'      => 'az',
                'description'   => 'Order #' . $payment->id,
                'hppRedirectUrl' => $this->returnUrl,
            ]
        ];

        $response = Http::withBasicAuth($this->username, $this->password)
            ->post($this->baseUrl . '/order', $payload);

        if ($response->failed()) {
            throw new \Exception('Kapital createPayment error: ' . $response->body());
        }

        // Bankdan gələn cavab:
        // id, hppUrl, password, status
        return $response->json('order');
    }

    /**
     * Redirect URL yaratmaq üçün
     */
    public function getRedirectUrl(array $orderData)
    {
        return $orderData['hppUrl'] . '/flex?id=' . $orderData['id'] . '&password=' . $orderData['password'];
    }

    /**
     * Payment status yoxlama (GET ORDER STATUS)
     */
    public function checkStatus($orderId)
    {
        $payload = [
            'orderId' => $orderId
        ];

        $response = Http::withBasicAuth($this->username, $this->password)
            ->get($this->baseUrl . '/order/' . $orderId);

        if ($response->failed()) {
            throw new \Exception('Kapital checkStatus error: ' . $response->body());
        }

        return $response->json('order');
    }

    /**
     * Callback verify
     * Kapital API hal-hazırda signature göndərmirsə, sadəcə status yoxlayacağıq
     */
    public function verifyCallback(array $data): bool
    {
        return isset($data['STATUS']); // sadə yoxlama
    }
}
