@extends('layouts.app')

@php $baru = ! $obat->exists; @endphp
@section('judul', $baru ? 'Tambah Obat' : 'Ubah Obat')

@section('isi')
<x-judul-halaman :judul="$baru ? 'Tambah Obat' : 'Ubah: '.$obat->nama_obat" />

<form method="POST" action="{{ $baru ? route('master.obat.store') : route('master.obat.update', $obat) }}" class="max-w-3xl space-y-6">
    @csrf
    @unless ($baru) @method('PUT') @endunless

    <x-kartu judul="Identitas">
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><x-input label="Nama obat" name="nama_obat" :value="$obat->nama_obat" required placeholder="mis. Paracetamol 500 mg" /></div>
            <x-input label="Kode barcode (GTIN)" name="kode_barcode" :value="$obat->kode_barcode" required inputmode="numeric" data-scan
                     hint="Pindai barcode kemasan atau ketik 8–14 digit. Disimpan 14 digit." />
            <x-input label="Kode SIMRS" name="kode_simrs" :value="$obat->kode_simrs" hint="Untuk mencocokkan resep dari SIMRS." />
        </div>
    </x-kartu>

    <x-kartu judul="Klasifikasi & penyimpanan">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-select label="Bentuk sediaan" name="bentuk_sediaan" :options="config('sobat.bentuk_sediaan')" :value="$obat->bentuk_sediaan" kosong="Pilih…" required />
            <x-select label="Golongan" name="golongan" :options="config('sobat.golongan')" :value="$obat->golongan" kosong="Pilih…" required />
            <x-select label="Kondisi simpan" name="kondisi_simpan" :options="config('sobat.kondisi_simpan')" :value="$obat->kondisi_simpan" required />
            <x-input label="Stok minimum" name="stok_minimum" type="number" min="0" :value="$obat->stok_minimum" required hint="Di bawah angka ini muncul notifikasi pengadaan." />
        </div>
        <div class="mt-5 grid gap-3 sm:grid-cols-2">
            <x-centang label="LASA (Look Alike Sound Alike)" name="is_lasa" :checked="$obat->is_lasa" hint="Tidak akan diletakkan satu rak dengan obat LASA lain." />
            <x-centang label="Termasuk Formularium Nasional" name="is_fornas" :checked="$obat->is_fornas" hint="Dapat diresepkan untuk pasien BPJS." />
        </div>
    </x-kartu>

    <div class="flex gap-2">
        <x-tombol>{{ $baru ? 'Simpan obat' : 'Simpan perubahan' }}</x-tombol>
        <x-tombol jenis="sekunder" :href="route('master.obat.index')">Batal</x-tombol>
    </div>
</form>
@endsection
