<?php

namespace App\Helpers;

use GuzzleHttp\Client;

class SmsHelper
{
    public static function sendSmsOtp($number, $text)
    {
        $smsConfig = config('services.sms');

        $client = new Client();
        $response = $client->request('GET', $smsConfig['api_url'], [
            'query' => [
                'user' => $smsConfig['user'],
                'password' => $smsConfig['password'],
                'gsm' => $number,
                'from' => $smsConfig['sender'],
                'text' => $text,
            ]
        ]);

        return $response->getStatusCode() == 200;
    }
}
