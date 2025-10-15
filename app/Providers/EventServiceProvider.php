<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;
use App\Events\OrderStatusChanged;
use App\Listeners\SendOrderStatusNotification;
use App\Events\OrderCreated;
use App\Listeners\SendOrderCreatedNotification;
use App\Events\ExtraServiceDeleted;
use App\Listeners\LogExtraServiceDeleted;


class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        OrderStatusChanged::class => [
            SendOrderStatusNotification::class,
        ],

        OrderCreated::class => [
            SendOrderCreatedNotification::class,
        ],
        
        \Illuminate\Auth\Events\Login::class => [
            \App\Listeners\AuthEventListener::class,
        ],
        \Illuminate\Auth\Events\Logout::class => [
            \App\Listeners\AuthEventListener::class,
        ],
        \Illuminate\Auth\Events\Registered::class => [
            \App\Listeners\AuthEventListener::class,
        ],
        \Illuminate\Auth\Events\Failed::class => [
            \App\Listeners\AuthEventListener::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
