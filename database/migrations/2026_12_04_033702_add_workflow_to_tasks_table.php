<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->string('status', 20)->default('todo');
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['archived_at', 'user_id']);
            $table->index(['assigned_user_id', 'archived_at']);
            $table->index(['archived_at', 'status']);
        });

        DB::table('tasks')->where('is_completed', true)->update(['status' => 'done']);
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropForeign(['assigned_user_id']);
            $table->dropIndex(['archived_at', 'user_id']);
            $table->dropIndex(['assigned_user_id', 'archived_at']);
            $table->dropIndex(['archived_at', 'status']);
            $table->dropColumn(['status', 'archived_at', 'assigned_user_id']);
        });
    }
};
