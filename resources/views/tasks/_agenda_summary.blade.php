<summary class="cursor-pointer list-none rounded-lg" data-focus-key="{{ $focusKey }}">
    <h2 id="{{ $headingId }}" class="agenda-heading min-h-11">
        <x-icon :name="$icon" />
        <span class="section-title">{{ $label }}</span>
        @if ($hint ?? null)
            <span class="text-[.8125rem] font-normal text-muted min-[44.01rem]:hidden">{{ $hint }}</span>
        @endif
        <span class="agenda-count">{{ $count }}<span class="sr-only"> tugas</span></span>
        <x-icon name="chevron-right" class="size-3.5 text-muted group-open/agenda:rotate-90" />
    </h2>
</summary>
