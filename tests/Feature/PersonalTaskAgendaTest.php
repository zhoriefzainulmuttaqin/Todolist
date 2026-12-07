<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalTaskAgendaTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->user = User::factory()->create()->assignRole('user');
        $this->actingAs($this->user);
        $this->travelTo(CarbonImmutable::parse('2026-12-03 17:05:00 UTC'));
    }

    public function test_manual_pic_and_planning_fields_survive_legacy_updates_and_are_audited(): void
    {
        $this->post('/tasks', [
            'title' => 'Follow up vendor', 'assignee' => 'Vendor eksternal',
            'work_type' => 'monitor', 'follow_up_date' => '2026-12-05', 'follow_up_note' => 'Tanyakan PO',
        ])->assertRedirect();
        $task = Task::sole();
        $this->assertSame('monitor', $task->work_type);
        $this->assertNull($task->assigned_user_id);
        $this->assertSame('Vendor eksternal', $task->picName());

        $this->put(route('tasks.update', $task), ['title' => 'Hubungi vendor'])->assertRedirect();
        $this->assertSame('2026-12-05', $task->fresh()->follow_up_date->toDateString());
        $this->assertSame('Tanyakan PO', $task->fresh()->follow_up_note);
        $this->assertSame('monitor', $task->fresh()->work_type);

        $this->put(route('tasks.update', $task), [
            'title' => 'Hubungi vendor', 'work_type' => 'decision', 'follow_up_note' => '', 'follow_up_date' => '',
        ])->assertRedirect();
        $changes = $task->activities()->latest('id')->first()->changes;
        $this->assertSame('monitor', $changes['work_type']['before']);
        $this->assertSame('decision', $changes['work_type']['after']);
        $this->assertSame('2026-12-05', $changes['follow_up_date']['before']);
        $this->assertNull($changes['follow_up_date']['after']);
        $this->assertSame('Tanyakan PO', $changes['follow_up_note']['before']);
        $this->assertNull($changes['follow_up_note']['after']);
    }

    public function test_legacy_pic_account_is_used_until_a_manual_name_is_given(): void
    {
        $pic = User::factory()->create(['name' => 'PIC Lama']);
        $task = Task::factory()->for($this->user)->create(['title' => 'Rekonsiliasi', 'assigned_user_id' => $pic->id]);
        $this->assertSame('execute', $task->fresh()->work_type);
        $this->assertSame('PIC Lama', $task->picName());

        $this->put(route('tasks.update', $task), ['title' => $task->title, 'assignee' => 'Toko Mitra'])->assertRedirect();

        $this->assertSame('Toko Mitra', $task->fresh()->picName());
        $this->assertNull($task->fresh()->assigned_user_id);
    }

    public function test_an_explicit_status_choice_schedules_follow_up_without_a_second_submission(): void
    {
        $this->post('/tasks', [
            'title' => 'Tanya dokumen', 'status_change' => 'waiting', 'follow_up_date' => '2026-12-04',
        ])->assertRedirect();
        $task = Task::sole();
        $this->assertSame('waiting', $task->status);
        $this->assertSame([$task->id], $this->get('/tasks?view=today')->assertOk()->viewData('followUpTasks')->modelKeys());

        $this->put(route('tasks.update', $task), ['title' => $task->title, 'status_change' => ''])->assertRedirect();
        $this->assertSame('waiting', $task->fresh()->status);
        $this->put(route('tasks.update', $task), ['title' => $task->title, 'status_change' => 'done'])->assertRedirect();
        $this->assertTrue($task->fresh()->is_completed);
    }

    public function test_invalid_planning_fields_cannot_create_a_task(): void
    {
        $this->post('/tasks', [
            'title' => 'Catatan', 'work_type' => 'project', 'follow_up_date' => 'bukan tanggal',
            'follow_up_note' => str_repeat('x', 1001), 'assignee' => str_repeat('x', 121), 'status_change' => 'unknown',
        ])->assertSessionHasErrors(['work_type', 'follow_up_date', 'follow_up_note', 'assignee', 'status_change']);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_pic_name_filter_matches_the_effective_name_only_and_supersedes_legacy_pic(): void
    {
        $pic = User::factory()->create(['name' => 'Agen']);
        $fallback = Task::factory()->for($this->user)->create(['title' => 'A', 'assigned_user_id' => $pic->id]);
        $manual = Task::factory()->for($this->user)->create(['title' => 'B', 'assignee' => 'Agen']);
        $reassigned = Task::factory()->for($this->user)->create(['title' => 'C', 'assigned_user_id' => $pic->id, 'assignee' => 'Mitra']);
        Task::factory()->create(['title' => 'Privat', 'assignee' => 'Nama privat']);

        $response = $this->get('/tasks?pic_name=Agen&pic='.$pic->id)->assertOk();
        $this->assertEqualsCanonicalizing([$fallback->id, $manual->id], $response->viewData('tasks')->getCollection()->modelKeys());
        $this->assertSame(['pic_name' => 'Agen'], $response->viewData('filterQuery'));
        $this->assertEqualsCanonicalizing(['Agen', 'Mitra'], $response->viewData('picNames')->all());
        $legacy = $this->get('/tasks?pic='.$pic->id)->assertOk();
        $this->assertEqualsCanonicalizing([$fallback->id, $reassigned->id], $legacy->viewData('tasks')->getCollection()->modelKeys());
    }

    public function test_existing_tasks_can_be_filtered_by_each_pic_name(): void
    {
        $project = Project::factory()->for($this->user)->create();
        $tasks = Task::factory()->for($this->user)->for($project)->count(4)->sequence(
            ['title' => 'Persiapan', 'assignee' => 'Iqbal dan Asman'],
            ['title' => 'Verifikasi', 'assignee' => 'Naufal, Bima, dan IQBAL'],
            ['title' => 'Koordinasi', 'assignee' => 'Iqbal dan tim terkait'],
            ['title' => 'Uji tambahan', 'assignee' => 'Iqbaludin'],
        )->create();
        Task::factory()->for($this->user)->create(['title' => 'Di luar proyek', 'assignee' => 'Putri']);

        $url = ['project' => $project->id, 'layout' => 'board'];
        $response = $this->get(route('tasks.index', $url + ['pic_name' => 'iqbal']))->assertOk();

        $this->assertEqualsCanonicalizing(
            ['asman', 'bima', 'iqbal', 'iqbaludin', 'naufal'],
            $response->viewData('picNames')->map(fn (string $name): string => mb_strtolower($name))->all(),
        );
        $this->assertEqualsCanonicalizing($tasks->take(3)->modelKeys(), $response->viewData('tasks')->getCollection()->modelKeys());

        $byAsman = $this->get(route('tasks.index', $url + ['pic_name' => 'Asman']))->assertOk();
        $this->assertSame([$tasks[0]->id], $byAsman->viewData('tasks')->getCollection()->modelKeys());
        $this->assertSame('Iqbal dan Asman', $tasks[0]->fresh()->assignee);
    }

    public function test_creating_and_editing_tasks_normalizes_each_pic_name(): void
    {
        $this->post(route('tasks.store'), [
            'title' => 'Siapkan demo',
            'assignee' => 'Iqbal dan Asman, dan IQBAL',
        ])->assertSessionHasNoErrors();

        $task = Task::sole();
        $this->assertSame('Iqbal, Asman', $task->picName());

        $this->put(route('tasks.update', $task), [
            'title' => $task->title,
            'assignee' => 'Putri & Maya; Putri',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Putri, Maya', $task->fresh()->picName());
        $this->assertEqualsCanonicalizing(
            ['Putri', 'Maya'],
            $this->get(route('tasks.index'))->assertOk()->viewData('picNames')->all(),
        );
    }

    public function test_todays_follow_up_and_bulk_archive_respect_the_selected_pic_name(): void
    {
        $followUp = Task::factory()->for($this->user)->create([
            'title' => 'Tunggu hasil',
            'status' => 'waiting',
            'follow_up_date' => '2026-12-04',
            'assignee' => 'Iqbal dan Asman',
        ]);
        Task::factory()->for($this->user)->create([
            'title' => 'Tunggu vendor lain',
            'status' => 'waiting',
            'follow_up_date' => '2026-12-04',
            'assignee' => 'Maya',
        ]);
        $completed = Task::factory()->for($this->user)->create([
            'title' => 'Sudah ditinjau', 'status' => 'done', 'assignee' => 'Asman, Iqbal',
        ]);
        $unmatched = Task::factory()->for($this->user)->create([
            'title' => 'Selesai di tugas lain', 'status' => 'done', 'assignee' => 'Iqbaludin',
        ]);

        $today = $this->get(route('tasks.index', ['view' => 'today', 'pic_name' => 'Iqbal']))->assertOk();
        $this->assertSame([$followUp->id], $today->viewData('followUpTasks')->modelKeys());

        $this->delete(route('tasks.clear', ['pic_name' => 'Iqbal']))->assertRedirect();
        $this->assertNotNull($completed->fresh()->archived_at);
        $this->assertNull($unmatched->fresh()->archived_at);
    }

    public function test_personal_panels_use_jakarta_and_only_show_the_admins_own_tasks(): void
    {
        $this->user->assignRole('superadmin');
        $own = Task::factory()->for($this->user)->create(['title' => 'Tunggu', 'status' => 'waiting', 'follow_up_date' => '2026-12-04']);
        Task::factory()->create(['title' => 'Putuskan', 'assigned_user_id' => $this->user->id, 'work_type' => 'decision']);
        $decision = Task::factory()->for($this->user)->create(['title' => 'Keputusan pribadi', 'work_type' => 'decision']);
        Task::factory()->for($this->user)->create(['title' => 'Selesai', 'work_type' => 'decision', 'status' => 'done']);
        Task::factory()->for($this->user)->create(['title' => 'Besok', 'status' => 'waiting', 'follow_up_date' => '2026-12-05']);
        Task::factory()->create(['title' => 'Tim lain', 'work_type' => 'decision', 'status' => 'waiting', 'follow_up_date' => '2026-12-03']);

        $today = $this->get('/tasks?view=today')->assertOk();
        $this->assertSame([$own->id], $today->viewData('followUpTasks')->modelKeys());
        $this->assertSame([$decision->id], $today->viewData('decisionTasks')->modelKeys());
        $all = $this->get('/tasks')->assertOk();
        $this->assertTrue($all->viewData('followUpTasks')->isEmpty());
        $this->assertTrue($all->viewData('decisionTasks')->isEmpty());
    }

    public function test_empty_agenda_has_one_summary_and_a_populated_category_replaces_it(): void
    {
        $this->get('/tasks?view=today')->assertOk()
            ->assertSee('Tidak ada yang perlu ditindaklanjuti hari ini.')
            ->assertDontSee('id="today-overdue"', false)
            ->assertDontSee('id="today-follow-up"', false)
            ->assertDontSee('id="today-decisions"', false);

        Task::factory()->for($this->user)->create(['title' => 'Setujui desain', 'work_type' => 'decision']);

        $this->get('/tasks?view=today', ['X-Partial' => '1'])->assertOk()
            ->assertSee('id="today-decisions"', false)
            ->assertDontSee('Tidak ada yang perlu ditindaklanjuti hari ini.')
            ->assertDontSee('id="today-follow-up"', false);
    }

    public function test_today_links_to_quick_entry_and_discloses_overdue_tasks_without_closing_focus(): void
    {
        Task::factory()->for($this->user)->create(['title' => 'Kirim notula', 'due_date' => '2026-12-01']);

        $page = $this->get('/tasks?view=today')->assertOk();
        $document = HTMLDocument::createFromString($page->getContent(), LIBXML_NOERROR);

        $this->assertNotNull($document->querySelector('header a[href="#quick-task-title"]'));
        $this->assertNotNull($document->querySelector('form[data-quick-add] input#quick-task-title[name="title"]'));
        $this->assertNull($document->querySelector('details #today-focus'));
        $overdue = $document->querySelector('details[data-agenda-disclosure="overdue"]');
        $this->assertStringContainsString('Terlambat', $overdue->querySelector('summary')->textContent);
        $this->assertStringContainsString('3 hari', $overdue->querySelector('summary')->textContent);
        $this->assertStringContainsString('Kirim notula', $overdue->querySelector('ul')->textContent);
    }

    public function test_inline_focus_picker_orders_open_tasks_by_deadline_and_searches_within_project_and_pic(): void
    {
        $project = Project::factory()->for($this->user)->create();
        $eligible = Task::factory()->for($this->user)->for($project)->count(4)->sequence(
            ['title' => 'Riset tanpa tanggal', 'due_date' => null],
            ['title' => 'Laporan besok', 'due_date' => '2026-12-05'],
            ['title' => 'Laporan hari ini', 'due_date' => '2026-12-04'],
            ['title' => 'Laporan terlambat', 'due_date' => '2026-12-03'],
        )->create(['assignee' => 'Eva']);
        Task::factory()->for($this->user)->for($project)->create(['title' => 'Selesai', 'assignee' => 'Eva', 'status' => 'done']);
        Task::factory()->for($this->user)->for($project)->create(['title' => 'Arsip', 'assignee' => 'Eva', 'archived_at' => now()]);
        Task::factory()->for($this->user)->for($project)->create(['title' => 'Milik Ari', 'assignee' => 'Ari']);
        Task::factory()->for($this->user)->create(['title' => 'Proyek lain', 'assignee' => 'Eva']);
        $focused = Task::factory()->for($this->user)->for($project)->create(['title' => 'Sudah fokus', 'assignee' => 'Eva']);
        $this->patch(route('tasks.focus', $focused), ['focused' => true])->assertRedirect();
        $query = ['view' => 'today', 'pick_focus' => 1, 'project' => $project->id, 'pic_name' => 'Eva'];

        $page = $this->get(route('tasks.index', $query))->assertOk()->assertSee('1/3');
        $this->assertSame([$eligible[3]->id, $eligible[2]->id, $eligible[1]->id, $eligible[0]->id], $page->viewData('focusOptions')->getCollection()->modelKeys());

        $result = $this->get(route('tasks.index', $query + ['focus_search' => 'besok']), ['X-Partial' => '1'])->assertOk();
        $this->assertSame([$eligible[1]->id], $result->viewData('focusOptions')->getCollection()->modelKeys());
        $this->patch(route('tasks.focus', $eligible[1]), ['focused' => true])->assertRedirect();
        $this->get(route('tasks.index', $query), ['X-Partial' => '1'])->assertOk()->assertSee('2/3');
    }

    public function test_focus_is_idempotent_and_limited_per_user_and_jakarta_day(): void
    {
        $tasks = Task::factory()->for($this->user)->count(4)->sequence(
            ['title' => 'A'], ['title' => 'B'], ['title' => 'C'], ['title' => 'D']
        )->create();
        foreach ($tasks->take(3) as $task) {
            $this->patch("/tasks/{$task->id}/focus", ['focused' => true])->assertRedirect();
        }
        $this->patch("/tasks/{$tasks[0]->id}/focus", ['focused' => 1])->assertSessionHasNoErrors();
        $this->patchJson("/tasks/{$tasks[3]->id}/focus", ['focused' => true])->assertUnprocessable()->assertJsonValidationErrors('focused');
        $this->patch("/tasks/{$tasks[0]->id}/status", ['status' => 'done'])->assertRedirect();
        $today = $this->get('/tasks?view=today')->assertOk();
        $this->assertEqualsCanonicalizing($tasks->take(3)->modelKeys(), $today->viewData('focusTasks')->modelKeys());
        $this->get('/tasks?view=today&pic_name=Eva&pick_focus=1')->assertOk()
            ->assertSee('3/3')
            ->assertSee('3 fokus di luar filter ini')
            ->assertDontSee('Cari tugas fokus')
            ->assertDontSee('Pilih tugas fokus');
        $all = $this->get('/tasks')->assertOk();
        $this->assertTrue($all->viewData('focusTasks')->isEmpty());
        $this->assertEqualsCanonicalizing($tasks->take(3)->modelKeys(), $all->viewData('focusedTaskIds'));

        $this->travelTo(CarbonImmutable::parse('2026-12-04 17:00:00 UTC'));
        $this->get('/tasks')->assertViewHas('focusedTaskIds', []);
        $this->patch("/tasks/{$tasks[3]->id}/focus", ['focused' => true])->assertSessionHasNoErrors();
        $this->get('/tasks')->assertViewHas('focusedTaskIds', [$tasks[3]->id]);
        $this->patch("/tasks/{$tasks[3]->id}/focus", ['focused' => false])->assertRedirect();
        $this->patch("/tasks/{$tasks[3]->id}/focus", ['focused' => false])->assertSessionHasNoErrors();
        $this->get('/tasks')->assertViewHas('focusedTaskIds', []);
    }

    public function test_archiving_releases_focus_slots_without_reviving_a_fourth_focus(): void
    {
        $other = User::factory()->create()->assignRole('user');
        $assigned = Task::factory()->for($other)->create(['title' => 'Penugasan', 'assigned_user_id' => $this->user->id]);
        $own = Task::factory()->for($this->user)->count(4)->sequence(
            ['title' => 'A'], ['title' => 'B'], ['title' => 'C'], ['title' => 'D']
        )->create();
        $this->patch("/tasks/{$assigned->id}/focus", ['focused' => true])->assertForbidden();
        foreach ($own->take(3) as $task) {
            $this->patch("/tasks/{$task->id}/focus", ['focused' => true])->assertSessionHasNoErrors();
        }
        $this->delete(route('tasks.destroy', $own[0]))->assertRedirect();
        $this->actingAs($other)->get('/tasks')->assertViewHas('focusedTaskIds', []);
        $this->actingAs($this->user);
        $this->patch("/tasks/{$own[0]->id}/focus", ['focused' => true])->assertNotFound();
        $this->patchJson("/tasks/{$own[1]->id}/focus", [])->assertUnprocessable()->assertJsonValidationErrors('focused');
        $this->patch("/tasks/{$own[2]->id}/focus", ['focused' => true])->assertSessionHasNoErrors();
        $this->patch("/tasks/{$own[3]->id}/focus", ['focused' => true])->assertSessionHasNoErrors();
        $this->patch(route('tasks.restore', $own[0]))->assertRedirect();

        $focus = $this->get('/tasks?view=today')->assertOk()->viewData('focusTasks');
        $this->assertEqualsCanonicalizing([$own[1]->id, $own[2]->id, $own[3]->id], $focus->modelKeys());
    }
}
