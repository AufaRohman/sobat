@props(['label', 'name', 'type' => 'text', 'value' => null, 'hint' => null])
@php $id = $attributes->get('id', str_replace(['[', ']', '.'], '_', $name)); $galat = $errors->first(str_replace(['[', ']'], ['.', ''], $name)); @endphp
<div>
    <label for="{{ $id }}" class="mb-1 block text-sm font-medium text-slate-700">{{ $label }}@if ($attributes->get('required', false) !== false)<span class="text-red-600"> *</span>@endif</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
        {{ $attributes->except('id')->merge(['class' => 'w-full rounded-lg border px-3 py-2 text-sm focus:outline-none shadow-kartu transition focus:ring-4 focus:ring-teal-600/15 '.($galat ? 'border-red-400 focus:border-red-500' : 'border-slate-300 focus:border-teal-600')]) }}
        @if ($galat) aria-invalid="true" aria-describedby="{{ $id }}-galat" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif>
    @if ($galat)
        <p id="{{ $id }}-galat" class="mt-1 text-xs text-red-600">{{ $galat }}</p>
    @elseif ($hint)
        <p id="{{ $id }}-hint" class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
