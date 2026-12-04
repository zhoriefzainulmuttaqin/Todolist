<?php

namespace App\Models;

use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'title', 'description', 'priority', 'category', 'source', 'due_date', 'is_completed', 'directive_id', 'stage', 'assignee'])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    public const PRIORITIES = ['low', 'medium', 'high'];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'is_completed' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Users with `tasks.view-all` see everything; everyone else only their own tasks. */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user?->can('tasks.view-all')) {
            return $query;
        }

        return $query->where('user_id', $user?->id ?? 0);
    }

    public function toMcpArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'priority' => $this->priority,
            'category' => $this->category,
            'stage' => $this->stage,
            'assignee' => $this->assignee,
            'directive_id' => $this->directive_id,
            'due_date' => $this->due_date?->toDateString(),
            'is_completed' => $this->is_completed,
        ];
    }
}
