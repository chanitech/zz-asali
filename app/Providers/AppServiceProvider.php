<?php

namespace App\Providers;

use App\Models\User;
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
        // Admins pass every permission check; returning null defers to policies for everyone else.
        Gate::before(fn (User $user) => $user->hasRole(User::ROLE_ADMIN) ? true : null);
    }
}
