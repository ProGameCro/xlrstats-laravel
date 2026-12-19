@props(['name', 'label', 'checked' => false, 'hint' => null])
<label {{ $attributes->merge(['class' => 'flex cursor-pointer items-start gap-3']) }}>
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old(str_replace(['[', ']'], ['.', ''], $name), $checked)) class="peer sr-only">
    <span class="relative mt-0.5 h-5 w-9 shrink-0 rounded-full bg-line transition peer-checked:bg-lime peer-focus-visible:ring-2 peer-focus-visible:ring-lime/50 after:absolute after:left-0.5 after:top-0.5 after:size-4 after:rounded-full after:bg-head after:transition peer-checked:after:translate-x-4 peer-checked:after:bg-page"></span>
    <span><span class="block text-sm text-head">{{ $label }}</span>@if ($hint)<span class="block text-xs text-muted">{{ $hint }}</span>@endif</span>
</label>
