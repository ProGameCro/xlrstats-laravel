@extends('layouts.dashboard', ['title' => __('Server Options'), 'subtitle' => '#' . $server->id . ' ' . $server->displayName()])

@section('content')
<div class="callout">{{ __('A server option replaces the global value on this server only. Empty override = global value.') }}</div>

<section class="card mt-6">
    <div class="scroll-x">
        <table class="table-x">
            <thead><tr><th>{{ __('Option') }}</th><th>{{ __('Global value') }}</th><th>{{ __('This server') }}</th><th>{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @foreach (\App\Http\Controllers\Dashboard\OptionController::OVERRIDABLE as $name)
                @php $o = $overrides[$name] ?? null; @endphp
                <tr>
                    <td class="max-w-[360px]" data-stack="full"><div class="font-mono text-[13px] font-semibold text-head">{{ $name }}</div>
                        <div class="text-[13px] text-muted">{{ strip_tags((string) ($descriptions[$name] ?? '')) }}</div></td>
                    <td class="text-muted">{{ $globals[$name] ?? '–' }}</td>
                    <td>
                        <form method="post" action="{{ route('dashboard.server-options.store') }}" id="o-{{ $name }}">@csrf
                            <input type="hidden" name="name" value="{{ $name }}">
                            @if ($name === 'theme')
                                <select name="value" class="input h-9 w-44 {{ $o ? 'border-lime' : '' }}" aria-label="{{ $name }}">
                                    <option value="">— {{ __('Global value') }} —</option>
                                    @foreach (array_keys(Xlr::THEMES) as $t)<option value="{{ $t }}" @selected($o && strcasecmp($t, (string) $o->value) === 0)>{{ $t }}</option>@endforeach
                                </select>
                            @else
                                <input name="value" value="{{ $o->value ?? '' }}" placeholder="{{ $globals[$name] ?? '' }}" class="input h-9 w-44 {{ $o ? 'border-lime' : '' }}" aria-label="{{ $name }}">
                            @endif
                        </form>
                    </td>
                    <td class="whitespace-nowrap">
                        <button form="o-{{ $name }}" class="act act-view" title="{{ __('Save') }}"><x-icon name="check" :size="15" /></button>
                        @if ($o)
                            <form method="post" action="{{ route('dashboard.server-options.destroy', $o->id) }}" class="inline">@csrf @method('delete')
                                <button class="act act-del" title="{{ __('Use the global value') }}"><x-icon name="x" :size="15" /></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
