<?php

namespace App\Support;

use App\Models\Directive;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SaveDirective
{
    public function __construct(private DirectiveReview $review) {}

    public function handle(User $user, array $input, string $channel): Directive
    {
        return $this->saveDraft($user, DirectivePayload::validate($input), $channel);
    }

    /** @return array{directive: Directive, created_count: int} */
    public function handleFromAssistant(User $user, array $input, string $channel): array
    {
        $options = Validator::make($input, ['publish_now' => ['sometimes', 'boolean:strict']])->validate();
        $data = DirectivePayload::validate($input);

        if (! ($options['publish_now'] ?? false)) {
            return ['directive' => $this->saveDraft($user, $data, $channel), 'created_count' => 0];
        }

        return DB::transaction(function () use ($user, $data, $channel): array {
            $directive = $this->saveDraft($user, $data, $channel, lock: true);
            if ($directive->isPublished() || $directive->draft_version !== 1 || $directive->draft_payload === null) {
                return ['directive' => $directive, 'created_count' => 0];
            }

            $published = $this->review->publish($user, (string) $directive->id, $directive->draft_version, $channel);

            return ['directive' => $published, 'created_count' => count($directive->draft_payload['tasks'])];
        }, attempts: 3);
    }

    private function saveDraft(User $user, array $data, string $channel, bool $lock = false): Directive
    {
        $fingerprint = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
        $tasks = array_map(fn (array $task): array => $task + ['selected' => true, 'task_id' => null], $data['tasks']);
        $drafts = $user->directives()->useWritePdo();
        if ($lock) {
            $drafts->lockForUpdate();
        }

        return $drafts->firstOrCreate(['fingerprint' => $fingerprint], [
            ...Arr::only($data, DirectivePayload::DETAIL_FIELDS),
            'intake_channel' => $channel,
            'draft_version' => 1,
            'draft_payload' => [...$data, 'tasks' => $tasks, 'base_tasks' => []],
        ]);
    }

    /** @return array{id: int, url: string, created_count: int, status: 'draft'|'published'} */
    public function result(Directive $directive, int $createdCount = 0): array
    {
        return [
            'id' => $directive->id,
            'url' => route($directive->isPublished() ? 'directives.show' : 'directives.review', $directive),
            'created_count' => $createdCount,
            'status' => $directive->isPublished() ? 'published' : 'draft',
        ];
    }
}
