<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskActivity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class WeeklyReportController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $today = now('Asia/Jakarta')->toImmutable()->startOfDay();
        $requestedDate = $request->query('date');
        $anchor = validator(['date' => $requestedDate], ['date' => 'required|date_format:Y-m-d'])->passes()
            ? $today->setDateFrom($requestedDate)
            : $today;
        $weekStart = $anchor->startOfWeek(CarbonImmutable::MONDAY);
        $weekEnd = $weekStart->addDays(6);
        $nextWeekStart = $weekStart->addWeek();
        $nextWeekDates = [$nextWeekStart->toDateString(), $weekEnd->addWeek()->toDateString()];

        $projects = $user->projects()->orderBy('name')->get();
        $projectValue = $request->query('project');
        $project = null;
        if ($projectValue !== null && $projectValue !== '') {
            $projectId = filter_var($projectValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            abort_if($projectId === false, 404);
            $project = $projects->find($projectId);
            abort_if($project === null, 404);
        }

        $workload = Task::inWorkload($user)->when($project, fn (Builder $query) => $query->where('project_id', $project->id));
        $completed = TaskActivity::query()->whereIn('task_id', (clone $workload)->select('id'))
            ->where('created_at', '>=', $weekStart->utc())
            ->where('created_at', '<', $nextWeekStart->utc())
            ->where('changes->status->after', Task::STATUS_DONE)
            ->whereNotIn('id', TaskActivity::query()->select('changes->status->undone_completion_id')
                ->whereIn('task_id', (clone $workload)->select('id'))->where('action', 'completion_undone')
                ->whereNotNull('changes->status->undone_completion_id'))
            ->with('task.assignedUser:id,name')
            ->latest('created_at')->latest('id')->get()
            ->unique('task_id')->values();

        $open = $workload->active()->where('is_completed', false)->with('assignedUser:id,name');
        $waiting = (clone $open)->where('status', Task::STATUS_WAITING)
            ->orderByRaw('follow_up_date is null')->orderBy('follow_up_date')->orderBy('id')->get();
        $decisions = (clone $open)->where('work_type', 'decision')
            ->orderByRaw('due_date is null')->orderBy('due_date')->orderBy('id')->get();
        $nextWeekTasks = (clone $open)->where(fn (Builder $query) => $query
            ->whereBetween('due_date', $nextWeekDates)
            ->orWhere(fn (Builder $followUp) => $followUp
                ->where('status', Task::STATUS_WAITING)
                ->whereBetween('follow_up_date', $nextWeekDates)))
            ->orderBy('id')->get()
            ->sortBy(fn (Task $task): string => $this->nextWeekDate($task, $nextWeekDates))->values();

        $displayDate = static fn ($date): string => $date->locale('id')->translatedFormat('j M Y');
        $summary = implode("\n\n", [
            'Rangkuman mingguan · '.$displayDate($weekStart).' – '.$displayDate($weekEnd).($project ? ' · '.$project->name : ''),
            $this->section('Selesai selama periode ini', $completed->map(fn (TaskActivity $activity): string => $activity->task->title
                .' · '.$displayDate($activity->created_at->timezone('Asia/Jakarta'))
                .($activity->task->evidence_url ? ' · '.$activity->task->evidence_url : ''))),
            'Posisi pekerjaan terbuka per '.$displayDate($today),
            $this->section('Menunggu tindak lanjut', $waiting->map($this->describeTask(...))),
            $this->section('Perlu keputusan', $decisions->map($this->describeTask(...))),
            $this->section('Rencana pekan berikutnya · '.$displayDate($nextWeekStart).' – '.$displayDate($weekEnd->addWeek()),
                $nextWeekTasks->map($this->describeTask(...))),
        ]);

        return view('reports.weekly', compact('weekStart', 'weekEnd', 'today', 'projects', 'project', 'completed', 'waiting', 'decisions', 'nextWeekTasks', 'summary'));
    }

    /** @param array{string, string} $period */
    private function nextWeekDate(Task $task, array $period): string
    {
        $dates = [$task->due_date?->toDateString()];
        if ($task->status === Task::STATUS_WAITING) {
            $dates[] = $task->follow_up_date?->toDateString();
        }

        return min(array_filter($dates, fn (?string $date): bool => $date !== null && $date >= $period[0] && $date <= $period[1]));
    }

    private function describeTask(Task $task): string
    {
        $parts = [$task->title];
        if (($pic = $task->picName()) !== null) {
            $parts[] = 'PIC '.$pic;
        }
        if ($task->due_date) {
            $parts[] = 'Tenggat '.$task->due_date->locale('id')->translatedFormat('j M Y');
        }
        if ($task->status === Task::STATUS_WAITING && $task->follow_up_date) {
            $parts[] = 'Tindak lanjut '.$task->follow_up_date->locale('id')->translatedFormat('j M Y');
        }
        if ($task->follow_up_note !== null) {
            $parts[] = trim($task->follow_up_note);
        }
        if ($task->evidence_url !== null) {
            $parts[] = $task->evidence_url;
        }

        return implode(' · ', $parts);
    }

    /** @param Collection<int, string> $items */
    private function section(string $title, Collection $items): string
    {
        return $title."\n".($items->isEmpty() ? '- Tidak ada' : '- '.$items->implode("\n- "));
    }
}
