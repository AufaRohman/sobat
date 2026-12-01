@extends('layouts.app')

@section('judul', 'Ajukan Mutasi')

@section('isi')
<x-judul-halaman judul="Ajukan Mutasi" sub="Permintaan stok dari gudang utama ke {{ auth()->user()->gudang->nama_gudang }}. Batch yang dikirim ditentukan FEFO Engine saat disetujui.">
    <x-tombol jenis="sekunder" :href="route('mutasi.index')">Batal</x-tombol>
</x-judul-halaman>

<form method="POST" action="{{ route('mutasi.store') }}" class="max-w-3xl space-y-6">
    @csrf
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <p class="font-semibold">Mutasi belum bisa diajukan:</p>
            <ul class="mt-1 list-disc pl-5">@foreach (array_unique($errors->all()) as $g)<li>{{ $g }}</li>@endforeach</ul>
        </div>
    @endif
    <x-kartu judul="Gudang asal">
        <x-select label="Ambil dari" name="gudang_asal" :options="$asal->pluck('nama_gudang', 'id_gudang')" required />
    </x-kartu>
    <x-kartu judul="Obat yang diminta" sub="Baris kosong diabaikan">
        <div class="space-y-3">
            @for ($i = 0; $i < 5; $i++)
                <div class="grid grid-cols-[1fr_7rem] gap-3">
                    <x-select :label="'Obat '.($i + 1)" name="item[{{ $i }}][id_obat]" id="obat-{{ $i }}" :options="$obat" kosong="—" :value="old('item.'.$i.'.id_obat')" />
                    <x-input label="Jumlah" name="item[{{ $i }}][jumlah]" id="jumlah-{{ $i }}" type="number" min="1" :value="old('item.'.$i.'.jumlah')" />
                </div>
            @endfor
        </div>
    </x-kartu>
    <x-tombol>Ajukan mutasi</x-tombol>
</form>
@endsection
