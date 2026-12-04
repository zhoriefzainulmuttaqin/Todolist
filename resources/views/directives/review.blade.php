@extends('layouts.app')

@section('title', $editing ? 'Sunting draf arahan' : 'Tinjau draf arahan')

@section('content')
    @php $published = $directive->isPublished(); @endphp
    <div class="management-document">
        <a class="back" href="{{ $published ? route('directives.show', $directive) : route('directives.index') }}">
            <x-icon name="arrow-left" />{{ $published ? 'Arahan terbit' : 'Semua arahan' }}
        </a>
        <header class="page-header">
            <div class="min-w-0">
                <p class="badge badge-warn mb-2">{{ $published ? 'Draf revisi' : 'Draf arahan' }}</p>
                <h1 class="page-title [overflow-wrap:anywhere]">{{ $draft['title'] }}</h1>
                @if ($draft['project'])<p class="page-subtitle [overflow-wrap:anywhere]">{{ $draft['project'] }}</p>@endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @unless ($editing)
                    <a href="{{ route('directives.review', ['id' => $directive, 'edit' => 1]) }}" class="btn"><x-icon name="edit" />Sunting draf dan pilihan</a>
                @endunless
                @if ($published)
                    @php $cancelVersion = $editing ? old('version', $directive->draft_version) : $directive->draft_version; @endphp
                    <form method="POST" action="{{ route('directives.revision.cancel', $directive) }}"
                          data-confirm="Buang perubahan dalam draf revisi ini?" data-confirm-label="Batalkan revisi">
                        @csrf @method('DELETE')
                        <input type="hidden" name="version" value="{{ is_scalar($cancelVersion) ? $cancelVersion : '' }}">
                        <button type="submit" class="btn btn-quiet btn-danger">Batalkan revisi</button>
                    </form>
                @endif
            </div>
        </header>

        @if ($errors->any())
            <div class="mb-4">@include('layouts.errors')</div>
        @endif

        @if ($editing)
            @include('directives._draft_form')
        @else
            @php
                $selected = count(array_filter(array_column(array_column($operations, 'item'), 'selected')));
                $conflict = in_array('conflict', array_column($operations, 'kind'), true);
                $disabled = $conflict || (! $published && $selected === 0);
                $labels = [
                    'add' => 'Akan ditambahkan', 'update' => 'Akan diubah', 'archive' => 'Akan diarsipkan',
                    'retain' => 'Dipertahankan', 'omit' => 'Tidak disertakan', 'conflict' => 'Perlu diselaraskan',
                ];
                $tones = ['add' => 'badge-good', 'update' => 'badge-warn', 'archive' => 'badge-danger', 'conflict' => 'badge-danger'];
                $fieldLabels = [
                    'title' => 'Nama tugas', 'stage' => 'Tahap', 'assignee' => 'PIC yang disebutkan', 'due_date' => 'Tenggat',
                    'priority' => 'Prioritas', 'description' => 'Deskripsi', 'category' => 'Kategori', 'work_type' => 'Jenis pekerjaan',
                ];
                $priorities = ['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi'];
                $workTypes = \App\Models\Task::WORK_TYPE_LABELS;
                $displayValue = static fn ($field, $value) => match ($field) {
                    'priority' => $priorities[$value] ?? '–',
                    'work_type' => $workTypes[$value ?? 'execute'] ?? '–',
                    default => $value ?? '–',
                };
            @endphp
            <div class="grid gap-5">
                <section class="panel pad document-summary" aria-labelledby="summary">
                    <h2 id="summary" class="section-title">Rangkuman</h2>
                    <p class="mt-2 text-sm leading-relaxed whitespace-pre-wrap text-muted [overflow-wrap:anywhere]">{{ $draft['summary'] }}</p>
                    @if ($draft['questions'])
                        <div class="review-questions">
                            <h3 class="font-semibold">Perlu dikonfirmasi</h3>
                            <ul class="mt-2 list-disc space-y-1.5 pl-5 text-sm text-muted">
                                @foreach ($draft['questions'] as $question)
                                    <li class="whitespace-pre-wrap [overflow-wrap:anywhere]">{{ $question }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>

                <section aria-labelledby="checklist">
                    <h2 id="checklist" class="section-title mb-3">Checklist tugas</h2>
                    @if ($operations === [])
                        <x-empty-state title="Belum ada tugas di draf ini" icon="list-checks" />
                    @else
                        <ul class="panel rows overflow-hidden">
                            @foreach ($operations as $operation)
                                @php
                                    $item = $operation['item'];
                                    $kind = $operation['kind'];
                                    $assignedName = $operation['task']?->assignedUser?->name;
                                @endphp
                                <li class="review-operation">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <h3 class="min-w-0 font-semibold [overflow-wrap:anywhere]">{{ $item['title'] }}</h3>
                                        <span class="badge {{ $tones[$kind] ?? '' }}">{{ $labels[$kind] }}</span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted">
                                        <span class="badge"><span class="sr-only">Jenis pekerjaan</span> {{ $workTypes[$item['work_type'] ?? 'execute'] }}</span>
                                        @if ($item['stage'])<span class="[overflow-wrap:anywhere]">{{ $item['stage'] }}</span>@endif
                                        @if ($assignedName)<span class="[overflow-wrap:anywhere]">PIC {{ $assignedName }}</span>@endif
                                        @if ($item['assignee'] !== null && $item['assignee'] !== $assignedName)
                                            <span class="[overflow-wrap:anywhere]">{{ $assignedName ? 'Disebut dalam arahan' : 'PIC' }} {{ $item['assignee'] }}</span>
                                        @endif
                                        @if ($item['due_date'])
                                            <time datetime="{{ $item['due_date'] }}">{{ $item['due_date'] }}</time>
                                        @endif
                                        <span>Prioritas {{ $priorities[$item['priority']] ?? $item['priority'] }}</span>
                                    </div>
                                    @if ($item['description'])
                                        <p class="text-sm whitespace-pre-wrap text-muted [overflow-wrap:anywhere]">{{ $item['description'] }}</p>
                                    @endif
                                    @if ($kind === 'conflict' && $operation['task'] === null)
                                        <p class="text-sm text-danger">Tugas ini sudah tidak aktif. Buka sunting draf untuk melepasnya dari pilihan.</p>
                                    @endif
                                    @if ($operation['before'] !== [])
                                        <dl class="review-diff">
                                            @foreach ($operation['before'] as $field => $before)
                                                @php $after = $operation['values'][$field]; @endphp
                                                <div>
                                                    <dt class="font-medium">
                                                        {{ $fieldLabels[$field] }}
                                                        @if (in_array($field, $operation['conflicts'], true))
                                                            <span class="text-xs text-danger">Berubah pada tugas</span>
                                                        @endif
                                                    </dt>
                                                    <dd class="whitespace-pre-wrap text-muted [overflow-wrap:anywhere]">Saat ini {{ $displayValue($field, $before) }}</dd>
                                                    <dd class="whitespace-pre-wrap [overflow-wrap:anywhere]">Usulan {{ $displayValue($field, $after) }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <form method="POST" action="{{ route('directives.publish', $directive) }}" class="panel review-publish">
                    @csrf
                    <input type="hidden" name="version" value="{{ $directive->draft_version }}">
                    @if ($conflict)
                        <p class="text-sm text-danger">Selaraskan perubahan tugas sebelum menerbitkan revisi.</p>
                    @elseif (! $published && $selected === 0)
                        <p class="text-sm text-muted">Pilih setidaknya satu tugas untuk diterbitkan.</p>
                    @else
                        <p class="text-sm text-muted">{{ $selected }} tugas dipilih.</p>
                    @endif
                    <button type="submit" class="btn btn-primary" @disabled($disabled)>{{ $published ? 'Terbitkan revisi' : 'Terbitkan tugas' }}</button>
                </form>
            </div>
        @endif
    </div>
@endsection
