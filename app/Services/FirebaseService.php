<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Illuminate\Support\Facades\Log;

class FirebaseService
{
    protected $messaging;

    public function __construct()
    {
        $factory = (new Factory)->withServiceAccount(config('services.fcm.service_account'));
        $this->messaging = $factory->createMessaging();
    }

    public function sendToUser($user, $title, $body, $data = [])
    {
        if (!$user->fcm_token) {
            Log::info("User {$user->id} üçün FCM token mövcud deyil");
            return false;
        }

        $message = CloudMessage::withTarget('token', $user->fcm_token)
            ->withNotification(Notification::create($title, $body))
            ->withData($data);

        try {
            $this->messaging->send($message);
            Log::info("Firebase push göndərildi: User {$user->id}");
        } catch (\Throwable $e) {
            Log::error("Firebase push xətası: " . $e->getMessage());
        }
    }
}
