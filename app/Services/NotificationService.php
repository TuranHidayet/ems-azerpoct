<?php

namespace App\Services;

use App\Models\Notification;
use App\Jobs\SendFirebaseNotificationJob;

class NotificationService
{
    public function sendToUsers(
        array $userIds,
        string $title,
        string $text,
        int $type = 1,
        ?\DateTime $startAt = null
    ): Notification {

        $notification = Notification::create([
            'title' => $title,
            'text' => $text,
            'type' => $type,
            'start_at' => $startAt,
            'send_status' => 0,
            'arrive_status' => 0,
            'is_deleted' => 0,
        ]);

        foreach ($userIds as $userId) {

            SendFirebaseNotificationJob::dispatch(
                $notification->id,
                $userId,
                $title,
                $text,

            );
        }

        return $notification;
    }
}
