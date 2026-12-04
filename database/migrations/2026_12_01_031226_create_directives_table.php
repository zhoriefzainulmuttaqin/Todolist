<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('directives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('fingerprint', 64);
            $table->string('title', 150);
            $table->string('project', 50)->nullable();
            $table->text('summary');
            $table->json('questions');
            $table->timestamps();
            $table->unique(['user_id', 'fingerprint']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('directive_id')->nullable()->constrained()->nullOnDelete();
            $table->index('directive_id');
            $table->string('stage', 80)->nullable();
            $table->string('assignee', 120)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex(['directive_id']);
            $table->dropConstrainedForeignId('directive_id');
            $table->dropColumn(['stage', 'assignee']);
        });

        Schema::dropIfExists('directives');
    }
};
