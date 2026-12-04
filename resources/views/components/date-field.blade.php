@props([
    'name',
    'label',
    'value' => null,
    'required' => false,
    'submitOnSelect' => false,
])

@php($fieldId = 'date-'.trim(preg_replace('/[^a-z0-9_-]+/i', '-', $name), '-'))

<div {{ $attributes->class(['date-field', 'field' => ! $submitOnSelect]) }} data-date-field data-label="{{ $label }}" @if ($submitOnSelect) data-date-submit @endif>
    @unless ($submitOnSelect)
        <label for="{{ $fieldId }}" data-date-label>{{ $label }}</label>
    @endunless
    <input class="input" type="date" id="{{ $fieldId }}" name="{{ $name }}" value="{{ is_scalar($value) ? $value : '' }}"
           aria-label="{{ $label }}" @required($required) data-date-input>
    <button class="{{ $submitOnSelect ? 'btn' : 'input' }} date-field-trigger" type="button" id="{{ $fieldId }}-trigger"
            aria-haspopup="dialog" aria-controls="date-picker-dialog" aria-describedby="{{ $fieldId }}-error" data-date-trigger hidden>
        <x-icon name="calendar" />
        <span data-date-value>{{ $submitOnSelect ? $label : 'Pilih tanggal' }}</span>
    </button>
    <span id="{{ $fieldId }}-error" class="hint text-danger" data-date-error hidden></span>
</div>
