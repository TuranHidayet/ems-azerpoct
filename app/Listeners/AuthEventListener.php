<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Failed;
use App\Services\ActivityLogger;

class AuthEventListener
{
    protected $logger;

    public function __construct(ActivityLogger $logger)
    {
        $this->logger = $logger;
    }

    public function handle($event): void
    {
        if ($event instanceof Login) {
            $this->logger->log([
                'type' => 'auth',
                'action' => 'login',
                'model' => get_class($event->user),
                'model_id' => $event->user->id,
                'description' => 'İstifadəçi sistemə daxil oldu',
            ]);
        }

        if ($event instanceof Logout) {
            $this->logger->log([
                'type' => 'auth',
                'action' => 'logout',
                'model' => get_class($event->user),
                'model_id' => $event->user->id,
                'description' => 'İstifadəçi sistemdən çıxdı',
            ]);
        }

        if ($event instanceof Registered) {
            $this->logger->log([
                'type' => 'auth',
                'action' => 'registered',
                'model' => get_class($event->user),
                'model_id' => $event->user->id,
                'description' => 'İstifadəçi qeydiyyatdan keçdi',
            ]);
        }

        if ($event instanceof Failed) {
            $this->logger->log([
                'type' => 'auth',
                'action' => 'login_failed',
                'model' => $event->user ? get_class($event->user) : null,
                'model_id' => $event->user?->id,
                'description' => 'Sistəmə daxil olmaq uğursuz oldu',
                'payload' => [
                    'email' => $event->credentials['email'] ?? null,
                ],
            ]);
        }
    }
}
