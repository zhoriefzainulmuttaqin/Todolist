@extends('layouts.app')

@php
    $title = match ($agenda) {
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
            <h1 class="page-title">{{ $title }}</h1>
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
            <details class="task-date-picker">
                <summary class="btn"><x-icon name="calendar" />Pilih tanggal</summary>
                <div class="date-picker-body panel">
                    @if ($canStepDays)
                        <a class="btn btn-quiet btn-icon" href="{{ route('tasks.index', $layoutQuery + ['view' => 'date', 'date' => $chosenDay->subDay()->toDateString()] + $filterQuery) }}" aria-label="Hari sebelumnya" title="Hari sebelumnya"><x-icon name="chevron-left" /></a>
                    @endif
                    <form method="GET" action="{{ route('tasks.index') }}" class="flex min-w-0 flex-1 items-center gap-1">
                        <input type="hidden" name="view" value="date">
                        @foreach ($layoutQuery + $filterQuery as $field => $value)
                            <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                        @endforeach
                        <input class="input flex-1 sm:w-auto sm:flex-none" type="date" name="date" required value="{{ $chosenDay->toDateString() }}" aria-label="Pilih tanggal">
                        <button class="btn" type="submit">Lihat</button>
                    </form>
                    @if ($canStepDays)
                        <a class="btn btn-quiet btn-icon" href="{{ route('tasks.index', $layoutQuery + ['view' => 'date', 'date' => $chosenDay->addDay()->toDateString()] + $filterQuery) }}" aria-label="Hari berikutnya" title="Hari berikutnya"><x-icon name="chevron-right" /></a>
                    @endif
                </div>
            </details>
            @can('tasks.create')
                <a class="btn" href="{{ route('directives.create') }}"><x-icon name="sparkles" />Impor dari chat AI</a>
            @endcan
        </div>
    </header>

    @can('tasks.create')
        <form method="POST" action="{{ route('tasks.store') }}" data-ajax data-quick-add data-success="Tugas ditambahkan" class="task-composer">
            @csrf
            <label class="task-composer-title">
                <span class="task-composer-icon"><x-icon name="plus" /></span>
                <input type="text" name="title" value="{{ old('title') }}" placeholder="Tambah tugas baru…" required maxlength="255" autocomplete="off" aria-label="Tambah tugas">
            </label>
            <button type="submit" class="btn btn-primary task-composer-submit">Tambah</button>
            <details class="task-composer-details" @if($errors->any()) open @endif>
                <summary class="disclosure">{{ $defaultDueDate ? 'Detail · '.$chosenDay->locale('id')->translatedFormat('j M') : 'Detail opsional' }}</summary>
                <div class="task-composer-fields">
                    <label class="field">
                        Tenggat
                        <input type="date" name="due_date" value="{{ old('due_date', $defaultDueDate) }}" class="input">
                    </label>
                    @include('tasks._fields', ['editingTask' => null])
                </div>
            </details>
            @if ($errors->any())
                <div class="col-span-full">@include('layouts.errors')</div>
            @endif
        </form>
    @endcan

    <section id="app-list" aria-label="Pekerjaan" data-signature-url="{{ route('tasks.signature') }}">
        @include('tasks._list')
    </section>
@endsection
