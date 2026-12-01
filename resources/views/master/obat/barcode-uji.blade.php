@extends('layouts.cetak')

@section('judul', 'Barcode uji kemasan')
@section('keterangan', 'Tiruan barcode 2D BPOM (GS1 DataMatrix) untuk uji coba & demo. Bukan barcode produk asli.')

@section('isi')
<div class="tanpa-cetak mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
    <p>Pindai barcode ini di menu <strong>Obat Masuk</strong>. Barcode bertanda <strong>"uji ditolak"</strong> sengaja dibuat untuk membuktikan validasi (skenario uji Tabel 3.8).
       Batch yang sudah diterima tidak bisa diterima lagi, jadi untuk latihan ulang gunakan seri baru.</p>
    <a href="?seri={{ $seri + 1 }}" class="shrink-0 rounded-md border border-amber-300 bg-white px-3 py-1.5 font-medium">Seri {{ $seri }} → buat seri {{ $seri + 1 }}</a>
</div>

<div class="grid grid-cols-2 gap-3 sm:grid-cols-3 print:grid-cols-3">
    @foreach ($contoh as $c)
        <div class="break-inside-avoid rounded-lg border bg-white p-3 {{ $c['catatan'] ? 'border-red-300' : 'border-slate-300' }}">
            <div class="flex items-start gap-3">
                <canvas data-barcode="{{ $c['jenis'] }}" data-skala="3" data-teks="{{ $c['teks'] }}"></canvas>
                <div class="min-w-0 text-xs">
                    <p class="font-semibold leading-tight">{{ $c['nama'] }}</p>
                    @if ($c['batch'])<p class="mt-1">Batch <span class="font-mono">{{ $c['batch'] }}</span></p>@endif
                    @if ($c['ed'])<p>ED {{ $c['ed'] }}</p>@endif
                    @if ($c['catatan'])<p class="mt-1 font-medium text-red-700">uji ditolak: {{ $c['catatan'] }}</p>@endif
                </div>
            </div>
            <p class="mt-2 break-all font-mono text-[10px] text-slate-500">{{ $c['teks'] }}</p>
        </div>
    @endforeach
</div>
@endsection
