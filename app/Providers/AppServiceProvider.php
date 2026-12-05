<?php

namespace App\Providers;

use App\Models\Task;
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
        Gate::before(function (?User $user, string $ability, array $arguments): ?bool {
            if (($arguments[0] ?? null) instanceof Task) {
                return null;
            }

            return $user?->isSuperadmin() ? true : null;
        });
    }
}
