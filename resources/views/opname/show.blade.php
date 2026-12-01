@extends('layouts.app')

@section('judul', 'Opname '.$lokasi->label())

@section('isi')
<x-judul-halaman :judul="'Rak '.$lokasi->label()" kecil="Stock opname" :sub="$lokasi->gudang->nama_gudang.' · '.(config('sobat.kondisi_simpan')[$lokasi->kondisi_simpan] ?? '')">
    <x-tombol jenis="sekunder" :href="route('opname.index')">← Pilih rak lain</x-tombol>
</x-judul-halaman>

<div class="grid gap-6 lg:grid-cols-5">
    <form method="POST" action="{{ route('opname.store', $lokasi) }}" class="lg:col-span-3">
        @csrf
        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $errors->first() }}</div>
        @endif
        <x-tabel>
            <x-slot:kepala><th>Obat / batch</th><th>Status</th><th class="text-right">Sistem</th><th class="w-32">Fisik</th></x-slot:kepala>
            @forelse ($baris as $s)
                <tr>
                    <td>
                        <p class="font-medium">{{ $s->batch->obat->nama_obat }}</p>
                        <p class="font-mono text-xs text-slate-500">{{ $s->batch->no_batch }} · ED {{ $s->batch->tgl_kedaluwarsa->format('d/m/Y') }}</p>
                    </td>
                    <td><x-status-ed :status="$s->batch->statusKedaluwarsa()" /></td>
                    <td class="text-right tabular-nums">{{ $s->jumlah }}</td>
                    <td>
                        <label for="fisik-{{ $s->id_batch }}" class="sr-only">Jumlah fisik {{ $s->batch->obat->nama_obat }} {{ $s->batch->no_batch }}</label>
                        <input id="fisik-{{ $s->id_batch }}" name="fisik[{{ $s->id_batch }}]" type="number" min="0" required inputmode="numeric" value="{{ old('fisik.'.$s->id_batch) }}"
                               class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-right text-sm tabular-nums shadow-kartu focus:border-teal-600 focus:outline-none focus:ring-4 focus:ring-teal-600/15">
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">Menurut sistem, rak ini kosong. Pindai batch yang ditemukan di samping.</td></tr>
            @endforelse
        </x-tabel>
        @if ($baris->isNotEmpty())
            <div class="mt-4 flex items-center justify-between gap-3">
                <p class="text-xs text-slate-500">Isi 0 jika batch tidak ditemukan di rak.</p>
                <x-tombol ikon="centang">Simpan hasil opname</x-tombol>
            </div>
        @endif
    </form>

    <div class="lg:col-span-2">
        <x-kartu judul="Batch lain ditemukan di rak ini?" sub="Pindai labelnya untuk ditambahkan ke daftar">
            <form method="POST" action="{{ route('opname.tambah', $lokasi) }}">
                @csrf
                <label for="kode" class="sr-only">Label batch</label>
                <input id="kode" name="kode" data-scan data-scan-kirim placeholder="Pindai label batch…"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 font-mono text-sm shadow-kartu focus:border-teal-600 focus:outline-none focus:ring-4 focus:ring-teal-600/15">
            </form>
        </x-kartu>
    </div>
</div>
@endsection
