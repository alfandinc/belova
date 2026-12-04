{{--
    Pie chart (data-dash-chart, drawn by the dashboard script) beside a legend that prints every slice's
    value and share, so the numbers never depend on reading angles or colors.
    $chart: ['type' => 'pie', labels, values, colors, hasData]; $slices: ['label', 'amount', 'pct', 'color']
    plus optional 'trend' (Fmt::trend), 'sub' text and 'value' (shown instead of the rupiah amount, e.g. "5 kamar").
--}}
@props(['chart', 'slices', 'label' => 'Komposisi', 'decimals' => 0])

@php($fmt = \App\Support\Dashboard\Fmt::class)

<div {{ $attributes->merge(['class' => 'dw-pie']) }}>
    @if ($chart['hasData'])
        <div class="dw-pie-chart" data-dash-chart='@json($chart)' role="img"
             aria-label="{{ $label }}: {{ collect($slices)->map(fn ($s) => $s['label'] . ' ' . $fmt::pct($s['pct'], $decimals))->implode(', ') }}"></div>
    @endif
    <ul class="dw-legend dw-pie-legend">
        @foreach ($slices as $slice)
            <li class="{{ $slice['amount'] > 0 ? '' : 'is-zero' }}">
                <i class="dw-dot" style="background: {{ $slice['color'] }}"></i>
                <span class="dw-legend-label">
                    {{ $slice['label'] }}
                    @if (!empty($slice['sub']))
                        <small class="d-block dw-stat-meta mt-0">{{ $slice['sub'] }}</small>
                    @endif
                </span>
                <span class="dw-legend-value">{{ $slice['value'] ?? $fmt::rp($slice['amount']) }}</span>
                <span class="dw-legend-pct">{{ $fmt::pct($slice['pct'], $decimals) }}</span>
                @isset($slice['trend'])
                    <span class="dw-pie-trend"><x-dash.delta :trend="$slice['trend']" class="mt-0" /></span>
                @endisset
            </li>
        @endforeach
    </ul>
</div>
