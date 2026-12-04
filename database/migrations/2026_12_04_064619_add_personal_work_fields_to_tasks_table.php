<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->string('work_type', 16)->default('execute');
            $table->date('follow_up_date')->nullable();
            $table->text('follow_up_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropColumn(['work_type', 'follow_up_date', 'follow_up_note']);
        });
    }
};
