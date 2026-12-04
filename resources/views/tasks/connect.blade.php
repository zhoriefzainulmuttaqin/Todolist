@extends('layouts.app')

@section('title', 'Hubungkan AI')

@section('content')
    @php
        $shown = $token ?: '<TOKEN_ANDA>';
        $gptInstructions = implode("\n\n", [
            'Gunakan saveDirective untuk menyimpan tugas yang diambil dari percakapan atau catatan rapat.',
            \App\Support\DirectivePayload::ASSISTANT_WORKFLOW,
            \App\Support\DirectivePayload::AI_INSTRUCTIONS,
        ]);
        $claudeCmd = 'claude mcp add --transport http todo "'.$url.'" --header "Authorization: Bearer '.$shown.'"';
        $geminiCmd = 'gemini mcp add --transport http --header "Authorization: Bearer '.$shown.'" todo "'.$url.'"';
        $codexCommand = implode("\n", [
            '$todoAiToken = Read-Host "Token pribadi Todo AI" -AsSecureString',
            'if ($todoAiToken.Length -eq 0) { throw "Token masih kosong." }',
            '$env:TODO_AI_MCP_TOKEN = [System.Net.NetworkCredential]::new("", $todoAiToken).Password',
            '[Environment]::SetEnvironmentVariable("TODO_AI_MCP_TOKEN", $env:TODO_AI_MCP_TOKEN, "User")',
            "codex mcp add todo_ai --url '".str_replace("'", "''", $url)."' --bearer-token-env-var TODO_AI_MCP_TOKEN",
            'codex mcp get todo_ai',
        ]);
    @endphp

    <div class="management-workspace">
        <header class="page-header">
            <div>
                <h1 class="page-title">Hubungkan AI</h1>
                <p class="page-subtitle">Tambahkan tugas dari percakapan atau simpan sebagai draf untuk ditinjau.</p>
            </div>
            @can('tasks.view')
                @can('tasks.create')
                    <a class="btn" href="{{ route('directives.create') }}"><x-icon name="sparkles" />Impor dari chat AI</a>
                @endcan
            @endcan
        </header>

        <div class="management-split">
            <section class="panel pad management-sidebar" aria-labelledby="token-heading">
                <div class="min-w-0">
                    <span class="management-icon mb-4" aria-hidden="true"><x-icon name="shield" /></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 id="token-heading" class="section-title">Token pribadi</h2>
                            <span class="badge {{ $hasToken ? 'badge-good' : '' }}">{{ $hasToken ? 'Aktif' : 'Belum dibuat' }}</span>
                        </div>
                        @if ($token)
                            <p class="notice notice-warn mt-3"><x-icon name="alert" />Salin sekarang. Token hanya tampil sekali.</p>
                            <x-copy-block id="personal-token" label="Token Anda" button="Salin token" class="mt-3">{{ $token }}</x-copy-block>
                        @else
                            <p class="mt-1 text-sm text-muted">{{ $hasToken ? 'Buat ulang token jika Anda perlu menggantinya.' : 'Buat token untuk mengizinkan konektor mengakses akun Anda.' }}</p>
                        @endif
                        <div class="mt-4 flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('connect.token') }}" @if ($hasToken) data-confirm="Buat ulang token? Konektor yang memakai token lama akan terputus." data-confirm-label="Buat ulang" @endif>
                                @csrf
                                <button type="submit" class="btn {{ $hasToken ? '' : 'btn-primary' }}">{{ $hasToken ? 'Buat ulang token' : 'Buat token' }}</button>
                            </form>
                            @if ($hasToken)
                                <form method="POST" action="{{ route('connect.revoke') }}" data-confirm="Cabut token dan putuskan konektor yang menggunakannya?" data-confirm-label="Cabut token">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-quiet btn-danger">Cabut token</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            <section class="min-w-0" aria-labelledby="clients">
                @if (!str_starts_with($url, 'https://'))
                    <p class="notice notice-warn mb-3"><x-icon name="alert" /><span class="min-w-0">Claude di web dan GPT Action memerlukan URL HTTPS publik. Saat ini aplikasi memakai <code class="font-mono [overflow-wrap:anywhere]">{{ $url }}</code>.</span></p>
                @endif

                <div class="panel rows overflow-hidden">
                    <div class="directory-heading"><h2 id="clients" class="section-title">Pilih asisten AI</h2></div>
                    <details name="assistant" id="codex" class="management-disclosure">
                        <summary class="disclosure"><span class="flex flex-wrap items-center gap-2">Codex dan ChatGPT Desktop <span class="badge">MCP</span></span></summary>
                        <div class="grid gap-4 pt-2 pb-4 text-sm text-muted">
                            <p>Mulai sesi lokal dan ketik <code class="inline-code">/mcp</code>. Jika <code class="inline-code">todo_ai</code> atau <code class="inline-code">todo_ai_local</code> sudah muncul, Anda bisa langsung memakai contoh di bawah.</p>
                            <div class="grid min-w-0 gap-2">
                                <x-copy-block id="codex-add-prompt" label="Tambah langsung" button="Salin prompt tambah">Tambahkan ke Todo AI semua tugas yang sudah disepakati dari chat ini.</x-copy-block>
                                <x-copy-block id="codex-draft-prompt" label="Tinjau dulu" button="Salin prompt draf">Simpan tugas dari chat ini sebagai draf di Todo AI untuk saya tinjau.</x-copy-block>
                            </div>
                            <details class="border-t border-line pt-1">
                                <summary class="disclosure">Pasang koneksi di Windows</summary>
                                <ol class="steps mb-3">
                                    <li>Siapkan <strong class="text-ink">Token pribadi</strong>. Pilih <strong class="text-ink">Buat token</strong> jika belum ada.</li>
                                    <li>Jalankan blok PowerShell dan masukkan token saat diminta. Windows menyimpannya sebagai variabel pengguna <code class="inline-code">TODO_AI_MCP_TOKEN</code>.</li>
                                    <li>Buka ulang ChatGPT Desktop atau jalankan <code class="inline-code">codex</code> dari PowerShell. Di sesi lokal baru, ketik <code class="inline-code">/mcp</code> dan cari <code class="inline-code">todo_ai</code>.</li>
                                </ol>
                                <x-copy-block id="codex-command" label="PowerShell" button="Salin konfigurasi">{{ $codexCommand }}</x-copy-block>
                                <p class="mt-3">Uji koneksi dengan meminta <strong class="text-ink">Tampilkan tugas aktif saya dari Todo AI</strong>.</p>
                            </details>
                        </div>
                    </details>
                    <details name="assistant" class="management-disclosure">
                        <summary class="disclosure"><span class="flex flex-wrap items-center gap-2">Claude <span class="badge">MCP</span></span></summary>
                        <div class="grid gap-4 pt-2 pb-4 text-sm text-muted">
                            <ol class="steps">
                                <li>Di <strong class="text-ink">Customize → Connectors</strong>, tambahkan custom connector.</li>
                                <li>Masukkan <code id="mcp-url" class="inline-code">{{ $url }}</code> dan pilih <strong class="text-ink">No sign in</strong>. <button type="button" class="link" data-copy="mcp-url">Salin URL</button></li>
                                <li>Di <strong class="text-ink">Request headers</strong>, isi <code class="inline-code">Authorization</code> dengan <code class="inline-code">Bearer &lt;token pribadi&gt;</code>.</li>
                                <li>Aktifkan konektor di chat, kirim arahan, lalu minta Claude menyimpan draf dengan <code class="inline-code">save_directive</code>. Buka tautannya untuk meninjau dan menerbitkan tugas.</li>
                            </ol>
                            <details class="border-t border-line pt-1">
                                <summary class="disclosure">Konfigurasi Claude Code</summary>
                                <x-copy-block id="claude-command" label="Terminal" button="Salin perintah">{{ $claudeCmd }}</x-copy-block>
                                <p class="mt-3">Untuk klien stdio lokal, jalankan <code class="inline-code">php -d display_errors=stderr artisan mcp:start todo</code> dari folder aplikasi sebagai superadmin lokal.</p>
                            </details>
                        </div>
                    </details>

                    <details name="assistant" class="management-disclosure">
                        <summary class="disclosure"><span class="flex flex-wrap items-center gap-2">ChatGPT di web <span class="badge">Impor / GPT Action</span></span></summary>
                        <div class="grid gap-4 pt-2 pb-4 text-sm text-muted">
                            @can('tasks.view')
                                @can('tasks.create')
                                    <p>Di chat yang belum terhubung, ambil prompt dari <a class="link" href="{{ route('directives.create') }}">Impor dari chat AI</a> untuk membuat draf dari jawaban ChatGPT.</p>
                                @endcan
                            @endcan
                            <details class="border-t border-line pt-1">
                                <summary class="disclosure">Perbarui GPT Action yang sudah aktif</summary>
                                <ol class="steps mb-3">
                                    <li>Buka GPT yang masih bisa Anda edit, lalu pilih <strong class="text-ink">Configure → Actions</strong>.</li>
                                    <li>Impor skema dari <code id="openapi-url" class="inline-code">{{ $openApiUrl }}</code> atau <a class="link" href="{{ route('connect.openapi') }}">buka skemanya</a>. <button type="button" class="link" data-copy="openapi-url">Salin URL</button></li>
                                    <li>Pilih <strong class="text-ink">API Key → Bearer</strong>, lalu isi token pribadi tanpa awalan <code class="inline-code">Bearer</code>.</li>
                                    <li>Tempel instruksi di bawah ke GPT. Uji dengan meminta tugas ditambah dari chat, lalu konfirmasi Action di Preview.</li>
                                </ol>
                                <x-copy-block id="gpt-instructions" label="Instruksi" button="Salin instruksi">{{ $gptInstructions }}</x-copy-block>
                            </details>
                        </div>
                    </details>

                    <details name="assistant" class="management-disclosure">
                        <summary class="disclosure"><span class="flex flex-wrap items-center gap-2">Gemini <span class="badge">CLI / Impor</span></span></summary>
                        <div class="grid gap-3 pt-2 pb-4 text-sm text-muted">
                            <p>Untuk Gemini web atau seluler, gunakan prompt impor dan tempel jawaban JSON ke Todo AI.</p>
                            <h3 class="font-semibold text-ink">Konfigurasi Gemini CLI</h3>
                            <x-copy-block id="gemini-command" label="Terminal" button="Salin perintah">{{ $geminiCmd }}</x-copy-block>
                            <p>Jalankan dari folder kerja Gemini CLI, lalu minta Gemini menyimpan draf dengan <code class="inline-code">save_directive</code>. Buka tautannya untuk meninjau dan menerbitkan tugas.</p>
                        </div>
                    </details>
                </div>
            </section>
        </div>
    </div>
@endsection
