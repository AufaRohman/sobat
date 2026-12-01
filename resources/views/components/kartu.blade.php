@props(['judul' => null, 'sub' => null])
<section {{ $attributes->merge(['class' => 'rounded-2xl bg-white shadow-kartu ring-1 ring-slate-200/80']) }}>
    @if ($judul)
        <header class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold">{{ $judul }}</h2>
            @if ($sub)<p class="text-xs text-slate-500">{{ $sub }}</p>@endif
        </header>
    @endif
    <div class="p-5">{{ $slot }}</div>
</section>
