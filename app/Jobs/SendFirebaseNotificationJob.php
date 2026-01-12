<?php

namespace App\Jobs;

use App\Models\NotificationUser;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\FirebaseService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendFirebaseNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $notificationId;
    protected int $userId;
    protected $title;
    protected $body;

    public function __construct(int $notificationId, int $userId, $title, $body)
    {
        $this->notificationId = $notificationId;
        $this->userId = $userId;
        $this->title = $title;
        $this->body = $body;
    }

    public function handle(FirebaseService $firebaseService)
    {
        $user = User::find($this->userId);
        if (!$user) {
            return;
        }
        NotificationUser::insert([
            'notification_id'=>$this->notificationId,
            'user_id'=>$user->id
        ]);
        $devices=UserDevice::where('user_id',$user->id)->get();
        $text=$this->body;
        $text = preg_replace("/^<p.*?>/", "",$text);
        $text = preg_replace("|</p>$|", "",$text);
        foreach ($devices as $device) {
            $firebaseService->send(
                $device->fcm_token,
                $this->title,
                $text,
                $this->notificationId
            );
        }


    }
}

