<?php

namespace App\Providers;

use App\Models\Batch;
use App\Observers\BatchObserver;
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

        // Ensure super_admin always has unrestricted access to all Policies and Filament Resources
        Gate::before(function ($user, string $ability): ?bool {
            return (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) ? true : null;
        });
    }
}
