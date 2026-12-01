@extends('layouts.app')

@section('judul', 'Penerimaan '.$penerimaan->no_faktur)

@section('isi')
<x-judul-halaman :judul="'Faktur '.$penerimaan->no_faktur"
    :sub="$penerimaan->supplier->nama_supplier.' · diterima '.$penerimaan->tgl_terima->format('d/m/Y').' oleh '.$penerimaan->pengguna->nama_lengkap">
    <x-tombol jenis="sekunder" :href="route('obat-masuk.label', $penerimaan)" ikon="kartu">Cetak label batch</x-tombol>
    <x-tombol jenis="sekunder" :href="route('obat-masuk.index')">← Riwayat</x-tombol>
</x-judul-halaman>

<x-tabel>
    <x-slot:kepala><th>Obat</th><th>No. batch</th><th>Kedaluwarsa</th><th>Lokasi</th><th class="text-right">Jumlah diterima</th><th class="text-right">Harga beli</th></x-slot:kepala>
    @php $total = 0; @endphp
    @foreach ($penerimaan->batch as $b)
        @php
            $masuk = \App\Models\KartuStok::where('id_batch', $b->id_batch)->where('jenis_transaksi', 'masuk')->sum('jumlah');
            $total += $masuk * $b->harga_beli;
        @endphp
        <tr>
            <td class="font-medium">{{ $b->obat->nama_obat }}</td>
            <td class="font-mono text-xs">{{ $b->no_batch }}</td>
            <td class="tabular-nums">{{ $b->tgl_kedaluwarsa->format('d/m/Y') }}</td>
            <td>{{ $b->stokLokasi->map(fn ($s) => $s->lokasi->label())->join(', ') }}</td>
            <td class="text-right tabular-nums">{{ number_format($masuk, 0, ',', '.') }}</td>
            <td class="text-right tabular-nums">Rp {{ number_format($b->harga_beli, 0, ',', '.') }}</td>
        </tr>
    @endforeach
    <tr class="bg-slate-50 font-medium">
        <td colspan="5" class="text-right">Nilai penerimaan</td>
        <td class="text-right tabular-nums">Rp {{ number_format($total, 0, ',', '.') }}</td>
    </tr>
</x-tabel>
@endsection
