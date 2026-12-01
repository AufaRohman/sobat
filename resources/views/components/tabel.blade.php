{{-- Pembungkus tabel: <x-tabel><x-slot:kepala><th>..</th></x-slot:kepala> <tr>..</tr> </x-tabel> --}}
<div role="group" aria-label="Tabel, dapat digeser ke samping" tabindex="0" {{ $attributes->merge(['class' => 'overflow-x-auto focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 rounded-2xl bg-white shadow-kartu ring-1 ring-slate-200/80']) }}>
    <table class="min-w-full text-sm">
        <thead class="border-b border-slate-200 bg-slate-50/80 text-left text-xs font-medium uppercase tracking-wide text-slate-500 [&_th]:px-4 [&_th]:py-3 [&_th]:font-medium">
            <tr>{{ $kepala }}</tr>
        </thead>
        <tbody class="divide-y divide-slate-100 [&_td]:px-4 [&_td]:py-3 [&_tr]:transition-colors [&_tr:hover]:bg-slate-50/70">{{ $slot }}</tbody>
    </table>
</div>
