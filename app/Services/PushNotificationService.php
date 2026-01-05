<?php

namespace App\Services;

use App\Models\UserDevice;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PushNotificationService
{
    public function sendToUser(int $userId, string $title, string $body, array $data = []): void
    {
        $tokens = UserDevice::where('user_id', $userId)
            ->pluck('fcm_token')
            ->toArray();

        Log::info('Push send attempt', [
            'user_id' => $userId,
            'tokens_count' => count($tokens),
        ]);

        if (empty($tokens)) {
            Log::warning('No FCM tokens found for user', [
                'user_id' => $userId,
            ]);
            return;
        }

        foreach ($tokens as $token) {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . config('services.fcm.server_key'),
                'Content-Type'  => 'application/json',
            ])->post('https://fcm.googleapis.com/fcm/send', [
                'to' => $token,
                'notification' => [
                    'title' => $title,
                    'body'  => $body,
                ],
                'data' => $data,
            ]);

            Log::info('FCM response', [
                'token' => substr($token, 0, 15) . '...',
                'status' => $response->status(),
                'body' => $response->json(),
            ]);
        }
    }

    private function send(string $token, string $title, string $body, array $data = [])
    {
        $response = Http::withToken(config('services.fcm.server_key'))
            ->post('https://fcm.googleapis.com/fcm/send', [
                'to' => $token,
                'notification' => [
                    'title' => $title,
                    'body'  => $body,
                ],
                'data' => $data,
            ]);

        Log::info('Push cavabı', [
            'token' => $token,
            'response' => $response->json()
        ]);
    }
}
