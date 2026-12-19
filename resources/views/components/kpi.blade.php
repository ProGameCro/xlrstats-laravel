@props(['label', 'value', 'hint' => null, 'accent' => false])
<div {{ $attributes->merge(['class' => 'card card-pad']) }}>
    <div class="kicker">{{ $label }}</div>
    <div class="mt-2 font-display text-2xl font-semibold tabular-nums sm:text-[28px] {{ $accent ? 'text-lime' : 'text-head' }}">{{ $value }}</div>
    @if ($hint)
        <div class="mt-1 text-xs text-muted">{{ $hint }}</div>
    @endif
</div>
