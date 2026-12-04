<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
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
        $filter = in_array($request->query('filter'), ['active', 'completed'], true) ? $request->query('filter') : 'all';
        $search = $request->query('q');
        $search = is_string($search) ? trim($search) : '';

        $scope = Task::visibleTo($user);
        match ($agenda) {
            'today' => $scope->where(fn (Builder $query) => $query
                ->whereDate('due_date', $agendaDate)
                ->orWhere(fn (Builder $overdue) => $overdue->whereDate('due_date', '<', $agendaDate)->where('is_completed', false))),
            'upcoming' => $scope->whereDate('due_date', '>', $agendaDate),
            'date' => $scope->whereDate('due_date', $agendaDate),
            'inbox' => $scope->whereNull('due_date'),
            default => $scope,
        };

        $month = null;
        if ($calendarMonth !== null) {
            $month = CarbonImmutable::createFromFormat('!Y-m', $calendarMonth, 'Asia/Jakarta');
            $scope->where(fn (Builder $query) => $query->whereNull('due_date')
                ->orWhere(fn (Builder $dated) => $dated
                    ->whereDate('due_date', '>=', $month->toDateString())
                    ->whereDate('due_date', '<', $month->addMonth()->toDateString())));
        }

        $taskQuery = (clone $scope)->with('user')
            ->when($filter === 'active', fn ($q) => $q->where('is_completed', false))
            ->when($filter === 'completed', fn ($q) => $q->where('is_completed', true))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhere('assignee', 'like', "%{$search}%")
                ->orWhere('stage', 'like', "%{$search}%")
                ->orWhere('category', 'like', "%{$search}%")))
            ->when(in_array($agenda, ['today', 'upcoming'], true), fn (Builder $query) => $query->orderBy('due_date'))
            ->orderBy('is_completed')
            ->orderByRaw("case priority when 'high' then 0 when 'medium' then 1 else 2 end")
            ->orderBy('due_date')
            ->latest('id');

        $tasks = $month
            ? (clone $taskQuery)->whereNotNull('due_date')->get()
            : $taskQuery->paginate(30)->withQueryString();
        $unscheduledCount = $month
            ? (clone $taskQuery)->reorder()->whereNull('due_date')->count()
            : 0;

        $total = $scope->count();
        $done = (clone $scope)->where('is_completed', true)->count();
        $groups = $month
            ? $tasks->groupBy(fn (Task $task) => $task->due_date->toDateString())
            : $tasks->getCollection()->groupBy(fn (Task $task): string => match ($agenda) {
                'upcoming' => $task->due_date->toDateString(),
                'today' => $task->due_date->toDateString() < $agendaDate ? 'overdue' : $agendaDate,
                default => '',
            });

        $data = [
            'tasks' => $tasks,
            'groups' => $groups,
            'agenda' => $agenda,
            'agendaDate' => $agendaDate,
            'agendaQuery' => $agendaQuery,
            'layout' => $layout,
            'layoutQuery' => $layout === 'list' ? [] : ['layout' => $layout],
            'displayQuery' => $agendaQuery + $layoutQuery + ($calendarMonth ? ['month' => $calendarMonth] : []),
            'month' => $month,
            'unscheduledCount' => $unscheduledCount,
            'today' => $today,
            'filter' => $filter,
            'search' => $search,
            'counts' => ['all' => $total, 'active' => $total - $done, 'completed' => $done],
            'progress' => $total ? (int) round($done / $total * 100) : 0,
        ];

        return $request->header('X-Partial')
            ? view('tasks._list', $data)
            : view('tasks.index', $data);
    }

    /** Lightweight fingerprint so the UI can detect changes made by AI agents. */
    public function signature(Request $request): JsonResponse
    {
        $q = fn () => Task::visibleTo($request->user());

        return response()->json([
            'sig' => md5($q()->count().'|'.$q()->max('updated_at').'|'.$q()->max('id')),
            'ai' => $q()->where('source', 'ai')->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Task::create($this->validated($request) + ['user_id' => $request->user()->id]);

        return back()->with('status', 'Tugas ditambahkan.');
    }

    public function edit(Request $request, Task $task): View
    {
        Gate::authorize('update', $task);

        return view('tasks.edit', [
            'task' => $task,
            'displayQuery' => $this->agendaQuery($request, now('Asia/Jakarta')->toDateString()) + $this->layoutQuery($request),
        ]);
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);
        $task->update($this->validated($request) + $request->validate([
            'assignee' => ['nullable', 'string', 'max:120'],
        ]));

        $displayQuery = $this->agendaQuery($request, now('Asia/Jakarta')->toDateString()) + $this->layoutQuery($request);
        $redirect = $displayQuery === [] && $task->directive_id && $task->user_id === $request->user()->id
            ? redirect()->route('directives.show', $task->directive_id)
            : redirect()->route('tasks.index', $displayQuery);

        return $redirect->with('status', 'Tugas diperbarui.');
    }

    public function toggle(Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);
        $task->update(['is_completed' => ! $task->is_completed]);

        return back();
    }

    public function destroy(Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);
        $task->delete();

        return back()->with('status', 'Tugas dihapus.');
    }

    public function clearCompleted(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('tasks.delete'), 403);

        Task::visibleTo($request->user())->where('is_completed', true)->delete();

        return back()->with('status', 'Tugas selesai dibersihkan.');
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

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'priority' => ['nullable', Rule::in(Task::PRIORITIES)],
            'category' => ['nullable', 'string', 'max:50'],
            'due_date' => ['nullable', 'date'],
        ]);
        $data['priority'] ??= 'medium';

        return $data;
    }
}
