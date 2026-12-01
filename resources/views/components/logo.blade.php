@props(['ukuran' => 'h-9 w-9'])
{{-- Logo SOBAT: kapsul obat miring di ubin teal bergradasi. --}}
<span {{ $attributes->merge(['class' => "relative grid shrink-0 place-items-center rounded-xl bg-gradient-to-br from-teal-400 to-teal-700 shadow-[0_4px_12px_-2px_rgb(13_148_136/0.45)] ring-1 ring-inset ring-white/20 $ukuran"]) }} aria-hidden="true">
    <svg viewBox="0 0 24 24" class="h-[58%] w-[58%] text-white" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
        <g transform="rotate(-45 12 12)">
            <rect x="4" y="8.5" width="16" height="7" rx="3.5" />
            <path d="M12 8.5v7" />
            <rect x="4" y="8.5" width="8" height="7" rx="3.5" fill="currentColor" fill-opacity="0.35" stroke="none" />
        </g>
    </svg>
</span>
