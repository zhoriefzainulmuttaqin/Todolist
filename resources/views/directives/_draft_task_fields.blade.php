@php
    $field = fn (string $property): string => $value("{$key}.{$property}", $item[$property] ?? '');
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <label class="field sm:col-span-2">
        Nama tugas
        <input name="{{ $name }}[title]" maxlength="255" @required($required) class="input" value="{{ $field('title') }}">
    </label>
    <label class="field">
        Tahap
        <input name="{{ $name }}[stage]" maxlength="80" @required($required && ! isset($item['task_id'])) class="input" value="{{ $field('stage') }}">
    </label>
    <label class="field">
        PIC yang disebutkan
        <input name="{{ $name }}[assignee]" maxlength="120" class="input" value="{{ $field('assignee') }}">
    </label>
    <label class="field">
        Tenggat
        <input type="date" name="{{ $name }}[due_date]" class="input" value="{{ $field('due_date') }}">
    </label>
    <label class="field">
        Prioritas
        <select name="{{ $name }}[priority]" class="input">
            @unless ($required)<option value="">Default (Sedang)</option>@endunless
            @foreach (['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi'] as $priority => $label)
                <option value="{{ $priority }}" @selected($field('priority') === $priority)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label class="field sm:col-span-2">
        Deskripsi
        <textarea name="{{ $name }}[description]" rows="2" maxlength="2000" class="input">{{ $field('description') }}</textarea>
    </label>
</div>
