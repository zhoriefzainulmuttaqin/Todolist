@extends('layouts.app')

@section('title', 'Peran dan hak akses')

@section('content')
    @php
        $groupLabels = ['tasks' => 'Tugas', 'mcp' => 'Konektor AI', 'users' => 'Administrasi', 'roles' => 'Administrasi'];
        $permissionGroups = $permissions->groupBy(fn ($permission) => $groupLabels[\Illuminate\Support\Str::before($permission->name, '.')] ?? 'Lainnya')
            ->sortBy(fn ($group, $label) => array_search($label, ['Tugas', 'Konektor AI', 'Administrasi', 'Lainnya'], true));
    @endphp

    <div class="management-workspace">
        <header class="page-header">
            <div>
                <h1 class="page-title">Peran dan hak akses</h1>
                <p class="page-subtitle">Atur tindakan yang tersedia untuk setiap peran.</p>
            </div>
        </header>

        <div class="management-split">
            <form method="POST" action="{{ route('admin.roles.store') }}" class="panel pad management-sidebar grid gap-4">
                @csrf
                @include('layouts.errors')
                <span class="management-icon" aria-hidden="true"><x-icon name="shield" /></span>
                <h2 class="section-title">Buat peran</h2>
                <div class="grid gap-3">
                    <label class="field">
                        Nama peran
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="Nama peran, misalnya editor" required maxlength="50" class="input" aria-describedby="role-help">
                    </label>
                    <p id="role-help" class="hint">Gunakan huruf, angka, tanda hubung, atau garis bawah tanpa spasi.</p>
                    <button type="submit" class="btn btn-primary justify-self-start"><x-icon name="plus" />Tambah peran</button>
                </div>
            </form>

            <section class="panel rows overflow-hidden" aria-label="Daftar peran">
                <div class="directory-heading"><h2 class="section-title">Daftar peran</h2><span class="directory-count">{{ $roles->count() }}</span></div>
                @foreach ($roles as $role)
                    @php
                        $locked = $role->name === 'superadmin';
                        $canDelete = ! $locked && ! in_array($role->name, ['admin', 'user']) && $role->users_count === 0;
                    @endphp
                    <details class="management-disclosure">
                        <summary class="disclosure min-h-12">
                            <span class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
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
                                                    <label class="permission-option">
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
    </div>
@endsection
