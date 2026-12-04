@php
    $filterQuery = array_filter(['filter' => $filter === 'all' ? null : $filter, 'q' => $search], fn ($value) => $value !== null && $value !== '');
    $clearSearchUrl = route('tasks.index', $displayQuery + ($filter === 'all' ? [] : ['filter' => $filter]));
@endphp

<section class="mb-5 flex items-center gap-3" aria-label="Progres tugas">
    <progress class="bar flex-1" value="{{ $progress }}" max="100" aria-label="Progres keseluruhan">{{ $progress }}%</progress>
    <p class="text-xs font-medium text-muted tabular-nums">{{ $counts['completed'] }}/{{ $counts['all'] }} selesai · {{ $progress }}%</p>
</section>

<section class="mb-4 flex flex-wrap items-center gap-2" aria-label="Pengaturan tampilan tugas">
    <nav class="tabs max-sm:w-full" aria-label="Saring berdasarkan status">
        @foreach (['all' => 'Semua', 'active' => 'Aktif', 'completed' => 'Selesai'] as $key => $label)
            <a data-nav data-focus-key="filter-{{ $key }}" class="tab" @if ($filter === $key) aria-current="true" @endif
               href="{{ route('tasks.index', $displayQuery + array_replace($filterQuery, ['filter' => $key === 'all' ? null : $key])) }}">{{ $label }} <span class="tab-count">{{ $counts[$key] }}</span></a>
        @endforeach
    </nav>
    <nav class="tabs max-sm:w-full" aria-label="Tampilan tugas">
        @foreach (['list' => ['List', 'list'], 'board' => ['Board', 'board'], 'calendar' => ['Kalender', 'calendar'], 'table' => ['Tabel', 'table']] as $mode => [$label, $icon])
            <a class="tab" @if ($layout === $mode) aria-current="true" @endif title="{{ $label }}"
               href="{{ route('tasks.index', $agendaQuery + $filterQuery + ($mode === 'list' ? [] : ['layout' => $mode]) + ($mode === 'calendar' && $month ? ['month' => $month->format('Y-m')] : [])) }}"><x-icon :name="$icon" /><span class="max-[26rem]:sr-only">{{ $label }}</span></a>
        @endforeach
    </nav>
    <form method="GET" action="{{ route('tasks.index') }}" data-search role="search" class="w-full lg:ml-auto lg:w-60">
        @foreach ($displayQuery as $field => $value)
            <input type="hidden" name="{{ $field }}" value="{{ $value }}">
        @endforeach
        @if ($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
        <div class="input-wrap">
            <x-icon name="search" />
            <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Cari tugas atau PIC" aria-label="Cari tugas atau PIC" enterkeyhint="search">
            <button type="submit" class="btn btn-quiet btn-icon input-action" aria-label="Cari" title="Cari" data-focus-key="search"><x-icon name="chevron-right" /></button>
        </div>
    </form>
</section>

@if ($search !== '')
    <p class="mb-3 text-sm text-muted [overflow-wrap:anywhere]">
        Hasil untuk “{{ $search }}” ·
        <a class="link" href="{{ $clearSearchUrl }}" data-nav data-focus-key="search">Hapus pencarian</a>
    </p>
@endif

@if ($layout === 'calendar')
    @include('tasks.layouts.calendar')
@elseif ($tasks->isEmpty())
    @php
        $emptyTitle = $search !== '' ? 'Tidak ada hasil' : match ($filter) {
            'active' => 'Tidak ada tugas aktif',
            'completed' => 'Belum ada tugas selesai',
            default => match ($agenda) {
                'upcoming' => 'Belum ada tugas mendatang',
                'today' => 'Tidak ada tugas hari ini',
                'date' => 'Tidak ada tugas pada tanggal ini',
                default => 'Belum ada tugas',
            },
        };
    @endphp
    <x-empty-state :title="$emptyTitle" :icon="$search !== '' ? 'search' : ($filter === 'completed' ? 'check' : 'list-checks')">
        @if ($search !== '')
            Coba kata kunci lain atau hapus pencarian.
        @elseif ($filter !== 'completed')
            @can('tasks.create')
                Tulis tugas baru pada kolom di atas.
            @endcan
        @else
            Tugas yang Anda selesaikan akan muncul di sini.
        @endif
    </x-empty-state>
@elseif ($layout === 'board')
    @include('tasks.layouts.board')
@elseif ($layout === 'table')
    @include('tasks.layouts.table')
@else
    <div class="grid gap-5" aria-label="Daftar pekerjaan" role="region">
        @foreach ($groups as $day => $dayTasks)
            <section>
                @if ($day !== '')
                    <h2 class="mb-2 flex items-center gap-2 px-1 text-sm font-semibold {{ $day === 'overdue' ? 'text-danger' : '' }}">
                        @if ($day === 'overdue')
                            <x-icon name="alert" />Terlambat
                        @elseif ($agenda === 'upcoming')
                            <a class="link" href="{{ route('tasks.index', ['view' => 'date', 'date' => $day]) }}">{{ $dayTasks->first()->due_date->locale('id')->translatedFormat('l, j F Y') }}</a>
                        @else
                            Tenggat hari ini
                        @endif
                        <span class="badge">{{ $dayTasks->count() }}</span>
                    </h2>
                @endif
                <ul class="panel rows overflow-hidden">
                    @foreach ($dayTasks as $task)
                        @include('tasks._row', ['onDashboard' => true])
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
@endif

@if ($layout !== 'calendar' && $tasks->hasPages())
    <div class="mt-5">{{ $tasks->links() }}</div>
@endif

@if ($agenda === 'all' && $layout !== 'calendar' && $counts['completed'] > 0)
    @can('tasks.delete')
        <form method="POST" action="{{ route('tasks.clear') }}" data-ajax data-success="Tugas selesai dibersihkan" data-confirm="Hapus semua tugas selesai? Tindakan ini tidak dapat dibatalkan." data-confirm-label="Hapus semua" class="mt-4 flex justify-end">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-quiet btn-danger"><x-icon name="trash" />Bersihkan {{ $counts['completed'] }} tugas selesai</button>
        </form>
    @endcan
@endif
