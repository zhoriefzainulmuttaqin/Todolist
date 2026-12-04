<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesMcpUser;
use App\Support\DirectivePayload;
use App\Support\SaveDirective;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('save_directive')]
#[Description('Extract and save actionable tasks from the current chat, meeting notes, or quoted directions. Set publish_now to true if the user asks to add the tasks to Todo AI. Omit it or use false for a draft. Return status, created count, and URL.')]
#[IsDestructive(false)]
#[IsIdempotent]
class SaveDirectiveTool extends Tool
{
    use ResolvesMcpUser;

    public function handle(Request $request, SaveDirective $save): Response|ResponseFactory
    {
        [$user, $denied] = $this->authorizeMcp('tasks.create');
        if ($denied) {
            return $denied;
        }

        ['directive' => $directive, 'created_count' => $createdCount] = $save->handleFromAssistant($user, $request->all(), 'mcp');

        return Response::structured($save->result($directive, $createdCount));
    }

    public function schema(JsonSchema $schema): array
    {
        return DirectivePayload::schema($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DirectivePayload::resultSchema($schema);
    }
}
