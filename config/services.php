<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'kapital' => [
        'base_url'   => env('KAPITAL_BASE_URL'),
        'hpp_url'    => env('KAPITAL_HPP_URL'),
        'username'   => env('KAPITAL_USERNAME'),
        'password'   => env('KAPITAL_PASSWORD'),
        'return_url' => env('KAPITAL_RETURN_URL'),
        'callback_url' => env('KAPITAL_CALLBACK_URL'),
    ],

    'google_maps' => [
        'key' => env('GOOGLE_MAPS_API_KEY'),
    ],

    'sms' => [
        'user' => env('SMS_USER'),
        'password' => env('SMS_PASSWORD'),
        'sender' => env('SMS_SENDER'),
        'api_url' => env('SMS_API_URL'),
    ],

    'fcm' => [
        'service_account' => storage_path('firebase/firebase-admin.json'),
    ],
];
