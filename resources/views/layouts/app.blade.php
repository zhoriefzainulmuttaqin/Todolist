<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Daftar tugas') · Todo AI</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
    @auth
        <a href="#content" class="btn sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50">Lewati ke konten</a>
        <div class="shell">
            <header class="topbar">
                <a class="brand" href="{{ route('tasks.index') }}"><span class="brand-mark"><x-icon name="check" /></span>Todo AI</a>
                <button type="button" class="btn btn-quiet btn-icon" popovertarget="sidebar" aria-label="Buka menu">
                    <x-icon name="menu" class="size-5" />
                </button>
            </header>

            <aside id="sidebar" class="sidebar" popover>
                <a class="brand px-2" href="{{ route('tasks.index') }}"><span class="brand-mark"><x-icon name="check" /></span>Todo AI</a>

                <nav aria-label="Navigasi utama" class="grid gap-5">
                    @can('tasks.view')
                        <div class="nav-group">
                            @foreach (['today' => ['Hari ini', 'sun'], 'upcoming' => ['Mendatang', 'upcoming'], 'inbox' => ['Kotak masuk', 'inbox'], 'all' => ['Semua tugas', 'list-checks']] as $view => [$label, $icon])
                                <a class="nav-link" href="{{ route('tasks.index', ($view === 'all' ? [] : ['view' => $view]) + (isset($displayQuery['layout']) ? ['layout' => $displayQuery['layout']] : [])) }}"
                                   @if(request()->routeIs('tasks.*') && ($agenda ?? $displayQuery['view'] ?? 'all') === $view) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
                            @endforeach
                        </div>
                    @endcan
                    @canany(['tasks.view', 'mcp.use'])
                        <div class="nav-group">
                            <p class="nav-label">Asisten AI</p>
                            @can('tasks.view')
                                <a class="nav-link" href="{{ route('directives.index') }}" @if(request()->routeIs('directives.*')) aria-current="page" @endif><x-icon name="file" />Arahan kerja</a>
                            @endcan
                            @can('mcp.use')
                                <a class="nav-link" href="{{ route('connect') }}" @if(request()->routeIs('connect')) aria-current="page" @endif><x-icon name="sparkles" />Hubungkan AI</a>
                            @endcan
                        </div>
                    @endcanany
                    @canany(['users.manage', 'roles.manage'])
                        <div class="nav-group">
                            <p class="nav-label">Kelola</p>
                            @can('users.manage')
                                <a class="nav-link" href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif><x-icon name="users" />Pengguna</a>
                            @endcan
                            @can('roles.manage')
                                <a class="nav-link" href="{{ route('admin.roles.index') }}" @if(request()->routeIs('admin.roles.*')) aria-current="page" @endif><x-icon name="shield" />Peran</a>
                            @endcan
                        </div>
                    @endcanany
                </nav>

                <div class="mt-auto flex items-center gap-2.5 border-t border-line px-2 pt-4">
                    <span class="avatar" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold" title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</p>
                        <p class="truncate text-xs text-muted" title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-quiet btn-icon" aria-label="Keluar" title="Keluar"><x-icon name="logout" /></button>
                    </form>
                </div>
            </aside>

            <main id="content" class="main" tabindex="-1">
                @yield('content')
            </main>
        </div>

        <dialog id="confirm-dialog" class="dialog" aria-labelledby="confirm-title" aria-describedby="confirm-message">
            <form method="dialog">
                <h2 id="confirm-title" class="section-title">Konfirmasi</h2>
                <p id="confirm-message" class="mt-2 text-sm text-muted [overflow-wrap:anywhere]"></p>
                <div class="mt-6 flex justify-end gap-2">
                    <button class="btn" value="cancel" autofocus>Batal</button>
                    <button class="btn btn-solid-danger" value="confirm" data-confirm-accept>Lanjutkan</button>
                </div>
            </form>
        </dialog>
    @else
        <main id="content" class="grid min-h-dvh place-items-center px-4 py-10">
            @yield('content')
        </main>
    @endauth

    <div id="toasts" role="status" aria-live="polite" class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:bottom-6 sm:items-end">
        @if (session('status'))
            <div data-toast class="toast">{{ session('status') }}</div>
        @endif
    </div>
</body>
</html>
