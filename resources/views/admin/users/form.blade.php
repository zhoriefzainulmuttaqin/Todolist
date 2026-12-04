@extends('layouts.app')

@section('title', $user->exists ? 'Edit pengguna' : 'Tambah pengguna')

@section('content')
    @php $isSelf = $user->exists && $user->is(auth()->user()); @endphp
    <div class="management-document">
        <a class="back" href="{{ route('admin.users.index') }}"><x-icon name="arrow-left" />Pengguna</a>
        <header class="page-header"><h1 class="page-title">{{ $user->exists ? 'Edit pengguna' : 'Tambah pengguna' }}</h1></header>

        <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="grid gap-4">
            @csrf
            @if ($user->exists) @method('PUT') @endif
            @include('layouts.errors')

            <fieldset class="panel pad account-section">
                <legend class="sr-only">Profil</legend>
                <p class="section-title" aria-hidden="true"><x-icon name="user" />Profil</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="field">
                        Nama
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="255" required class="input" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
                    </label>
                    <label class="field">
                        Email
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" maxlength="255" required class="input" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                    </label>
                </div>
            </fieldset>

            <fieldset class="panel pad account-section">
                <legend class="sr-only">Kata sandi</legend>
                <div>
                    <p class="section-title" aria-hidden="true"><x-icon name="eye" />Kata sandi</p>
                    <p id="password-help" class="mt-2 text-sm text-muted">{{ $user->exists ? 'Kosongkan jika kata sandi tetap sama.' : 'Minimal 8 karakter.' }}</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="field">
                        <label for="password">Kata sandi</label>
                        <div class="input-wrap">
                            <input id="password" type="password" name="password" @required(! $user->exists) minlength="8" autocomplete="new-password" class="input" aria-describedby="password-help" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
                            <button type="button" class="btn btn-quiet btn-icon input-action" data-toggle-password="password password_confirmation" aria-label="Tampilkan kata sandi" aria-pressed="false"><x-icon name="eye" /></button>
                        </div>
                    </div>
                    <label class="field">
                        Ulangi kata sandi
                        <input id="password_confirmation" type="password" name="password_confirmation" @required(! $user->exists) autocomplete="new-password" class="input">
                    </label>
                </div>
            </fieldset>

            <fieldset class="panel pad account-section">
                <legend class="sr-only">Akses</legend>
                <p class="section-title" aria-hidden="true"><x-icon name="shield" />Akses</p>
                <div class="grid gap-4">
                    <label class="field">
                        Peran
                        <select name="role" @disabled($isSelf) class="input">
                            @foreach ($roles as $role)
                                <option value="{{ $role->name }}" @selected(old('role', $user->getRoleNames()->first() ?? 'user') === $role->name)>{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if ($isSelf)
                        <input type="hidden" name="role" value="{{ $user->getRoleNames()->first() }}">
                        <p class="text-sm text-muted">Peran dan status akun sendiri tidak dapat diubah dari sini.</p>
                    @else
                        <label class="flex cursor-pointer items-center justify-between gap-4 border-t border-line pt-4">
                            <span class="min-w-0">
                                <span class="block text-sm font-medium">Akun aktif</span>
                                <span class="hint">Akun nonaktif tidak dapat masuk ke aplikasi.</span>
                            </span>
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" role="switch" class="switch" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                        </label>
                    @endif
                </div>
            </fieldset>

            <div class="management-footer">
                <a href="{{ route('admin.users.index') }}" class="btn btn-quiet">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan pengguna</button>
            </div>
        </form>
    </div>
@endsection
