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
        <section class="panel directory-panel" aria-label="Daftar arahan">
            <div class="directory-heading">
                <h2 class="section-title">Semua arahan</h2>
                <span class="directory-count">{{ $directives->total() }}</span>
            </div>
            <ul class="rows">
                @foreach ($directives as $directive)
                    @php
                        $isDone = $directive->tasks_count > 0 && $directive->completed_count === $directive->tasks_count;
                        $canOpen = $directive->isPublished() || auth()->user()->can('tasks.create');
                    @endphp
                    <li class="min-w-0">
                        <div class="directive-entry">
                            <span class="management-icon" aria-hidden="true"><x-icon name="file" /></span>
                            <div class="min-w-0">
                                @if ($directive->project)
                                    <p class="directive-project">{{ $directive->project }}</p>
                                @endif
                                <h3 class="section-title">
                                    @if ($canOpen)
                                        <a href="{{ route('directives.show', $directive) }}">{{ $directive->title }}</a>
                                    @else
                                        {{ $directive->title }}
                                    @endif
                                </h3>
                                <p class="mt-1 line-clamp-2 text-sm text-muted [overflow-wrap:anywhere]">{{ $directive->summary }}</p>
                            </div>
                            <div class="directive-state">
                                @if ($directive->isPublished())
                                    <span class="text-xs font-medium tabular-nums {{ $isDone ? 'text-accent' : 'text-muted' }}">{{ $directive->completed_count }} dari {{ $directive->tasks_count }} selesai</span>
                                    <progress class="bar" value="{{ $directive->completed_count }}" max="{{ max(1, $directive->tasks_count) }}" aria-hidden="true"></progress>
                                @else
                                    <span class="badge badge-warn">Draf</span>
                                @endif
                            </div>
                            @if ($canOpen)<x-icon name="chevron-right" class="directory-chevron" />@endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
    @if ($directives->hasPages())<div class="mt-5">{{ $directives->links() }}</div>@endif
@endsection
