<div class="panel relative overflow-x-auto" tabindex="0" role="region" aria-label="Tabel tugas">
    <table class="w-full min-w-[52rem] table-auto text-left text-sm">
        <thead class="border-b border-line text-xs text-muted">
            <tr>
                @foreach (['Status', 'Tugas', 'Tenggat', 'Prioritas', 'PIC', 'Kategori', 'Tindakan'] as $heading)
                    <th scope="col" class="px-3 py-3 font-semibold {{ in_array($heading, ['Status', 'Tindakan'], true) ? 'w-px' : '' }}">
                        <span @class(['sr-only' => in_array($heading, ['Status', 'Tindakan'], true)])>{{ $heading }}</span>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody class="rows">
            @foreach ($tasks as $task)
                @php
                    $overdue = $task->due_date && ! $task->is_completed && $task->due_date->toDateString() < now('Asia/Jakarta')->toDateString();
                @endphp
                <tr class="align-top transition-colors hover:bg-soft/50">
                    <td class="py-1.5 pl-2">@include('tasks._check', ['onDashboard' => true])<span class="ml-1 block whitespace-nowrap text-xs text-muted">{{ \App\Models\Task::STATUS_LABELS[$task->status] }}</span></td>
                    <td class="min-w-52 px-3 py-3.5 [overflow-wrap:anywhere]">
                        <p class="font-medium {{ $task->is_completed ? 'task-title-done' : '' }}">{{ $task->title }}</p>
                        @if ($task->description)<p class="mt-0.5 line-clamp-2 text-xs text-muted">{{ $task->description }}</p>@endif
                        @if ($task->directive_id && $task->user_id === auth()->id())
                            <a class="link mt-1 inline-block text-xs" href="{{ route('directives.show', $task->directive_id) }}">Lihat arahan</a>
                        @endif
                    </td>
                    <td class="px-3 py-3.5 whitespace-nowrap {{ $overdue ? 'font-medium text-danger' : '' }}">
                        @if ($task->due_date)<time datetime="{{ $task->due_date->toDateString() }}">{{ $task->due_date->locale('id')->translatedFormat('j M Y') }}</time>@if ($overdue)<span class="block text-xs">Lewat tenggat</span>@endif @else<span class="text-muted">—</span>@endif
                    </td>
                    <td class="px-3 py-3.5"><span class="badge {{ $task->priority === 'high' ? 'badge-warn' : '' }}">{{ match ($task->priority) { 'high' => 'Tinggi', 'low' => 'Rendah', default => 'Sedang' } }}</span></td>
                    <td class="min-w-24 px-3 py-3.5 break-words">{{ ($task->assignedUser?->name ?? $task->assignee) ?: '—' }}</td>
                    <td class="min-w-28 px-3 py-3.5 break-words">{{ $task->category ?: '—' }}</td>
                    <td class="py-1.5 pr-2"><div class="task-actions justify-end">@include('tasks._row_actions', ['onDashboard' => true])</div></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
