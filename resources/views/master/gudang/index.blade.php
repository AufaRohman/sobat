@extends('layouts.app')

@section('judul', 'Gudang & Rak')

@section('isi')
<x-judul-halaman judul="Gudang & Rak" sub="Gudang utama dan depo farmasi beserta rak dan slot penyimpanannya." />

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        @foreach ($gudang as $g)
            <a href="{{ route('master.gudang.show', $g) }}" class="flex items-center justify-between rounded-2xl bg-white shadow-kartu ring-1 ring-slate-200/80 p-4 transition-shadow duration-200 hover:shadow-angkat hover:ring-teal-300">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 place-items-center rounded-lg {{ $g->jenis === 'utama' ? 'bg-teal-700 text-white' : 'bg-teal-50 text-teal-700' }}"><x-ikon nama="gudang" /></span>
                    <div>
                        <div class="font-medium">{{ $g->nama_gudang }}</div>
                        <div class="text-xs text-slate-500">{{ $g->jenis === 'utama' ? 'Gudang utama' : 'Depo farmasi' }} · {{ $g->lokasi_count }} slot rak</div>
                    </div>
                </div>
                <span class="text-sm text-teal-700">Kelola rak →</span>
            </a>
        @endforeach
    </div>

    <x-kartu judul="Tambah gudang / depo">
        <form method="POST" action="{{ route('master.gudang.store') }}" class="space-y-4">
            @csrf
            <x-input label="Nama" name="nama_gudang" required placeholder="mis. Depo OK" />
            <x-select label="Jenis" name="jenis" :options="['depo' => 'Depo farmasi', 'utama' => 'Gudang utama']" required />
            <x-tombol>Tambah</x-tombol>
        </form>
    </x-kartu>
</div>
@endsection
