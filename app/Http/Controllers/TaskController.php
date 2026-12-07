<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use App\Support\DailyTaskFocus;
use App\Support\TaskLifecycle;
use App\Support\TaskPicNames;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request, DailyTaskFocus $focus): View
    {
        $user = $request->user();
        $display = $this->displayOptions($request);
        $focusedIds = $focus->visibleIds($user, $display['today']->toDateString());
        $visible = $this->activeTasks($user, $display['project']);
        $picLabels = $this->picLabels($visible);
        $picScope = $this->filterByPic(clone $visible, $display, $picLabels);
        $scope = $this->agendaScope(clone $picScope, $display);
        $filtered = $this->completionScope(clone $scope, $display['filter']);
        $taskQuery = (clone $filtered)->with(['assignedUser', 'project'])
            ->when(in_array($display['agenda'], ['today', 'upcoming'], true), fn (Builder $query) => $query->orderBy('due_date'))
            ->orderBy('is_completed')
            ->orderByRaw("case priority when 'high' then 0 when 'medium' then 1 else 2 end")
            ->orderBy('due_date')
            ->latest('id');

        $month = $display['month'];
        $tasks = $month
            ? (clone $taskQuery)->whereNotNull('due_date')->get()
            : $taskQuery->paginate(30)->withQueryString();
        $unscheduledCount = $month ? (clone $filtered)->whereNull('due_date')->count() : 0;

        $total = $scope->count();
        $done = (clone $scope)->where('is_completed', true)->count();
        $groups = $month
            ? $tasks->groupBy(fn (Task $task) => $task->due_date->toDateString())
            : $tasks->getCollection()->groupBy(fn (Task $task): string => match ($display['agenda']) {
                'upcoming' => $task->due_date->toDateString(),
                'today' => $task->due_date->toDateString() < $display['agendaDate'] ? 'overdue' : $display['agendaDate'],
                default => '',
            });

        $legacyPic = $display['pic'];
        $data = $display + $this->personalPanels($request, $picScope, $display, $focusedIds) + [
            'focusedTaskIds' => $focusedIds,
            'tasks' => $tasks,
            'groups' => $groups,
            'unscheduledCount' => $unscheduledCount,
            'counts' => ['all' => $total, 'active' => $total - $done, 'completed' => $done],
            'progress' => $total ? (int) round($done / $total * 100) : 0,
            'boardCounts' => $display['layout'] === 'board'
                ? (clone $filtered)->select('status')->selectRaw('count(*) as total')->groupBy('status')->pluck('total', 'status')
                : collect(),
            'archiveCount' => $user->can('tasks.delete')
                ? $this->archivableScope($filtered, $display)->count()
                : 0,
            'picNames' => $picLabels->pluck('names')->collapse()
                ->unique(TaskPicNames::key(...))->sortBy(TaskPicNames::key(...))->values(),
            'picOptions' => $legacyPic === null ? new Collection : User::query()->whereKey($legacyPic)
                ->whereIn('id', $visible->select('assigned_user_id'))->get(['id', 'name']),
        ];

        return $request->header('X-Partial')
            ? view('tasks._workspace', $data)
            : view('tasks.index', $data);
    }

    private function personalPanels(Request $request, Builder $scope, array $display, array $focusedIds): array
    {
        if ($display['agenda'] !== 'today') {
            return [
                'focusTasks' => new Collection,
                'overdueTasks' => new Collection,
                'overdueCount' => 0,
                'followUpTasks' => new Collection,
                'decisionTasks' => new Collection,
            ];
        }

        $scope->with(['assignedUser', 'project']);
        $focusRows = (clone $scope)->whereKey($focusedIds)->get();
        $overdue = (clone $scope)->where('is_completed', false)->where('due_date', '<', $display['agendaDate']);
        $focusOptions = null;
        $search = $request->query('focus_search');
        $focusSearch = is_string($search) ? mb_substr(trim($search), 0, 255) : '';
        if (count($focusedIds) < 3 && $request->boolean('pick_focus')) {
            $focusOptions = (clone $scope)->withoutEagerLoads()->where('is_completed', false)->whereNotIn('id', $focusedIds)
                ->when($focusSearch !== '', fn (Builder $query) => $query->where('title', 'like', '%'.$focusSearch.'%'))
                ->orderByRaw('case when due_date is null then 1 else 0 end')->orderBy('due_date')->orderBy('title')->orderBy('id')
                ->simplePaginate(8, ['id', 'title', 'due_date', 'is_completed'], 'focus_page')->withQueryString()->fragment('focus-picker');
        }

        return [
            'focusTasks' => $focusRows->sortBy(fn (Task $task): int => array_search($task->id, $focusedIds, true))->values(),
            'focusOptions' => $focusOptions,
            'focusSearch' => $focusSearch,
            'overdueCount' => $overdue->count(),
            'overdueTasks' => $overdue->orderBy('due_date')->orderBy('id')->limit(3)->get(),
            'followUpTasks' => (clone $scope)->where('status', Task::STATUS_WAITING)
                ->where('follow_up_date', '<', $display['today']->addDay()->toDateString())
                ->orderBy('follow_up_date')->orderBy('id')->get(),
            'decisionTasks' => $scope->where('work_type', 'decision')->where('is_completed', false)
                ->orderByRaw('case when due_date is null then 1 else 0 end')->orderBy('due_date')->orderBy('id')->get(),
        ];
    }

    public function signature(Request $request, DailyTaskFocus $focus): JsonResponse
    {
        $scope = $this->activeTasks($request->user(), $this->selectedProject($request));
        $stats = (clone $scope)->toBase()->selectRaw(
            "count(*) as total, max(updated_at) as latest, max(id) as last_id, sum(case when source = 'ai' then 1 else 0 end) as ai"
        )->first();
        $lastActivity = TaskActivity::query()->whereIn('task_id', $scope->select('id'))->max('id');
        $day = now('Asia/Jakarta')->toDateString();
        $focusedIds = $focus->visibleIds($request->user(), $day);

        return response()->json([
            'sig' => md5(implode('|', [$stats->total, $stats->latest, $stats->last_id, $lastActivity, $day, ...$focusedIds])),
            'ai' => (int) $stats->ai,
        ]);
    }

    public function store(Request $request, TaskLifecycle $lifecycle): RedirectResponse|Response
    {
        $lifecycle->create($request->user(), $this->validated($request));

        return $request->expectsJson() ? response()->noContent() : back()->with('status', 'Tugas ditambahkan.');
    }

    public function show(Request $request, Task $task): Response
    {
        Gate::authorize('view', $task);
        $task->load(['project', 'assignedUser']);

        $fromArchive = $request->query('from') === 'archive';
        $template = $request->header('X-Task-Detail') === '1' ? 'tasks._detail' : 'tasks.show';

        return response()->view($template, [
            'task' => $task,
            'returnQuery' => $fromArchive ? ['from' => 'archive'] : $this->returnQuery($request),
            'returnUrl' => $fromArchive ? route('tasks.archive') : $this->taskReturnUrl($request, $task),
        ], headers: ['Cache-Control' => 'private, no-store']);
    }

    public function edit(Request $request, Task $task): View
    {
        Gate::authorize('update', $task);

        return view('tasks.edit', [
            'task' => $task,
            'projects' => $request->user()->projects()->orderBy('name')->get(),
            'returnQuery' => $this->returnQuery($request),
            'returnUrl' => $this->taskReturnUrl($request, $task),
        ]);
    }

    public function update(Request $request, Task $task, TaskLifecycle $lifecycle): RedirectResponse
    {
        Gate::authorize('update', $task);
        $lifecycle->update($request->user(), $task, $this->validated($request));

        return redirect($this->taskReturnUrl($request, $task))->with('status', 'Tugas diperbarui.');
    }

    public function toggle(Request $request, Task $task, TaskLifecycle $lifecycle): RedirectResponse|JsonResponse|Response
    {
        Gate::authorize('updateStatus', $task);
        $data = $request->validate(['status' => ['sometimes', 'required', Rule::in(Task::STATUSES)]]);
        if (($data['status'] ?? null) === Task::STATUS_DONE) {
            $feedback = DB::transaction(function () use ($request, $task, $lifecycle): ?array {
                $completed = $lifecycle->changeStatus($request->user(), $task, Task::STATUS_DONE);
                if (! $completed->wasChanged('status')) {
                    return null;
                }

                return [
                    'taskId' => $completed->id,
                    'title' => $completed->title,
                    'hasEvidence' => filled($completed->evidence_url),
                    'completionId' => $completed->activities()->max('id'),
                ];
            }, attempts: 3);

            if ($request->expectsJson()) {
                return response()->json(['feedback_html' => $feedback ? view('tasks._completion_feedback', $feedback)->render() : null]);
            }

            return back()->with('completion_feedback', $feedback);
        }

        if (isset($data['status'])) {
            $lifecycle->changeStatus($request->user(), $task, $data['status']);
        } else {
            $lifecycle->toggle($request->user(), $task);
        }

        return $request->expectsJson() ? response()->noContent() : back();
    }

    public function undoCompletion(Request $request, Task $task, int $activity, TaskLifecycle $lifecycle): RedirectResponse|Response
    {
        Gate::authorize('updateStatus', $task);
        $lifecycle->undoCompletion($request->user(), $task, $activity);

        return $request->expectsJson() ? response()->noContent() : back()->with('status', 'Penyelesaian diurungkan.');
    }

    public function storeEvidence(Request $request, Task $task, TaskLifecycle $lifecycle): RedirectResponse|Response
    {
        Gate::authorize('update', $task);
        $data = $request->validate(['evidence_url' => ['required', 'url:http,https', 'max:2048']]);
        $lifecycle->attachEvidence($request->user(), $task, $data['evidence_url']);

        return $request->expectsJson() ? response()->noContent() : back()->with('status', 'Bukti ditambahkan.');
    }

    public function status(Request $request, Task $task, TaskLifecycle $lifecycle): RedirectResponse|Response
    {
        Gate::authorize('updateStatus', $task);
        $data = $request->validate(['status' => ['required', Rule::in(Task::STATUSES)]]);
        $lifecycle->changeStatus($request->user(), $task, $data['status']);

        return $request->expectsJson()
            ? response()->noContent()
            : redirect($this->taskReturnUrl($request, $task))->with('status', 'Status tugas diperbarui.');
    }

    public function focus(Request $request, Task $task, DailyTaskFocus $focus): RedirectResponse|Response
    {
        $request->validate(['focused' => ['required', 'boolean']]);
        $focused = $request->boolean('focused');
        $focus->set($request->user(), $task, now('Asia/Jakarta')->toDateString(), $focused);

        return $request->expectsJson()
            ? response()->noContent()
            : back()->with('status', $focused ? 'Ditambahkan ke fokus hari ini.' : 'Dilepas dari fokus hari ini.');
    }

    public function destroy(Request $request, Task $task, TaskLifecycle $lifecycle): RedirectResponse|Response
    {
        Gate::authorize('delete', $task);
        $lifecycle->archive($request->user(), $task);

        return $request->expectsJson() ? response()->noContent() : back()->with('status', 'Tugas diarsipkan.');
    }

    public function clearCompleted(Request $request, TaskLifecycle $lifecycle): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->can('tasks.delete'), 403);
        $display = $this->displayOptions($request);
        $visible = $this->activeTasks($user, $display['project']);
        $scope = $this->agendaScope($this->filterByPic($visible, $display), $display);
        $filtered = $this->completionScope($scope, $display['filter']);
        $scope = $this->archivableScope($filtered, $display);

        $count = DB::transaction(function () use ($scope, $lifecycle, $user): int {
            $count = 0;
            (clone $scope)->lockForUpdate()->eachById(function (Task $task) use ($lifecycle, $user, &$count): void {
                $lifecycle->archive($user, $task);
                $count++;
            });

            return $count;
        }, attempts: 3);

        return redirect()->route('tasks.index', $display['displayQuery'] + $display['filterQuery'])
            ->with('status', $count > 0 ? "$count tugas selesai diarsipkan." : 'Tidak ada tugas selesai dalam tampilan ini.');
    }

    public function archive(Request $request): View
    {
        $user = $request->user();
        $scope = Task::inWorkload($user)->whereNotNull('archived_at');

        return view('tasks.archive', [
            'tasks' => $scope->with('assignedUser')->latest('archived_at')->latest('id')->paginate(30),
        ]);
    }

    public function restore(Request $request, Task $task, TaskLifecycle $lifecycle): RedirectResponse
    {
        Gate::authorize('restore', $task);
        $lifecycle->restore($request->user(), $task);

        return redirect()->route('tasks.archive')->with('status', 'Tugas dipulihkan ke daftar tugas.');
    }

    public function reschedule(Request $request, Task $task, TaskLifecycle $lifecycle): Response|RedirectResponse
    {
        Gate::authorize('update', $task);
        $today = now('Asia/Jakarta')->toDateString();
        $data = $request->validate([
            'due_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
        ], [
            'due_date.required' => 'Pilih tenggat baru.',
            'due_date.date_format' => 'Masukkan tanggal yang valid.',
            'due_date.after_or_equal' => 'Pilih hari ini atau tanggal setelahnya.',
        ]);
        $lifecycle->update($request->user(), $task, $data);

        return $request->expectsJson()
            ? response()->noContent()
            : back()->with('status', 'Tenggat diperbarui.');
    }

    public function history(Request $request, Task $task): View
    {
        Gate::authorize('view', $task);

        return view('tasks.history', [
            'task' => $task,
            'activities' => $task->activities()->latest('id')->paginate(30),
            'returnUrl' => $request->query('from') === 'archive'
                ? route('tasks.archive')
                : $this->taskReturnUrl($request, $task),
        ]);
    }

    private function displayOptions(Request $request): array
    {
        $today = now('Asia/Jakarta')->toImmutable()->startOfDay();
        $agendaQuery = $this->agendaQuery($request, $today->toDateString());
        $agenda = $agendaQuery['view'] ?? 'all';
        $agendaDate = $agendaQuery['date'] ?? $today->toDateString();
        $layoutQuery = $this->layoutQuery($request);
        $layout = $layoutQuery['layout'] ?? 'list';
        $calendarMonth = $layout === 'calendar'
            ? ($layoutQuery['month'] ?? match ($agenda) {
                'date' => substr($agendaDate, 0, 7),
                'upcoming' => $today->addDay()->format('Y-m'),
                default => $today->format('Y-m'),
            })
            : null;
        $month = $calendarMonth === null ? null : CarbonImmutable::createFromFormat('!Y-m', $calendarMonth, 'Asia/Jakarta');
        $filterQuery = $this->filterQuery($request);

        return [
            'project' => $this->selectedProject($request),
            'agenda' => $agenda,
            'agendaDate' => $agendaDate,
            'agendaQuery' => $agendaQuery,
            'layout' => $layout,
            'layoutQuery' => $layout === 'list' ? [] : ['layout' => $layout],
            'displayQuery' => $agendaQuery + $layoutQuery + ($calendarMonth ? ['month' => $calendarMonth] : []),
            'filterQuery' => $filterQuery,
            'month' => $month,
            'today' => $today,
            'filter' => $filterQuery['filter'] ?? 'all',
            'search' => $filterQuery['q'] ?? '',
            'pic' => $filterQuery['pic'] ?? null,
            'picName' => $filterQuery['pic_name'] ?? null,
        ];
    }

    private function agendaScope(Builder $scope, array $display): Builder
    {
        $agendaDate = $display['agendaDate'];
        match ($display['agenda']) {
            'today' => $scope->where(fn (Builder $query) => $query
                ->whereDate('due_date', $agendaDate)
                ->orWhere(fn (Builder $overdue) => $overdue->whereDate('due_date', '<', $agendaDate)->where('is_completed', false))),
            'upcoming' => $scope->whereDate('due_date', '>', $agendaDate),
            'date' => $scope->whereDate('due_date', $agendaDate),
            'inbox' => $scope->whereNull('due_date'),
            default => $scope,
        };

        if ($month = $display['month']) {
            $scope->where(fn (Builder $query) => $query->whereNull('due_date')
                ->orWhere(fn (Builder $dated) => $dated
                    ->whereDate('due_date', '>=', $month->toDateString())
                    ->whereDate('due_date', '<', $month->addMonth()->toDateString())));
        }

        if ($display['search'] !== '') {
            $term = '%'.$display['search'].'%';
            $scope->where(fn (Builder $query) => $query
                ->where('title', 'like', $term)
                ->orWhere('description', 'like', $term)
                ->orWhere('assignee', 'like', $term)
                ->orWhere('stage', 'like', $term)
                ->orWhere('category', 'like', $term)
                ->orWhereHas('assignedUser', fn (Builder $pic) => $pic->where('name', 'like', $term)));
        }

        return $scope;
    }

    /** @return SupportCollection<int, array{assignee: ?string, account: ?string, names: list<string>}> */
    private function picLabels(Builder $scope): SupportCollection
    {
        return (clone $scope)->leftJoin('users as pic_accounts', 'pic_accounts.id', '=', 'tasks.assigned_user_id')
            ->selectRaw("nullif(tasks.assignee, '') as assignee")
            ->selectRaw("case when nullif(tasks.assignee, '') is null then pic_accounts.name end as account_name")
            ->distinct()->toBase()->get()
            ->map(fn (object $label): array => [
                'assignee' => $label->assignee,
                'account' => $label->account_name,
                'names' => $label->assignee !== null
                    ? TaskPicNames::split($label->assignee)
                    : ($label->account_name === null ? [] : [$label->account_name]),
            ]);
    }

    private function filterByPic(Builder $scope, array $display, ?SupportCollection $labels = null): Builder
    {
        if ($display['picName'] === null) {
            return $scope->when($display['pic'] !== null, fn (Builder $query) => $query->where('assigned_user_id', $display['pic']));
        }

        $key = TaskPicNames::key($display['picName']);
        $matches = ($labels ?? $this->picLabels($scope))->filter(
            fn (array $label): bool => in_array($key, array_map(TaskPicNames::key(...), $label['names']), true),
        );
        $assignees = $matches->pluck('assignee')->reject(fn (?string $value): bool => $value === null)->unique()->values();
        $accounts = $matches->pluck('account')->reject(fn (?string $value): bool => $value === null)->unique()->values();

        return $scope->where(fn (Builder $query) => $query->whereIn('assignee', $assignees)
            ->orWhere(fn (Builder $legacy) => $legacy
                ->where(fn (Builder $manual) => $manual->whereNull('assignee')->orWhere('assignee', ''))
                ->whereHas('assignedUser', fn (Builder $pic) => $pic->whereIn('name', $accounts))));
    }

    private function completionScope(Builder $scope, string $filter): Builder
    {
        return match ($filter) {
            'active' => $scope->where('is_completed', false),
            'completed' => $scope->where('is_completed', true),
            default => $scope,
        };
    }

    private function archivableScope(Builder $filtered, array $display): Builder
    {
        return (clone $filtered)->where('is_completed', true)
            ->when($display['month'], fn (Builder $query) => $query->whereNotNull('due_date'));
    }

    private function activeTasks(User $user, ?Project $project): Builder
    {
        return Task::inWorkload($user)->active()
            ->when($project, fn (Builder $query) => $query->where('project_id', $project->id));
    }

    private function selectedProject(Request $request): ?Project
    {
        $value = $request->query('project');
        if ($value === null || $value === '') {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        return $request->user()->projects()->findOrFail($id);
    }

    private function taskReturnUrl(Request $request, Task $task): string
    {
        $query = $this->returnQuery($request);

        return $query === [] && $task->directive_id && $task->user_id === $request->user()->id
            ? route('directives.show', $task->directive_id)
            : route('tasks.index', array_diff_key($query, ['from' => true]));
    }

    private function returnQuery(Request $request): array
    {
        return $this->agendaQuery($request, now('Asia/Jakarta')->toDateString())
            + $this->layoutQuery($request) + $this->filterQuery($request)
            + ($request->query('from') === 'tasks' ? ['from' => 'tasks'] : []);
    }

    /** @return array{view?: string, date?: string} */
    private function agendaQuery(Request $request, string $today): array
    {
        $view = $request->query('view');
        if (! in_array($view, ['today', 'upcoming', 'date', 'inbox'], true)) {
            return [];
        }

        if ($view !== 'date') {
            return ['view' => $view];
        }

        $date = $request->query('date');
        $validDate = validator(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->passes();

        return ['view' => 'date', 'date' => $validDate ? $date : $today];
    }

    /** @return array{layout?: string, month?: string} */
    private function layoutQuery(Request $request): array
    {
        $layout = $request->query('layout');
        if (! in_array($layout, ['board', 'calendar', 'table'], true)) {
            return [];
        }

        $month = $request->query('month');
        if ($layout === 'calendar' && validator(['month' => $month], ['month' => 'required|date_format:Y-m'])->passes()) {
            return ['layout' => $layout, 'month' => $month];
        }

        return ['layout' => $layout];
    }

    private function filterQuery(Request $request): array
    {
        $filter = $request->query('filter');
        $search = $request->query('q');
        $pic = filter_var($request->query('pic'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $name = $request->query('pic_name');
        $project = filter_var($request->query('project'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $picName = is_string($name) && mb_strlen(trim($name)) <= 255 ? trim($name) : '';

        return array_filter([
            'filter' => in_array($filter, ['active', 'completed'], true) ? $filter : null,
            'q' => is_string($search) ? trim($search) : null,
            'pic' => $pic === false || $picName !== '' ? null : $pic,
            'pic_name' => $picName,
            'project' => $project === false ? null : $project,
        ], fn ($value) => $value !== null && $value !== '');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'evidence_url' => ['sometimes', 'bail', 'nullable', 'string', 'max:2048', 'url:http,https'],
            'priority' => ['nullable', Rule::in(Task::PRIORITIES)],
            'category' => ['nullable', 'string', 'max:50'],
            'due_date' => ['nullable', 'date'],
            'work_type' => ['sometimes', 'required', Rule::in(array_keys(Task::WORK_TYPE_LABELS))],
            'status_change' => ['sometimes', 'nullable', Rule::in(Task::STATUSES)],
            'follow_up_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'follow_up_note' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'assignee' => ['nullable', 'string', 'max:120'],
            'assigned_user_id' => ['prohibited'],
            'project_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ], [
            'evidence_url.string' => 'Masukkan tautan bukti dengan alamat HTTP atau HTTPS yang valid.',
            'evidence_url.url' => 'Masukkan tautan bukti dengan alamat HTTP atau HTTPS yang valid.',
            'evidence_url.max' => 'Tautan bukti maksimal 2048 karakter.',
        ]);
        if (isset($data['status_change'])) {
            $data['status'] = $data['status_change'];
        }
        unset($data['status_change']);
        if (! isset($data['priority'])) {
            unset($data['priority']);
        }

        return $data;
    }
}
