@extends('layouts.app')

@section('title', 'Peran dan hak akses')

@section('content')
    @php
        $groupLabels = ['tasks' => 'Tugas', 'mcp' => 'Konektor AI', 'users' => 'Administrasi', 'roles' => 'Administrasi'];
        $permissionGroups = $permissions->groupBy(fn ($permission) => $groupLabels[\Illuminate\Support\Str::before($permission->name, '.')] ?? 'Lainnya')
            ->sortBy(fn ($group, $label) => array_search($label, ['Tugas', 'Konektor AI', 'Administrasi', 'Lainnya'], true));
    @endphp

    <div class="mx-auto max-w-3xl">
        <header class="page-header">
            <div>
                <h1 class="page-title">Peran dan hak akses</h1>
                <p class="page-subtitle">Atur tindakan yang tersedia untuk setiap peran.</p>
            </div>
        </header>

        <form method="POST" action="{{ route('admin.roles.store') }}" class="panel mb-6 grid gap-3 p-4 sm:px-5">
            @csrf
            @include('layouts.errors')
            <div class="flex flex-wrap items-end gap-2">
                <label class="field min-w-48 flex-1">
                    Tambah peran
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="Nama peran, misalnya editor" required maxlength="50" class="input" aria-describedby="role-help">
                </label>
                <button type="submit" class="btn btn-primary"><x-icon name="plus" />Tambah peran</button>
            </div>
            <p id="role-help" class="hint">Gunakan huruf, angka, tanda hubung, atau garis bawah tanpa spasi.</p>
        </form>

        <section class="panel rows overflow-hidden" aria-label="Daftar peran">
            @foreach ($roles as $role)
                @php
                    $locked = $role->name === 'superadmin';
                    $canDelete = ! $locked && ! in_array($role->name, ['admin', 'user']) && $role->users_count === 0;
                @endphp
                <details class="px-4 py-2 sm:px-5">
                    <summary class="disclosure min-h-12">
                        <span class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                            <x-icon name="shield" class="text-muted" />
                            <span class="[overflow-wrap:anywhere]">{{ $role->name }}</span>
                            <span class="badge">{{ $role->users_count }} pengguna</span>
                            @if ($locked)
                                <span class="badge badge-good">Akses penuh</span>
                            @else
                                <span class="ml-auto text-xs font-normal text-muted">{{ $role->permissions->count() }}/{{ $permissions->count() }} hak akses</span>
                            @endif
                        </span>
                    </summary>
                    @if ($locked)
                        <p class="pt-1 pb-3 text-sm text-muted">Peran superadmin memiliki seluruh hak akses dan dikunci.</p>
                    @else
                        <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="pt-3 pb-2">
                            @csrf @method('PUT')
                            <div class="grid gap-5">
                                @foreach ($permissionGroups as $groupLabel => $groupPermissions)
                                    <fieldset>
                                        <legend class="mb-2 text-xs font-semibold tracking-wide text-muted uppercase">{{ $groupLabel }}<span class="sr-only"> untuk peran {{ $role->name }}</span></legend>
                                        <div class="grid gap-2 sm:grid-cols-2">
                                            @foreach ($groupPermissions as $permission)
                                                <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-line px-3 py-2 text-sm transition-colors hover:bg-soft/50 has-checked:border-accent has-checked:bg-accent-soft">
                                                    <input type="checkbox" class="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked($role->hasPermissionTo($permission->name))>
                                                    <span class="min-w-0">{{ $labels[$permission->name] ?? $permission->name }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endforeach
                            </div>
                            <div class="mt-4 flex flex-wrap items-center justify-end gap-2 border-t border-line pt-3">
                                <button type="submit" class="btn btn-primary">Simpan hak akses</button>
                                @if ($canDelete)
                                    <button type="submit" form="delete-role-{{ $role->id }}" class="btn btn-quiet btn-danger order-first mr-auto"><x-icon name="trash" />Hapus peran</button>
                                @endif
                            </div>
                        </form>
                        @if ($canDelete)
                            <form id="delete-role-{{ $role->id }}" method="POST" action="{{ route('admin.roles.destroy', $role) }}" data-confirm="Hapus peran {{ $role->name }}?" data-confirm-label="Hapus peran">
                                @csrf @method('DELETE')
                            </form>
                        @endif
                    @endif
                </details>
            @endforeach
        </section>
    </div>
@endsection
