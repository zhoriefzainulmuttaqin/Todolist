@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="sign-in">
        <div class="sign-in-brand">
            <div class="ws-brand"><span class="ws-symbol" aria-hidden="true"></span><span>Todo <b>AI</b></span></div>
            <div class="sign-in-emblem" aria-hidden="true"><span></span><span></span><span></span></div>
        </div>

        <section class="sign-in-panel" aria-labelledby="sign-in-title">
            <div class="sign-in-form">
                <header>
                    <h1 id="sign-in-title">Masuk ke Todo AI</h1>
                    <p>Gunakan akun Anda untuk membuka ruang kerja.</p>
                </header>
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
                            <input id="password" class="input" type="password" name="password" required autocomplete="current-password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
                            <button type="button" class="btn btn-quiet btn-icon input-action" data-toggle-password="password" aria-label="Tampilkan kata sandi" aria-pressed="false"><x-icon name="eye" /></button>
                        </div>
                    </div>
                    <label class="sign-in-remember"><input type="checkbox" class="checkbox" name="remember" @checked(old('remember'))> Ingat saya</label>
                    <button class="btn btn-primary sign-in-submit" type="submit">Masuk</button>
                </form>
            </div>
        </section>
    </div>
@endsection
