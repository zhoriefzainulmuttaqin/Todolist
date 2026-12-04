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
#[Version('1.1.0')]
#[Instructions(
    'Gunakan save_directive untuk menyimpan tugas yang diambil dari percakapan atau catatan rapat.'."\n"
    .DirectivePayload::ASSISTANT_WORKFLOW."\n\n"
    .'Gunakan list_tasks untuk melihat tugas pribadi dan create_tasks untuk tugas lepas yang dijelaskan satu per satu. '
    .'Ubah atau arsipkan tugas hanya jika pengguna memintanya secara eksplisit.'."\n\n"
    .DirectivePayload::AI_INSTRUCTIONS
)]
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
