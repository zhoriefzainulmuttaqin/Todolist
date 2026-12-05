@extends('layouts.app')

@section('title', 'Arsip tugas')

@section('content')
    <div class="stack">
        <header class="page-header">
            <div>
                <a class="back" href="{{ route('tasks.index') }}"><x-icon name="arrow-left" />Daftar tugas</a>
                <h1 class="page-title">Arsip tugas</h1>
                <p class="page-subtitle">Pulihkan tugas untuk mengembalikannya ke daftar dengan status terakhirnya.</p>
            </div>
        </header>

        @if ($tasks->isEmpty())
            <x-empty-state title="Arsip masih kosong" icon="list-checks">Tugas yang diarsipkan akan muncul di sini.</x-empty-state>
        @else
            <ul class="panel rows archive-rows">
                @foreach ($tasks as $task)
                    <li class="archive-row" data-task-card>
                        <span class="archive-mark" aria-hidden="true"><x-icon name="inbox" /></span>
                        <div class="min-w-0 flex-1">
                            <x-task-detail-link :task="$task" :context="['from' => 'archive']" class="task-title" />
                            @include('tasks._meta', ['onDashboard' => true])
                            <p class="mt-1 text-xs text-muted">
                                Diarsipkan {{ $task->archived_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H:i') }} WIB
                            </p>
                        </div>
                        <div class="archive-actions">
                            <a class="btn btn-sm btn-quiet" href="{{ route('tasks.history', ['task' => $task, 'from' => 'archive']) }}">Riwayat</a>
                            @can('restore', $task)
                                <form method="POST" action="{{ route('tasks.restore', $task) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn btn-sm" aria-label="Pulihkan {{ $task->title }}">Pulihkan</button>
                                </form>
                            @endcan
                        </div>
                    </li>
                @endforeach
            </ul>
            @if ($tasks->hasPages())<div class="mt-5">{{ $tasks->links() }}</div>@endif
        @endif
    </div>
@endsection
