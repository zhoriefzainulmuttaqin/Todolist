@extends('layouts.app')

@section('title', $directive->title)

@section('content')
    @php
        $taskCount = $directive->tasks->count();
        $completed = $directive->tasks->where('is_completed', true)->count();
    @endphp
    <div class="management-document">
        <a href="{{ route('directives.index') }}" class="back"><x-icon name="arrow-left" />Semua arahan</a>
        <header class="document-header">
            @if ($directive->project)<p class="directive-project"><x-icon name="tag" />{{ $directive->project }}</p>@endif
            <div class="flex flex-wrap items-start justify-between gap-3">
                <h1 class="page-title min-w-0 [overflow-wrap:anywhere]">{{ $directive->title }}</h1>
                @can('tasks.create')
                    @if ($directive->draft_payload !== null)
                        <a class="btn" href="{{ route('directives.review', $directive) }}">Lanjutkan revisi</a>
                    @else
                        <form method="POST" action="{{ route('directives.revise', $directive) }}">
                            @csrf
                            <button type="submit" class="btn">Mulai revisi</button>
                        </form>
                    @endif
                @endcan
            </div>
            <div class="document-progress">
                <progress class="bar flex-1" value="{{ $completed }}" max="{{ max(1, $taskCount) }}" aria-label="Progres arahan"></progress>
                <p class="text-xs font-medium text-muted tabular-nums">{{ $completed }} dari {{ $taskCount }} selesai</p>
            </div>
        </header>

        @if ($errors->any())
            <div class="mb-4">@include('layouts.errors')</div>
        @endif

        <section class="panel pad document-summary mb-6" aria-labelledby="summary">
            <h2 id="summary" class="section-title">Rangkuman</h2>
            <p class="mt-2 text-sm leading-relaxed whitespace-pre-wrap text-muted [overflow-wrap:anywhere]">{{ $directive->summary }}</p>
        </section>

        <div class="grid gap-6">
            @forelse ($stages as $stage => $tasks)
                <section>
                    <div class="mb-2 flex flex-wrap items-baseline justify-between gap-2 px-1">
                        <h2 class="section-title">{{ $stage ?: 'Tanpa tahap' }}</h2>
                        <span class="text-xs text-muted tabular-nums">{{ $tasks->where('is_completed', true)->count() }} dari {{ $tasks->count() }} selesai</span>
                    </div>
                    <ul class="panel rows overflow-hidden">
                        @foreach ($tasks as $task)
                            @include('tasks._row', ['onDashboard' => false])
                        @endforeach
                    </ul>
                </section>
            @empty
                <x-empty-state title="Checklist ini kosong" icon="list-checks" />
            @endforelse

            @if ($directive->questions)
                <section class="panel pad document-questions">
                    <h2 class="section-title flex items-center gap-2"><x-icon name="alert" />Perlu dikonfirmasi</h2>
                    <ul class="mt-3 list-disc space-y-1.5 pl-5 text-sm">
                        @foreach ($directive->questions as $question)<li class="[overflow-wrap:anywhere]">{{ $question }}</li>@endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
@endsection
