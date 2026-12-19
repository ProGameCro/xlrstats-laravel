@extends('layouts.dashboard', ['title' => __('Maintenance'), 'subtitle' => __('Cache and health check')])

@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <section class="card card-pad">
        <h2 class="card-title"><x-icon name="refresh" class="text-lime" /> {{ __('Clear cache') }}</h2>
        <p class="mt-2 text-sm text-muted">{{ __('Statistics are cached for a few minutes. Clear the cache after changing B3 data or table names.') }}</p>
        <form method="post" action="{{ route('dashboard.cache.clear') }}" class="mt-4">@csrf<button class="btn btn-lime">{{ __('Clear cache') }}</button></form>
    </section>
    <section class="card card-pad">
        <h2 class="card-title"><x-icon name="activity" class="text-lime" /> {{ __('Health check') }}</h2>
        <p class="mt-2 text-sm text-muted">{{ __('Checks the configuration, the config database and the B3 database of every server (php artisan xlr:check).') }}</p>
        <form method="post" action="{{ route('dashboard.check') }}" class="mt-4">@csrf<button class="btn btn-ghost">{{ __('Run health check') }}</button></form>
    </section>
    @if ($report)
        <section class="card card-pad lg:col-span-2">
            <h2 class="card-title">{{ __('Health check') }}</h2>
            <pre class="mt-3 max-h-[480px] overflow-auto rounded-xl bg-shell p-4 font-mono text-[12.5px] leading-relaxed text-white/90">{{ $report }}</pre>
        </section>
    @endif
    <section class="card card-pad lg:col-span-2">
        <h2 class="card-title"><x-icon name="cog" class="text-lime" /> {{ __('System') }}</h2>
        <dl class="mt-3 grid gap-x-8 text-sm sm:grid-cols-2">
            @foreach ($info as $k => $v)
                <div class="flex justify-between gap-3 border-b border-line py-2.5"><dt class="text-muted">{{ $k }}</dt><dd class="font-medium text-head">{{ $v }}</dd></div>
            @endforeach
        </dl>
    </section>
</div>
@endsection
