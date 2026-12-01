@extends('layouts.app')

@section('judul', 'Obat Keluar')

@php
    $warnaStatus = ['menunggu' => 'abu', 'diproses' => 'biru', 'selesai' => 'hijau'];
@endphp

@section('isi')
<x-judul-halaman judul="Obat Keluar" kecil="Antrean permintaan" sub="Resep/order pasien untuk {{ auth()->user()->gudang->nama_gudang }}. Pengambilan diverifikasi dengan aturan FEFO.">
    <x-tombol jenis="sekunder" :href="route('label.stok')" ikon="kartu">Cetak label batch stok</x-tombol>
    <x-tombol :href="route('obat-keluar.create')">+ Permintaan manual</x-tombol>
</x-judul-halaman>

<section aria-labelledby="judul-antrean">
    <h2 id="judul-antrean" class="mb-3 font-semibold">Antrean <span class="ml-1 rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $antrean->count() }}</span></h2>
    @if ($antrean->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white/60 p-10 text-center text-sm text-slate-600">
            <x-ikon nama="centang" class="mx-auto mb-2 h-6 w-6 text-emerald-600" /> Tidak ada permintaan yang menunggu.
        </div>
    @else
        <ul class="grid gap-3 md:grid-cols-2">
            @foreach ($antrean as $p)
                <li>
                    <a href="{{ route('obat-keluar.show', $p) }}" class="group block rounded-2xl bg-white p-4 shadow-kartu ring-1 ring-slate-200/80 transition-shadow duration-200 hover:shadow-angkat hover:ring-teal-300">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold">Resep #{{ $p->id_permintaan }} <span class="font-mono text-sm font-normal text-slate-600">· {{ $p->no_rm }}</span></p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $p->sumber === 'simrs' ? 'Dari SIMRS' : 'Input manual' }} · {{ $p->created_at->diffForHumans() }}</p>
                            </div>
                            <div class="flex shrink-0 gap-1.5">
                                <x-lencana :warna="$p->penjamin?->nama_penjamin === 'BPJS' ? 'biru' : 'abu'">{{ $p->penjamin?->nama_penjamin }}</x-lencana>
                                <x-lencana :warna="$warnaStatus[$p->status]">{{ ucfirst($p->status) }}</x-lencana>
                            </div>
                        </div>
                        <ul class="mt-3 space-y-1 text-sm text-slate-700">
                            @foreach ($p->detail as $d)
                                <li class="flex justify-between gap-3"><span class="truncate">{{ $d->obat->nama_obat }}</span><span class="shrink-0 tabular-nums">{{ $d->jumlah_diminta }}</span></li>
                            @endforeach
                        </ul>
                        <p class="mt-3 text-sm font-medium text-teal-700 group-hover:underline">{{ $p->status === 'diproses' ? 'Lanjutkan' : 'Proses' }} →</p>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8" aria-labelledby="judul-selesai">
    <h2 id="judul-selesai" class="mb-3 font-semibold">Baru selesai</h2>
    <x-tabel>
        <x-slot:kepala><th>Resep</th><th>No. RM</th><th>Penjamin</th><th>Item</th><th>Selesai</th><th></th></x-slot:kepala>
        @forelse ($selesai as $p)
            <tr>
                <td class="font-medium">#{{ $p->id_permintaan }}</td>
                <td class="font-mono text-xs">{{ $p->no_rm }}</td>
                <td>{{ $p->penjamin?->nama_penjamin }}</td>
                <td>{{ $p->detail->count() }} obat</td>
                <td class="text-slate-600">{{ $p->updated_at->format('d/m H:i') }}</td>
                <td class="text-right"><x-tombol jenis="teks" :href="route('obat-keluar.show', $p)">Detail</x-tombol></td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-6 text-center text-slate-500">Belum ada.</td></tr>
        @endforelse
    </x-tabel>
</section>
@endsection
