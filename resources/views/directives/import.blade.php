@extends('layouts.app')

@section('title', 'Impor dari chat AI')

@section('content')
    <div class="management-workspace">
        <a href="{{ route('directives.index') }}" class="back"><x-icon name="arrow-left" />Semua arahan</a>
        <header class="page-header">
            <div>
                <h1 class="page-title">Impor dari chat AI</h1>
                <p class="page-subtitle">Buat draf dari Claude, ChatGPT, atau Gemini untuk ditinjau sebelum diterbitkan.</p>
            </div>
        </header>

        <div class="management-split">
            <section class="panel pad management-sidebar" aria-labelledby="copy-heading">
                <div class="min-w-0 flex-1">
                    <span class="management-icon mb-4" aria-hidden="true"><x-icon name="copy" /></span>
                    <div class="grid gap-4 justify-items-start">
                        <div>
                            <h2 id="copy-heading" class="section-title">Siapkan jawaban AI</h2>
                            <p class="mt-1 text-sm text-muted">Tempel di chat AI, lalu tambahkan arahan Anda di bagian paling bawah.</p>
                        </div>
                        <button type="button" data-copy="import-prompt" class="btn"><x-icon name="copy" />Salin prompt</button>
                    </div>
                    <details class="mt-3 border-t border-line pt-1">
                        <summary class="disclosure">Lihat isi prompt</summary>
                        <div class="code-block"><pre class="code"><code id="import-prompt">{{ \App\Support\DirectivePayload::AI_INSTRUCTIONS }}

Berikan hanya satu objek JSON. Gunakan struktur ini sebagai contoh format, dengan data dari arahan saya.

{
  "title": "Rekonsiliasi transaksi",
  "project": "Proyek B2B",
  "summary": "Cocokkan data transaksi dan susun laporan saldo.",
  "questions": ["Kapan periode transaksi dimulai?"],
  "tasks": [
    {
      "title": "Cocokkan mutasi bank",
      "stage": "Verifikasi",
      "assignee": "Maya, Putri",
      "due_date": "2026-12-02",
      "priority": "high",
      "description": "Lampirkan bukti dan catat transaksi yang belum cocok."
    }
  ]
}

Arahan saya:
[Tempel chat di sini]</code></pre></div>
                    </details>
                </div>
            </section>

            <form method="POST" action="{{ route('directives.store') }}" class="panel pad min-w-0">
                @csrf
                <div class="grid min-w-0 flex-1 gap-3">
                    <div>
                        <h2 class="section-title"><label for="payload">Tempel jawaban AI</label></h2>
                        <p id="payload-help" class="mt-1 text-sm text-muted">Salin blok JSON dari jawaban AI, lalu tempel di kolom ini.</p>
                    </div>
                    @include('layouts.errors')
                    @if ($projects->isNotEmpty())
                        <label class="field">
                            Proyek tujuan
                            <select name="project_id" class="input">
                                <option value="">Tanpa proyek</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}" @selected((string) old('project_id', $selectedProject) === (string) $project->id)>{{ $project->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    <textarea id="payload" name="payload" rows="12" maxlength="160000" required spellcheck="false" aria-describedby="payload-help" aria-invalid="{{ $errors->any() ? 'true' : 'false' }}"
                              placeholder='{ "title": "…", "summary": "…", "tasks": […] }' class="input font-mono text-sm sm:text-xs">{{ old('payload') }}</textarea>
                    <div class="management-footer"><button type="submit" class="btn btn-primary">Buat draf<x-icon name="chevron-right" /></button></div>
                </div>
            </form>
        </div>
    </div>
@endsection
