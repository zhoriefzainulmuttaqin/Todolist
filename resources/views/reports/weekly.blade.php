@extends('layouts.app')

@section('title', 'Rangkuman mingguan')

@section('content')
    @php
        $displayDate = static fn ($date) => $date->locale('id')->translatedFormat('j M Y');
        $projectQuery = $project ? ['project' => $project->id] : [];
        $openSections = [
            'waiting' => ['Menunggu tindak lanjut', 'upcoming', $waiting, 'Tidak ada tindak lanjut yang menunggu.'],
            'decisions' => ['Perlu keputusan', 'flag', $decisions, 'Tidak ada keputusan yang tertunda.'],
            'next-week' => ['Rencana pekan berikutnya', 'calendar', $nextWeekTasks, 'Tidak ada tenggat atau tindak lanjut pada pekan tersebut.'],
        ];
    @endphp
    <div class="management-document weekly-report">
        <header class="page-header">
            <div>
                <h1 class="page-title">Rangkuman mingguan</h1>
            </div>
            <button type="button" class="btn btn-primary" data-copy="weekly-summary"><x-icon name="copy" />Salin laporan</button>
        </header>

        @if ($errors->any())
            <div class="mb-4">@include('layouts.errors')</div>
        @endif
        <nav class="report-week-nav" aria-label="Pekan dan proyek laporan">
            <div class="report-period">
                <div class="report-period-label">
                    <span>Pekan laporan</span>
                    @unless ($today->betweenIncluded($weekStart, $weekEnd))
                        <a class="link" href="{{ route('reports.weekly', $projectQuery) }}">Ke pekan ini</a>
                    @endunless
                </div>
                <div class="report-period-switch">
                    <a class="btn btn-quiet btn-icon" href="{{ route('reports.weekly', ['date' => $weekStart->subWeek()->toDateString()] + $projectQuery) }}" aria-label="Pekan sebelumnya" title="Pekan sebelumnya"><x-icon name="chevron-left" /></a>
                    <form method="GET" action="{{ route('reports.weekly') }}" class="date-navigation-form">
                        @if ($project)<input type="hidden" name="project" value="{{ $project->id }}">@endif
                        <x-date-field name="date" label="Pilih pekan" :value="$weekStart->toDateString()" required submit-on-select data-week-picker />
                        <button type="submit" class="btn" data-date-fallback>Lihat pekan</button>
                    </form>
                    <a class="btn btn-quiet btn-icon" href="{{ route('reports.weekly', ['date' => $weekStart->addWeek()->toDateString()] + $projectQuery) }}" aria-label="Pekan berikutnya" title="Pekan berikutnya"><x-icon name="chevron-right" /></a>
                </div>
                <noscript><p class="hint">{{ $displayDate($weekStart) }} – {{ $displayDate($weekEnd) }}</p></noscript>
            </div>
            <form method="GET" action="{{ route('reports.weekly') }}" class="report-project-filter">
                <input type="hidden" name="date" value="{{ $weekStart->toDateString() }}">
                <label class="field min-w-0">
                    Proyek
                    <select name="project" class="input truncate">
                        <option value="">Semua proyek</option>
                        @foreach ($projects as $option)
                            <option value="{{ $option->id }}" @selected($project?->id === $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="btn">Terapkan</button>
            </form>
        </nav>

        <section class="panel directory-panel" aria-labelledby="completed-heading">
            <header class="directory-heading">
                <x-icon name="check" class="text-accent" />
                <h2 class="section-title" id="completed-heading">Selesai selama periode ini</h2>
                <span class="directory-count">{{ $completed->count() }}</span>
            </header>
            @if ($completed->isEmpty())
                <p class="report-empty">Belum ada penyelesaian yang tercatat pada periode ini.</p>
            @else
                <ul class="rows">
                    @foreach ($completed as $activity)
                        @php $task = $activity->task; @endphp
                        <li class="report-item" data-task-card>
                            <x-task-detail-link :task="$task" :strike-completed="false" class="report-task-title" />
                            <div class="report-item-meta">
                                <span><x-icon name="check" />Selesai <time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $displayDate($activity->created_at->timezone('Asia/Jakarta')) }}</time></span>
                                @if (($pic = $task->picName()) !== null)<span><x-icon name="user" />PIC {{ $pic }}</span>@endif
                                @if ($task->evidence_url)<a href="{{ $task->evidence_url }}" target="_blank" rel="noopener noreferrer" class="link">Buka tautan bukti</a>@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="report-open-header">
            <h2 class="section-title">Pekerjaan terbuka</h2>
            <p class="text-sm text-muted">Status terkini per {{ $displayDate($today) }}. Rencana pekan berikutnya mencakup tenggat dan jadwal tindak lanjut.</p>
        </div>
        <div class="report-open-sections">
            @foreach ($openSections as $id => [$label, $icon, $tasks, $emptyMessage])
                <section class="panel directory-panel" aria-labelledby="{{ $id }}-heading">
                    <header class="directory-heading">
                        <x-icon :name="$icon" />
                        <h3 class="section-title" id="{{ $id }}-heading">{{ $label }}</h3>
                        <span class="directory-count">{{ $tasks->count() }}</span>
                    </header>
                    @if ($id === 'next-week')
                        <p class="report-range">{{ $displayDate($weekStart->addWeek()) }} – {{ $displayDate($weekEnd->addWeek()) }}</p>
                    @endif
                    @if ($tasks->isEmpty())
                        <p class="report-empty">{{ $emptyMessage }}</p>
                    @else
                        <ul class="rows">
                            @foreach ($tasks as $task)
                                <li class="report-item" data-task-card>
                                    <x-task-detail-link :task="$task" class="report-task-title" />
                                    <div class="report-item-meta">
                                        @if (($pic = $task->picName()) !== null)<span><x-icon name="user" />PIC {{ $pic }}</span>@endif
                                        @if ($task->due_date)<span><x-icon name="calendar" />Tenggat <time datetime="{{ $task->due_date->toDateString() }}">{{ $displayDate($task->due_date) }}</time></span>@endif
                                        @if ($task->follow_up_date)<span><x-icon name="upcoming" />Tindak lanjut <time datetime="{{ $task->follow_up_date->toDateString() }}">{{ $displayDate($task->follow_up_date) }}</time></span>@endif
                                        @if ($task->evidence_url)<a href="{{ $task->evidence_url }}" target="_blank" rel="noopener noreferrer" class="link">Buka tautan bukti</a>@endif
                                    </div>
                                    @if ($task->follow_up_note !== null)<p class="report-note">{{ $task->follow_up_note }}</p>@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>

        <details class="panel management-disclosure mt-5">
            <summary class="disclosure">Teks laporan untuk disalin</summary>
            <pre id="weekly-summary" class="report-summary">{{ $summary }}</pre>
        </details>
    </div>
@endsection
