<?php

namespace App\Mcp\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Mcp\Response;

trait ResolvesMcpUser
{
    /**
     * HTTP clients are authenticated by the McpToken middleware.
     * Local stdio clients run on the owner's machine and act as the first superadmin.
     */
    protected function mcpUser(): ?User
    {
        return Auth::user() ?? User::role(User::SUPERADMIN_ROLE)->orderBy('id')->first();
    }

    /** @return array{0: ?User, 1: ?Response} */
    protected function authorizeMcp(string $permission): array
    {
        $user = $this->mcpUser();

        if (! $user || ! $user->can($permission)) {
            return [null, Response::error("Forbidden: missing '{$permission}' permission.")];
        }

        return [$user, null];
    }
}
