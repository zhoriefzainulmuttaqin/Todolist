<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Superadmin bypasses every permission check.
        Gate::before(fn (?User $user) => $user?->isSuperadmin() ? true : null);
    }
}
