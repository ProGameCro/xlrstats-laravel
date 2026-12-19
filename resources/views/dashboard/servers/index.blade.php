@extends('layouts.app', ['title' => __('Servers')])

@section('content')
@include('dashboard._nav', ['heading' => __('Servers'), 'actions' => new \Illuminate\Support\HtmlString('<a href="' . e(route('dashboard.servers.create')) . '" class="btn btn-lime">' . e(__('Add server')) . '</a>')])

<section class="card">
    <div class="scroll-x">
        <table class="table-x">
            <thead><tr><th>#</th><th>{{ __('Server') }}</th><th>{{ __('Game') }}</th><th>{{ __('Database') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($servers as $s)
                <tr>
                    <td class="text-muted">{{ $s->id }}</td>
                    <td class="max-w-[280px]"><div class="truncate text-head">{{ $s->displayName() }}</div>@if ($s->slogan)<div class="truncate text-xs text-muted">{{ Xlr::stripColors($s->slogan) }}</div>@endif</td>
                    <td class="text-muted">{{ config('xlrstats.games.' . $s->gamename, $s->gamename) }}</td>
                    <td class="font-mono text-xs text-muted">{{ $s->dbuser . '@' . $s->dbhost . '/' . $s->dbname }}</td>
                    <td><span class="rounded-md px-2 py-0.5 text-xs {{ $s->active ? 'bg-lime/10 text-lime' : 'bg-white/5 text-muted' }}">{{ $s->active ? __('active') : __('off') }}</span></td>
                    <td class="num">
                        <div class="flex justify-end gap-3 text-xs">
                            <form method="post" action="{{ route('dashboard.servers.test', $s) }}">@csrf<button class="link">{{ __('Test DB') }}</button></form>
                            <a href="{{ route('dashboard.servers.edit', $s) }}" class="link">{{ __('Edit') }}</a>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
