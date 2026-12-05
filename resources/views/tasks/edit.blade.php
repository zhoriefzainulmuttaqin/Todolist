@extends('layouts.app')

@section('title', 'Edit tugas')

@section('content')
    <div class="narrow">
        <a class="back" href="{{ $returnUrl }}"><x-icon name="arrow-left" />Kembali</a>
        <header class="page-header">
            <h1 class="page-title">Edit tugas</h1>
            <a class="btn" href="{{ route('tasks.history', ['task' => $task, ...$returnQuery]) }}"><x-icon name="list-checks" />Riwayat</a>
        </header>
        <form method="POST" action="{{ route('tasks.update', ['task' => $task, ...$returnQuery]) }}" class="panel task-edit-form">
            @csrf @method('PUT')
            <div class="pad grid gap-5 sm:grid-cols-2">
                @if ($errors->any())
                    <div class="sm:col-span-2">@include('layouts.errors')</div>
                @endif
                <label class="field sm:col-span-2">
                    Nama tugas
                    <input type="text" name="title" value="{{ old('title', $task->title) }}" maxlength="255" required class="input">
                </label>
                <label class="field">
                    Proyek
                    <select name="project_id" class="input">
                        <option value="">Tanpa proyek</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" @selected((string) old('project_id', $task->project_id) === (string) $project->id)>{{ $project->name }}</option>
                        @endforeach
                    </select>
                </label>
                @include('tasks._fields', ['editingTask' => $task])
            </div>
            <div class="task-edit-footer">
                <a href="{{ $returnUrl }}" class="btn btn-quiet">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan perubahan</button>
            </div>
        </form>
    </div>
@endsection
