@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <header class="page-header">
        <div>
            <h1 class="page-title">Pengguna</h1>
            <p class="page-subtitle">Kelola akun, peran, dan status akses. {{ $users->count() }} akun terdaftar.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><x-icon name="plus" />Tambah pengguna</a>
    </header>

    @if ($users->isEmpty())
        <x-empty-state title="Belum ada pengguna" icon="users" />
    @else
        <ul class="panel rows overflow-hidden">
            @foreach ($users as $u)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 py-3 pr-2 pl-4 transition-colors hover:bg-soft/50 sm:flex-nowrap sm:pl-5">
                    <div class="flex min-w-0 flex-1 basis-full items-center gap-3 sm:basis-auto">
                        <span class="avatar" aria-hidden="true">{{ mb_substr($u->name, 0, 1) }}</span>
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2 text-sm font-semibold [overflow-wrap:anywhere]">{{ $u->name }}
                                @if ($u->is(auth()->user())) <span class="badge">Anda</span> @endif
                            </p>
                            <p class="text-xs text-muted [overflow-wrap:anywhere]">{{ $u->email }} · {{ $u->tasks_count }} tugas</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 pl-12 sm:pl-0">
                        <span class="badge">{{ $u->getRoleNames()->first() ?? 'Tanpa peran' }}</span>
                        @if ($u->is_active)<span class="badge badge-good">Aktif</span>@else<span class="badge badge-warn">Nonaktif</span>@endif
                    </div>
                    <div class="ml-auto flex w-20 items-center justify-end">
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
    @endif
@endsection
