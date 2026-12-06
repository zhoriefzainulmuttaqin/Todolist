@if ($editingTask)
    <x-date-field name="due_date" label="Tenggat" :value="old('due_date', $editingTask->due_date?->toDateString())" />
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
    Jenis pekerjaan
    <select name="work_type" class="input">
        @foreach (\App\Models\Task::WORK_TYPE_LABELS as $value => $label)
            <option value="{{ $value }}" @selected(old('work_type', $editingTask?->work_type ?? 'execute') === $value)>{{ $label }}</option>
        @endforeach
    </select>
</label>
<div class="field">
    <label for="task-pic-name">PIC (opsional)</label>
    <input id="task-pic-name" type="text" name="assignee" maxlength="120" value="{{ old('assignee', $editingTask?->assignee ?? $editingTask?->picName()) }}" class="input"
           placeholder="Misalnya Iqbal, Asman" aria-describedby="task-pic-hint">
    <span id="task-pic-hint" class="hint">Pisahkan nama dengan koma jika ada beberapa PIC.</span>
</div>
<label class="field">
    Kategori
    <input type="text" name="category" maxlength="50" value="{{ old('category', $editingTask?->category) }}" placeholder="Misalnya Keuangan" class="input">
</label>
@if ($editingTask)
    <div class="field">
        <span>Status saat ini</span>
        <p class="task-status w-fit" data-status="{{ $editingTask->status }}">{{ \App\Models\Task::STATUS_LABELS[$editingTask->status] }}</p>
    </div>
@endif
<label class="field">
    {{ $editingTask ? 'Ubah status (opsional)' : 'Status awal' }}
    <select name="status_change" class="input">
        <option value="">{{ $editingTask ? 'Ikuti status saat ini' : 'Belum dikerjakan' }}</option>
        @foreach (\App\Models\Task::STATUS_LABELS as $value => $label)
            @if ($editingTask || $value !== \App\Models\Task::STATUS_TODO)
                <option value="{{ $value }}" @selected(old('status_change') === $value)>{{ $label }}</option>
            @endif
        @endforeach
    </select>
</label>
<label class="field sm:col-span-2">
    Deskripsi
    <textarea name="description" rows="{{ $editingTask ? 5 : 2 }}" maxlength="2000" placeholder="Catatan atau kriteria selesai" class="input">{{ old('description', $editingTask?->description) }}</textarea>
</label>
@php
    $evidenceUrl = old('evidence_url', $editingTask?->evidence_url);
    if ($evidenceUrl !== null && ! is_string($evidenceUrl)) {
        $evidenceUrl = $editingTask?->evidence_url;
    }
@endphp
<label class="field sm:col-span-2">
    Tautan bukti atau hasil (opsional)
    <input type="url" name="evidence_url" maxlength="2048" value="{{ $evidenceUrl }}" placeholder="https://" class="input">
</label>
<fieldset class="follow-up-fields sm:col-span-2">
    <legend>Tindak lanjut</legend>
    <p class="hint">Tugas berstatus Menunggu muncul di agenda Hari ini saat tanggal tindak lanjut tiba. Tenggat tetap mengikuti tanggal penyelesaian tugas.</p>
    <div class="follow-up-inputs">
        <x-date-field name="follow_up_date" label="Tanggal tindak lanjut" :value="old('follow_up_date', $editingTask?->follow_up_date?->toDateString())" />
        <label class="field">
            Catatan tindak lanjut
            <textarea name="follow_up_note" rows="2" maxlength="1000" class="input" placeholder="Apa yang perlu ditanyakan atau diperiksa?">{{ old('follow_up_note', $editingTask?->follow_up_note) }}</textarea>
        </label>
    </div>
</fieldset>
