@extends('layouts.app')

@section('title', 'Proyek')

@section('content')
    <header class="page-header">
        <div>
            <h1 class="page-title">Proyek</h1>
            <p class="page-subtitle">Kelompokkan tugas pribadi berdasarkan proyek.</p>
        </div>
    </header>

    @if ($errors->any())
        <div class="mb-4">@include('layouts.errors')</div>
    @endif

    @can('tasks.create')
        <form method="POST" action="{{ route('projects.store') }}" class="panel pad mb-5 flex flex-wrap items-end gap-2">
            @csrf
            <label class="field flex-1">
                Nama proyek
                <input type="text" name="name" value="{{ old('name') }}" class="input" maxlength="100" required placeholder="Misalnya Peremajaan website">
            </label>
            <button class="btn btn-primary" type="submit"><x-icon name="plus" />Buat proyek</button>
        </form>
    @endcan

    @if ($projects->isEmpty())
        <x-empty-state title="Belum ada proyek" icon="folder" />
    @else
        <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($projects as $entry)
                <li class="panel pad min-w-0">
                    <a class="link font-semibold break-words" href="{{ route('tasks.index', ['project' => $entry->id]) }}">{{ $entry->name }}</a>
                    <p class="mt-1 text-sm text-muted">{{ $entry->open_tasks_count }} tugas terbuka</p>
                </li>
            @endforeach
        </ul>
        @if ($projects->hasPages())<div class="mt-5">{{ $projects->links() }}</div>@endif
    @endif
@endsection
