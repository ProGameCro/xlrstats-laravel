@extends('layouts.dashboard', ['title' => __('Options'), 'subtitle' => __('Global options for all servers')])

@section('content')
@php
    $switches = \App\Http\Controllers\Dashboard\OptionController::SWITCHES;
    $tabs = ['server' => __('XLRstats Options'), 'website' => __('Website Options'), 'tables' => __('Database Tables')];
    $grouped = $options->groupBy(fn ($o) => isset($tabs[$o->group]) ? $o->group : 'website');
@endphp
<div class="callout">{{ __('Locked options can not be changed: untick "locked" to edit them. A server can override some options under Server Options.') }}</div>

<form method="post" action="{{ route('dashboard.options.update') }}" class="mt-6" data-tabs>
    @csrf @method('put')
    <div class="mb-4 flex flex-wrap gap-2" role="tablist">
        @foreach ($tabs as $key => $label)
            <button type="button" class="pill {{ $loop->first ? 'on' : '' }}" data-tab="{{ $key }}" role="tab">{{ $label }}</button>
        @endforeach
    </div>
    @foreach ($tabs as $key => $label)
        <section class="card {{ $loop->first ? '' : 'hidden' }}" data-panel="{{ $key }}">
            <div class="scroll-x">
                <table class="table-x">
                    <thead><tr><th>{{ __('Description') }}</th><th>{{ __('Value') }}</th><th class="num">{{ __('Locked') }}</th></tr></thead>
                    <tbody>
                    @foreach ($grouped[$key] ?? [] as $o)
                        <tr>
                            <td class="max-w-[420px]" data-stack="full">
                                <div class="font-mono text-[13px] font-semibold text-head">{{ $o->name }}</div>
                                <div class="mt-0.5 text-[13px] text-muted [&_b]:mr-1 [&_b]:rounded [&_b]:bg-panel-2 [&_b]:px-1.5 [&_b]:py-0.5 [&_b]:font-semibold [&_b]:text-ink">{!! strip_tags((string) $o->description, '<b>') !!}</div>
                            </td>
                            <td class="min-w-[220px]">
                                @if ($o->name === 'theme')
                                    <select name="options[theme]" @disabled($o->locked) data-lockable class="input h-10 disabled:bg-panel-2 disabled:text-muted" aria-label="theme">
                                        @foreach (array_keys(Xlr::THEMES) as $t)<option value="{{ $t }}" @selected(strcasecmp($t, (string) $o->value) === 0 || ($t === 'Default' && $o->value === ''))>{{ $t }}</option>@endforeach
                                    </select>
                                @elseif (in_array($o->name, $switches, true))
                                    <label class="check"><input type="hidden" name="options[{{ $o->name }}]" value="0"><input type="checkbox" name="options[{{ $o->name }}]" value="1" @checked($o->value === '1') @disabled($o->locked) data-lockable> {{ __('Yes') }}</label>
                                @else
                                    <input name="options[{{ $o->name }}]" value="{{ $o->value }}" @disabled($o->locked) data-lockable class="input h-10 disabled:bg-panel-2 disabled:text-muted" aria-label="{{ $o->name }}">
                                @endif
                            </td>
                            <td class="num"><label class="check justify-end"><input type="checkbox" name="locked[{{ $o->name }}]" value="1" @checked($o->locked) data-lock aria-label="{{ __('Locked') }}"></label></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
    <div class="mt-4"><button class="btn btn-lime">{{ __('Save options') }}</button></div>
</form>
<script>
    document.querySelectorAll('[data-tabs]').forEach((root) => {
        root.querySelectorAll('[data-tab]').forEach((b) => b.addEventListener('click', () => {
            root.querySelectorAll('[data-tab]').forEach((x) => x.classList.toggle('on', x === b));
            root.querySelectorAll('[data-panel]').forEach((p) => p.classList.toggle('hidden', p.dataset.panel !== b.dataset.tab));
        }));
        root.querySelectorAll('[data-lock]').forEach((l) => l.addEventListener('change', () => {
            l.closest('tr').querySelectorAll('[data-lockable]').forEach((i) => { i.disabled = l.checked; });
        }));
    });
</script>
@endsection
