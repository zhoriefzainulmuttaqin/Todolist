@if ($editingTask)
    <label class="field">
        Tenggat
        <input type="date" name="due_date" value="{{ old('due_date', $editingTask->due_date?->toDateString()) }}" class="input">
    </label>
@endif
<fieldset class="field">
    <legend class="mb-1.5">Prioritas</legend>
    <div class="segmented">
        @foreach (['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi'] as $value => $label)
            <label>
                <input type="radio" name="priority" value="{{ $value }}" @checked(old('priority', $editingTask?->priority ?? 'medium') === $value)>
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </div>
</fieldset>
<label class="field">
    Kategori
    <input type="text" name="category" maxlength="50" value="{{ old('category', $editingTask?->category) }}" placeholder="Misalnya Keuangan" class="input">
</label>
@if ($editingTask)
    <div class="field">
        <span>Status</span>
        <p class="task-status w-fit" data-status="{{ $editingTask->status }}">{{ \App\Models\Task::STATUS_LABELS[$editingTask->status] }}</p>
    </div>
    <label class="field">
        Nama PIC dari arahan
        <input type="text" name="assignee" maxlength="120" value="{{ old('assignee', $editingTask->assignee) }}" placeholder="Nama yang disebutkan" class="input">
    </label>
@endif
<label class="field">
    Akun PIC
    <select name="assigned_user_id" class="input">
        <option value="">Belum ditugaskan</option>
        @foreach ($assignableUsers as $person)
            <option value="{{ $person->id }}" @selected((string) old('assigned_user_id', $editingTask?->assigned_user_id) === (string) $person->id)>{{ $person->name }}{{ $person->is_active ? '' : ' (nonaktif)' }}</option>
        @endforeach
    </select>
</label>
<label class="field sm:col-span-2">
    Deskripsi
    <textarea name="description" rows="{{ $editingTask ? 5 : 2 }}" maxlength="2000" placeholder="Catatan atau kriteria selesai" class="input">{{ old('description', $editingTask?->description) }}</textarea>
</label>
