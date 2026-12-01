@extends('layouts.app')

@section('judul', 'Kelola Pengguna')

@section('isi')
<x-judul-halaman judul="Kelola Pengguna" sub="Akun tidak dihapus karena tercatat di audit trail. Nonaktifkan akun pegawai yang sudah tidak bertugas.">
    <x-tombol :href="route('master.pengguna.create')">+ Tambah pengguna</x-tombol>
</x-judul-halaman>

<x-tabel>
    <x-slot:kepala><th>Nama</th><th>Username</th><th>Peran</th><th>Gudang</th><th>Status</th><th></th></x-slot:kepala>
    @foreach ($pengguna as $p)
        <tr class="{{ $p->is_aktif ? '' : 'bg-slate-50 text-slate-600' }}">
            <td class="font-medium">{{ $p->nama_lengkap }}</td>
            <td class="font-mono text-xs">{{ $p->username }}</td>
            <td>{{ $p->peran->nama_peran }}</td>
            <td>{{ $p->gudang?->nama_gudang ?? '–' }}</td>
            <td>@if ($p->is_aktif)<x-lencana warna="hijau">Aktif</x-lencana>@else<x-lencana>Nonaktif</x-lencana>@endif</td>
            <td class="text-right"><x-tombol jenis="teks" :href="route('master.pengguna.edit', $p)">Ubah</x-tombol></td>
        </tr>
    @endforeach
</x-tabel>
@endsection
