<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_task_focuses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('focus_date');
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->unique(['user_id', 'focus_date', 'task_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_task_focuses');
    }
};
