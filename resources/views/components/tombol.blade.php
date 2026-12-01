@props(['jenis' => 'primer', 'href' => null, 'ikon' => null])
@php
    $kelas = [
        'primer' => 'bg-teal-700 text-white shadow-tombol hover:bg-teal-800 focus-visible:outline-teal-700',
        'sekunder' => 'bg-white text-slate-700 shadow-kartu ring-1 ring-inset ring-slate-300 hover:bg-slate-50 focus-visible:outline-slate-400',
        'bahaya' => 'bg-red-600 text-white shadow-tombol hover:bg-red-700 focus-visible:outline-red-600',
        'teks' => 'text-teal-700 hover:bg-teal-50 focus-visible:outline-teal-700',
    ][$jenis];
    $dasar = 'inline-flex items-center justify-center gap-1.5 rounded-lg px-3.5 py-2 text-sm font-medium transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-50 '.$kelas;
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $dasar]) }}>@if ($ikon)<x-ikon :nama="$ikon" class="h-4 w-4" />@endif{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $dasar]) }}>@if ($ikon)<x-ikon :nama="$ikon" class="h-4 w-4" />@endif{{ $slot }}</button>
@endif
