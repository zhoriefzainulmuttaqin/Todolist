<?php

namespace App\Models;

use Database\Factories\DirectiveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'project_id', 'fingerprint', 'title', 'project', 'summary', 'questions', 'published_at', 'intake_channel', 'draft_version', 'draft_payload'])]
class Directive extends Model
{
    /** @use HasFactory<DirectiveFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'questions' => 'array',
            'published_at' => 'datetime',
            'draft_version' => 'integer',
            'draft_payload' => 'array',
        ];
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('id');
    }
}
