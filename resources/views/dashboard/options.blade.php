@extends('layouts.dashboard', ['title' => __('Options'), 'subtitle' => __('Global options for all servers')])

@section('content')
@php
    $switches = \App\Http\Controllers\Dashboard\OptionController::SWITCHES;
    $tabs = ['server' => [__('XLRstats'), 'sliders'], 'website' => [__('Website'), 'globe'], 'tables' => [__('Tables'), 'database']];
    $grouped = $options->groupBy(fn ($o) => isset($tabs[$o->group]) ? $o->group : 'website');
    // "<b>[10]</b> Minimum number of ..." -> ['10', 'Minimum number of ...']
    $describe = function ($o) {
        $text = (string) $o->description;
        $default = preg_match('/\[([^\]]*)\]/', strip_tags($text), $m) ? $m[1] : null;
        $label = trim(preg_replace('/^\s*\[[^\]]*\]\s*/', '', strip_tags($text)));

        return [$default, $label !== '' ? $label : $o->name];
    };
@endphp

<form method="post" action="{{ route('dashboard.options.update') }}" data-tabs class="pb-24">
    @csrf @method('put')

    <div class="mb-4 flex gap-1 overflow-x-auto rounded-xl border border-line bg-panel p-1" role="tablist">
        @foreach ($tabs as $key => [$label, $icon])
            <button type="button" data-tab="{{ $key }}" role="tab"
                    class="tab-btn flex shrink-0 flex-1 items-center justify-center gap-2 rounded-lg px-3 py-2 text-sm font-medium whitespace-nowrap {{ $loop->first ? 'on' : '' }}">
                <x-icon :name="$icon" :size="15" /> {{ $label }}
                <span class="rounded-full bg-white/5 px-1.5 text-[11px] text-muted">{{ count($grouped[$key] ?? []) }}</span>
            </button>
        @endforeach
    </div>

    <p class="mb-4 flex items-start gap-2 text-sm text-muted"><x-icon name="lock" :size="15" class="mt-0.5 shrink-0" /> {{ __('Locked options can not be changed: tap the lock to edit them. A server can override some options under Server Options.') }}</p>

    @foreach ($tabs as $key => $tab)
        <section class="card divide-y divide-line overflow-hidden {{ $loop->first ? '' : 'hidden' }}" data-panel="{{ $key }}">
            @forelse ($grouped[$key] ?? [] as $o)
                @php
                    [$default, $label] = $describe($o);
                    $isSwitch = in_array($o->name, $switches, true);
                    $isNumber = ! $isSwitch && $o->name !== 'theme' && is_numeric((string) $o->value) && is_numeric((string) $default);
                @endphp
                <div class="option-row grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-3 px-4 py-4 sm:grid-cols-[1fr_minmax(0,280px)_auto] sm:px-5 {{ $o->locked ? 'is-locked' : '' }}" data-row>
                    <div class="min-w-0">
                        <div class="text-[15px] font-medium leading-snug text-head">{{ $label }}</div>
                        <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted">
                            <code class="font-mono">{{ $o->name }}</code>
                            @if ($default !== null && $default !== '')<span class="rounded bg-white/5 px-1.5 py-0.5">{{ __('default') }}: {{ $default }}</span>@endif
                        </div>
                    </div>

                    <label class="lock-btn col-start-2 row-start-1 grid size-9 cursor-pointer place-items-center rounded-lg border border-line text-muted hover:text-head sm:col-start-3" title="{{ __('Locked') }}">
                        <input type="checkbox" name="locked[{{ $o->name }}]" value="1" @checked($o->locked) data-lock class="peer sr-only" aria-label="{{ __('Locked') }}: {{ $o->name }}">
                        <x-icon name="unlock" :size="16" class="peer-checked:hidden" />
                        <x-icon name="lock" :size="16" class="hidden text-lime peer-checked:block" />
                    </label>

                    <div class="col-span-2 sm:col-span-1 sm:col-start-2 sm:row-start-1 {{ $isSwitch ? 'flex justify-start sm:justify-end' : '' }}">
                        @if ($o->name === 'theme')
                            <select name="options[theme]" @disabled($o->locked) data-lockable class="input h-11 w-full" aria-label="theme">
                                @foreach (array_keys(Xlr::THEMES) as $t)<option value="{{ $t }}" @selected(strcasecmp($t, (string) $o->value) === 0 || ($t === 'Default' && $o->value === ''))>{{ $t }}</option>@endforeach
                            </select>
                        @elseif ($isSwitch)
                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="hidden" name="options[{{ $o->name }}]" value="0">
                                <input type="checkbox" name="options[{{ $o->name }}]" value="1" @checked($o->value === '1') @disabled($o->locked) data-lockable class="peer sr-only">
                                <span class="relative h-6 w-11 shrink-0 rounded-full bg-line transition peer-checked:bg-lime peer-disabled:opacity-50 after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-head after:shadow after:transition peer-checked:after:translate-x-5"></span>
                                <span class="text-sm text-muted peer-checked:hidden">{{ __('No') }}</span>
                                <span class="hidden text-sm font-medium text-head peer-checked:inline">{{ __('Yes') }}</span>
                            </label>
                        @else
                            <input name="options[{{ $o->name }}]" value="{{ $o->value }}" @disabled($o->locked) data-lockable
                                   @if ($isNumber) inputmode="numeric" @endif
                                   class="input h-11 w-full {{ $isNumber ? 'tabular-nums sm:text-right' : '' }}" aria-label="{{ $label }}">
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-5 py-6 text-sm text-muted">{{ __('No options.') }}</p>
            @endforelse
        </section>
    @endforeach

    <div class="save-bar fixed inset-x-0 bottom-0 z-30 border-t border-line bg-panel/90 px-4 py-3 backdrop-blur lg:left-[252px]">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-3">
            <span class="hidden text-sm text-muted sm:block" data-dirty-label>{{ __('Changes are saved for all servers.') }}</span>
            <button class="btn btn-lime w-full sm:w-auto"><x-icon name="check" :size="16" /> {{ __('Save options') }}</button>
        </div>
    </div>
</form>

<style>
    .tab-btn { color: var(--color-muted); }
    .tab-btn:hover { color: var(--color-head); }
    .tab-btn.on { background: var(--color-lime); color: var(--color-on-lime); }
    .tab-btn.on span { background: rgb(0 0 0 / 0.15); color: inherit; }
    .option-row.is-locked .input, .option-row.is-locked select { opacity: .55; }
    .option-row.is-locked .lock-btn { border-color: color-mix(in srgb, var(--color-lime) 50%, transparent); }
</style>
<script>
    document.querySelectorAll('[data-tabs]').forEach((root) => {
        root.querySelectorAll('[data-tab]').forEach((b) => b.addEventListener('click', () => {
            root.querySelectorAll('[data-tab]').forEach((x) => x.classList.toggle('on', x === b));
            root.querySelectorAll('[data-panel]').forEach((p) => p.classList.toggle('hidden', p.dataset.panel !== b.dataset.tab));
        }));
        root.querySelectorAll('[data-lock]').forEach((l) => l.addEventListener('change', () => {
            const row = l.closest('[data-row]');
            row.classList.toggle('is-locked', l.checked);
            row.querySelectorAll('[data-lockable]').forEach((i) => { i.disabled = l.checked; });
        }));
    });
</script>
@endsection
