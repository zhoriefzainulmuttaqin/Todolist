<?php

use App\Http\Middleware\McpToken;
use App\Mcp\Servers\TodoServer;
use Laravel\Mcp\Facades\Mcp;

// Streamable HTTP uses the personal token of an active Todo AI user.
Mcp::web('/mcp/todo', TodoServer::class)->middleware(McpToken::class);

// Local stdio authenticates with the personal token configured in MCP_TOKEN.
Mcp::local('todo', TodoServer::class);
