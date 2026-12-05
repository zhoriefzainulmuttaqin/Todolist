@extends('layouts.app')

@php
    $title = $project?->name ?? match ($agenda) {
        'today' => 'Hari ini',
        'upcoming' => 'Mendatang',
        'inbox' => 'Kotak masuk',
        'date' => 'Jadwal per tanggal',
        default => 'Semua tugas',
    };
    $chosenDay = $agenda === 'upcoming' ? $today->addDay() : $today->setDateFrom($agendaDate);
    $defaultDueDate = in_array($agenda, ['today', 'upcoming', 'date'], true) ? $chosenDay->toDateString() : null;
    $canStepDays = in_array($agenda, ['today', 'date'], true);
@endphp

@section('title', $title)

@section('content')
    <header class="page-header task-page-head">
        <div>
            @if ($project)<a class="back" href="{{ route('projects.index') }}"><x-icon name="arrow-left" />Semua proyek</a>@endif
            <h1 class="page-title break-words">{{ $title }}</h1>
            @if ($agenda !== 'all')
                <p class="page-subtitle">
                    @if ($canStepDays)
                        <time datetime="{{ $agendaDate }}">{{ $chosenDay->locale('id')->translatedFormat('l, j F Y') }}</time>
                    @elseif ($agenda === 'upcoming')
                        Tugas dengan tenggat setelah hari ini.
                    @elseif ($agenda === 'inbox')
                        Tugas tanpa tenggat.
                    @endif
                </p>
            @endif
        </div>

        <div class="task-page-tools">
            <div class="task-date-navigation" data-task-date-navigation>
                @if ($canStepDays)
                    <a class="btn btn-quiet btn-icon" href="{{ route('tasks.index', $layoutQuery + ['view' => 'date', 'date' => $chosenDay->subDay()->toDateString()] + $filterQuery) }}" aria-label="Hari sebelumnya" title="Hari sebelumnya"><x-icon name="chevron-left" /></a>
                @endif
                <form method="GET" action="{{ route('tasks.index') }}" class="date-navigation-form">
                    <input type="hidden" name="view" value="date">
                    @foreach ($layoutQuery as $field => $value)
                        <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                    @endforeach
                    @foreach (['q', 'filter', 'pic', 'pic_name', 'project'] as $field)
                        <input type="hidden" name="{{ $field }}" value="{{ $filterQuery[$field] ?? '' }}"
                               @disabled(! isset($filterQuery[$field])) data-task-date-filter>
                    @endforeach
                    <x-date-field name="date" label="Pilih tanggal" :value="$chosenDay->toDateString()" required submit-on-select />
                    <button class="btn" type="submit" data-date-fallback>Lihat</button>
                </form>
                @if ($canStepDays)
                    <a class="btn btn-quiet btn-icon" href="{{ route('tasks.index', $layoutQuery + ['view' => 'date', 'date' => $chosenDay->addDay()->toDateString()] + $filterQuery) }}" aria-label="Hari berikutnya" title="Hari berikutnya"><x-icon name="chevron-right" /></a>
                @endif
            </div>
            @if ($project)
                @can('tasks.update')
                    <details class="task-composer-details">
                        <summary class="disclosure">Ganti nama proyek</summary>
                        <form method="POST" action="{{ route('projects.update', $project) }}" class="flex flex-wrap items-end gap-2 pt-2">
                            @csrf @method('PATCH')
                            <label class="field">Nama proyek<input class="input" name="name" value="{{ old('name', $project->name) }}" maxlength="100" required></label>
                            <button class="btn" type="submit">Simpan</button>
                        </form>
                    </details>
                @endcan
            @endif
            @can('tasks.create')
                <a class="btn" href="{{ route('directives.create', $project ? ['project' => $project->id] : []) }}"><x-icon name="sparkles" />Impor dari chat AI</a>
            @endcan
        </div>
    </header>

    @if ($errors->any())
        <div class="mb-4">@include('layouts.errors')</div>
    @endif

    @can('tasks.create')
        <form method="POST" action="{{ route('tasks.store') }}" data-ajax data-quick-add data-success="Tugas ditambahkan" class="task-composer">
            @csrf
            @if ($project)<input type="hidden" name="project_id" value="{{ $project->id }}">@endif
            <label class="task-composer-title">
                <span class="task-composer-icon"><x-icon name="plus" /></span>
                <input type="text" name="title" value="{{ old('title') }}" placeholder="Tambah tugas baru…" required maxlength="255" autocomplete="off" aria-label="Tambah tugas">
            </label>
            <button type="submit" class="btn btn-primary task-composer-submit">Tambah</button>
            <details class="task-composer-details" @if($errors->any() && ! $errors->has('focused')) open @endif>
                <summary class="disclosure">{{ $defaultDueDate ? 'Detail · '.$chosenDay->locale('id')->translatedFormat('j M') : 'Detail opsional' }}</summary>
                <div class="task-composer-fields">
                    <x-date-field name="due_date" label="Tenggat" :value="old('due_date', $defaultDueDate)" />
                    @include('tasks._fields', ['editingTask' => null])
                </div>
            </details>
        </form>
    @endcan

    <section id="app-list" aria-label="Pekerjaan" data-signature-url="{{ route('tasks.signature', $project ? ['project' => $project->id] : []) }}">
        @include('tasks._list')
    </section>
@endsection
