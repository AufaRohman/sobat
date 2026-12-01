@props(['warna' => 'abu'])
@php
    $kelas = [
        'hijau' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
        'kuning' => 'bg-amber-100 text-amber-800 ring-amber-600/20',
        'merah' => 'bg-red-100 text-red-800 ring-red-600/20',
        'biru' => 'bg-sky-100 text-sky-800 ring-sky-600/20',
        'ungu' => 'bg-violet-100 text-violet-800 ring-violet-600/20',
        'abu' => 'bg-slate-100 text-slate-700 ring-slate-500/20',
    ][$warna] ?? '';
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset $kelas"]) }}>{{ $slot }}</span>
