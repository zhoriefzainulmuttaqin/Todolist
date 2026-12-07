<?php

namespace App\Models;

use App\Support\TaskPicNames;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'title', 'description', 'priority', 'category', 'source', 'due_date',
    'is_completed', 'directive_id', 'stage', 'assignee', 'status', 'assigned_user_id',
    'work_type', 'follow_up_date', 'follow_up_note', 'project_id', 'evidence_url',
])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    public const PRIORITIES = ['low', 'medium', 'high'];

    public const WORK_TYPE_EXECUTE = 'execute';

    public const WORK_TYPE_LABELS = [
        self::WORK_TYPE_EXECUTE => 'Saya kerjakan',
        'monitor' => 'Saya pantau',
        'decision' => 'Perlu keputusan',
    ];

    public const STATUS_TODO = 'todo';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_WAITING = 'waiting';

    public const STATUS_DONE = 'done';

    public const STATUSES = [self::STATUS_TODO, self::STATUS_IN_PROGRESS, self::STATUS_WAITING, self::STATUS_DONE];

    public const STATUS_LABELS = [
        self::STATUS_TODO => 'Belum dikerjakan',
        self::STATUS_IN_PROGRESS => 'Dikerjakan',
        self::STATUS_WAITING => 'Menunggu',
        self::STATUS_DONE => 'Selesai',
    ];

    protected $attributes = [
        'status' => self::STATUS_TODO,
        'is_completed' => false,
        'priority' => 'medium',
        'source' => 'manual',
        'work_type' => self::WORK_TYPE_EXECUTE,
    ];

    protected static function booted(): void
    {
        static::saving(function (Task $task): void {
            if ($task->isDirty('status')) {
                $task->is_completed = $task->status === self::STATUS_DONE;
            } elseif ($task->isDirty('is_completed')) {
                $task->status = $task->is_completed ? self::STATUS_DONE : self::STATUS_TODO;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'follow_up_date' => 'date',
            'is_completed' => 'boolean',
            'archived_at' => 'datetime',
            'assigned_user_id' => 'integer',
            'project_id' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(TaskActivity::class);
    }

    public function picName(): ?string
    {
        if ($this->assignee === null || $this->assignee === '') {
            return $this->assignedUser?->name;
        }

        $names = TaskPicNames::split($this->assignee);

        return $names === [] ? null : implode(', ', $names);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereKey(0);
        }

        return $query->inWorkload($user);
    }

    public function scopeInWorkload(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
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
            'assignee' => $this->picName(),
            'project_id' => $this->project_id,
            'directive_id' => $this->directive_id,
            'due_date' => $this->due_date?->toDateString(),
            'is_completed' => $this->is_completed,
            'status' => $this->status,
        ];
    }
}
