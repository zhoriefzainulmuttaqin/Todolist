@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <header class="page-header">
        <div>
            <h1 class="page-title">Pengguna</h1>
            <p class="page-subtitle">Kelola akun anggota tim dan akses mereka ke ruang kerja.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><x-icon name="plus" />Tambah pengguna</a>
    </header>

    @if ($users->isEmpty())
        <x-empty-state title="Belum ada pengguna" icon="users" />
    @else
        <section class="panel directory-panel" aria-labelledby="users-heading">
            <div class="directory-heading">
                <h2 id="users-heading" class="section-title">Akun terdaftar</h2>
                <span class="directory-count">{{ $users->count() }}</span>
            </div>
            <ul class="rows">
                @foreach ($users as $u)
                    <li class="user-entry">
                        <div class="user-identity">
                            <span class="avatar" aria-hidden="true">{{ mb_substr($u->name, 0, 1) }}</span>
                            <div class="min-w-0">
                                <p class="flex flex-wrap items-center gap-2 text-sm font-semibold [overflow-wrap:anywhere]">{{ $u->name }}
                                    @if ($u->is(auth()->user())) <span class="badge">Anda</span> @endif
                                </p>
                                <p class="text-xs text-muted [overflow-wrap:anywhere]">{{ $u->email }}</p>
                            </div>
                        </div>
                        <div class="user-meta">
                            <span class="user-role">{{ $u->getRoleNames()->first() ?? 'Tanpa peran' }}</span>
                            @if ($u->is_active)<span class="badge badge-good">Aktif</span>@else<span class="badge badge-warn">Nonaktif</span>@endif
                            <span class="user-task-count">{{ $u->tasks_count }} tugas</span>
                        </div>
                        <div class="user-actions">
                            @if (! $u->isSuperadmin() || auth()->user()->isSuperadmin())
                                <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-quiet btn-icon" aria-label="Edit pengguna {{ $u->name }}" title="Edit"><x-icon name="edit" /></a>
                                @unless ($u->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" data-confirm="Hapus akun {{ $u->name }}? Tindakan ini tidak dapat dibatalkan." data-confirm-label="Hapus akun">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-quiet btn-danger btn-icon" aria-label="Hapus pengguna {{ $u->name }}" title="Hapus"><x-icon name="trash" /></button>
                                    </form>
                                @endunless
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
