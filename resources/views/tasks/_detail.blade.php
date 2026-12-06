<div class="pad grid gap-4 [overflow-wrap:anywhere]" data-task-detail-panel>
    <header>
        @if ($fullPage ?? false)
            <h1 class="page-title">{{ $task->title }}</h1>
        @else
            <h2 id="task-detail-title" class="section-title">{{ $task->title }}</h2>
        @endif
        @if ($task->archived_at)
            <p class="mt-1 text-xs text-muted">Diarsipkan {{ $task->archived_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H:i') }} WIB</p>
        @endif
    </header>

    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 rounded-xl border border-line bg-soft p-3 text-sm">
        <div>
            <dt class="text-xs text-muted">Status</dt>
            <dd class="mt-1"><span class="task-status" data-status="{{ $task->status }}">{{ \App\Models\Task::STATUS_LABELS[$task->status] }}</span></dd>
        </div>
        <div>
            <dt class="text-xs text-muted">Proyek</dt>
            <dd class="mt-1 font-medium">{{ $task->project?->name ?? 'Tanpa proyek' }}</dd>
        </div>
        <div>
            <dt class="text-xs text-muted">PIC</dt>
            <dd class="mt-1 font-medium">{{ $task->picName() ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-xs text-muted">Tenggat</dt>
            <dd class="mt-1 font-medium">
                @if ($task->due_date)
                    <time datetime="{{ $task->due_date->toDateString() }}">{{ $task->due_date->locale('id')->translatedFormat('j F Y') }}</time>
                @else
                    —
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-xs text-muted">Prioritas</dt>
            <dd class="mt-1 font-medium">{{ match ($task->priority) { 'high' => 'Tinggi', 'low' => 'Rendah', default => 'Sedang' } }}</dd>
        </div>
        <div>
            <dt class="text-xs text-muted">Jenis pekerjaan</dt>
            <dd class="mt-1 font-medium">{{ \App\Models\Task::WORK_TYPE_LABELS[$task->work_type] }}</dd>
        </div>
        @if ($task->category)
            <div>
                <dt class="text-xs text-muted">Kategori</dt>
                <dd class="mt-1 font-medium">{{ $task->category }}</dd>
            </div>
        @endif
        @if ($task->stage)
            <div>
                <dt class="text-xs text-muted">Tahap</dt>
                <dd class="mt-1 font-medium">{{ $task->stage }}</dd>
            </div>
        @endif
    </dl>

    @if (filled($task->description))
        <section>
            <p class="text-sm font-semibold">Deskripsi</p>
            <p class="mt-1 text-sm whitespace-pre-wrap">{{ $task->description }}</p>
        </section>
    @endif
    @if ($task->evidence_url)
        <section class="text-sm">
            <p class="font-semibold">Bukti atau hasil</p>
            <a href="{{ $task->evidence_url }}" target="_blank" rel="noopener noreferrer" class="link mt-1 inline-block">Buka tautan bukti</a>
        </section>
    @endif
    @if ($task->follow_up_date || filled($task->follow_up_note))
        <section class="text-sm">
            <p class="font-semibold">Tindak lanjut</p>
            @if ($task->follow_up_date)
                <time class="mt-1 block text-muted" datetime="{{ $task->follow_up_date->toDateString() }}">{{ $task->follow_up_date->locale('id')->translatedFormat('j F Y') }}</time>
            @endif
            @if (filled($task->follow_up_note))
                <p class="mt-1 whitespace-pre-wrap">{{ $task->follow_up_note }}</p>
            @endif
        </section>
    @endif

    <footer class="flex flex-wrap justify-end gap-2 border-t border-line pt-3">
        @if ($task->directive_id && $task->user_id === auth()->id())
            <a class="btn" href="{{ route('directives.show', $task->directive_id) }}"><x-icon name="file" />Lihat arahan</a>
        @endif
        <a class="btn" href="{{ route('tasks.history', ['task' => $task, ...$returnQuery]) }}"><x-icon name="list-checks" />Riwayat</a>
        @can('update', $task)
            <a class="btn btn-primary" href="{{ route('tasks.edit', ['task' => $task, ...$returnQuery]) }}"><x-icon name="edit" />Edit tugas</a>
        @endcan
    </footer>
</div>
