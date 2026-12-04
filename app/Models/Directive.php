<?php

namespace App\Models;

use Database\Factories\DirectiveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'fingerprint', 'title', 'project', 'summary', 'questions'])]
class Directive extends Model
{
    /** @use HasFactory<DirectiveFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['questions' => 'array'];
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('id');
    }
}
