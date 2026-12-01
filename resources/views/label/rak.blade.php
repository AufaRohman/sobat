@extends('layouts.cetak')

@section('judul', 'Label rak · '.$gudang->nama_gudang)
@section('keterangan', 'Tempel di setiap slot. Dipindai saat menyimpan obat (Obat Masuk) dan saat stock opname.')

@section('isi')
<div class="grid grid-cols-2 gap-3 sm:grid-cols-3 print:grid-cols-3">
    @foreach ($lokasi as $l)
        <div class="break-inside-avoid rounded-lg border border-slate-300 bg-white p-3 text-center">
            <p class="text-xs text-slate-500">{{ $gudang->nama_gudang }}</p>
            <p class="font-mono text-2xl font-bold">{{ $l->label() }}</p>
            <canvas data-barcode="code128" data-skala="2" data-teks="{{ $l->kode_barcode_rak }}" class="mx-auto mt-1 max-w-full"></canvas>
            <p class="mt-1 text-[10px] text-slate-500">{{ config('sobat.kondisi_simpan')[$l->kondisi_simpan] ?? '' }}</p>
        </div>
    @endforeach
</div>
@endsection
