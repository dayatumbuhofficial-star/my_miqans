<?php

namespace App\Providers;

use App\Models\Batch;
use App\Models\Order;
use App\Observers\BatchObserver;
use App\Observers\OrderObserver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        // Register BatchObserver for automatic Batch-to-Community group lifecycle
        Batch::observe(BatchObserver::class);

        // Register OrderObserver so any transition of orders.payment_status to 'paid' auto-fulfills idempotently
        Order::observe(OrderObserver::class);

        // Ensure super_admin always has unrestricted access to all Policies and Filament Resources
        Gate::before(function ($user, string $ability): ?bool {
            return (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) ? true : null;
        });
    }
}
