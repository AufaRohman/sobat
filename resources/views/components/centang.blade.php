@props(['label', 'name', 'checked' => false, 'hint' => null])
<div class="flex items-start gap-2">
    <input type="hidden" name="{{ $name }}" value="0">
    <input id="{{ $name }}" name="{{ $name }}" type="checkbox" value="1" @checked(old($name, $checked))
        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600">
    <label for="{{ $name }}" class="text-sm text-slate-700">{{ $label }}@if ($hint)<span class="block text-xs text-slate-500">{{ $hint }}</span>@endif</label>
</div>
