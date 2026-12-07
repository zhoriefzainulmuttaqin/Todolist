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
        @php
            $account = auth()->user();
            $home = match (true) {
                $account->can('tasks.view') => route('tasks.index', ['view' => 'today']),
                $account->can('mcp.use') => route('connect'),
                $account->can('users.manage') => route('admin.users.index'),
                $account->can('roles.manage') => route('admin.roles.index'),
                default => '#content',
            };
            $isProjectPage = request()->routeIs('projects.*') || (request()->routeIs('tasks.*') && request()->filled('project'));
            $section = match (true) {
                request()->routeIs('directives.*', 'connect') => 'Asisten AI',
                request()->routeIs('admin.*') => 'Administrasi',
                $isProjectPage => 'Proyek',
                request()->routeIs('reports.weekly') => 'Rangkuman mingguan',
                default => 'Tugas',
            };
            $isArchive = request()->routeIs('tasks.archive')
                || (request()->routeIs('tasks.history') && request()->query('from') === 'archive');
            $workspaceDate = now('Asia/Jakarta')->locale('id');
        @endphp
        <div class="workspace-shell">
            <header class="workspace-context">
                <button type="button" class="ws-menu-button" data-open-menu popovertarget="sidebar" aria-label="Buka menu" title="Buka menu">
                    <x-icon name="menu" />
                </button>
                <div class="workspace-path">
                    <span class="workspace-path-root">Ruang kerja</span>
                    <span class="workspace-path-divider" aria-hidden="true">/</span>
                    <span>{{ $section }}</span>
                </div>
                <time class="workspace-date" datetime="{{ $workspaceDate->toDateString() }}"><x-icon name="calendar" />{{ $workspaceDate->translatedFormat('j M Y') }}</time>
            </header>

            <dialog id="workspace-drawer" class="ws-drawer" aria-label="Menu ruang kerja"></dialog>
            <aside id="sidebar" class="ws-sidebar" popover aria-label="Menu ruang kerja">
                <div class="ws-brand-row">
                    <a class="ws-brand" href="{{ $home }}"><span class="ws-symbol" aria-hidden="true"></span><span>Todo <b>AI</b></span></a>
                    <button type="button" class="ws-drawer-close" data-close-menu popovertarget="sidebar" popovertargetaction="hide" aria-label="Tutup menu" title="Tutup menu"><x-icon name="x" /></button>
                </div>

                <nav aria-label="Navigasi utama" class="ws-nav">
                    @can('tasks.view')
                        <div class="ws-nav-group">
                            <p class="ws-nav-label">Pekerjaan</p>
                            @foreach (['today' => ['Hari ini', 'sun'], 'all' => ['Semua tugas', 'list-checks'], 'upcoming' => ['Mendatang', 'upcoming'], 'inbox' => ['Kotak masuk', 'inbox']] as $view => [$label, $icon])
                                <a class="ws-nav-link" href="{{ route('tasks.index', ($view === 'all' ? [] : ['view' => $view]) + (isset($displayQuery['layout']) ? ['layout' => $displayQuery['layout']] : [])) }}"
                                    @if(request()->routeIs('tasks.index') && ! request()->filled('project') && ($agenda ?? 'all') === $view) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
                            @endforeach
                            <a class="ws-nav-link" href="{{ route('projects.index') }}" @if($isProjectPage) aria-current="page" @endif><x-icon name="folder" />Proyek</a>
                            <a class="ws-nav-link" href="{{ route('reports.weekly') }}" @if(request()->routeIs('reports.weekly')) aria-current="page" @endif><x-icon name="calendar" />Rangkuman mingguan</a>
                            <a class="ws-nav-link" href="{{ route('tasks.archive') }}" @if($isArchive) aria-current="page" @endif><x-icon name="inbox" />Arsip</a>
                        </div>
                    @endcan
                    @canany(['tasks.view', 'mcp.use'])
                        <div class="ws-nav-group">
                            <p class="ws-nav-label">Asisten AI</p>
                            @can('tasks.view')
                                <a class="ws-nav-link" href="{{ route('directives.index') }}" @if(request()->routeIs('directives.*')) aria-current="page" @endif><x-icon name="file" />Arahan kerja</a>
                            @endcan
                            @can('mcp.use')
                                <a class="ws-nav-link" href="{{ route('connect') }}" @if(request()->routeIs('connect')) aria-current="page" @endif><x-icon name="sparkles" />Hubungkan AI</a>
                            @endcan
                        </div>
                    @endcanany
                    @canany(['users.manage', 'roles.manage'])
                        <div class="ws-nav-group">
                            <p class="ws-nav-label">Administrasi</p>
                            @can('users.manage')
                                <a class="ws-nav-link" href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif><x-icon name="users" />Pengguna</a>
                            @endcan
                            @can('roles.manage')
                                <a class="ws-nav-link" href="{{ route('admin.roles.index') }}" @if(request()->routeIs('admin.roles.*')) aria-current="page" @endif><x-icon name="shield" />Peran</a>
                            @endcan
                        </div>
                    @endcanany
                </nav>

                <div class="ws-account">
                    <span class="ws-avatar" aria-hidden="true">{{ mb_substr($account->name, 0, 1) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="ws-account-name" title="{{ $account->name }}">{{ $account->name }}</p>
                        <p class="ws-account-email" title="{{ $account->email }}">{{ $account->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="ws-logout" aria-label="Keluar" title="Keluar"><x-icon name="logout" /></button>
                    </form>
                </div>
            </aside>

            <main id="content" class="workspace-main" tabindex="-1">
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
        <x-date-picker-dialog />
        <x-task-detail-dialog />
    @else
        <main id="content" class="guest-workspace">
            @yield('content')
        </main>
    @endauth

    <div id="toasts" role="status" aria-live="polite" class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:bottom-6 sm:items-end">
        @if (session('completion_feedback'))
            @include('tasks._completion_feedback', session('completion_feedback'))
        @endif
        @if (session('status'))
            <div data-toast class="toast">{{ session('status') }}</div>
        @endif
    </div>
</body>
</html>
