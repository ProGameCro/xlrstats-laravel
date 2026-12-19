@extends('layouts.dashboard', ['title' => __('Server Groups'), 'subtitle' => __('Group servers together, for example per community or game')])

@section('content')
<div class="callout">{{ __('Edit a group below, or add a new one at the bottom.') }}</div>

<section class="card mt-6">
    <div class="scroll-x">
        <table class="table-x">
            <thead><tr><th>ID</th><th>{{ __('Name') }}</th><th>{{ __('Description') }}</th><th class="num">{{ __('Servers') }}</th><th>{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @foreach ($groups as $g)
                <tr>
                    <td>{{ $g->id }}</td>
                    <td colspan="2">
                        <form method="post" action="{{ route('dashboard.groups.update', $g->id) }}" class="flex flex-wrap items-center gap-2" id="g{{ $g->id }}">@csrf @method('put')
                            <input name="name" value="{{ $g->name }}" maxlength="16" required class="input h-9 w-36" aria-label="{{ __('Name') }}">
                            <input name="description" value="{{ $g->description }}" maxlength="255" class="input h-9 min-w-[200px] flex-1" aria-label="{{ __('Description') }}">
                        </form>
                    </td>
                    <td class="num">{{ $counts[$g->id] ?? 0 }}</td>
                    <td class="whitespace-nowrap">
                        <button form="g{{ $g->id }}" class="act act-view" title="{{ __('Save') }}"><x-icon name="check" :size="15" /></button>
                        @if ($g->id !== 1)
                            <form method="post" action="{{ route('dashboard.groups.destroy', $g->id) }}" class="inline" data-confirm="{{ __('Delete this group? Its servers move to the default group.') }}">@csrf @method('delete')
                                <button class="act act-del" title="{{ __('Delete') }}"><x-icon name="trash" :size="15" /></button>
                            </form>
                        @else
                            <span class="ml-1 text-xs text-muted">{{ __('default') }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

<form method="post" action="{{ route('dashboard.groups.store') }}" class="card card-pad mt-6 sm:p-8">@csrf
    <div class="form-section">{{ __('Add a New Server Group') }}</div>
    @include('dashboard.partials.row', ['name' => 'name', 'label' => __('Name'), 'value' => '', 'attrs' => 'required maxlength=16'])
    @include('dashboard.partials.row', ['name' => 'description', 'label' => __('Description'), 'value' => '', 'attrs' => 'maxlength=255'])
    <div class="form-row"><span></span><div><button class="btn btn-ok"><x-icon name="plus" :size="15" /> {{ __('Add group') }}</button></div></div>
</form>
@endsection
