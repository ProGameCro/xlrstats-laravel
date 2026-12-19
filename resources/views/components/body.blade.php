{{-- Hit zones on a body silhouette (front view: the figure's right side is on the left). --}}
@props(['zones', 'field' => 'kills', 'color' => 'var(--color-lime)'])
@php
    $shapes = [
        'head' => [['circle', 60, 22, 16]],
        'neck' => [['rect', 53, 38, 14, 10, 3]],
        'torso_upper' => [['rect', 38, 48, 44, 46, 10]],
        'torso_lower' => [['rect', 40, 96, 40, 34, 8]],
        'arm_upper' => ['right' => ['rect', 23, 50, 13, 40, 6], 'left' => ['rect', 84, 50, 13, 40, 6]],
        'arm_lower' => ['right' => ['rect', 22, 92, 12, 38, 6], 'left' => ['rect', 86, 92, 12, 38, 6]],
        'hand' => ['right' => ['circle', 28, 138, 7], 'left' => ['circle', 92, 138, 7]],
        'leg_upper' => ['right' => ['rect', 42, 132, 16, 52, 7], 'left' => ['rect', 62, 132, 16, 52, 7]],
        'leg_lower' => ['right' => ['rect', 43, 186, 14, 50, 6], 'left' => ['rect', 63, 186, 14, 50, 6]],
        'foot' => ['right' => ['rect', 38, 238, 19, 9, 4], 'left' => ['rect', 63, 238, 19, 9, 4]],
    ];
    $total = max(1, collect($zones)->sum($field));
    $values = [];
    foreach ($zones as $z) {
        [$region, $side] = Xlr::bodyRegion($z->name);
        if (!$region) continue;
        $sides = isset($shapes[$region]['left']) ? ($side ? [$side] : ['left', 'right']) : [0];
        foreach ($sides as $sd) {
            $values[$region . '.' . $sd] = ($values[$region . '.' . $sd] ?? 0) + (int) $z->{$field} / count($sides);
        }
    }
    $max = max(1, max($values ?: [1]));
@endphp
@php $order = collect($values)->sort()->keys()->flip(); @endphp
<svg viewBox="0 0 120 252" {{ $attributes->merge(['class' => 'hz-body h-64 w-auto']) }} role="img" data-hz data-color="{{ $color }}">
    @foreach ($shapes as $region => $parts)
        @foreach ($parts as $sd => $sh)
            @php
                $v = $values[$region . '.' . $sd] ?? 0;
                $op = $v > 0 ? 0.18 + 0.82 * ($v / $max) : 0.07;
                $delay = $v > 0 ? 150 + 90 * ($order[$region . '.' . $sd] ?? 0) : 0;
                $attrs = 'class="hz' . ($v > 0 ? ' hz-on' : '') . ($v > 0 && $v == $max ? ' hz-top' : '') . '" data-w="' . round($v, 2) . '" style="--o: ' . round($op, 2) . '; --d: ' . $delay . 'ms; fill: ' . ($v > 0 ? $color : '#8b95a7') . '"';
                $title = str_replace('_', ' ', ($sd !== 0 ? $sd . ' ' : '') . $region) . ': ' . number_format($v / $total * 100, 1) . '%';
            @endphp
            @if ($sh[0] === 'circle')
                <circle cx="{{ $sh[1] }}" cy="{{ $sh[2] }}" r="{{ $sh[3] }}" {!! $attrs !!} fill-opacity="{{ round($op, 2) }}" stroke="#1d2531"><title>{{ $title }}</title></circle>
            @else
                <rect x="{{ $sh[1] }}" y="{{ $sh[2] }}" width="{{ $sh[3] }}" height="{{ $sh[4] }}" rx="{{ $sh[5] }}" {!! $attrs !!} fill-opacity="{{ round($op, 2) }}" stroke="#1d2531"><title>{{ $title }}</title></rect>
            @endif
        @endforeach
    @endforeach
</svg>
