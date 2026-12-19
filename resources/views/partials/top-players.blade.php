{{-- Best players for a weapon or map: $players with $kills/$deaths/$extra column names. --}}
<section class="card mt-4">
    <div class="card-pad pb-2"><h2 class="card-title"><x-icon name="trophy" class="text-lime" /> {{ $heading }}</h2></div>
    <div class="scroll-x">
        <table class="table-x">
            <thead><tr><th class="w-10">#</th><th>{{ __('Player') }}</th><th class="num">{{ __('Kills') }}</th><th class="num">{{ __('Deaths') }}</th><th class="num hidden sm:table-cell">{{ $extraLabel }}</th><th class="num hidden md:table-cell">{{ __('Skill') }}</th></tr></thead>
            <tbody>
            @forelse ($players as $i => $p)
                <tr>
                    <td class="tabular-nums text-muted">{{ $i + 1 }}</td>
                    <td class="max-w-[240px]"><div class="flex items-center gap-2"><x-rank :kills="$p->kills" :size="22" /><x-player :p="$p" /></div></td>
                    <td class="num font-semibold text-lime">{{ number_format($p->{$kills}) }}</td>
                    <td class="num">{{ number_format($p->{$deaths}) }}</td>
                    <td class="num hidden text-muted sm:table-cell">{{ number_format($p->{$extra}) }}</td>
                    <td class="num hidden text-muted md:table-cell">{{ number_format($p->skill) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-6 text-center text-muted">{{ __('No data yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
