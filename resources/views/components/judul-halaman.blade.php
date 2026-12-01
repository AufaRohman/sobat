@props(['judul', 'sub' => null, 'kecil' => null])
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        @if ($kecil)<p class="mb-1 text-xs font-semibold uppercase tracking-wider text-teal-700">{{ $kecil }}</p>@endif
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $judul }}</h1>
        @if ($sub)<p class="mt-1 text-sm text-slate-600">{{ $sub }}</p>@endif
    </div>
    @if ($slot->isNotEmpty())<div class="flex flex-wrap gap-2">{{ $slot }}</div>@endif
</div>
