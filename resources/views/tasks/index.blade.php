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
    <header @class(['page-header task-page-head', 'today-page-head' => $agenda === 'today'])>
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

        @if ($agenda === 'today')
            @can('tasks.create')
                <a class="btn btn-primary min-[44.01rem]:hidden" href="#quick-task-title"><x-icon name="plus" />Tambah tugas</a>
            @endcan
        @else
            @include('tasks._page_tools')
        @endif
    </header>

    @if ($errors->any())
        <div class="mb-4">@include('layouts.errors')</div>
    @endif

    <section id="app-list" aria-label="Pekerjaan" data-signature-url="{{ route('tasks.signature', $project ? ['project' => $project->id] : []) }}">
        @include('tasks._workspace', ['renderTaskControls' => true])
    </section>
@endsection
