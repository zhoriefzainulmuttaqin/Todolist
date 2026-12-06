@extends('layouts.app')

@section('title', 'Riwayat tugas')

@section('content')
    @php
        $actions = ['created' => 'Dibuat', 'updated' => 'Diperbarui', 'status_changed' => 'Status diubah', 'completion_undone' => 'Penyelesaian diurungkan', 'archived' => 'Diarsipkan', 'restored' => 'Dipulihkan'];
        $channels = ['web' => 'Web', 'mcp' => 'MCP', 'api' => 'API'];
        $fields = ['title' => 'Nama tugas', 'description' => 'Deskripsi', 'status' => 'Status', 'priority' => 'Prioritas',
            'category' => 'Kategori', 'project_id' => 'Proyek', 'due_date' => 'Tenggat', 'assignee' => 'Nama PIC', 'assigned_user_id' => 'Akun PIC',
            'stage' => 'Tahap', 'is_completed' => 'Selesai', 'archived_at' => 'Waktu arsip', 'work_type' => 'Jenis pekerjaan',
            'follow_up_date' => 'Tanggal tindak lanjut', 'follow_up_note' => 'Catatan tindak lanjut',
            'evidence_url' => 'Tautan bukti'];
        $format = static fn ($value, $field) => match (true) {
            $value === null || $value === '' => '—',
            $field === 'status' => \App\Models\Task::STATUS_LABELS[$value] ?? $value,
            $field === 'work_type' => \App\Models\Task::WORK_TYPE_LABELS[$value] ?? $value,
            is_bool($value) => $value ? 'Ya' : 'Tidak',
            default => $value,
        };
    @endphp

    <div class="narrow">
        <header class="page-header">
            <div class="min-w-0">
                <a class="back" href="{{ $returnUrl }}"><x-icon name="arrow-left" />Kembali</a>
                <h1 class="page-title">Riwayat tugas</h1>
                <p class="page-subtitle break-words">{{ $task->title }}</p>
            </div>
        </header>
        @if ($activities->isEmpty())
            <x-empty-state title="Belum ada perubahan tercatat" icon="list-checks" />
        @else
            <ol class="panel task-timeline">
                @foreach ($activities as $activity)
                    <li class="timeline-event">
                        <span class="timeline-mark" aria-hidden="true"><x-icon :name="match ($activity->action) { 'archived' => 'inbox', 'restored' => 'upcoming', 'created' => 'plus', 'status_changed' => 'list-checks', default => 'edit' }" /></span>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-semibold">{{ $actions[$activity->action] ?? $activity->action }}</p>
                            <time class="text-xs text-muted" datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H:i') }} WIB</time>
                        </div>
                        <p class="mt-1 text-sm text-muted">{{ $activity->actor_name }} · {{ $channels[$activity->channel] ?? $activity->channel }}</p>
                        @if ($activity->changes)
                            <dl class="timeline-changes">
                                @foreach ($activity->changes as $field => $change)
                                    <div class="grid gap-0.5 border-t border-line pt-1.5 sm:grid-cols-[8rem_1fr] sm:gap-2">
                                        <dt class="font-medium">{{ $fields[$field] ?? $field }}</dt>
                                        <dd class="flex flex-wrap items-center gap-x-2 text-muted [overflow-wrap:anywhere]">
                                            <span>{{ $format($change['before_label'] ?? $change['before'] ?? null, $field) }}</span>
                                            <span aria-label="menjadi">→</span>
                                            <span class="text-ink">{{ $format($change['after_label'] ?? $change['after'] ?? null, $field) }}</span>
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </li>
                @endforeach
            </ol>
            @if ($activities->hasPages())<div class="mt-5">{{ $activities->withQueryString()->links() }}</div>@endif
        @endif
    </div>
@endsection
