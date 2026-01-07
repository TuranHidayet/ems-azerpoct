<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    public function sendToUser(
        User $user,
        string $title,
        string $text,
        int $type = 1,
        array $data = []
    ) {
        $notification = Notification::create([
            'title' => $title,
            'text' => $text,
            'type' => $type,
            'send_status' => 1
        ]);

        $user->notifications()->attach($notification->id);

        if ($user->fcm_token) {
            app(FirebaseService::class)
                ->send($user->fcm_token, $title, $text, $data);
        }

        return $notification;
    }
}
