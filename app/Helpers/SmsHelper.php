<?php

namespace App\Helpers;

use GuzzleHttp\Client;

class SmsHelper
{
    public static function sendSmsOtp($number, $text)
    {
        $user = 'azpoctbeyannameapi';
        $password = 'FGwHq0k1';
        $sendername = 'AZERPOCT';

        $client = new Client();
        $response = $client->request('GET', 'http://api.msm.az/sendsms', [
            'query' => [
                'user' => $user,
                'password' => $password,
                'gsm' => $number,
                'from' => $sendername,
                'text' => $text,
            ]
        ]);

        return $response->getStatusCode() == 200;
    }
}
