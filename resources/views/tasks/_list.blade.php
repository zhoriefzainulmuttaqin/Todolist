@php
    $clearSearchUrl = route('tasks.index', $displayQuery + array_diff_key($filterQuery, ['q' => true]));
    $picKey = $picName === null ? null : \App\Support\TaskPicNames::key($picName);
    $layoutOptions = ['list' => ['Daftar', 'list'], 'board' => ['Papan', 'board'], 'calendar' => ['Kalender', 'calendar'], 'table' => ['Tabel', 'table']];
    $activePic = $picName ?? ($pic !== null ? ($picOptions->firstWhere('id', $pic)?->name ?? 'terpilih') : null);
@endphp

@if ($agenda === 'today')
    <h2 id="task-list-heading" class="section-title mb-3 scroll-mt-20">Daftar berdasarkan tenggat</h2>
@endif

<div class="task-overview">
    <nav class="task-counts" aria-label="Saring berdasarkan status">
        @foreach (['all' => ['Semua', 'list-checks'], 'active' => ['Aktif', 'board'], 'completed' => ['Selesai', 'check']] as $key => [$label, $icon])
            <a data-nav data-focus-key="filter-{{ $key }}" class="task-metric" data-metric="{{ $key }}" @if ($filter === $key) aria-current="true" @endif
               href="{{ route('tasks.index', $displayQuery + array_replace($filterQuery, ['filter' => $key === 'all' ? null : $key])) }}">
                <span class="metric-label"><x-icon :name="$icon" />{{ $label }}</span>
                <strong>{{ $counts[$key] }}</strong>
            </a>
        @endforeach
    </nav>
    <section class="task-progress" aria-label="Progres tugas">
        <div><span class="metric-label">Progres</span><strong>{{ $progress }}%</strong></div>
        <progress class="bar" value="{{ $progress }}" max="100" aria-label="Progres keseluruhan">{{ $progress }}%</progress>
    </section>
</div>

<section class="task-toolbar" aria-label="Pengaturan tampilan tugas">
    <div class="task-layout-desktop">@include('tasks._layout_options')</div>
    <form method="GET" action="{{ route('tasks.index') }}" data-search role="search" class="task-search">
        @if ($project)<input type="hidden" name="project" value="{{ $project->id }}">@endif
        @foreach ($displayQuery as $field => $value)
            <input type="hidden" name="{{ $field }}" value="{{ $value }}">
        @endforeach
        @if ($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
        <div class="input-wrap min-w-0 flex-1">
            <x-icon name="search" />
            <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Cari tugas" aria-label="Cari tugas atau PIC" enterkeyhint="search" data-focus-key="search-input">
            <button type="submit" class="btn btn-quiet btn-icon input-action" aria-label="Cari" title="Cari" data-focus-key="search"><x-icon name="chevron-right" /></button>
        </div>
        @if ($picNames->isNotEmpty() || $picName !== null || $pic !== null)
            <label class="sr-only" for="task-pic-filter">Saring menurut PIC</label>
            @if ($pic !== null && $picName === null)
                <input type="hidden" name="pic" value="{{ $pic }}">
            @endif
            <select id="task-pic-filter" name="pic_name" class="input" data-pic-filter data-focus-key="pic-filter">
                <option value="">{{ $pic !== null && $picName === null ? ($picOptions->firstWhere('id', $pic)?->name ?? 'PIC terpilih') : 'Semua PIC' }}</option>
                @foreach ($picNames as $name)
                    <option value="{{ $name }}" @selected($picKey === \App\Support\TaskPicNames::key($name))>{{ $name }}</option>
                @endforeach
            </select>
        @endif
    </form>
    <details class="task-layout-mobile">
        <summary class="btn btn-quiet"><x-icon :name="$layoutOptions[$layout][1]" />Tampilan · {{ $layoutOptions[$layout][0] }} <x-icon name="chevron-right" class="layout-chevron" /></summary>
        @include('tasks._layout_options')
    </details>
</section>

@if ($activePic !== null)
    <a class="task-filter-chip" href="{{ route('tasks.index', $displayQuery + array_diff_key($filterQuery, ['pic' => true, 'pic_name' => true])) }}"
       data-nav data-focus-key="pic-filter" aria-label="Hapus filter PIC {{ $activePic }}" title="Hapus filter PIC">
        <x-icon name="user" /><span>PIC {{ $activePic }}</span><x-icon name="x" />
    </a>
@endif

@if ($search !== '')
    <p class="mb-3 text-sm text-muted [overflow-wrap:anywhere]">
        Hasil untuk “{{ $search }}” ·
        <a class="link" href="{{ $clearSearchUrl }}" data-nav data-focus-key="search">Hapus pencarian</a>
    </p>
@endif

@if ($layout === 'calendar')
    @include('tasks.layouts.calendar')
@elseif ($layout === 'board')
    @include('tasks.layouts.board')
@elseif ($tasks->isEmpty())
    @php
        $emptyTitle = $search !== '' ? 'Tidak ada hasil' : match ($filter) {
            'active' => 'Tidak ada tugas aktif',
            'completed' => 'Belum ada tugas selesai',
            default => match ($agenda) {
                'upcoming' => 'Belum ada tugas mendatang',
                'today' => 'Tidak ada tenggat yang perlu ditangani',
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
                            <a class="link" href="{{ route('tasks.index', ['view' => 'date', 'date' => $day] + $filterQuery) }}">{{ $dayTasks->first()->due_date->locale('id')->translatedFormat('l, j F Y') }}</a>
                        @else
                            Tenggat hari ini
                        @endif
                        <span class="badge">{{ $dayTasks->count() }}</span>
                    </h2>
                @endif
                <ul class="panel rows task-list-rows">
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

@if ($archiveCount > 0)
    <form method="POST" action="{{ route('tasks.clear', $displayQuery + $filterQuery) }}" data-confirm="Arsipkan {{ $archiveCount }} tugas selesai dalam tampilan ini? Tugas dapat dipulihkan dari Arsip." data-confirm-label="Arsipkan" class="mt-4 flex justify-end">
        @csrf @method('DELETE')
        <button type="submit" class="btn btn-quiet"><x-icon name="inbox" />Arsipkan {{ $archiveCount }} tugas selesai</button>
    </form>
@endif
