@extends('layouts.app')

@section('judul', 'Mutasi')

@php
    $warna = ['diajukan' => 'kuning', 'disetujui' => 'biru', 'dikirim' => 'ungu', 'diterima' => 'hijau', 'ditolak' => 'merah'];
@endphp

@section('isi')
<x-judul-halaman judul="Mutasi Antargudang" kecil="Tabel 3.2" sub="Perpindahan stok dari gudang utama ke depo farmasi.">
    @if (auth()->user()->bolehAkses('ajukan_mutasi'))
        <x-tombol :href="route('mutasi.create')" ikon="mutasi">Ajukan mutasi</x-tombol>
    @endif
</x-judul-halaman>

<x-tabel>
    <x-slot:kepala><th>No.</th><th>Dari → ke</th><th>Item</th><th>Diajukan</th><th>Status</th><th></th></x-slot:kepala>
    @forelse ($mutasi as $m)
        <tr>
            <td class="font-medium">#{{ $m->id_mutasi }}</td>
            <td class="whitespace-nowrap">{{ $m->asal->nama_gudang }} <span class="text-slate-500">→</span> {{ $m->tujuan->nama_gudang }}</td>
            <td>{{ $m->detail->count() }} batch</td>
            <td class="text-slate-600">{{ $m->created_at->format('d/m H:i') }} · {{ $m->pengaju->nama_lengkap }}</td>
            <td><x-lencana :warna="$warna[$m->status]">{{ ucfirst($m->status) }}</x-lencana></td>
            <td class="text-right"><x-tombol jenis="teks" :href="route('mutasi.show', $m)">Buka</x-tombol></td>
        </tr>
    @empty
        <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada mutasi.</td></tr>
    @endforelse
</x-tabel>
<div class="mt-4">{{ $mutasi->links() }}</div>
@endsection
