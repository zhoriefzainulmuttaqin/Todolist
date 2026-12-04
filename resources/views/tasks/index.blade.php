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
    <header class="page-header">
        <div>
            <h1 class="page-title">{{ $title }}</h1>
            <p class="page-subtitle">
                @if ($canStepDays)
                    <time datetime="{{ $agendaDate }}">{{ $chosenDay->locale('id')->translatedFormat('l, j F Y') }}</time>
                @elseif ($agenda === 'upcoming')
                    Tugas dengan tenggat setelah hari ini.
                @elseif ($agenda === 'inbox')
                    Tugas tanpa tenggat.
                @else
                    Seluruh pekerjaan di satu tempat.
                @endif
            </p>
        </div>

        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
            <div class="flex min-w-0 items-center gap-1 max-sm:w-full">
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
            <a class="btn btn-quiet" href="{{ route('tasks.archive') }}"><x-icon name="inbox" />Arsip</a>
            @can('tasks.create')
                <a class="btn" href="{{ route('directives.create') }}"><x-icon name="sparkles" />Impor dari chat AI</a>
            @endcan
        </div>
    </header>

    @can('tasks.create')
        <form method="POST" action="{{ route('tasks.store') }}" data-ajax data-quick-add data-success="Tugas ditambahkan" class="panel composer mb-6">
            @csrf
            <div class="flex items-center gap-3 px-4">
                <x-icon name="plus" class="size-5 text-accent" />
                <input type="text" name="title" value="{{ old('title') }}" placeholder="Tambah tugas baru…" required maxlength="255" autocomplete="off" aria-label="Tambah tugas" class="composer-title">
            </div>
            @if ($errors->any())
                <div class="px-3 pb-3">@include('layouts.errors')</div>
            @endif
            <div class="composer-footer">
                <input type="date" name="due_date" value="{{ old('due_date', $defaultDueDate) }}" aria-label="Tenggat" title="Tenggat" class="input w-auto">
                <details @if($errors->any()) open @endif>
                    <summary class="disclosure w-fit gap-2 px-2 text-muted hover:text-ink">Detail opsional</summary>
                    <div class="mt-2 grid gap-4 border-t border-line px-1.5 py-3 sm:grid-cols-2">
                        @include('tasks._fields', ['editingTask' => null])
                    </div>
                </details>
                <button type="submit" class="btn btn-primary composer-submit">Tambah</button>
            </div>
        </form>
    @endcan

    <section id="app-list" aria-label="Pekerjaan" data-signature-url="{{ route('tasks.signature') }}">
        @include('tasks._list')
    </section>
@endsection
