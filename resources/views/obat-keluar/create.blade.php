@extends('layouts.app')

@section('judul', 'Permintaan Manual')

@section('isi')
<x-judul-halaman judul="Permintaan Manual" sub="Untuk resep yang belum masuk lewat SIMRS. Hanya nomor rekam medis yang disimpan (minimisasi data pasien).">
    <x-tombol jenis="sekunder" :href="route('obat-keluar.index')">Batal</x-tombol>
</x-judul-halaman>

<form method="POST" action="{{ route('obat-keluar.store') }}" class="max-w-3xl space-y-6">
    @csrf
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert" tabindex="-1" autofocus>
            <p class="font-semibold">Permintaan belum bisa disimpan:</p>
            <ul class="mt-1 list-disc pl-5">@foreach (array_unique($errors->all()) as $g)<li>{{ $g }}</li>@endforeach</ul>
        </div>
    @endif
    <x-kartu judul="Pasien">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-input label="No. rekam medis" name="no_rm" required placeholder="RM-…" />
            <x-select label="Penjamin" name="id_penjamin" :options="$penjamin" kosong="Pilih…" required hint="Menentukan harga (Umum/BPJS)." />
        </div>
    </x-kartu>
    <x-kartu judul="Obat" sub="Baris kosong diabaikan">
        @error('item')<p class="mb-3 text-sm text-red-700">{{ $message }}</p>@enderror
        <div class="space-y-3">
            @for ($i = 0; $i < 5; $i++)
                <div class="grid grid-cols-[1fr_7rem] gap-3">
                    <x-select :label="'Obat '.($i + 1)" name="item[{{ $i }}][id_obat]" id="obat-{{ $i }}" :options="$obat" kosong="—" :value="old('item.'.$i.'.id_obat')" />
                    <x-input label="Jumlah" name="item[{{ $i }}][jumlah]" id="jumlah-{{ $i }}" type="number" min="1" :value="old('item.'.$i.'.jumlah')" />
                </div>
            @endfor
        </div>
    </x-kartu>
    <x-tombol>Masukkan ke antrean</x-tombol>
</form>
@endsection
