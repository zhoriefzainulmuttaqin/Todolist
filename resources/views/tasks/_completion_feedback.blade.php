<dialog open data-completion-feedback="{{ $taskId }}" aria-labelledby="completion-heading"
        class="panel pointer-events-auto static m-0 max-h-[65dvh] w-96 max-w-full overflow-y-auto p-4 text-ink shadow-lg">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p id="completion-heading" tabindex="-1" class="section-title flex items-center gap-2"><x-icon name="check" />Tugas selesai</p>
            <p class="mt-1 truncate text-sm text-muted" title="{{ $title }}">{{ $title }}</p>
        </div>
        <form method="dialog">
            <button type="submit" class="btn btn-quiet btn-icon" aria-label="Tutup pemberitahuan" data-dismiss-completion><x-icon name="x" /></button>
        </form>
    </div>
    <div class="mt-3 grid grid-cols-[minmax(0,1fr)_auto] items-start gap-2">
        @if ($hasEvidence)
            <p class="self-center text-sm text-muted">Bukti sudah terlampir.</p>
        @else
            <details>
                <summary class="btn w-fit cursor-pointer">Tambahkan bukti</summary>
                <form method="POST" action="{{ route('tasks.evidence.store', $taskId) }}" class="mt-3 grid gap-2" data-ajax data-completion-evidence>
                    @csrf @method('PATCH')
                    <label class="field">Tautan bukti
                        <input class="input" type="url" name="evidence_url" placeholder="https://" maxlength="2048" required>
                    </label>
                    <button type="submit" class="btn btn-primary w-fit">Simpan bukti</button>
                </form>
            </details>
        @endif
        <form method="POST" action="{{ route('tasks.completion.undo', [$taskId, $completionId]) }}" data-ajax data-completion-undo data-success="Penyelesaian diurungkan.">
            @csrf @method('PATCH')
            <button type="submit" class="btn btn-quiet" data-focus-key="task-{{ $taskId }}">Urungkan</button>
        </form>
    </div>
</dialog>
