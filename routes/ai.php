<?php

use App\Http\Middleware\McpToken;
use App\Mcp\Servers\TodoServer;
use Laravel\Mcp\Facades\Mcp;

// Remote (HTTP) connector: protected by a bearer token (MCP_TOKEN in .env).
Mcp::web('/mcp/todo', TodoServer::class)->middleware(McpToken::class);

// Local (stdio) connector: php artisan mcp:start todo
Mcp::local('todo', TodoServer::class);
