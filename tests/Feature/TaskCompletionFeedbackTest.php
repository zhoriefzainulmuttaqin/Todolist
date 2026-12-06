<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskCompletionFeedbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_completion_offers_evidence_and_undo_even_after_the_task_leaves_the_active_list(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($owner)->create(['title' => 'Review bukti', 'status' => 'waiting']);
        $url = route('tasks.index', ['filter' => 'active']);

        $this->actingAs($owner)->from($url)->patch(route('tasks.toggle', $task), ['status' => 'done'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSeeText('Tugas selesai')->assertSeeText('Tambahkan bukti')->assertSeeText('Urungkan');
        $completion = $task->activities()->sole();
        $this->patchJson(route('tasks.evidence.store', $task), ['evidence_url' => 'https://example.com/hasil', 'title' => 'Judul lain'])
            ->assertSuccessful();
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => $task->title, 'status' => 'done', 'evidence_url' => 'https://example.com/hasil']);
        $this->get(route('reports.weekly'))->assertSee('https://example.com/hasil');

        $this->patchJson(route('tasks.completion.undo', [$task, $completion]))->assertSuccessful();
        $this->assertSame('waiting', $task->fresh()->status);
        $this->assertTrue($this->get(route('reports.weekly'))->viewData('completed')->isEmpty());
        $this->get(route('tasks.history', $task))->assertSeeText('Penyelesaian diurungkan');
    }

    public function test_repeated_completion_and_stale_undo_cannot_reverse_a_later_completion(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($owner)->create(['title' => 'Kirim hasil', 'status' => 'in_progress']);
        $toggle = route('tasks.toggle', $task);
        $this->actingAs($owner)->patchJson($toggle, ['status' => 'done'])->assertOk()->assertJsonStructure(['feedback_html']);
        $first = $task->activities()->sole();
        $this->patchJson($toggle, ['status' => 'done'])->assertOk()->assertJsonPath('feedback_html', null);
        $this->patchJson($toggle, ['status' => 'todo']);
        $this->patchJson($toggle, ['status' => 'done']);

        $this->patchJson(route('tasks.completion.undo', [$task, $first]))->assertUnprocessable();

        $this->assertSame('done', $task->fresh()->status);
        $this->assertSame(3, $task->activities()->count());
        $this->patchJson(route('tasks.completion.undo', [$task, $task->activities()->latest('id')->firstOrFail()]))->assertSuccessful();
        $this->assertSame([$first->id], $this->get(route('reports.weekly'))->viewData('completed')->modelKeys());
    }

    public function test_feedback_escapes_the_task_title_and_recognizes_existing_evidence(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($owner)->create(['title' => 'Review <b>QA</b>', 'evidence_url' => 'https://example.com/qa']);

        $html = $this->actingAs($owner)->patchJson(route('tasks.toggle', $task), ['status' => 'done'])->assertOk()->json('feedback_html');

        $this->assertStringContainsString('Review &lt;b&gt;QA&lt;/b&gt;', $html);
        $this->assertStringContainsString('Bukti sudah terlampir.', $html);
        $this->assertStringNotContainsString('Tambahkan bukti', $html);
    }

    public function test_only_the_owner_can_undo_or_attach_valid_evidence_without_overwriting_another_link(): void
    {
        $owner = User::factory()->create()->assignRole('user');
        $other = User::factory()->create()->assignRole('user');
        $task = Task::factory()->for($owner)->create(['title' => 'Tinjau dokumen']);
        $this->actingAs($owner)->patchJson(route('tasks.toggle', $task), ['status' => 'done']);
        $undo = route('tasks.completion.undo', [$task, $task->activities()->sole()]);
        $evidence = route('tasks.evidence.store', $task);

        $this->actingAs($other)->patchJson($undo)->assertForbidden();
        $this->patchJson($evidence, ['evidence_url' => 'https://example.com/private'])->assertForbidden();
        $this->actingAs($owner)->patchJson($evidence, ['evidence_url' => 'ftp://example.com/file'])->assertJsonValidationErrors('evidence_url');
        $this->patchJson($evidence, ['evidence_url' => 'https://example.com/first'])->assertSuccessful();
        $this->patchJson($evidence, ['evidence_url' => 'https://example.com/second'])->assertJsonValidationErrors('evidence_url');
        $this->assertSame('https://example.com/first', $task->fresh()->evidence_url);
    }
}
