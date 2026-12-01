@extends('layouts.app')

@section('judul', 'Masuk')

@section('isi')
<div class="grid min-h-screen lg:grid-cols-2">
    {{-- Panel merek --}}
    <section class="relative hidden overflow-hidden bg-gradient-to-br from-teal-700 via-teal-900 to-slate-950 p-12 text-white lg:flex lg:flex-col lg:justify-between" aria-label="Tentang SOBAT">
        <div class="pola-titik pointer-events-none absolute inset-0" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-teal-400/20 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-16 h-80 w-80 rounded-full bg-sky-500/10 blur-3xl" aria-hidden="true"></div>

        <div class="relative flex items-center gap-3">
            <x-logo ukuran="h-11 w-11" />
            <div class="leading-tight">
                <p class="text-lg font-semibold tracking-tight">SOBAT</p>
                <p class="text-sm text-teal-100/80">Sistem Informasi Obat &amp; Farmasi Terintegrasi</p>
            </div>
        </div>

        <div class="relative max-w-lg">
            <h1 class="text-4xl font-semibold leading-tight tracking-tight">Setiap obat keluar<br>di urutan yang <span class="text-teal-300">benar</span>.</h1>
            <p class="mt-4 text-teal-50/85">Pencatatan stok berbasis barcode dengan prinsip FEFO/FIFO, lokasi hingga tingkat rak, dan jejak audit untuk setiap transaksi.</p>

            {{-- Pratinjau hasil scan (dekoratif) --}}
            <div class="mt-10 space-y-3" aria-hidden="true">
                <div class="flex items-center gap-4 rounded-2xl bg-white/10 p-4 ring-1 ring-inset ring-white/15 backdrop-blur">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-emerald-400/20 text-emerald-300 ring-1 ring-inset ring-emerald-300/30"><x-ikon nama="centang" class="h-6 w-6" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold">ACC · sesuai urutan FEFO</p>
                        <p class="truncate text-sm text-teal-100/80">Paracetamol 500 mg · batch <span class="font-mono">B010326</span></p>
                    </div>
                    <span class="rounded-lg bg-white/10 px-2.5 py-1 font-mono text-sm font-semibold">A-01</span>
                </div>
                <div class="ml-8 flex items-center gap-4 rounded-2xl bg-white/[0.06] p-4 ring-1 ring-inset ring-white/10">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-red-400/15 text-red-300 ring-1 ring-inset ring-red-300/25"><x-ikon nama="peringatan" class="h-6 w-6" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold">SCAN GAGAL · ambil batch lain</p>
                        <p class="truncate text-sm text-teal-100/70">Kedaluwarsa lebih dekat ada di rak <span class="font-mono">A-01</span></p>
                    </div>
                </div>
            </div>
        </div>

        <ul class="relative grid grid-cols-3 gap-4 text-sm">
            @foreach ([['mutasi', 'FEFO/FIFO', 'Urutan pengambilan otomatis'], ['kartu', 'Barcode GS1', 'Sesuai standar BPOM'], ['audit', 'Audit trail', 'Sesuai UU PDP']] as [$ikon, $judul, $teks])
                <li class="rounded-xl bg-white/5 p-3 ring-1 ring-inset ring-white/10">
                    <x-ikon :nama="$ikon" class="h-5 w-5 text-teal-300" />
                    <p class="mt-2 font-medium">{{ $judul }}</p>
                    <p class="text-teal-100/70">{{ $teks }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Formulir --}}
    <section class="pola-grid flex items-center justify-center bg-slate-50 px-4 py-12">
        <div class="w-full max-w-sm">
            <div class="mb-8 lg:hidden">
                <x-logo ukuran="h-11 w-11" />
            </div>
            <h2 class="text-2xl font-semibold tracking-tight">Masuk ke SOBAT</h2>
            <p class="mt-1 text-sm text-slate-600">Gunakan akun yang diberikan Admin instalasi farmasi.</p>

            <form method="POST" action="{{ url('/login') }}" class="mt-8 space-y-5 rounded-2xl bg-white p-6 shadow-angkat ring-1 ring-slate-200">
                @csrf
                <div>
                    <label for="username" class="mb-1.5 block text-sm font-medium text-slate-700">Username</label>
                    <input id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                           @error('username') aria-invalid="true" aria-describedby="galat-login" @enderror
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-kartu transition focus:border-teal-600 focus:outline-none focus:ring-4 focus:ring-teal-600/15">
                </div>
                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata sandi</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-kartu transition focus:border-teal-600 focus:outline-none focus:ring-4 focus:ring-teal-600/15">
                </div>
                @error('username')
                    <p id="galat-login" class="flex items-start gap-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800 ring-1 ring-inset ring-red-200" role="alert">
                        <x-ikon nama="peringatan" class="mt-0.5 h-4 w-4" /> {{ $message }}
                    </p>
                @enderror
                <button class="w-full rounded-lg bg-teal-700 px-4 py-2.5 font-medium text-white shadow-tombol transition-colors hover:bg-teal-800">Masuk</button>
            </form>

            <p class="mt-6 text-center text-xs text-slate-500">Kelompok 3 C · Teknologi Kedokteran · FKK ITS 2026</p>
        </div>
    </section>
</div>
@endsection
