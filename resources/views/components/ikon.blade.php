@props(['nama'])
@php
    // Ikon garis sederhana (viewBox 24x24). Tambah ikon baru cukup dengan menambah path di sini.
    $path = [
        'beranda' => 'M3 11l9-7 9 7M5 10v10h5v-6h4v6h5V10',
        'masuk' => 'M12 3v12m0 0l-4-4m4 4l4-4M4 17v3h16v-3',
        'keluar' => 'M12 15V3m0 0L8 7m4-4l4 4M4 17v3h16v-3',
        'mutasi' => 'M7 7h13m0 0l-4-4m4 4l-4 4M17 17H4m0 0l4-4m-4 4l4 4',
        'opname' => 'M9 3h6v4H9zM7 5H5v16h14V5h-2M9 14l2 2 4-4',
        'kartu' => 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01',
        'laporan' => 'M5 20V11M11 20V5M17 20v-6M3 20h18',
        'audit' => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM9 12l2 2 4-4',
        'obat' => 'M10.5 3.5a5 5 0 017 7l-7 7a5 5 0 01-7-7zM7 10l7 7',
        'harga' => 'M3 12V4h8l10 10-8 8zM7.5 7.5h.01',
        'gudang' => 'M3 21V9l9-5 9 5v12M7 21v-8h10v8M7 17h10',
        'supplier' => 'M3 6h11v10H3zM14 10h4l3 3v3h-7M7 19a2 2 0 100-4 2 2 0 000 4zM17 19a2 2 0 100-4 2 2 0 000 4z',
        'pengguna' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0',
        'integrasi' => 'M9 15l6-6M10 6l1-1a4 4 0 016 6l-1 1M14 18l-1 1a4 4 0 01-6-6l1-1',
        'jam' => 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l3 2',
        'menu' => 'M4 6h16M4 12h16M4 18h16',
        'tutup' => 'M6 6l12 12M18 6L6 18',
        'logout' => 'M15 12H4m0 0l4-4m-4 4l4 4M14 4h5v16h-5',
        'centang' => 'M5 12l5 5L20 7',
        'gembok' => 'M6 11h12v10H6zM8 11V7a4 4 0 018 0v4M12 15v2',
        'peringatan' => 'M12 9v4M12 17h.01M10.3 3.9L2 18a2 2 0 001.7 3h16.6a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z',
    ][$nama] ?? '';
@endphp
<svg {{ $attributes->merge(['class' => 'h-5 w-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
