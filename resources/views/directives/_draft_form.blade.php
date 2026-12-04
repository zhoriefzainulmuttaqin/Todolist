@php
    $value = static function (string $key, mixed $default = ''): string {
        $input = old($key, $default);

        return is_scalar($input) ? (string) $input : '';
    };
    $questions = $draft['questions'];
    if (count($questions) < \App\Support\DirectivePayload::MAX_QUESTIONS) {
        $questions[] = '';
    }
@endphp

<form method="POST" action="{{ route('directives.draft.update', $directive) }}" class="grid gap-5">
    @csrf @method('PATCH')
    <input type="hidden" name="version" value="{{ $value('version', $directive->draft_version) }}">

    <section class="panel pad draft-details" aria-labelledby="draft-details">
        <h2 id="draft-details" class="section-title sm:col-span-2">Isi arahan</h2>
        <label class="field">
            Judul arahan
            <input name="title" maxlength="150" required class="input" value="{{ $value('title', $draft['title']) }}">
        </label>
        <label class="field">
            Proyek
            <input name="project" maxlength="50" class="input" value="{{ $value('project', $draft['project']) }}">
        </label>
        <label class="field sm:col-span-2">
            Rangkuman
            <textarea name="summary" rows="4" maxlength="4000" required class="input">{{ $value('summary', $draft['summary']) }}</textarea>
        </label>
        @foreach ($questions as $index => $question)
            <label class="field sm:col-span-2">
                {{ $question === '' ? 'Tambah pertanyaan (opsional)' : 'Pertanyaan untuk dikonfirmasi' }}
                <textarea name="questions[{{ $index }}]" rows="2" maxlength="500" class="input">{{ $value("questions.{$index}", $question) }}</textarea>
            </label>
        @endforeach
    </section>

    <section class="grid gap-3" aria-labelledby="draft-checklist">
        <div>
            <h2 id="draft-checklist" class="section-title">Pilihan tugas</h2>
            <p class="mt-1 text-sm text-muted">
                {{ $published ? 'Kosongkan centang tugas lama untuk mengarsipkannya saat revisi terbit.' : 'Centang tugas yang akan diterbitkan.' }}
            </p>
        </div>
        @foreach ($draft['tasks'] as $index => $item)
            <fieldset class="panel pad draft-task">
                <legend class="sr-only">{{ $item['title'] }}</legend>
                @if ($item['task_id'] !== null)
                    <input type="hidden" name="tasks[{{ $index }}][task_id]" value="{{ $item['task_id'] }}">
                @endif
                <input type="hidden" name="tasks[{{ $index }}][selected]" value="0">
                <label class="draft-selection">
                    <input type="checkbox" class="checkbox" name="tasks[{{ $index }}][selected]" value="1"
                           @checked((bool) $value("tasks.{$index}.selected", $item['selected']))>
                    Sertakan saat terbit
                </label>
                @include('directives._draft_task_fields', ['name' => "tasks[{$index}]", 'key' => "tasks.{$index}", 'item' => $item, 'required' => true])
            </fieldset>
        @endforeach
        @if (count($draft['tasks']) < \App\Support\DirectivePayload::maxReviewRows(count($draft['base_tasks'])))
            <details class="panel px-4 py-1 sm:px-6" @if (old('new_task.title') || $errors->has('tasks.'.count($draft['tasks']).'.*')) open @endif>
                <summary class="disclosure">Tambah tugas</summary>
                <div class="pb-4">
                    @include('directives._draft_task_fields', ['name' => 'new_task', 'key' => 'new_task', 'item' => [], 'required' => false])
                </div>
            </details>
        @endif
    </section>

    <div class="management-footer">
        <a href="{{ route('directives.review', $directive) }}" class="btn btn-quiet">Batal</a>
        <button type="submit" class="btn btn-primary">Simpan dan tinjau</button>
    </div>
</form>
