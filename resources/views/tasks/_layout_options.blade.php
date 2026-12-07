<nav class="task-layouts" aria-label="Tampilan tugas">
    @foreach ($layoutOptions as $mode => [$label, $icon])
        <a class="task-layout" @if ($layout === $mode) aria-current="page" @endif
           href="{{ route('tasks.index', $agendaQuery + $filterQuery + ($mode === 'list' ? [] : ['layout' => $mode]) + ($mode === 'calendar' && $month ? ['month' => $month->format('Y-m')] : [])) }}">
            <x-icon :name="$icon" /><span>{{ $label }}</span>
        </a>
    @endforeach
</nav>
