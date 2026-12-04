@php
    $code = $exception->getStatusCode();
    [$heading, $detail] = match ($code) {
        401 => ['Silakan masuk kembali', 'Masuk dengan akun Anda untuk membuka halaman ini.'],
        403 => ['Akses terbatas', 'Hubungi pengelola ruang kerja jika Anda memerlukan akses.'],
        404 => ['Halaman tidak ditemukan', 'Periksa alamat yang Anda buka atau kembali ke ruang kerja.'],
        419 => ['Sesi Anda berakhir', 'Buka kembali ruang kerja sebelum mengirim perubahan.'],
        429 => ['Terlalu banyak permintaan', 'Tunggu sebentar, lalu coba lagi.'],
        503 => ['Ruang kerja sedang dalam pemeliharaan', 'Silakan kembali beberapa saat lagi.'],
        default => $code >= 500
            ? ['Terjadi gangguan', 'Silakan coba membuka ruang kerja beberapa saat lagi.']
            : ['Permintaan tidak dapat diproses', 'Kembali ke ruang kerja untuk melanjutkan.'],
    };
    if (in_array($code, [403, 422]) && $exception instanceof \Symfony\Component\HttpKernel\Exception\HttpException && $exception->getMessage() !== '') {
        $detail = match ($exception->getMessage()) {
            'Forbidden', 'This action is unauthorized.', 'User does not have the right permissions.' => $detail,
            default => $exception->getMessage(),
        };
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }} · Todo AI</title>
    <style>
        :root { color-scheme: light dark; font-family: system-ui, sans-serif; color: #18263b; background: #f6f8fb; }
        body { margin: 0; min-height: 100dvh; display: grid; place-items: center; }
        main { width: min(29rem, calc(100% - 3rem)); padding-block: 2rem; }
        .brand { font-weight: 650; letter-spacing: -.035em; }
        .code { margin-top: 3rem; color: #2455bc; font-variant-numeric: tabular-nums; font-weight: 600; }
        h1 { margin: .45rem 0; font-size: clamp(1.75rem, 5vw, 2.4rem); line-height: 1.15; letter-spacing: -.045em; }
        p { line-height: 1.6; margin: 0; }
        a { display: inline-block; margin-top: 1.5rem; padding: .75rem 1rem; border-radius: .55rem; color: white; background: #2455bc; text-decoration: none; }
        a:focus-visible { outline: 3px solid currentColor; outline-offset: 4px; }
        @media (prefers-color-scheme: dark) {
            :root { color: #edf2fa; background: #111a27; }
            .code { color: #9abaff; }
            a { color: #0e213f; background: #9abaff; }
        }
    </style>
</head>
<body>
    <main>
        <p class="brand">Todo AI</p>
        <p class="code">Kode {{ $code }}</p>
        <h1>{{ $heading }}</h1>
        <p>{{ $detail }}</p>
        <a href="{{ url('/') }}">Buka ruang kerja</a>
    </main>
</body>
</html>
