<dialog id="date-picker-dialog" class="date-dialog" aria-labelledby="date-picker-title">
    <header class="date-dialog-head">
        <h2 id="date-picker-title" class="section-title">Pilih tanggal</h2>
        <button class="btn btn-quiet btn-icon" type="button" data-date-close aria-label="Tutup pemilih"><x-icon name="x" /></button>
    </header>

    <div class="date-dialog-nav">
        <button class="btn btn-quiet btn-icon" type="button" data-date-prev aria-label="Bulan sebelumnya"><x-icon name="chevron-left" /></button>
        <select class="input" data-date-month aria-label="Bulan">
            @foreach (['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $month)
                <option value="{{ $loop->index }}">{{ $month }}</option>
            @endforeach
        </select>
        <input class="input" data-date-year type="number" inputmode="numeric" min="1" max="9999" step="1" aria-label="Tahun">
        <button class="btn btn-quiet btn-icon" type="button" data-date-next aria-label="Bulan berikutnya"><x-icon name="chevron-right" /></button>
    </div>

    <p id="date-picker-month-title" class="sr-only" aria-live="polite" aria-atomic="true" data-date-caption></p>
    <table class="date-dialog-grid" role="grid" aria-labelledby="date-picker-month-title">
        <thead>
            <tr>
                @foreach (['Senin' => 'Sen', 'Selasa' => 'Sel', 'Rabu' => 'Rab', 'Kamis' => 'Kam', 'Jumat' => 'Jum', 'Sabtu' => 'Sab', 'Minggu' => 'Min'] as $day => $short)
                    <th scope="col" abbr="{{ $day }}">{{ $short }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody data-date-grid></tbody>
    </table>
    <ul class="date-week-options" data-week-options aria-labelledby="date-picker-month-title" hidden></ul>

    <footer class="date-dialog-footer">
        <button class="btn btn-quiet" type="button" data-date-clear>Kosongkan</button>
        <button class="btn date-dialog-today" type="button" data-date-today>Hari ini</button>
    </footer>
</dialog>
