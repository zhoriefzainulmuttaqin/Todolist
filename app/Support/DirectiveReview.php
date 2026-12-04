<?php

namespace App\Support;

use App\Models\Directive;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DirectiveReview
{
    public function __construct(private DirectiveTaskWriter $tasks) {}

    public function revise(User $user, string $id): Directive
    {
        return DB::transaction(function () use ($user, $id): Directive {
            $directive = $user->directives()->lockForUpdate()->findOrFail($id);
            abort_unless($directive->isPublished(), 409, 'Terbitkan draf awal untuk memulai revisi.');

            if ($directive->draft_payload === null) {
                $baseline = $this->tasks->snapshot($directive);
                $items = [];
                foreach ($baseline as $taskId => $fields) {
                    $items[] = Arr::only($fields, DirectivePayload::REVIEW_TASK_FIELDS) + ['task_id' => $taskId, 'selected' => true];
                }

                $directive->update([
                    'draft_version' => $directive->draft_version + 1,
                    'draft_payload' => [
                        ...$directive->only(DirectivePayload::DETAIL_FIELDS),
                        'tasks' => $items,
                        'base_tasks' => $baseline,
                    ],
                ]);
            }

            return $directive;
        }, attempts: 3);
    }

    public function update(User $user, string $id, int $version, array $input): void
    {
        DB::transaction(function () use ($user, $id, $version, $input): void {
            $directive = $user->directives()->lockForUpdate()->findOrFail($id);
            $this->requireVersion($directive, $version);

            $baseline = $directive->draft_payload['base_tasks'];
            $data = DirectivePayload::validateReview($input, count($baseline));
            $this->validateTaskIds($data['tasks'], $baseline);

            if (! $directive->isPublished()) {
                $directive->fill(Arr::only($data, DirectivePayload::DETAIL_FIELDS));
            }

            $directive->update([
                'draft_version' => $version + 1,
                'draft_payload' => [...$data, 'base_tasks' => $baseline],
            ]);
        }, attempts: 3);
    }

    public function publish(User $user, string $id, int $version, string $channel = 'web'): Directive
    {
        return DB::transaction(function () use ($user, $id, $version, $channel): Directive {
            $directive = $user->directives()->lockForUpdate()->findOrFail($id);
            if ($directive->draft_payload === null && $directive->draft_version - 1 === $version) {
                return $directive;
            }

            $this->requireVersion($directive, $version);
            $draft = $directive->draft_payload;
            if (! $directive->isPublished() && ! in_array(true, array_column($draft['tasks'], 'selected'), true)) {
                throw ValidationException::withMessages(['tasks' => 'Pilih setidaknya satu tugas untuk diterbitkan.']);
            }

            $this->tasks->publish($user, $directive, $channel);
            $directive->update([
                ...Arr::only($draft, DirectivePayload::DETAIL_FIELDS),
                'published_at' => $directive->published_at ?? now(),
                'draft_version' => $version + 1,
                'draft_payload' => null,
            ]);

            return $directive;
        }, attempts: 3);
    }

    public function cancelRevision(User $user, string $id, int $version): void
    {
        DB::transaction(function () use ($user, $id, $version): void {
            $directive = $user->directives()->lockForUpdate()->findOrFail($id);
            if (! $directive->isPublished()) {
                throw new ConflictHttpException('Belum ada revisi yang dapat dibatalkan.');
            }

            $this->requireVersion($directive, $version);

            // Publishing uses the next version to recognize a retry. Skip that value when discarding the draft.
            $directive->update(['draft_version' => $version + 2, 'draft_payload' => null]);
        }, attempts: 3);
    }

    private function requireVersion(Directive $directive, int $version): void
    {
        if ($directive->draft_payload === null || $directive->draft_version !== $version) {
            throw new ConflictHttpException('Draf telah berubah. Buka versi terbaru untuk meninjau ulang.');
        }
    }

    private function validateTaskIds(array $items, array $baseline): void
    {
        $linkedCount = 0;
        foreach ($items as $index => $item) {
            $taskId = $item['task_id'];
            if ($taskId === null) {
                continue;
            }

            if (! array_key_exists($taskId, $baseline)) {
                throw ValidationException::withMessages(["tasks.{$index}.task_id" => 'Tugas ini tidak terhubung ke revisi arahan.']);
            }

            $linkedCount++;
        }

        if ($linkedCount !== count($baseline)) {
            throw ValidationException::withMessages(['tasks' => 'Daftar tugas berubah. Muat ulang draf sebelum menyunting pilihan.']);
        }
    }
}
