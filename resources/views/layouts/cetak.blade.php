<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') · SOBAT</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>@media print { .tanpa-cetak { display: none !important; } body { background: #fff; } @page { margin: 10mm; } }</style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased">
    <div class="tanpa-cetak sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3">
        <div>
            <p class="font-semibold">@yield('judul')</p>
            <p class="text-xs text-slate-500">@yield('keterangan')</p>
        </div>
        <div class="flex gap-2">
            <button onclick="history.length > 1 ? history.back() : window.close()" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm">Kembali</button>
            <button onclick="window.print()" class="rounded-md bg-teal-700 px-3 py-1.5 text-sm font-medium text-white">Cetak</button>
        </div>
    </div>
    <main class="mx-auto max-w-5xl p-4 print:p-0">@yield('isi')</main>
</body>
</html>
