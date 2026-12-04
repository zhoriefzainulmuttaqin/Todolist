<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('directives', function (Blueprint $table) {
            $table->timestamp('published_at')->nullable();
            $table->string('intake_channel', 8)->nullable();
            $table->unsignedInteger('draft_version')->default(0);
            $table->json('draft_payload')->nullable();
        });

        DB::table('directives')->update(['published_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('directives', function (Blueprint $table) {
            $table->dropColumn(['published_at', 'intake_channel', 'draft_version', 'draft_payload']);
        });
    }
};
