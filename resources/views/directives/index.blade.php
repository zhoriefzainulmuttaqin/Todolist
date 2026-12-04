@extends('layouts.app')

@section('title', 'Arahan kerja')

@section('content')
    <header class="page-header">
        <div>
            <h1 class="page-title">Arahan kerja</h1>
            <p class="page-subtitle">Rangkuman dan checklist dari arahan atasan atau catatan rapat.</p>
        </div>
        @can('tasks.create')
            <a href="{{ route('directives.create') }}" class="btn btn-primary"><x-icon name="sparkles" />Impor dari chat AI</a>
        @endcan
    </header>

    @if ($directives->isEmpty())
        <x-empty-state title="Belum ada arahan" icon="file">
            @can('tasks.create')
                <p>Impor hasil dari chat AI untuk membuat checklist pertama.</p>
                <a href="{{ route('directives.create') }}" class="btn mt-4">Mulai impor</a>
            @endcan
        </x-empty-state>
    @else
        <ul class="grid gap-3 lg:grid-cols-2">
            @foreach ($directives as $directive)
                @php $isDone = $directive->tasks_count > 0 && $directive->completed_count === $directive->tasks_count; @endphp
                <li class="min-w-0">
                    <a href="{{ route('directives.show', $directive) }}" class="panel flex h-full flex-col p-5 transition hover:border-accent hover:shadow-sm">
                        @if ($directive->project)
                            <p class="eyebrow">{{ $directive->project }}</p>
                        @endif
                        <h2 class="section-title">{{ $directive->title }}</h2>
                        <p class="mt-1.5 line-clamp-2 text-sm text-muted [overflow-wrap:anywhere]">{{ $directive->summary }}</p>
                        <div class="mt-auto flex items-center gap-3 pt-5">
                            @if ($directive->isPublished())
                                <progress class="bar flex-1" value="{{ $directive->completed_count }}" max="{{ max(1, $directive->tasks_count) }}" aria-hidden="true"></progress>
                                <span class="badge {{ $isDone ? 'badge-good' : '' }} tabular-nums">{{ $directive->completed_count }} dari {{ $directive->tasks_count }} selesai</span>
                            @else
                                <span class="badge badge-warn">Draf</span>
                            @endif
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
    @if ($directives->hasPages())<div class="mt-5">{{ $directives->links() }}</div>@endif
@endsection
