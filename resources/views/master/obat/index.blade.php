@extends('layouts.app')

@section('judul', 'Master Obat')

@section('isi')
<x-judul-halaman judul="Master Obat" sub="Data acuan obat. Obat yang belum terdaftar di sini tidak bisa diterima di Obat Masuk.">
    <x-tombol jenis="sekunder" :href="route('master.obat.barcode-uji')" ikon="kartu">Barcode uji kemasan</x-tombol>
    <x-tombol :href="route('master.obat.create')">+ Tambah obat</x-tombol>
</x-judul-halaman>

<form method="GET" class="mb-4 flex flex-wrap gap-2">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, GTIN, atau kode SIMRS…" aria-label="Cari obat"
           class="min-w-56 flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
    <select name="golongan" aria-label="Filter golongan" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
        <option value="">Semua golongan</option>
        @foreach (config('sobat.golongan') as $k => $v)<option value="{{ $k }}" @selected(request('golongan') === $k)>{{ $v }}</option>@endforeach
    </select>
    <x-tombol jenis="sekunder">Cari</x-tombol>
</form>

<x-tabel>
    <x-slot:kepala>
        <th>Nama obat</th><th>GTIN</th><th>Golongan</th><th>Simpan</th><th class="text-right">Stok</th><th class="text-right">Min.</th><th></th>
    </x-slot:kepala>
    @forelse ($obat as $o)
        <tr>
            <td>
                <div class="font-medium">{{ $o->nama_obat }}</div>
                <div class="mt-0.5 flex flex-wrap gap-1 text-xs text-slate-500">
                    {{ config('sobat.bentuk_sediaan')[$o->bentuk_sediaan] ?? $o->bentuk_sediaan }}
                    @if ($o->is_lasa)<x-lencana warna="ungu">LASA</x-lencana>@endif
                    @if ($o->is_fornas)<x-lencana warna="biru">Fornas</x-lencana>@endif
                </div>
            </td>
            <td class="font-mono text-xs">{{ $o->kode_barcode }}</td>
            <td>
                <x-lencana :warna="in_array($o->golongan, config('sobat.golongan_lemari_khusus')) ? 'merah' : 'abu'">{{ config('sobat.golongan')[$o->golongan] ?? $o->golongan }}</x-lencana>
            </td>
            <td class="text-slate-600">{{ config('sobat.kondisi_simpan')[$o->kondisi_simpan] ?? $o->kondisi_simpan }}</td>
            <td class="text-right tabular-nums {{ (int) $o->total_stok < $o->stok_minimum ? 'font-semibold text-red-700' : '' }}">{{ number_format((int) $o->total_stok, 0, ',', '.') }}</td>
            <td class="text-right tabular-nums text-slate-500">{{ $o->stok_minimum }}</td>
            <td class="text-right"><x-tombol jenis="teks" :href="route('master.obat.edit', $o)">Ubah</x-tombol></td>
        </tr>
    @empty
        <tr><td colspan="7" class="py-8 text-center text-slate-500">Tidak ada obat yang cocok.</td></tr>
    @endforelse
</x-tabel>

<div class="mt-4">{{ $obat->links() }}</div>
@endsection
