@extends('layouts.app')

@section('title', 'Edit tugas')

@section('content')
    @php
        $fromDirective = $displayQuery === [] && $task->directive_id && $task->user_id === auth()->id();
        $back = $fromDirective ? route('directives.show', $task->directive_id) : route('tasks.index', $displayQuery);
    @endphp
    <div class="narrow">
        <a class="back" href="{{ $back }}"><x-icon name="arrow-left" />{{ $fromDirective ? 'Kembali ke arahan' : 'Daftar tugas' }}</a>
        <header class="page-header"><h1 class="page-title">Edit tugas</h1></header>
        <form method="POST" action="{{ route('tasks.update', ['task' => $task, ...$displayQuery]) }}" class="panel">
            @csrf @method('PUT')
            <div class="pad grid gap-5 sm:grid-cols-2">
                @if ($errors->any())
                    <div class="sm:col-span-2">@include('layouts.errors')</div>
                @endif
                <label class="field sm:col-span-2">
                    Nama tugas
                    <input type="text" name="title" value="{{ old('title', $task->title) }}" maxlength="255" required class="input">
                </label>
                @include('tasks._fields', ['editingTask' => $task])
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-line px-4 py-3 sm:px-6">
                <a href="{{ $back }}" class="btn btn-quiet">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan perubahan</button>
            </div>
        </form>
    </div>
@endsection
