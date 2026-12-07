@php
    $context = $displayQuery + $filterQuery + ($layout !== 'calendar' && $tasks->currentPage() > 1 ? ['page' => $tasks->currentPage()] : []);
    $pickerQuery = $context + ['pick_focus' => 1];
@endphp
@if ($focusOptions === null)
    <a class="link agenda-more" href="{{ route('tasks.index', $pickerQuery) }}#focus-picker" data-nav data-focus-key="focus-picker-search">
        <x-icon name="plus" /> Pilih tugas fokus
    </a>
@else
    <div id="focus-picker" class="grid gap-2 border-t border-line p-3">
        <form method="GET" action="{{ route('tasks.index') }}#focus-picker" data-search>
            @foreach ($pickerQuery as $field => $value)
                <input type="hidden" name="{{ $field }}" value="{{ $value }}">
            @endforeach
            <label class="field" for="focus-search">Cari tugas fokus</label>
            <div class="mt-1 flex gap-1">
                <input id="focus-search" class="input min-w-0 flex-1" type="search" name="focus_search" value="{{ $focusSearch }}" maxlength="255" enterkeyhint="search" data-focus-key="focus-picker-search">
                <button class="btn btn-icon" type="submit" aria-label="Cari tugas fokus" title="Cari tugas fokus" data-focus-key="focus-picker-search"><x-icon name="search" /></button>
            </div>
        </form>
        @if ($focusOptions->isNotEmpty())
            <ul class="max-h-64 divide-y divide-line overflow-y-auto">
                @foreach ($focusOptions as $option)
                    <li>
                        <form method="POST" action="{{ route('tasks.focus', $option) }}" data-ajax data-success="Tugas ditambahkan ke fokus hari ini">
                            @csrf @method('PATCH')
                            <input type="hidden" name="focused" value="1">
                            <button type="submit" class="flex min-h-11 w-full items-center justify-between gap-2 rounded px-1 py-2 text-left hover:bg-soft" data-focus-key="focus-heading" aria-label="Tambahkan {{ $option->title }} ke fokus hari ini">
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold [overflow-wrap:anywhere]">{{ $option->title }}</span>
                                    @if ($option->due_date)
                                        @include('tasks._due_action', ['task' => $option, 'allowReschedule' => false])
                                    @endif
                                </span>
                                <x-icon name="plus" class="shrink-0 text-accent" />
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-sm text-muted">{{ $focusSearch === '' ? 'Belum ada tugas aktif yang bisa dipilih.' : 'Tidak ada tugas yang cocok dengan pencarian.' }}</p>
        @endif
        <div class="flex flex-wrap items-center gap-3 text-sm">
            @if ($focusOptions->previousPageUrl())
                <a class="link" href="{{ $focusOptions->previousPageUrl() }}" data-nav data-focus-key="focus-picker-search">Sebelumnya</a>
            @endif
            @if ($focusOptions->hasMorePages())
                <a class="link" href="{{ $focusOptions->nextPageUrl() }}" data-nav data-focus-key="focus-picker-search">Berikutnya</a>
            @endif
            <a class="link ml-auto" href="{{ route('tasks.index', $context) }}#today-focus" data-nav data-focus-key="focus-heading">Tutup pemilih</a>
        </div>
    </div>
@endif
