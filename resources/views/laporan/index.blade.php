@extends('layouts.app')

@section('judul', 'Laporan')

@php
    $rp = fn ($v) => 'Rp '.number_format($v, 0, ',', '.');
    $angka = fn ($v) => number_format($v, 0, ',', '.');
    $q = ['dari' => $dari, 'sampai' => $sampai];
@endphp

@section('isi')
<x-judul-halaman judul="Laporan" kecil="Manajemen" sub="Nilai persediaan, obat mendekati kedaluwarsa, pemakaian per penjamin, dan kepatuhan FEFO." />

<form method="GET" class="mb-6 flex flex-wrap items-end gap-3 rounded-2xl bg-white p-4 shadow-kartu ring-1 ring-slate-200/80" aria-label="Rentang tanggal laporan">
    <x-input label="Dari tanggal" name="dari" type="date" :value="$dari" />
    <x-input label="Sampai tanggal" name="sampai" type="date" :value="$sampai" />
    <x-tombol>Tampilkan</x-tombol>
    <p class="text-sm text-slate-600 sm:ml-auto">Rentang tanggal berlaku untuk laporan pemakaian dan kepatuhan FEFO. Nilai persediaan dan kedaluwarsa memakai stok saat ini.</p>
</form>

{{-- (d) Kepatuhan FEFO --}}
<section aria-labelledby="judul-fefo" class="mb-8">
    <h2 id="judul-fefo" class="mb-3 font-semibold">Tingkat kepatuhan FEFO</h2>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl bg-white p-4 shadow-kartu ring-1 ring-slate-200/80">
            <p class="text-sm text-slate-600">Kepatuhan</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-teal-700">{{ $fefo['persen_patuh'] !== null ? str_replace('.', ',', $fefo['persen_patuh']).'%' : '–' }}</p>
            <p class="text-xs text-slate-500">scan ACC ÷ total percobaan scan</p>
        </div>
        <div class="rounded-2xl bg-white p-4 shadow-kartu ring-1 ring-slate-200/80">
            <p class="text-sm text-slate-600">Scan gagal</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-red-700">{{ $angka($fefo['gagal']) }}
                <span class="text-base font-medium text-slate-600">({{ $fefo['persen_gagal'] !== null ? str_replace('.', ',', $fefo['persen_gagal']).'%' : '–' }})</span></p>
            <p class="text-xs text-slate-500">dari audit trail, aksi scan_gagal</p>
        </div>
        <div class="rounded-2xl bg-white p-4 shadow-kartu ring-1 ring-slate-200/80">
            <p class="text-sm text-slate-600">Scan ACC</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums">{{ $angka($fefo['acc']) }}</p>
            <p class="text-xs text-slate-500">total percobaan: {{ $angka($fefo['total']) }}</p>
        </div>
        <div class="rounded-2xl bg-white p-4 shadow-kartu ring-1 ring-slate-200/80">
            <p class="text-sm text-slate-600">Pengecualian Kepala IF</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-violet-700">{{ $angka($fefo['override']) }}</p>
            <p class="text-xs text-slate-500">dihitung terpisah, tidak masuk persentase</p>
        </div>
    </div>
</section>

{{-- (a) Nilai persediaan --}}
<section aria-labelledby="judul-nilai" class="mb-8">
    <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
        <h2 id="judul-nilai" class="font-semibold">Nilai persediaan <span class="font-normal text-slate-600">· total {{ $rp($nilai['total']) }}</span></h2>
        <x-tombol jenis="sekunder" :href="route('laporan.csv', ['jenis' => 'nilai'])" ikon="laporan">Unduh CSV</x-tombol>
    </div>
    <div class="grid gap-4 xl:grid-cols-3">
        <x-tabel class="xl:col-span-2">
            <x-slot:kepala><th>Obat</th><th class="text-right">Unit</th><th class="text-right">Nilai (jumlah × harga beli)</th></x-slot:kepala>
            @forelse ($nilai['per_obat'] as $r)
                <tr><td>{{ $r['nama'] }}</td><td class="text-right tabular-nums">{{ $angka($r['jumlah']) }}</td><td class="whitespace-nowrap text-right tabular-nums">{{ $rp($r['nilai']) }}</td></tr>
            @empty
                <tr><td colspan="3" class="py-6 text-center text-slate-500">Belum ada stok.</td></tr>
            @endforelse
        </x-tabel>
        <x-tabel class="self-start">
            <x-slot:kepala><th>Gudang</th><th class="text-right">Unit</th><th class="text-right">Nilai</th></x-slot:kepala>
            @foreach ($nilai['per_gudang'] as $r)
                <tr><td>{{ $r['nama'] }}</td><td class="text-right tabular-nums">{{ $angka($r['jumlah']) }}</td><td class="whitespace-nowrap text-right tabular-nums">{{ $rp($r['nilai']) }}</td></tr>
            @endforeach
        </x-tabel>
    </div>
</section>

{{-- (b) Kedaluwarsa --}}
<section aria-labelledby="judul-ed" class="mb-8">
    <h2 id="judul-ed" class="mb-3 font-semibold">Obat terkunci dan mendekati kedaluwarsa <span class="font-normal text-slate-600">· {{ $kedaluwarsa->count() }} batch</span></h2>
    <x-tabel>
        <x-slot:kepala><th>Status</th><th>Obat / batch</th><th>Kedaluwarsa</th><th>Lokasi</th><th class="text-right">Unit</th><th class="text-right">Nilai</th></x-slot:kepala>
        @forelse ($kedaluwarsa as $s)
            <tr>
                <td><x-status-ed :status="$s->batch->statusKedaluwarsa()" /></td>
                <td><div class="font-medium">{{ $s->batch->obat->nama_obat }}</div><span class="rounded-md bg-slate-100 px-1.5 font-mono text-xs font-semibold">{{ $s->batch->no_batch }}</span></td>
                <td class="whitespace-nowrap tabular-nums">{{ $s->batch->tgl_kedaluwarsa->format('d/m/Y') }}
                    <div class="text-xs text-slate-500">{{ $s->batch->sisaHari() > 0 ? 'sisa '.$s->batch->sisaHari().' hari' : 'lewat '.abs($s->batch->sisaHari()).' hari' }}</div></td>
                <td class="whitespace-nowrap"><span class="rounded-md bg-slate-100 px-1.5 font-mono text-xs font-semibold">{{ $s->lokasi->label() }}</span>
                    <div class="text-xs text-slate-500">{{ $s->lokasi->gudang->nama_gudang }}</div></td>
                <td class="text-right tabular-nums">{{ $angka($s->jumlah) }}</td>
                <td class="whitespace-nowrap text-right tabular-nums">{{ $rp($s->jumlah * (float) $s->batch->harga_beli) }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-6 text-center text-slate-500">Tidak ada batch yang mendekati kedaluwarsa.</td></tr>
        @endforelse
    </x-tabel>
</section>

{{-- (c) Pemakaian per penjamin --}}
<section aria-labelledby="judul-pakai">
    <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
        <h2 id="judul-pakai" class="font-semibold">Pemakaian obat per penjamin <span class="font-normal text-slate-600">· {{ \Illuminate\Support\Carbon::parse($dari)->format('d/m/Y') }}–{{ \Illuminate\Support\Carbon::parse($sampai)->format('d/m/Y') }}</span></h2>
        <x-tombol jenis="sekunder" :href="route('laporan.csv', ['jenis' => 'pemakaian'] + $q)" ikon="laporan">Unduh CSV</x-tombol>
    </div>
    <x-tabel>
        <x-slot:kepala>
            <th>Obat</th>
            @foreach ($pemakaian['penjamin'] as $pj)<th class="text-right">Unit {{ $pj }}</th><th class="text-right">Nilai {{ $pj }}</th>@endforeach
        </x-slot:kepala>
        @forelse ($pemakaian['baris'] as $r)
            <tr>
                <td>{{ $r['obat'] }}</td>
                @foreach ($r['per'] as $x)<td class="text-right tabular-nums">{{ $angka($x['jumlah']) }}</td><td class="whitespace-nowrap text-right tabular-nums">{{ $rp($x['nilai']) }}</td>@endforeach
            </tr>
        @empty
            <tr><td colspan="{{ 1 + 2 * $pemakaian['penjamin']->count() }}" class="py-6 text-center text-slate-500">Belum ada obat keluar pada rentang ini.</td></tr>
        @endforelse
    </x-tabel>
</section>
@endsection
