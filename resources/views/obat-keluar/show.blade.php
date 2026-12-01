@extends('layouts.app')

@section('judul', 'Resep #'.$permintaan->id_permintaan)

@php
    $selesai = $permintaan->status === 'selesai';
    $angka = fn ($n) => number_format($n, 0, ',', '.');
    $totalHarga = $permintaan->detail->flatMap->pengambilan->sum(fn ($p) => $p->jumlah * $p->harga_satuan);
@endphp

@section('isi')
<x-judul-halaman :judul="'Resep #'.$permintaan->id_permintaan" kecil="Obat keluar"
    :sub="'No. RM '.$permintaan->no_rm.' · '.($permintaan->sumber === 'simrs' ? 'dari SIMRS' : 'input manual')">
    <x-lencana :warna="$permintaan->penjamin?->nama_penjamin === 'BPJS' ? 'biru' : 'abu'" class="!px-3 !py-1 !text-sm">{{ $permintaan->penjamin?->nama_penjamin }}</x-lencana>
    <x-tombol jenis="sekunder" :href="route('obat-keluar.index')">← Antrean</x-tombol>
</x-judul-halaman>

{{-- Hasil scan terakhir --}}
@if ($hasil)
    @if ($hasil['status'] === 'acc')
        <div class="mb-6 flex items-center gap-4 rounded-2xl bg-emerald-600 p-5 text-white shadow-angkat" role="status">
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-white/20"><x-ikon nama="centang" class="h-8 w-8" /></span>
            <div class="min-w-0">
                <p class="text-2xl font-bold tracking-tight">{{ $hasil['pesan'] === 'ACC' ? 'ACC' : $hasil['pesan'] }}</p>
                <p class="text-emerald-50">{{ $hasil['obat'] }} · batch <span class="font-mono">{{ $hasil['no_batch'] }}</span> · <strong>{{ $angka($hasil['jumlah']) }} unit</strong>@isset($hasil['lokasi']) dari rak <span class="font-mono font-semibold">{{ $hasil['lokasi'] }}</span>@endisset</p>
            </div>
        </div>
    @else
        <div class="mb-6 overflow-hidden rounded-2xl bg-red-600 text-white shadow-angkat" role="alert">
            <div class="flex items-center gap-4 p-5">
                <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-white/20"><x-ikon nama="peringatan" class="h-8 w-8" /></span>
                <div class="min-w-0">
                    <p class="text-2xl font-bold tracking-tight">SCAN GAGAL</p>
                    <p class="text-red-50">{{ $hasil['alasan'] }}</p>
                </div>
            </div>
            @if (! empty($hasil['petunjuk']))
                <div class="bg-red-700/60 px-5 py-3 text-sm">
                    Ambil: @foreach ($hasil['petunjuk'] as $p)<span class="whitespace-nowrap">batch <span class="font-mono font-semibold">{{ $p['no_batch'] }}</span> di rak <span class="rounded bg-white/20 px-1.5 font-mono font-semibold">{{ $p['lokasi'] }}</span> ({{ $angka($p['ambil']) }} unit)</span>@if (! $loop->last), lalu @endif @endforeach
                </div>
            @endif
        </div>

        {{-- Pengecualian (override) --}}
        @if (! empty($hasil['id_batch']))
            <details class="mb-6 rounded-2xl bg-white shadow-kartu ring-1 ring-amber-300" @if ($errors->any()) open @endif>
                <summary class="flex items-center justify-between gap-3 rounded-2xl px-5 py-4 font-medium hover:bg-amber-50/60">
                    <span>Batch yang ditunjuk rusak atau tidak ditemukan? <span class="text-amber-800">Ajukan pengecualian</span></span>
                    <x-lencana warna="kuning">Perlu Kepala IF</x-lencana>
                </summary>
                <form method="POST" action="{{ route('obat-keluar.pengecualian', $permintaan) }}" class="space-y-4 border-t border-slate-100 p-5">
                    @csrf
                    <input type="hidden" name="id_batch" value="{{ $hasil['id_batch'] }}">
                    <p class="text-sm text-slate-600">Batch yang dipindai akan dikeluarkan menggantikan urutan FEFO. Pengecualian dicatat di audit trail dan batch yang dilewati ditandai untuk diperiksa saat stock opname.</p>
                    <x-input label="Alasan" name="alasan" required placeholder="mis. kemasan batch rekomendasi rusak" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-input label="Username Kepala IF" name="username" required autocomplete="off" />
                        <x-input label="Kata sandi Kepala IF" name="password" type="password" required autocomplete="off" />
                    </div>
                    <x-tombol>Setujui pengecualian</x-tombol>
                </form>
            </details>
        @endif
    @endif
@endif

<div class="grid gap-6 lg:grid-cols-5">
    {{-- Kolom scan --}}
    <div class="lg:col-span-2">
        <div class="sticky top-20 space-y-4">
            @if ($selesai)
                <x-kartu>
                    <div class="text-center">
                        <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-emerald-100 text-emerald-700"><x-ikon nama="centang" class="h-6 w-6" /></span>
                        <p class="mt-3 font-semibold">Permintaan selesai</p>
                        <p class="text-sm text-slate-600">Semua obat sudah diambil{{ $permintaan->sumber === 'simrs' ? ' dan status dikirim ke SIMRS' : '' }}.</p>
                        <p class="mt-3 text-2xl font-semibold tabular-nums">Rp {{ $angka($totalHarga) }}</p>
                        <p class="text-xs text-slate-500">Total harga ({{ $permintaan->penjamin?->nama_penjamin }})</p>
                    </div>
                </x-kartu>
            @else
                <x-kartu judul="Pindai obat yang diambil" sub="Label batch SOBAT atau barcode 2D kemasan">
                    <form method="POST" action="{{ route('obat-keluar.scan', $permintaan) }}">
                        @csrf
                        <label for="kode" class="sr-only">Barcode batch</label>
                        <input id="kode" name="kode" data-scan data-scan-kirim autofocus placeholder="Arahkan scanner…"
                               class="w-full rounded-lg border border-slate-300 px-3 py-3 font-mono text-sm shadow-kartu focus:border-teal-600 focus:outline-none focus:ring-4 focus:ring-teal-600/15">
                    </form>
                    <p class="mt-3 text-xs text-slate-500">Scanner USB langsung mengirim. Kalau mengetik manual, tekan Enter.</p>
                </x-kartu>
            @endif
        </div>
    </div>

    {{-- Daftar obat + petunjuk --}}
    <div class="space-y-4 lg:col-span-3">
        @foreach ($permintaan->detail as $d)
            @php
                $p = $petunjuk[$d->id_detail];
                $diambil = $d->jumlah_diminta - $p['sisa'];
                $persen = round($diambil / $d->jumlah_diminta * 100);
            @endphp
            <section class="rounded-2xl bg-white shadow-kartu ring-1 {{ $p['sisa'] === 0 ? 'ring-emerald-200' : 'ring-slate-200/80' }}">
                <header class="flex items-start justify-between gap-3 px-5 pt-4">
                    <div>
                        <h2 class="font-semibold">{{ $d->obat->nama_obat }}</h2>
                        <p class="text-sm text-slate-600 tabular-nums"><strong class="text-slate-900">{{ $diambil }}</strong> dari {{ $d->jumlah_diminta }} diambil</p>
                    </div>
                    @if ($p['sisa'] === 0)<x-lencana warna="hijau">Terpenuhi</x-lencana>@else<x-lencana warna="biru">Sisa {{ $p['sisa'] }}</x-lencana>@endif
                </header>
                <div class="mx-5 mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres {{ $d->obat->nama_obat }}">
                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ $persen }}%"></div>
                </div>

                <div class="p-5">
                    @if ($p['sisa'] > 0)
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-teal-700">Petunjuk pengambilan (FEFO)</p>
                        <ol class="space-y-2">
                            @forelse ($p['petunjuk'] as $i => $x)
                                <li class="flex items-center gap-3 rounded-xl bg-slate-50 p-3 ring-1 ring-inset ring-slate-200">
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-teal-700 text-xs font-semibold text-white">{{ $i + 1 }}</span>
                                    <div class="min-w-0 flex-1 text-sm">
                                        <p>Batch <span class="font-mono font-semibold">{{ $x['no_batch'] }}</span> · ED {{ \Illuminate\Support\Carbon::parse($x['tgl_kedaluwarsa'])->format('d/m/Y') }}</p>
                                        <p class="text-slate-600">Ambil <strong class="text-slate-900">{{ $angka($x['ambil']) }} unit</strong></p>
                                    </div>
                                    <span class="rounded-lg bg-white px-2.5 py-1 font-mono text-lg font-bold text-teal-800 ring-1 ring-slate-200">{{ $x['lokasi'] }}</span>
                                </li>
                            @empty
                                <li class="text-sm text-slate-600">Tidak ada stok yang boleh dikeluarkan.</li>
                            @endforelse
                        </ol>
                        @if ($p['kurang'] > 0)
                            <p class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900 ring-1 ring-inset ring-amber-200">
                                <x-ikon nama="peringatan" class="mt-0.5 h-4 w-4" /> Stok di gudang ini kurang {{ $angka($p['kurang']) }} unit. Ajukan mutasi atau koordinasikan dengan gudang utama.
                            </p>
                        @endif
                    @endif

                    @if ($d->pengambilan->isNotEmpty())
                        <p class="mb-2 mt-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Sudah diambil</p>
                        <ul class="divide-y divide-slate-100 text-sm">
                            @foreach ($d->pengambilan as $ambil)
                                <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                    <span>Batch <span class="font-mono">{{ $ambil->batch->no_batch }}</span> · {{ $angka($ambil->jumlah) }} × Rp {{ $angka($ambil->harga_satuan) }}</span>
                                    @if ($ambil->hasil_scan === 'override')
                                        <x-lencana warna="kuning" title="{{ $ambil->alasan_override }}">Pengecualian · {{ $ambil->penyetuju?->nama_lengkap }}</x-lencana>
                                    @else
                                        <x-lencana warna="hijau">ACC</x-lencana>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
        @endforeach
    </div>
</div>
@endsection
