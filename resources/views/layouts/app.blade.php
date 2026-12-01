<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'SOBAT') · SOBAT</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
@auth
    @php
        $pengguna = auth()->user()->loadMissing(['peran', 'gudang']);
        $inisial = collect(explode(' ', preg_replace('/^(apt\.|dr\.)\s*/i', '', $pengguna->nama_lengkap)))->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->join('');
    @endphp

    {{-- Bilah atas (layar kecil) --}}
    <header class="sticky top-0 z-30 flex items-center justify-between border-b border-slate-200 bg-white/90 px-4 py-3 backdrop-blur lg:hidden">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 font-semibold text-slate-900">
            <x-logo ukuran="h-8 w-8" /> SOBAT
        </a>
        <button type="button" data-buka-menu class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" aria-label="Buka menu" aria-controls="menu-samping" aria-expanded="false">
            <x-ikon nama="menu" class="h-6 w-6" />
        </button>
    </header>

    <div data-latar-menu class="fixed inset-0 z-30 hidden bg-slate-950/50 backdrop-blur-sm lg:hidden"></div>

    {{-- Menu samping (gelap) --}}
    <aside id="menu-samping" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-slate-950 text-slate-300 transition-transform duration-200 lg:translate-x-0">
        {{-- cahaya teal tipis di atas --}}
        <div class="pointer-events-none absolute inset-x-0 top-0 h-40 bg-gradient-to-b from-teal-500/15 to-transparent" aria-hidden="true"></div>

        <div class="relative flex items-center justify-between px-5 pb-4 pt-5">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <x-logo />
                <span class="leading-tight">
                    <span class="block font-semibold tracking-tight text-white">SOBAT</span>
                    <span class="block text-xs text-slate-400">Farmasi Terintegrasi</span>
                </span>
            </a>
            <button type="button" data-tutup-menu class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
                <x-ikon nama="tutup" />
            </button>
        </div>

        <nav class="relative flex-1 overflow-y-auto px-3 pb-4" aria-label="Menu utama">
            @foreach ($pengguna->menu() as $grup => $items)
                <p class="mt-5 px-3 pb-1.5 text-xs font-medium uppercase tracking-wider text-slate-400">{{ $grup }}</p>
                <ul class="space-y-0.5">
                    @foreach ($items as $item)
                        @php $aktif = request()->routeIs($item['route']) || request()->routeIs(str_replace('.index', '.*', $item['route'])); @endphp
                        <li>
                            <a href="{{ route($item['route']) }}" @if ($aktif) aria-current="page" @endif
                               class="group relative flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors duration-150 {{ $aktif ? 'bg-white/10 font-medium text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                                @if ($aktif)<span class="absolute inset-y-1.5 left-0 w-1 rounded-r-full bg-teal-400" aria-hidden="true"></span>@endif
                                <x-ikon :nama="$item['ikon']" class="h-5 w-5 {{ $aktif ? 'text-teal-300' : 'text-slate-400 group-hover:text-slate-200' }}" />
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>

        <div class="relative m-3 rounded-xl bg-white/5 p-3 ring-1 ring-inset ring-white/10">
            <div class="flex items-center gap-3">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-gradient-to-br from-teal-300 to-teal-600 text-sm font-semibold text-slate-950" aria-hidden="true">{{ strtoupper($inisial) }}</span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-white">{{ $pengguna->nama_lengkap }}</p>
                    <p class="truncate text-xs text-slate-400">{{ $pengguna->peran->nama_peran }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button class="flex w-full items-center justify-center gap-2 rounded-lg px-3 py-1.5 text-sm text-slate-300 ring-1 ring-inset ring-white/15 transition-colors hover:bg-white/10 hover:text-white">
                    <x-ikon nama="logout" class="h-4 w-4" /> Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="lg:pl-64">
        {{-- Bilah konteks (layar besar) --}}
        <div role="region" aria-label="Konteks halaman" class="sticky top-0 z-20 hidden border-b border-slate-200/80 bg-slate-50/80 backdrop-blur lg:block">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-8 py-3 text-sm">
                <p class="text-slate-600">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
                <span class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-slate-700 shadow-kartu ring-1 ring-slate-200">
                    <span class="h-2 w-2 rounded-full bg-teal-500" aria-hidden="true"></span>
                    {{ $pengguna->gudang?->nama_gudang ?? 'Semua gudang' }}
                </span>
            </div>
        </div>

        <main class="px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <div class="mx-auto max-w-6xl">
                @if (session('sukses'))
                    <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 shadow-kartu" role="status">
                        <x-ikon nama="centang" class="mt-0.5 h-4 w-4 text-emerald-600" /> {{ session('sukses') }}
                    </div>
                @endif
                @if (session('galat'))
                    <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900 shadow-kartu" role="alert">
                        <x-ikon nama="peringatan" class="mt-0.5 h-4 w-4 text-red-600" /> {{ session('galat') }}
                    </div>
                @endif
                @yield('isi')
            </div>
        </main>
    </div>
@else
    @yield('isi')
@endauth
</body>
</html>
