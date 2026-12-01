@extends('layouts.app')

@section('judul', 'Audit Trail')

@php
    $warnaAksi = ['tambah' => 'hijau', 'ubah' => 'biru', 'hapus' => 'merah', 'login' => 'abu', 'logout' => 'abu',
        'akses_ditolak' => 'merah', 'login_gagal' => 'kuning', 'scan_gagal' => 'kuning', 'override_fefo' => 'ungu', 'override_ditolak' => 'merah'];
    $tampil = fn ($v) => is_scalar($v) || $v === null ? (string) ($v ?? '–') : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
@endphp

@section('isi')
<x-judul-halaman judul="Audit Trail" kecil="Governance" sub="Catatan siapa melakukan apa dan kapan. Bersifat append-only: tidak dapat diubah atau dihapus, termasuk oleh Admin." />

<form method="GET" class="mb-5 grid gap-3 rounded-2xl bg-white p-4 shadow-kartu ring-1 ring-slate-200/80 sm:grid-cols-2 xl:grid-cols-5" aria-label="Filter audit trail">
    <x-select label="Aksi" name="aksi" :options="$aksi" :value="$f['aksi'] ?? null" kosong="Semua aksi" />
    <x-select label="Pengguna" name="id_pengguna" :options="$pengguna" :value="$f['id_pengguna'] ?? null" kosong="Semua pengguna" />
    <x-select label="Tabel" name="tabel" :options="$tabel" :value="$f['tabel'] ?? null" kosong="Semua tabel" />
    <x-input label="Dari tanggal" name="dari" type="date" :value="$f['dari'] ?? null" />
    <x-input label="Sampai tanggal" name="sampai" type="date" :value="$f['sampai'] ?? null" />
    <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-5">
        <x-tombol>Tampilkan</x-tombol>
        <x-tombol jenis="teks" :href="route('audit.index')">Atur ulang</x-tombol>
        <p class="ml-auto text-sm text-slate-600">{{ number_format($log->total(), 0, ',', '.') }} catatan</p>
    </div>
</form>

<x-tabel>
    <x-slot:kepala><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Tabel</th><th>Sebelum</th><th>Sesudah</th><th>IP</th></x-slot:kepala>
    @forelse ($log as $l)
        <tr class="align-top">
            <td class="whitespace-nowrap text-slate-600 tabular-nums">{{ $l->waktu->format('d/m/Y H:i:s') }}</td>
            <td class="whitespace-nowrap">{{ $l->pengguna?->nama_lengkap ?? 'Sistem/tamu' }}
                @if ($l->pengguna)<div class="font-mono text-xs text-slate-500">{{ $l->pengguna->username }}</div>@endif</td>
            <td><x-lencana :warna="$warnaAksi[$l->aksi] ?? 'abu'">{{ str_replace('_', ' ', $l->aksi) }}</x-lencana></td>
            <td class="font-mono text-xs">{{ $l->tabel ?? '–' }}</td>
            @foreach ([$l->data_lama, $l->data_baru] as $data)
                <td class="min-w-48 max-w-sm">
                    @if ($data)
                        <dl class="grid grid-cols-[auto_1fr] gap-x-2 gap-y-0.5 text-xs">
                            @foreach ($data as $k => $v)
                                <dt class="font-mono text-slate-500">{{ $k }}</dt><dd class="break-all text-slate-800">{{ $tampil($v) }}</dd>
                            @endforeach
                        </dl>
                    @else
                        <span class="text-slate-500">–</span>
                    @endif
                </td>
            @endforeach
            <td class="font-mono text-xs text-slate-600">{{ $l->ip_address ?? '–' }}</td>
        </tr>
    @empty
        <tr><td colspan="7" class="py-8 text-center text-slate-500">Tidak ada catatan untuk filter ini.</td></tr>
    @endforelse
</x-tabel>
<div class="mt-4">{{ $log->links() }}</div>
@endsection
