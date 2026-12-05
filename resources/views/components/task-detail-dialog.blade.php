<dialog id="task-detail-dialog" class="dialog task-detail-dialog" aria-labelledby="task-detail-title">
    <form method="dialog" class="task-detail-close">
        <button type="submit" class="btn btn-quiet btn-icon" aria-label="Tutup detail tugas" title="Tutup" autofocus>
            <x-icon name="x" />
        </button>
    </form>
    <div data-task-detail-content></div>
    <template data-task-detail-loading>
        <div class="pad">
            <h2 id="task-detail-title" class="section-title">Detail tugas</h2>
            <p class="mt-2 text-sm text-muted" role="status">Memuat detail tugas…</p>
        </div>
    </template>
    <template data-task-detail-error>
        <div class="pad">
            <h2 id="task-detail-title" class="section-title">Detail tugas</h2>
            <p class="mt-2 text-sm text-muted" role="alert">Detail tugas gagal dimuat.</p>
            <a class="link mt-3 inline-block text-sm" href="#">Buka halaman detail</a>
        </div>
    </template>
</dialog>
