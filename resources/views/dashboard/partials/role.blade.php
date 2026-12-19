@php $g = (int) $group; @endphp
<span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold {{ $g === 1 ? 'bg-hot/10 text-hot' : ($g === 2 ? 'bg-lime/15 text-[#b26f00] dark:text-lime' : 'bg-cyan/10 text-cyan') }}">{{ $g === 1 ? __('Super Admin') : ($g === 2 ? __('Admin') : __('User')) }}</span>
