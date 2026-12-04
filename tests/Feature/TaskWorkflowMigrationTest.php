<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TaskWorkflowMigrationTest extends TestCase
{
    public function test_migrating_existing_tasks_preserves_their_published_directive_and_backfills_status(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
        ]);

        $legacyMigrations = collect(glob(database_path('migrations/*.php')))
            ->filter(fn (string $path): bool => basename($path) <= '2026_12_01_031226_create_directives_table.php')
            ->values()
            ->all();

        $this->artisan('migrate', ['--path' => $legacyMigrations, '--realpath' => true])->assertSuccessful();

        $owner = User::factory()->create();
        $createdAt = '2026-12-01 08:30:00';
        $directiveId = DB::table('directives')->insertGetId([
            'user_id' => $owner->id,
            'fingerprint' => hash('sha256', 'Arahan sebelumnya'),
            'title' => 'Arahan sebelumnya',
            'project' => 'Migrasi',
            'summary' => 'Arahan sudah dipecah menjadi tugas.',
            'questions' => '[]',
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
        $base = [
            'user_id' => $owner->id,
            'directive_id' => $directiveId,
            'due_date' => '2026-12-05',
            'assignee' => 'Usulan PIC dari AI',
        ];
        DB::table('tasks')->insert([
            $base + ['title' => 'Tugas lama terbuka', 'is_completed' => false],
            $base + ['title' => 'Tugas lama selesai', 'is_completed' => true],
        ]);

        $this->artisan('migrate')->assertSuccessful();

        $this->assertDatabaseHas('directives', [
            'id' => $directiveId,
            'published_at' => $createdAt,
            'intake_channel' => null,
            'draft_version' => 0,
            'draft_payload' => null,
        ]);
        $this->assertDatabaseCount('tasks', 2);
        $this->assertDatabaseCount('task_activities', 0);
        $this->assertDatabaseHas('tasks', $base + [
            'title' => 'Tugas lama terbuka',
            'is_completed' => false,
            'status' => 'todo',
            'assigned_user_id' => null,
            'archived_at' => null,
        ]);
        $this->assertDatabaseHas('tasks', $base + [
            'title' => 'Tugas lama selesai',
            'is_completed' => true,
            'status' => 'done',
            'assigned_user_id' => null,
            'archived_at' => null,
        ]);
    }
}
