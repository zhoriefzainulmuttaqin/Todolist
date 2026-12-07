@if ($agenda === 'today')
    @include('tasks._today')
@endif

@if ($renderTaskControls ?? false)
    @if ($agenda === 'today')
        @include('tasks._page_tools')
    @endif

    @can('tasks.create')
        <form method="POST" action="{{ route('tasks.store') }}" data-ajax data-quick-add data-success="Tugas ditambahkan" class="task-composer">
            @csrf
            @if ($project)<input type="hidden" name="project_id" value="{{ $project->id }}">@endif
            <label class="task-composer-title">
                <span class="task-composer-icon"><x-icon name="plus" /></span>
                <input id="quick-task-title" class="scroll-mt-20" type="text" name="title" value="{{ old('title') }}" placeholder="Tambah tugas baru…" required maxlength="255" autocomplete="off" aria-label="Tambah tugas">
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
@endif

<div data-task-results>
    @include('tasks._list')
</div>
