@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="w-full max-w-sm">
        <div class="mb-6 flex flex-col items-center text-center">
            <span class="brand-mark size-12 rounded-2xl"><x-icon name="check" class="size-6" /></span>
            <h1 class="page-title mt-4">Masuk ke Todo AI</h1>
            <p class="page-subtitle">Buka daftar tugas dan arahan kerja Anda.</p>
        </div>

        <div class="panel pad">
            <form method="POST" action="{{ route('login') }}" class="grid gap-4">
                @csrf
                @include('layouts.errors')
                <label class="field">
                    Email
                    <input class="input" type="email" name="email" value="{{ old('email') }}" placeholder="nama@perusahaan.com" required autofocus autocomplete="username" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                </label>
                <div class="field">
                    <label for="password">Kata sandi</label>
                    <div class="input-wrap">
                        <input id="password" class="input" type="password" name="password" required autocomplete="current-password">
                        <button type="button" class="btn btn-quiet btn-icon input-action" data-toggle-password="password" aria-label="Tampilkan kata sandi" aria-pressed="false"><x-icon name="eye" /></button>
                    </div>
                </div>
                <label class="flex min-h-8 w-fit cursor-pointer items-center gap-2 text-sm text-muted"><input type="checkbox" class="checkbox" name="remember" @checked(old('remember'))> Ingat saya</label>
                <button class="btn btn-primary w-full" type="submit">Masuk</button>
            </form>
        </div>
    </div>
@endsection
