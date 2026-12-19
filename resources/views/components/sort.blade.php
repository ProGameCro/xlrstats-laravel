{{-- Sortable table header link. --}}
@props(['key', 'sort', 'dir'])
@php
    $active = $sort === $key;
    $next = $active && $dir === 'desc' ? 'asc' : 'desc';
@endphp
<a href="{{ request()->fullUrlWithQuery(['sort' => $key, 'dir' => $next, 'page' => null]) }}" class="inline-flex items-center gap-1 hover:text-head {{ $active ? 'text-lime' : '' }}">
    {{ $slot }}
    @if ($active)<x-icon :name="$dir === 'asc' ? 'arrow-up' : 'arrow-down'" :size="12" />@endif
</a>
