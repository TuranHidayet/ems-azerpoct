<?php

namespace App\Providers;

use App\Models\Invoice;
use Illuminate\Support\ServiceProvider;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Observers\ModelActivityObserver;
use App\Models\FinancialInvoice;
use App\Models\Setting;
use App\Models\Profile;
use App\Models\ExtraService;
use App\Models\OrderStatus;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Order::observe(ModelActivityObserver::class);
        User::observe(ModelActivityObserver::class);
        Invoice::observe(ModelActivityObserver::class);
        Role::observe(ModelActivityObserver::class);
        Permission::observe(ModelActivityObserver::class);
        FinancialInvoice::observe(ModelActivityObserver::class);
        Setting::observe(ModelActivityObserver::class);
        Profile::observe(ModelActivityObserver::class);
        ExtraService::observe(ModelActivityObserver::class);
        OrderStatus::observe(ModelActivityObserver::class);
    }
}
