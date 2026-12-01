@extends('layouts.app')

@section('judul', 'Supplier')

@section('isi')
<x-judul-halaman judul="Supplier" sub="Pemasok obat untuk data penerimaan (Obat Masuk)." />

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <x-tabel>
            <x-slot:kepala><th>Nama supplier</th><th class="text-right">Penerimaan</th><th class="w-1/2">Ubah nama</th></x-slot:kepala>
            @foreach ($supplier as $s)
                <tr>
                    <td class="font-medium">{{ $s->nama_supplier }}</td>
                    <td class="text-right tabular-nums">{{ $s->penerimaan_count }}</td>
                    <td>
                        <form method="POST" action="{{ route('master.supplier.update', $s) }}" class="flex gap-2">
                            @csrf @method('PUT')
                            <input name="nama_supplier" value="{{ $s->nama_supplier }}" aria-label="Nama baru {{ $s->nama_supplier }}" required
                                   class="min-w-0 flex-1 rounded-md border border-slate-300 px-2 py-1 text-sm">
                            <x-tombol jenis="sekunder" class="!py-1">Simpan</x-tombol>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-tabel>
    </div>
    <x-kartu judul="Tambah supplier">
        <form method="POST" action="{{ route('master.supplier.store') }}" class="space-y-4">
            @csrf
            <x-input label="Nama supplier" name="nama_supplier" required placeholder="mis. PT Bina San Prima" />
            <x-tombol>Tambah</x-tombol>
        </form>
    </x-kartu>
</div>
@endsection
