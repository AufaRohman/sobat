@extends('layouts.app')

@section('judul', 'Obat Masuk')

@section('isi')
<x-judul-halaman judul="Obat Masuk" sub="Penerimaan obat dari supplier ke {{ auth()->user()->gudang->nama_gudang }}.">
    <x-tombol :href="route('obat-masuk.create')" ikon="masuk">Penerimaan baru</x-tombol>
</x-judul-halaman>

<x-tabel>
    <x-slot:kepala><th>Tanggal</th><th>No. faktur</th><th>Supplier</th><th class="text-right">Batch</th><th>Diterima oleh</th><th></th></x-slot:kepala>
    @forelse ($penerimaan as $p)
        <tr>
            <td class="tabular-nums">{{ $p->tgl_terima->format('d/m/Y') }}</td>
            <td class="font-mono text-xs">{{ $p->no_faktur }}</td>
            <td>{{ $p->supplier->nama_supplier }}</td>
            <td class="text-right tabular-nums">{{ $p->batch_count }}</td>
            <td>{{ $p->pengguna->nama_lengkap }}</td>
            <td class="text-right"><x-tombol jenis="teks" :href="route('obat-masuk.show', $p)">Detail</x-tombol></td>
        </tr>
    @empty
        <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada penerimaan.</td></tr>
    @endforelse
</x-tabel>
<div class="mt-4">{{ $penerimaan->links() }}</div>
@endsection
