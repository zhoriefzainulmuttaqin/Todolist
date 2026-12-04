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
#[Description('Stage an Indonesian directive draft and proposed checklist for the owner to review and publish in Todo AI. Return the review link and status. Preserve stated PICs, constraints and deadlines, and put uncertain details in questions.')]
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

        $directive = $save->handle($user, $request->all(), 'mcp');

        return Response::structured($save->result($directive));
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
