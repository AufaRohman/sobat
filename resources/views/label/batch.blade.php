@extends('layouts.cetak')

@section('judul', 'Label batch · '.$judul)
@section('keterangan', 'Label internal SOBAT (3.2.1 langkah 6). Dipindai di Obat Keluar dan Mutasi.')

@section('isi')
<div class="grid grid-cols-2 gap-3 sm:grid-cols-3 print:grid-cols-3">
    @foreach ($batch as $b)
        <div class="break-inside-avoid rounded-lg border border-slate-300 bg-white p-3">
            <div class="flex items-start gap-3">
                <canvas data-barcode="datamatrix" data-skala="3" data-teks="{{ $b->kodeLabel() }}"></canvas>
                <div class="min-w-0 text-xs">
                    <p class="font-semibold leading-tight">{{ $b->obat->nama_obat }}</p>
                    <p class="mt-1">Batch <span class="font-mono">{{ $b->no_batch }}</span></p>
                    <p>ED <strong>{{ $b->tgl_kedaluwarsa->format('d/m/Y') }}</strong></p>
                    <p class="font-mono text-[10px] text-slate-500">{{ $b->kodeLabel() }}</p>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
