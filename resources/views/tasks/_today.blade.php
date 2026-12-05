<div class="today-agenda">
    <section class="panel agenda-panel" aria-labelledby="today-focus">
        <header class="agenda-heading">
            <x-icon name="sun" /><h2 id="today-focus" class="section-title" tabindex="-1" data-focus-key="focus-heading">Fokus hari ini</h2>
            <span class="agenda-count" aria-label="{{ $focusTasks->count() }} dari 3 tugas">{{ $focusTasks->count() }}/3</span>
        </header>
        @if ($focusTasks->isNotEmpty())
            <ul class="agenda-items">
                @foreach ($focusTasks as $task)
                    <li data-task-card>
                        @include('tasks._check', ['onDashboard' => true, 'checkFocusKey' => 'focus-task-'.$task->id])
                        <div class="agenda-item-copy">
                            @include('tasks._agenda_link')
                            <span class="task-status" data-status="{{ $task->status }}">{{ \App\Models\Task::STATUS_LABELS[$task->status] }}</span>
                        </div>
                        @include('tasks._focus', ['focusContext' => 'today'])
                    </li>
                @endforeach
            </ul>
        @else
            <p class="agenda-empty">Pilih hingga tiga tugas dari daftar dengan tombol fokus <x-icon name="sun" />.</p>
        @endif
        @if ($focusTasks->count() < 3)
            <a class="link agenda-more" href="{{ route('tasks.index', ['view' => 'all']) }}">Pilih dari semua tugas <x-icon name="chevron-right" /></a>
        @endif
    </section>
    <section class="panel agenda-panel" aria-labelledby="today-follow-up">
        <header class="agenda-heading">
            <x-icon name="upcoming" /><h2 id="today-follow-up" class="section-title" tabindex="-1" data-focus-key="follow-up-heading">Tindak lanjut</h2>
            <span class="agenda-count">{{ $followUpTasks->count() }}</span>
        </header>
        @if ($followUpTasks->isNotEmpty())
            <ul class="agenda-items">
                @foreach ($followUpTasks as $task)
                    <li data-task-card>
                        @include('tasks._check', ['onDashboard' => true, 'checkFocusKey' => 'follow-up-heading'])
                        <div class="agenda-item-copy">
                            @include('tasks._agenda_link')
                            <p class="agenda-detail"><time datetime="{{ $task->follow_up_date->toDateString() }}">{{ $task->follow_up_date->locale('id')->translatedFormat('j M Y') }}</time>@if (($name = $task->picName()) !== null) · PIC {{ $name }}@endif</p>
                            @if ($task->follow_up_note !== null)<p class="agenda-note">{{ $task->follow_up_note }}</p>@endif
                        </div>
                        @include('tasks._focus', ['focusContext' => 'follow-up'])
                    </li>
                @endforeach
            </ul>
        @else
            <p class="agenda-empty">Belum ada tugas menunggu yang perlu ditindaklanjuti hari ini.</p>
        @endif
    </section>
    <section class="panel agenda-panel" aria-labelledby="today-decisions">
        <header class="agenda-heading">
            <x-icon name="flag" /><h2 id="today-decisions" class="section-title" tabindex="-1" data-focus-key="decision-heading">Perlu keputusan</h2>
            <span class="agenda-count">{{ $decisionTasks->count() }}</span>
        </header>
        @if ($decisionTasks->isNotEmpty())
            <ul class="agenda-items">
                @foreach ($decisionTasks as $task)
                    <li data-task-card>
                        @include('tasks._check', ['onDashboard' => true, 'checkFocusKey' => 'decision-heading'])
                        <div class="agenda-item-copy">
                            @include('tasks._agenda_link')
                            @php($name = $task->picName())
                            @if ($task->due_date || $name !== null)
                                <p class="agenda-detail">
                                    @if ($task->due_date)Tenggat <time datetime="{{ $task->due_date->toDateString() }}">{{ $task->due_date->locale('id')->translatedFormat('j M Y') }}</time>@endif
                                    @if ($task->due_date && $name !== null) · @endif
                                    @if ($name !== null)PIC {{ $name }}@endif
                                </p>
                            @endif
                        </div>
                        @include('tasks._focus', ['focusContext' => 'decision'])
                    </li>
                @endforeach
            </ul>
        @else
            <p class="agenda-empty">Belum ada keputusan yang perlu diambil.</p>
        @endif
    </section>
</div>
