@extends('layouts.app')

@section('judul', $gudang->nama_gudang)

@section('isi')
<x-judul-halaman :judul="$gudang->nama_gudang" sub="Lokasi penyimpanan: Gudang – Rak – Slot">
    <x-tombol jenis="sekunder" :href="route('master.gudang.label', $gudang)" ikon="kartu" target="_blank">Cetak label rak</x-tombol>
    <x-tombol jenis="sekunder" :href="route('master.gudang.index')">← Semua gudang</x-tombol>
</x-judul-halaman>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-4 lg:col-span-2">
        @forelse ($rak as $kodeRak => $slot)
            <x-kartu :judul="'Rak '.$kodeRak" :sub="config('sobat.kondisi_simpan')[$slot->first()->kondisi_simpan] ?? ''">
                <div class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                    @foreach ($slot as $s)
                        <div class="rounded-lg border p-2 text-center {{ $s->total_stok ? 'border-teal-200 bg-teal-50' : 'border-slate-200' }}">
                            <div class="font-mono text-sm font-medium">{{ $s->label() }}</div>
                            <div class="text-xs text-slate-500">{{ $s->total_stok ? number_format($s->total_stok, 0, ',', '.').' unit' : 'kosong' }}</div>
                        </div>
                    @endforeach
                </div>
            </x-kartu>
        @empty
            <x-kartu><p class="text-center text-sm text-slate-500">Belum ada rak. Tambahkan di samping.</p></x-kartu>
        @endforelse
    </div>

    <x-kartu judul="Tambah rak / slot" sub="Kode rak yang sudah ada akan ditambah slotnya">
        <form method="POST" action="{{ route('master.gudang.rak.store', $gudang) }}" class="space-y-4">
            @csrf
            <x-input label="Kode rak" name="kode_rak" required placeholder="mis. C" maxlength="10" />
            <x-input label="Jumlah slot" name="jumlah_slot" type="number" min="1" max="50" value="6" required />
            <x-select label="Kondisi simpan" name="kondisi_simpan" :options="config('sobat.kondisi_simpan')" required />
            <x-tombol>Tambah slot</x-tombol>
        </form>
    </x-kartu>
</div>
@endsection
