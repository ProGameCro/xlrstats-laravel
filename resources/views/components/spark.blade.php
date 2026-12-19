@props(['values', 'id' => 'sk'])
@php $sp = Xlr::sparkline($values); @endphp
@if ($sp)
    <svg viewBox="0 0 {{ $sp['w'] }} {{ $sp['h'] }}" preserveAspectRatio="none" class="mt-4 h-32 w-full" role="img" aria-label="{{ __('Skill history') }}">
        <defs><linearGradient id="{{ $id }}" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#c4f03c" stop-opacity=".28"/><stop offset="1" stop-color="#c4f03c" stop-opacity="0"/></linearGradient></defs>
        <polygon points="{{ $sp['area'] }}" fill="url(#{{ $id }})"/>
        <polyline points="{{ $sp['line'] }}" fill="none" stroke="#c4f03c" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round"/>
    </svg>
    <div class="mt-2 flex justify-between text-xs text-muted tabular-nums">
        <span>{{ __('low :n', ['n' => number_format($sp['min'])]) }}</span>
        <span class="{{ $sp['last'] >= $sp['first'] ? 'text-lime' : 'text-hot' }}">{{ $sp['last'] >= $sp['first'] ? '+' : '' }}{{ number_format($sp['last'] - $sp['first']) }}</span>
        <span>{{ __('high :n', ['n' => number_format($sp['max'])]) }}</span>
    </div>
@else
    <p class="mt-4 text-sm text-muted">{{ __('Not enough history yet.') }}</p>
@endif
