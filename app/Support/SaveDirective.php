<?php

namespace App\Support;

use App\Models\Directive;
use App\Models\User;
use Illuminate\Support\Arr;

class SaveDirective
{
    public function handle(User $user, array $input, string $channel): Directive
    {
        $data = DirectivePayload::validate($input);
        $fingerprint = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
        $tasks = array_map(fn (array $task): array => $task + ['selected' => true, 'task_id' => null], $data['tasks']);

        return $user->directives()->useWritePdo()->firstOrCreate(['fingerprint' => $fingerprint], [
            ...Arr::only($data, DirectivePayload::DETAIL_FIELDS),
            'intake_channel' => $channel,
            'draft_version' => 1,
            'draft_payload' => [...$data, 'tasks' => $tasks, 'base_tasks' => []],
        ]);
    }

    /** @return array{id: int, url: string, created_count: int, status: 'draft'|'published'} */
    public function result(Directive $directive): array
    {
        return [
            'id' => $directive->id,
            'url' => route($directive->isPublished() ? 'directives.show' : 'directives.review', $directive),
            'created_count' => 0,
            'status' => $directive->isPublished() ? 'published' : 'draft',
        ];
    }
}
