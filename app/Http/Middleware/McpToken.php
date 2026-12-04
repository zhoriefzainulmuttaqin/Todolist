<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Authenticates AI integrations with a per-user bearer token. */
class McpToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = User::findByApiToken($request->bearerToken());

        if (! $user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        if (! $user->can('mcp.use')) {
            return response()->json(['error' => 'Forbidden: missing mcp.use permission'], 403);
        }

        Auth::setUser($user);

        return $next($request);
    }
}
