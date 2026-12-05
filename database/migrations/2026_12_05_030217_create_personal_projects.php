<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamps();
            $table->unique(['user_id', 'name']);
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->index(['user_id', 'project_id']);
        });

        Schema::table('directives', function (Blueprint $table): void {
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('directives', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('project_id');
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'project_id']);
            $table->dropConstrainedForeignId('project_id');
        });

        Schema::dropIfExists('projects');
    }
};
