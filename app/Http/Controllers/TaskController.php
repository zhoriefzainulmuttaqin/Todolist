<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use App\Support\DailyTaskFocus;
use App\Support\TaskLifecycle;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $scope = $this->agendaScope($user, $display);
        $filtered = $this->completionScope(clone $scope, $display['filter']);
        $taskQuery = (clone $filtered)->with(['user', 'assignedUser'])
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

        $visible = Task::visibleTo($user)->active();
        $legacyPic = $display['pic'];
        $data = $display + $this->personalPanels($user, $display, $focusedIds) + [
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
                ? $this->archivableScope($filtered, $user, $display)->count()
                : 0,
            'picNames' => (clone $visible)->leftJoin('users as pic_accounts', 'pic_accounts.id', '=', 'tasks.assigned_user_id')
                ->selectRaw("coalesce(nullif(tasks.assignee, ''), pic_accounts.name) as pic_name")
                ->distinct()->orderBy('pic_name')->pluck('pic_name')->reject(fn ($name): bool => $name === null)->values(),
            'picOptions' => $legacyPic === null ? new Collection : User::query()->whereKey($legacyPic)
                ->whereIn('id', $visible->select('assigned_user_id'))->get(['id', 'name']),
        ];

        return $request->header('X-Partial')
            ? view('tasks._list', $data)
            : view('tasks.index', $data);
    }

    private function personalPanels(User $user, array $display, array $focusedIds): array
    {
        if ($display['agenda'] !== 'today') {
            return ['focusTasks' => new Collection, 'followUpTasks' => new Collection, 'decisionTasks' => new Collection];
        }

        $scope = Task::inWorkload($user)->active()->with(['user', 'assignedUser']);
        $focusRows = Task::visibleTo($user)->active()->with(['user', 'assignedUser'])->whereKey($focusedIds)->get();

        return [
            'focusTasks' => $focusRows->sortBy(fn (Task $task): int => array_search($task->id, $focusedIds, true))->values(),
            'followUpTasks' => (clone $scope)->where('status', Task::STATUS_WAITING)
                ->where('follow_up_date', '<', $display['today']->addDay()->toDateString())
                ->orderBy('follow_up_date')->orderBy('id')->get(),
            'decisionTasks' => $scope->where('work_type', 'decision')->where('is_completed', false)
                ->orderByRaw('case when due_date is null then 1 else 0 end')->orderBy('due_date')->orderBy('id')->get(),
        ];
    }

    public function signature(Request $request, DailyTaskFocus $focus): JsonResponse
    {
        $scope = Task::visibleTo($request->user())->active();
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

    public function store(Request $request, TaskLifecycle $lifecycle): RedirectResponse
    {
        $lifecycle->create($request->user(), $this->validated($request));

        return back()->with('status', 'Tugas ditambahkan.');
    }

    public function edit(Request $request, Task $task): View
    {
        Gate::authorize('update', $task);

        return view('tasks.edit', [
            'task' => $task,
            'returnQuery' => $this->returnQuery($request),
            'returnUrl' => $this->taskReturnUrl($request, $task),
        ]);
    }

    public function update(Request $request, Task $task, TaskLifecycle $lifecycle): RedirectResponse
    {
        Gate::authorize('update', $task);
        $lifecycle->update($request->user(), $task, $this->validated($request, $task));

        return redirect($this->taskReturnUrl($request, $task))->with('status', 'Tugas diperbarui.');
    }

    public function toggle(Request $request, Task $task, TaskLifecycle $lifecycle): RedirectResponse
    {
        Gate::authorize('updateStatus', $task);
        $data = $request->validate(['status' => ['sometimes', 'required', Rule::in(Task::STATUSES)]]);
        if (isset($data['status'])) {
            $lifecycle->changeStatus($request->user(), $task, $data['status']);
        } else {
            $lifecycle->toggle($request->user(), $task);
        }

        return back();
    }

    public function status(Request $request, Task $task, TaskLifecycle $lifecycle): RedirectResponse
    {
        Gate::authorize('updateStatus', $task);
        $data = $request->validate(['status' => ['required', Rule::in(Task::STATUSES)]]);
        $lifecycle->changeStatus($request->user(), $task, $data['status']);

        return redirect($this->taskReturnUrl($request, $task))->with('status', 'Status tugas diperbarui.');
    }

    public function focus(Request $request, Task $task, DailyTaskFocus $focus): RedirectResponse
    {
        $request->validate(['focused' => ['required', 'boolean']]);
        $focused = $request->boolean('focused');
        $focus->set($request->user(), $task, now('Asia/Jakarta')->toDateString(), $focused);

        return back()->with('status', $focused ? 'Ditambahkan ke fokus hari ini.' : 'Dilepas dari fokus hari ini.');
    }

    public function destroy(Request $request, Task $task, TaskLifecycle $lifecycle): RedirectResponse
    {
        Gate::authorize('delete', $task);
        $lifecycle->archive($request->user(), $task);

        return back()->with('status', 'Tugas diarsipkan.');
    }

    public function clearCompleted(Request $request, TaskLifecycle $lifecycle): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->can('tasks.delete'), 403);
        $display = $this->displayOptions($request);
        $filtered = $this->completionScope($this->agendaScope($user, $display), $display['filter']);
        $scope = $this->archivableScope($filtered, $user, $display);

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
        $scope = Task::query()->whereNotNull('archived_at');
        $this->ownedOrManaged($scope, $user);

        return view('tasks.archive', [
            'tasks' => $scope->with(['user', 'assignedUser'])->latest('archived_at')->latest('id')->paginate(30),
        ]);
    }

    public function restore(Request $request, Task $task, TaskLifecycle $lifecycle): RedirectResponse
    {
        Gate::authorize('restore', $task);
        $lifecycle->restore($request->user(), $task);

        return redirect()->route('tasks.archive')->with('status', 'Tugas dipulihkan ke daftar tugas.');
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

    private function agendaScope(User $user, array $display): Builder
    {
        $agendaDate = $display['agendaDate'];
        $scope = Task::visibleTo($user)->active();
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

        if ($display['picName'] !== null) {
            $picName = $display['picName'];
            $scope->where(fn (Builder $query) => $query->where('assignee', $picName)
                ->orWhere(fn (Builder $account) => $account->where(fn (Builder $manual) => $manual->whereNull('assignee')->orWhere('assignee', ''))
                    ->whereHas('assignedUser', fn (Builder $pic) => $pic->where('name', $picName))));
        } elseif ($display['pic'] !== null) {
            $scope->where('assigned_user_id', $display['pic']);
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

    private function completionScope(Builder $scope, string $filter): Builder
    {
        return match ($filter) {
            'active' => $scope->where('is_completed', false),
            'completed' => $scope->where('is_completed', true),
            default => $scope,
        };
    }

    private function archivableScope(Builder $filtered, User $user, array $display): Builder
    {
        $scope = (clone $filtered)->where('is_completed', true)->when($display['month'], fn (Builder $query) => $query->whereNotNull('due_date'));

        return $this->ownedOrManaged($scope, $user);
    }

    private function ownedOrManaged(Builder $scope, User $user): Builder
    {
        return $scope->when(! $user->can('tasks.view-all'), fn (Builder $query) => $query->where('user_id', $user->id));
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
        $picName = is_string($name) && mb_strlen(trim($name)) <= 255 ? trim($name) : '';

        return array_filter([
            'filter' => in_array($filter, ['active', 'completed'], true) ? $filter : null,
            'q' => is_string($search) ? trim($search) : null,
            'pic' => $pic === false || $picName !== '' ? null : $pic,
            'pic_name' => $picName,
        ], fn ($value) => $value !== null && $value !== '');
    }

    private function validated(Request $request, ?Task $task = null): array
    {
        $pic = Rule::exists('users', 'id')->where(fn ($query) => $query->where(fn ($active) => $active
            ->where('is_active', true)
            ->when($task?->assigned_user_id, fn ($current) => $current->orWhere('id', $task->assigned_user_id))));
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'priority' => ['nullable', Rule::in(Task::PRIORITIES)],
            'category' => ['nullable', 'string', 'max:50'],
            'due_date' => ['nullable', 'date'],
            'work_type' => ['sometimes', 'required', Rule::in(array_keys(Task::WORK_TYPE_LABELS))],
            'status_change' => ['sometimes', 'nullable', Rule::in(Task::STATUSES)],
            'follow_up_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'follow_up_note' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'assignee' => ['nullable', 'string', 'max:120'],
            'assigned_user_id' => ['sometimes', 'nullable', 'integer', $pic],
        ]);
        if (isset($data['status_change'])) {
            $data['status'] = $data['status_change'];
        }
        unset($data['status_change']);
        $data['priority'] ??= 'medium';

        return $data;
    }
}
