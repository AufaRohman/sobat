@extends('layouts.app')

@section('judul', 'Harga Obat')

@section('isi')
<x-judul-halaman judul="Harga Obat" sub="Harga jual yang berlaku hari ini per jenis penjamin. Klik obat untuk mengubah harga atau melihat riwayatnya." />

<form method="GET" class="mb-4 flex gap-2">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama obat…" aria-label="Cari obat"
           class="flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
    <x-tombol jenis="sekunder">Cari</x-tombol>
</form>

<x-tabel>
    <x-slot:kepala>
        <th>Obat</th>
        @foreach ($penjamin as $p)<th class="text-right">{{ $p->nama_penjamin }}</th>@endforeach
        <th></th>
    </x-slot:kepala>
    @foreach ($obat as $o)
        <tr>
            <td class="font-medium">{{ $o->nama_obat }} @unless ($o->is_fornas)<span class="text-xs font-normal text-slate-500">(non-Fornas)</span>@endunless</td>
            @foreach ($penjamin as $p)
                @php $h = $o->hargaBerlaku($p->id_penjamin); @endphp
                <td class="text-right tabular-nums">
                    @if ($h) Rp {{ number_format($h->harga_jual, 0, ',', '.') }} @else <span class="text-red-600">belum diisi</span> @endif
                </td>
            @endforeach
            <td class="text-right"><x-tombol jenis="teks" :href="route('master.harga.show', $o)">Atur</x-tombol></td>
        </tr>
    @endforeach
</x-tabel>

<div class="mt-4">{{ $obat->links() }}</div>
@endsection
