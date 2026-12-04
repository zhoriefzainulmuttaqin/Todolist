<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveDirective
{
    /** @return array{id: int, url: string, created_count: int} */
    public function handle(User $user, array $input): array
    {
        $data = DirectivePayload::validate($input);
        $fingerprint = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($user, $data, $fingerprint): array {
            $directive = $user->directives()->createOrFirst(
                ['fingerprint' => $fingerprint],
                [
                    'title' => $data['title'],
                    'project' => $data['project'],
                    'summary' => $data['summary'],
                    'questions' => $data['questions'],
                ],
            );

            $createdCount = 0;
            if ($directive->wasRecentlyCreated) {
                $tasks = array_map(fn (array $task): array => [
                    ...$task,
                    'user_id' => $user->id,
                    'category' => $directive->project,
                    'source' => 'ai',
                ], $data['tasks']);

                $createdCount = $directive->tasks()->createMany($tasks)->count();
            }

            return [
                'id' => $directive->id,
                'url' => route('directives.show', $directive),
                'created_count' => $createdCount,
            ];
        }, attempts: 3);
    }
}
