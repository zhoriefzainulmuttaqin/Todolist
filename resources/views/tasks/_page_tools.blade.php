<div @class(['task-page-tools', 'today-tools' => $agenda === 'today'])>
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
        <a class="btn" href="{{ route('directives.create', $project ? ['project' => $project->id] : []) }}"><x-icon name="sparkles" /><span>Impor <span class="max-[44rem]:hidden">dari </span>chat AI</span></a>
    @endcan
</div>
