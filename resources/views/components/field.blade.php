@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'autocomplete' => null])
@php $id = 'f-' . str_replace(['[', ']', '.'], '-', $name); $key = str_replace(['[', ']'], ['.', ''], $name); @endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="mb-1.5 block text-[13px] font-medium text-head">{{ $label }}</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'password') value="{{ old($key, $value) }}" @endif
        @if ($required) required @endif @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        {{ $attributes->except('class') }}
        class="h-11 w-full rounded-xl border bg-page px-3.5 text-sm text-head placeholder:text-muted focus:border-lime/60 focus:outline-none {{ $errors->has($key) ? 'border-hot/70' : 'border-line' }}">
    @error($key)<p class="mt-1.5 text-xs text-hot">{{ $message }}</p>@enderror
    @if ($hint && ! $errors->has($key))<p class="mt-1.5 text-xs text-muted">{{ $hint }}</p>@endif
</div>
