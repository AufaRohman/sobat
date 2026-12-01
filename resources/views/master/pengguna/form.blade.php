@extends('layouts.app')

@php $baru = ! $pengguna->exists; @endphp
@section('judul', $baru ? 'Tambah Pengguna' : 'Ubah Pengguna')

@section('isi')
<x-judul-halaman :judul="$baru ? 'Tambah Pengguna' : 'Ubah: '.$pengguna->nama_lengkap" />

<form method="POST" action="{{ $baru ? route('master.pengguna.store') : route('master.pengguna.update', $pengguna) }}" class="max-w-2xl space-y-6">
    @csrf
    @unless ($baru) @method('PUT') @endunless

    <x-kartu judul="Akun">
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><x-input label="Nama lengkap" name="nama_lengkap" :value="$pengguna->nama_lengkap" required /></div>
            <x-input label="Username" name="username" :value="$pengguna->username" required autocomplete="off" hint="Huruf kecil, angka, titik, garis bawah." />
            <div></div>
            <x-input label="{{ $baru ? 'Kata sandi' : 'Kata sandi baru' }}" name="password" type="password" :required="$baru" autocomplete="new-password"
                     :hint="$baru ? 'Minimal 8 karakter.' : 'Kosongkan jika tidak diganti.'" />
            <x-input label="Ulangi kata sandi" name="password_confirmation" type="password" autocomplete="new-password" />
        </div>
    </x-kartu>

    <x-kartu judul="Hak akses" sub="Sesuai matriks RBAC (Tabel 3.5 proposal)">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-select label="Peran" name="id_peran" :options="$peran" :value="$pengguna->id_peran" kosong="Pilih…" required data-peran
                      data-bergudang="{{ $peranBergudang->join(',') }}" />
            <div data-pilih-gudang>
                <x-select label="Gudang tugas" name="id_gudang" :options="$gudang" :value="$pengguna->id_gudang" kosong="Pilih…"
                          hint="Wajib untuk Staf Gudang & Petugas Depo." />
            </div>
        </div>
        <div class="mt-5"><x-centang label="Akun aktif" name="is_aktif" :checked="$pengguna->is_aktif" hint="Akun nonaktif tidak bisa login." /></div>
    </x-kartu>

    <div class="flex gap-2">
        <x-tombol>{{ $baru ? 'Buat akun' : 'Simpan perubahan' }}</x-tombol>
        <x-tombol jenis="sekunder" :href="route('master.pengguna.index')">Batal</x-tombol>
    </div>
</form>

<script>
    // Kolom gudang hanya relevan untuk peran yang terikat gudang.
    (() => {
        const peran = document.querySelector('[data-peran]');
        const kotak = document.querySelector('[data-pilih-gudang]');
        const bergudang = peran.dataset.bergudang.split(',');
        const atur = () => { kotak.hidden = !bergudang.includes(peran.value); };
        peran.addEventListener('change', atur); atur();
    })();
</script>
@endsection
