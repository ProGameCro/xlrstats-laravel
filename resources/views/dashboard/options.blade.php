@extends('layouts.app', ['title' => __('Options')])

@section('content')
@include('dashboard._nav', ['heading' => __('Options')])
@php $switches = \App\Http\Controllers\Dashboard\OptionController::SWITCHES; @endphp

<div class="grid gap-4 lg:grid-cols-12">
    <form method="post" action="{{ route('dashboard.options.update') }}" class="card card-pad space-y-5 lg:col-span-7">
        @csrf @method('put')
        <h2 class="card-title"><x-icon name="grid" class="text-lime" /> {{ __('Global options') }}</h2>

        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($options->filter(fn ($o) => in_array($o->name, $switches, true)) as $o)
                <x-toggle :name="'options[' . $o->name . ']'" :label="$o->name" :checked="$o->value === '1'" :hint="$o->description" @class(['opacity-50 pointer-events-none' => $o->locked]) />
            @endforeach
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($options->filter(fn ($o) => ! in_array($o->name, $switches, true) && ! str_starts_with($o->name, 'table_')) as $o)
                <x-field :name="'options[' . $o->name . ']'" :label="$o->name" :value="$o->value" :hint="$o->locked ? __('locked') : $o->description" :disabled="(bool) $o->locked" />
            @endforeach
        </div>

        <details class="rounded-xl border border-line p-4">
            <summary class="cursor-pointer text-sm text-head">{{ __('Table names') }}</summary>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @foreach ($options->filter(fn ($o) => str_starts_with($o->name, 'table_')) as $o)
                    <x-field :name="'options[' . $o->name . ']'" :label="$o->name" :value="$o->value" />
                @endforeach
            </div>
        </details>

        <button class="btn btn-lime">{{ __('Save options') }}</button>
    </form>

    <section class="card card-pad space-y-4 lg:col-span-5">
        <h2 class="card-title"><x-icon name="activity" class="text-cyan" /> {{ __('Server overrides') }}</h2>
        <p class="text-xs text-muted">{{ __('A server option replaces the global value on that server only.') }}</p>
        @foreach ($servers as $s)
            <div class="rounded-xl border border-line p-3">
                <div class="truncate text-sm font-semibold text-head">{{ $s->displayName() }}</div>
                <ul class="mt-2 space-y-1 text-sm">
                    @forelse ($serverOptions[$s->id] ?? [] as $so)
                        <li class="flex items-center justify-between gap-2">
                            <span><span class="text-muted">{{ $so->name }}</span> = <span class="text-head">{{ $so->value }}</span></span>
                            <form method="post" action="{{ route('dashboard.server-options.destroy', $so->id) }}">@csrf @method('delete')<button class="text-xs text-muted hover:text-hot">{{ __('Remove') }}</button></form>
                        </li>
                    @empty
                        <li class="text-xs text-muted">{{ __('Uses the global options.') }}</li>
                    @endforelse
                </ul>
                <form method="post" action="{{ route('dashboard.server-options.store') }}" class="mt-3 flex flex-wrap gap-2">
                    @csrf
                    <input type="hidden" name="server_id" value="{{ $s->id }}">
                    <select name="name" class="h-9 rounded-lg border border-line bg-page px-2 text-sm text-head" aria-label="{{ __('Option') }}">
                        @foreach (\App\Http\Controllers\Dashboard\OptionController::OVERRIDABLE as $name)<option>{{ $name }}</option>@endforeach
                    </select>
                    <input name="value" class="h-9 w-24 flex-1 rounded-lg border border-line bg-page px-2 text-sm text-head" placeholder="{{ __('value') }}" aria-label="{{ __('Value') }}">
                    <button class="btn btn-ghost h-9 py-0">{{ __('Set') }}</button>
                </form>
            </div>
        @endforeach
    </section>
</div>
@endsection
