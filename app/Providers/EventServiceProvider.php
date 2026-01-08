<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use App\Events\OrderStatusChanged;
use App\Events\OrderCreated;
use App\Listeners\LogOrderStatusChange;
use App\Listeners\SendOrderStatusNotification;
use App\Listeners\SendOrderStatusMail;
use App\Listeners\SendOrderCreatedNotification;
use App\Listeners\AuthEventListener;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Failed;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        OrderStatusChanged::class => [
            LogOrderStatusChange::class,
            SendOrderStatusNotification::class,
            SendOrderStatusMail::class,
        ],

        OrderCreated::class => [
            SendOrderCreatedNotification::class,
        ],

        Login::class => [
            AuthEventListener::class,
        ],

        Logout::class => [
            AuthEventListener::class,
        ],

        Registered::class => [
            AuthEventListener::class,
        ],

        Failed::class => [
            AuthEventListener::class,
        ],
    ];

    public function boot(): void
    {
    }

    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
