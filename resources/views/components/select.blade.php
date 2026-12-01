@props(['label', 'name', 'options' => [], 'value' => null, 'kosong' => null, 'hint' => null])
@php $id = $attributes->get('id', $name); $galat = $errors->first($name); $terpilih = (string) old($name, $value); @endphp
<div>
    <label for="{{ $id }}" class="mb-1 block text-sm font-medium text-slate-700">{{ $label }}@if ($attributes->get('required', false) !== false)<span class="text-red-600"> *</span>@endif</label>
    <select id="{{ $id }}" name="{{ $name }}"
        {{ $attributes->except('id')->merge(['class' => 'w-full rounded-lg border bg-white px-3 py-2 text-sm focus:outline-none shadow-kartu transition focus:ring-4 focus:ring-teal-600/15 '.($galat ? 'border-red-400' : 'border-slate-300 focus:border-teal-600')]) }}
        @if ($galat) aria-invalid="true" @endif>
        @if ($kosong !== null)<option value="">{{ $kosong }}</option>@endif
        @foreach ($options as $nilai => $teks)
            <option value="{{ $nilai }}" @selected($terpilih === (string) $nilai)>{{ $teks }}</option>
        @endforeach
    </select>
    @if ($galat)<p class="mt-1 text-xs text-red-600">{{ $galat }}</p>@elseif ($hint)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endif
</div>
