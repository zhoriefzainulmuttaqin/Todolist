<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\CreateTasksTool;
use App\Mcp\Tools\DeleteTaskTool;
use App\Mcp\Tools\ListTasksTool;
use App\Mcp\Tools\SaveDirectiveTool;
use App\Mcp\Tools\UpdateTaskTool;
use App\Support\DirectivePayload;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Todo Server')]
#[Version('1.0.0')]
#[Instructions(DirectivePayload::AI_INSTRUCTIONS."\nWhen asked to save an instruction or meeting note, call save_directive once. Report the result and return its link after the call succeeds. Use create_tasks for standalone tasks and list_tasks to inspect existing tasks. Update or delete tasks only if the user explicitly asks.")]
class TodoServer extends Server
{
    protected array $tools = [
        SaveDirectiveTool::class,
        ListTasksTool::class,
        CreateTasksTool::class,
        UpdateTaskTool::class,
        DeleteTaskTool::class,
    ];
}
