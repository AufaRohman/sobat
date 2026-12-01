{{-- Status kedaluwarsa (Tabel 3.3). Warna SELALU disertai ikon berbeda + teks, supaya tidak bergantung pada warna saja. --}}
@props(['status', 'besar' => false])
@php
    [$nama, $arti, $warna, $ikon] = [
        'hijau' => ['Hijau', '> 90 hari', 'bg-emerald-50 text-emerald-800 ring-emerald-600/25', 'centang'],
        'kuning' => ['Kuning', '31–90 hari', 'bg-amber-50 text-amber-900 ring-amber-600/30', 'jam'],
        'merah' => ['Merah', '1–30 hari', 'bg-red-50 text-red-800 ring-red-600/25', 'peringatan'],
        'terkunci' => ['Terkunci', 'kedaluwarsa', 'bg-slate-100 text-slate-700 ring-slate-500/30', 'gembok'],
    ][$status];
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 whitespace-nowrap rounded-full font-medium ring-1 ring-inset $warna ".($besar ? 'px-2.5 py-1 text-sm' : 'px-2 py-0.5 text-xs')]) }}
      title="Sisa masa simpan {{ $arti }}">
    <x-ikon :nama="$ikon" class="{{ $besar ? 'h-4 w-4' : 'h-3.5 w-3.5' }}" />{{ $nama }}<span class="sr-only">, sisa masa simpan {{ $arti }}</span>
</span>
