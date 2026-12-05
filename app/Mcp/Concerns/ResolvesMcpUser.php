<?php

namespace App\Mcp\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Mcp\Response;

trait ResolvesMcpUser
{
    /**
     * HTTP clients are authenticated by the McpToken middleware.
     * Local stdio clients use an explicit personal token from MCP_TOKEN.
     */
    protected function mcpUser(): ?User
    {
        return Auth::user() ?? (app()->runningInConsole() ? User::findByApiToken(config('services.mcp.token')) : null);
    }

    /** @return array{0: ?User, 1: ?Response} */
    protected function authorizeMcp(string $permission): array
    {
        $user = $this->mcpUser();

        if (! $user || ! $user->can('mcp.use') || ! $user->can($permission)) {
            return [null, Response::error("Forbidden: missing '{$permission}' permission.")];
        }

        return [$user, null];
    }
}
