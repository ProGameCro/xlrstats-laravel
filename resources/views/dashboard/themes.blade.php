@extends('layouts.dashboard', ['title' => __('Themes'), 'subtitle' => __('The look of the public site')])

@section('content')
@php
    $previews = [
        'Command' => ['#07090d', '#11161f', '#c4f03c', '#d3d9e2', __('Dark with lime, the default')],
        'Dark' => ['#0e1116', '#161a21', '#f5a711', '#c9d1dc', __('Dark blue, topographic background, orange')],
        'DefaultDark' => ['#000000', '#141414', '#c9a227', '#d0d0d0', __('Black and gold')],
        '10Tr' => ['#000000', '#151515', '#e2471b', '#d2d2d2', __('Black and red')],
        'Default' => ['#eef0f3', '#ffffff', '#f29d0a', '#374151', __('Light')],
        'Minimal' => ['#fafafa', '#ffffff', '#18181b', '#374151', __('Light, black and white')],
    ];
    $active = fn ($name, $value) => strcasecmp($name, (string) $value) === 0 || ($name === 'Default' && $value === '');
@endphp

@php $siteUrl = route('home', ['server' => $server->id]); $now = $override ?? $global; @endphp
<div class="callout mb-6 flex flex-wrap items-center gap-x-3 gap-y-2">
    <span>{{ __(':s now uses the theme', ['s' => $server->displayName()]) }} <b>{{ $now !== '' ? $now : 'Default' }}</b>{{ $override !== null ? ' (' . __('own theme of this server') . ')' : '' }}.</span>
    <a href="{{ $siteUrl }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><x-icon name="external" :size="14" /> {{ __('Open the site') }}</a>
</div>

@foreach ([['global', __('All servers'), $global, null], ['server', __('Only :s', ['s' => $server->displayName()]), $override, $override !== null]] as [$scope, $heading, $value, $hasOverride])
    <section class="card card-pad mb-6 sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-lg font-semibold text-head">{{ $heading }}</h2>
            @if ($scope === 'server')
                @if ($hasOverride)
                    <form method="post" action="{{ route('dashboard.themes.update') }}">@csrf @method('put')
                        <input type="hidden" name="scope" value="server"><input type="hidden" name="theme" value="">
                        <button class="btn btn-ghost btn-sm">{{ __('Use the global theme') }}</button>
                    </form>
                @else
                    <span class="text-sm text-muted">{{ __('Uses the global theme') }}</span>
                @endif
            @endif
        </div>
        <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($previews as $name => [$page, $panel, $accent, $text, $label])
                @php $on = $value !== null && $active($name, $value); @endphp
                <form method="post" action="{{ route('dashboard.themes.update') }}" class="relative">@csrf @method('put')
                    <input type="hidden" name="scope" value="{{ $scope }}"><input type="hidden" name="theme" value="{{ $name }}">
                    <a href="{{ $siteUrl }}?theme={{ $name }}" target="_blank" rel="noopener" class="absolute bottom-3 right-12 z-10 rounded-md border border-line bg-panel px-2 py-1 text-xs font-medium text-muted hover:text-head" title="{{ __('Preview without saving') }}">{{ __('Preview') }}</a>
                    <button class="group block w-full overflow-hidden rounded-card border-2 text-left transition {{ $on ? 'border-lime' : 'border-line hover:border-muted/50' }}">
                        <div class="p-3" style="background: {{ $page }}">
                            <div class="flex items-center gap-1.5">
                                <span class="size-4 rounded" style="background: {{ $accent }}"></span>
                                <span class="h-2 w-16 rounded-full opacity-60" style="background: {{ $text }}"></span>
                                <span class="ml-auto h-4 w-10 rounded" style="background: {{ $accent }}"></span>
                            </div>
                            <div class="mt-3 grid grid-cols-3 gap-1.5">
                                @for ($i = 0; $i < 3; $i++)
                                    <div class="rounded-md p-2" style="background: {{ $panel }}">
                                        <div class="h-1.5 w-8 rounded-full opacity-50" style="background: {{ $text }}"></div>
                                        <div class="mt-1.5 h-2.5 w-10 rounded-full" style="background: {{ $i === 0 ? $accent : $text }}"></div>
                                    </div>
                                @endfor
                            </div>
                            <div class="mt-1.5 rounded-md p-2" style="background: {{ $panel }}">
                                <div class="h-1.5 w-full rounded-full opacity-20" style="background: {{ $text }}"></div>
                                <div class="mt-1.5 h-1.5 w-2/3 rounded-full opacity-20" style="background: {{ $text }}"></div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-2 bg-panel px-4 py-3">
                            <div><div class="font-semibold text-head">{{ $name }}</div><div class="text-xs text-muted">{{ $label }}</div></div>
                            @if ($on)<span class="grid size-6 place-items-center rounded-full bg-lime text-on-lime"><x-icon name="check" :size="14" /></span>@endif
                        </div>
                    </button>
                </form>
            @endforeach
        </div>
    </section>
@endforeach
<section class="card mb-6 overflow-hidden">
    <div class="card-pad flex items-center justify-between pb-3">
        <h2 class="card-title"><x-icon name="eye" class="text-lime" /> {{ __('Live preview') }} <small class="text-muted">{{ $server->displayName() }}</small></h2>
        <a href="{{ $siteUrl }}" target="_blank" rel="noopener" class="text-sm text-cyan hover:underline">{{ __('Open the site') }} →</a>
    </div>
    <div class="relative h-[520px] overflow-hidden border-t border-line bg-page sm:h-[600px]">
        <iframe src="{{ $siteUrl }}?v={{ time() }}" title="{{ __('Live preview') }}" loading="lazy" class="absolute left-0 top-0 h-[200%] w-[200%] origin-top-left scale-50 border-0"></iframe>
    </div>
</section>
<p class="text-sm text-muted">{{ __('The dashboard has its own light / dark switch in the top bar.') }}</p>
@endsection
