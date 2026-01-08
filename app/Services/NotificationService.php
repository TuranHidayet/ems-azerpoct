<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    protected string $serverKey;

    public function __construct()
    {
        $this->serverKey = config('services.fcm.server_key');
    }

    public function sendToUser($user, string $title, string $body, int $type, array $data = []): void
    {
        if (!$user || !$user->fcm_token) {
            Log::warning('FCM token yoxdur', ['user_id' => $user?->id]);
            return;
        }

        $payload = [
            'to' => $user->fcm_token,
            'notification' => [
                'title' => $title,
                'body'  => $body,
            ],
            'data' => array_merge($data, [
                'type' => $type,
            ]),
        ];

        $response = Http::withToken($this->serverKey)
            ->post('https://fcm.googleapis.com/fcm/send', $payload);

        Log::info('Firebase response', [
            'user_id' => $user->id,
            'status'  => $response->status(),
            'body'    => $response->json(),
        ]);
    }
}
