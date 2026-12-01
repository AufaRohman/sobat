@extends('layouts.app')

@section('judul', 'Kartu Stok')

@php
    $jenis = [
        'masuk' => ['Masuk', 'hijau'], 'keluar' => ['Keluar', 'merah'], 'mutasi_keluar' => ['Mutasi keluar', 'kuning'],
        'mutasi_masuk' => ['Mutasi masuk', 'biru'], 'penyesuaian' => ['Penyesuaian', 'ungu'],
    ];
@endphp

@section('isi')
<x-judul-halaman judul="Kartu Stok" kecil="Laporan" sub="Riwayat pergerakan stok per obat dan batch. Saldo adalah sisa batch di rak tersebut setelah transaksi." />

<form method="GET" class="mb-5 grid gap-3 rounded-2xl bg-white p-4 shadow-kartu ring-1 ring-slate-200/80 sm:grid-cols-2 xl:grid-cols-6" aria-label="Filter kartu stok">
    <div class="xl:col-span-2">
        <x-select label="Obat" name="id_obat" :options="$obat" :value="$f['id_obat'] ?? null" kosong="Semua obat" />
    </div>
    <x-select label="Batch" name="id_batch" :options="$batch" :value="$f['id_batch'] ?? null" kosong="Semua batch" hint="Pilih obat lalu Tampilkan untuk memilih batch." />
    @if ($gudangSendiri)
        <div>
            <p class="mb-1 block text-sm font-medium text-slate-700">Gudang</p>
            <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">{{ $gudang[$gudangSendiri] }}</p>
        </div>
    @else
        <x-select label="Gudang" name="id_gudang" :options="$gudang" :value="$f['id_gudang'] ?? null" kosong="Semua gudang" />
    @endif
    <x-input label="Dari tanggal" name="dari" type="date" :value="$f['dari'] ?? null" />
    <x-input label="Sampai tanggal" name="sampai" type="date" :value="$f['sampai'] ?? null" />
    <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-6">
        <x-tombol>Tampilkan</x-tombol>
        <x-tombol jenis="teks" :href="route('kartu-stok.index')">Atur ulang</x-tombol>
        <p class="ml-auto text-sm text-slate-600">{{ number_format($riwayat->total(), 0, ',', '.') }} transaksi</p>
    </div>
</form>

<x-tabel>
    <x-slot:kepala>
        <th>Waktu</th><th>Obat / batch</th><th>Lokasi</th><th>Jenis</th><th class="text-right">Jumlah</th><th class="text-right">Saldo</th><th>Pelaku</th><th>Keterangan</th>
    </x-slot:kepala>
    @forelse ($riwayat as $k)
        <tr>
            <td class="whitespace-nowrap text-slate-600 tabular-nums">{{ $k->created_at->format('d/m/Y H:i') }}</td>
            <td>
                <div class="font-medium">{{ $k->batch->obat->nama_obat }}</div>
                <span class="rounded-md bg-slate-100 px-1.5 font-mono text-xs font-semibold">{{ $k->batch->no_batch }}</span>
            </td>
            <td class="whitespace-nowrap"><span class="rounded-md bg-slate-100 px-1.5 font-mono text-xs font-semibold">{{ $k->lokasi->label() }}</span>
                <div class="text-xs text-slate-500">{{ $k->lokasi->gudang->nama_gudang }}</div></td>
            <td><x-lencana :warna="$jenis[$k->jenis_transaksi][1] ?? 'abu'">{{ $jenis[$k->jenis_transaksi][0] ?? $k->jenis_transaksi }}</x-lencana></td>
            <td class="text-right font-medium tabular-nums {{ $k->jumlah < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ $k->jumlah > 0 ? '+' : '' }}{{ number_format($k->jumlah, 0, ',', '.') }}</td>
            <td class="text-right tabular-nums">{{ number_format($k->saldo_akhir, 0, ',', '.') }}</td>
            <td class="whitespace-nowrap">{{ $k->pengguna?->nama_lengkap ?? 'Sistem' }}</td>
            <td class="text-slate-600">{{ $k->keterangan ?? '–' }}</td>
        </tr>
    @empty
        <tr><td colspan="8" class="py-8 text-center text-slate-500">Tidak ada transaksi untuk filter ini.</td></tr>
    @endforelse
</x-tabel>
<div class="mt-4">{{ $riwayat->links() }}</div>
@endsection
