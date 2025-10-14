<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use App\Models\Payment;

class KapitalService
{
    protected $baseUrl;
    protected $merchantId;
    protected $terminalId;
    protected $secret;

    public function __construct()
    {
        $this->baseUrl = config('services.kapital.api_url'); // config/services.php-da quraşdır
        $this->merchantId = config('services.kapital.merchant_id');
        $this->terminalId = config('services.kapital.terminal_id');
        $this->secret = config('services.kapital.secret');
    }

    // Ödəniş yaratmaq (initiate)
    public function createPayment(Payment $payment)
    {
        $payload = [
            'merchant_id' => $this->merchantId,
            'terminal_id' => $this->terminalId,
            'merchant_order_id' => $payment->merchant_order_id,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'return_url' => config('services.kapital.return_url'),
            'callback_url' => config('services.kapital.callback_url'),
            // başqa tələb olunan parametrlər...
        ];

        // bəzən banka signature/hash göndərmək tələb olunur:
        $payload['signature'] = $this->generateSignature($payload);

        $response = Http::post($this->baseUrl . '/create', $payload);
        // bankın cavab strukturu fərqli olacaq, nümunə:
        if ($response->successful() && $response->json('status') === 'ok') {
            $data = $response->json('data');
            // adətən bank redirect/url və ya token verir
            return $data;
        }

        throw new \Exception('Kapital createPayment failed: ' . $response->body());
    }

    // signature nümunəsi - burada hash_hmac istifadə olunur. Real alqoritmi bank sənədlərində yoxla!
    protected function generateSignature(array $payload)
    {
        // Məsələn sort + join + secret -> HMAC-SHA256 (BU NÜMUNƏDİR)
        ksort($payload);
        $str = implode('|', array_values($payload));
        return hash_hmac('sha256', $str, $this->secret);
    }

    // Callback yoxlama
    public function verifyCallback(array $data): bool
    {
        if (!isset($data['signature'])) {
            return false;
        }
        $signature = $data['signature'];
        unset($data['signature']);
        $expected = $this->generateSignature($data);
        return hash_equals($expected, $signature);
    }

    // status yoxlama (optional)
    public function checkStatus($transactionId)
    {
        $payload = [
            'merchant_id' => $this->merchantId,
            'transaction_id' => $transactionId,
        ];
        $payload['signature'] = $this->generateSignature($payload);
        $response = Http::post($this->baseUrl . '/status', $payload);
        return $response->json();
    }
}
