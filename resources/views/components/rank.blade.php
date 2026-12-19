@props(['kills', 'size' => 28])
@php $r = Xlr::rankInfo(Xlr::rank((int) $kills)); @endphp
<img src="{{ asset($r['image']) }}" alt="{{ $r['name'] }}" title="{{ $r['name'] }}" width="{{ $size }}" height="{{ $size }}" {{ $attributes->merge(['class' => 'shrink-0 object-contain']) }} loading="lazy">
