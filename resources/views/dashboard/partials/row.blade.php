@php $type = $type ?? 'text'; $id = 'f-' . $name; @endphp
<div class="form-row">
    <label for="{{ $id }}">{{ $label }}</label>
    <div>
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'password') value="{{ old($name, $value ?? '') }}" @endif {!! $attrs ?? '' !!} placeholder="{{ $placeholder ?? '' }}" class="input {{ $errors->has($name) ? 'border-hot' : '' }}">
        @error($name)<p class="mt-1.5 text-[13px] text-hot">{{ $message }}</p>@enderror
        @if (! empty($hint))<p class="hint">{{ $hint }}</p>@endif
    </div>
</div>
