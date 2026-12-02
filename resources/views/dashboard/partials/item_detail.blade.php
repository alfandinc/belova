{{-- Body of the item detail modal (DashboardController@itemDetail, App\Support\Dashboard\ItemDetail) --}}
@php
    use App\Support\Dashboard\Fmt;
    $qty = fn ($v) => Fmt::num($v, floor($v) == $v ? 0 : 1);
@endphp

<div class="dw-item-detail">
    <div class="dw-stat-meta mt-0 mb-3">
        {{ $detail['categoryLabel'] }} · {{ $detail['klinik']->nama ?? 'Semua klinik' }} · periode {{ $detail['periodLabel'] }}
    </div>

    <div class="dw-stats">
        <x-dash.stat label="Terjual" :value="$qty($detail['qty'])" meta="pada periode" />
        <x-dash.stat label="Omset" :value="Fmt::rp($detail['total'])" />
        <x-dash.stat label="Pasien" :value="Fmt::num($detail['patients'])" :meta="'rata-rata ' . Fmt::rpShort($detail['perPatient']) . ' / pasien'" />
        <x-dash.stat label="Bulan terlaris" :value="$detail['bestMonth']['label'] ?? '–'"
            :meta="$detail['bestMonth'] ? $qty($detail['bestMonth']['qty']) . ' terjual' : null" />
    </div>

    <div class="dw-section-label">Terjual per bulan · {{ $detail['monthsLabel'] }}</div>
    <div class="row">
        <div class="col-lg-7">
            <div class="dw-chart" data-dash-chart='@json($detail['chart'])' role="img" aria-label="Jumlah terjual per bulan"></div>
        </div>
        <div class="col-lg-5">
            <table class="dw-rank" data-sort-table>
                <thead><tr>
                    @include('dashboard.partials.sort_th', ['key' => 'order', 'label' => 'Bulan', 'active' => true])
                    @include('dashboard.partials.sort_th', ['key' => 'qty', 'label' => 'Terjual', 'class' => 'dw-rank-qty'])
                    @include('dashboard.partials.sort_th', ['key' => 'patients', 'label' => 'Pasien', 'class' => 'dw-rank-qty'])
                    @include('dashboard.partials.sort_th', ['key' => 'total', 'label' => 'Omset', 'class' => 'dw-rank-val'])
                </tr></thead>
                <tbody>
                    @foreach (array_reverse($detail['months']) as $month)
                        <tr class="{{ $month['qty'] == 0 && $month['total'] == 0 ? 'text-muted' : '' }}"
                            data-order="{{ $loop->index }}" data-qty="{{ $month['qty'] }}" data-patients="{{ $month['patients'] }}" data-total="{{ $month['total'] }}">
                            <td class="dw-rank-name">{{ $month['label'] }}</td>
                            <td class="dw-rank-qty">{{ $month['qty'] ? $qty($month['qty']) : '–' }}</td>
                            <td class="dw-rank-qty">{{ $month['patients'] ?: '–' }}</td>
                            <td class="dw-rank-val">{{ $month['total'] ? Fmt::rpShort($month['total']) : '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="dw-section-label">
        Pembeli per usia · periode {{ $detail['periodLabel'] }}
        @if ($detail['topAge'])
            <span class="dw-stat-meta mt-0 d-inline">· paling banyak usia {{ $detail['topAge']['label'] }} ({{ Fmt::pct($detail['topAge']['pct']) }} pembeli)</span>
        @endif
    </div>
    <div class="row">
        <div class="col-lg-7">
            <table class="dw-rank" data-sort-table>
                <thead><tr>
                    @include('dashboard.partials.sort_th', ['key' => 'order', 'label' => 'Usia', 'active' => true])
                    @include('dashboard.partials.sort_th', ['key' => 'buyers', 'label' => 'Pembeli', 'class' => 'dw-rank-qty'])
                    @include('dashboard.partials.sort_th', ['key' => 'qty', 'label' => 'Terjual', 'class' => 'dw-rank-qty'])
                    @include('dashboard.partials.sort_th', ['key' => 'total', 'label' => 'Omset', 'class' => 'dw-rank-val'])
                </tr></thead>
                <tbody>
                    @foreach ($detail['ages'] as $age)
                        <tr class="{{ $age['buyers'] === 0 ? 'text-muted' : '' }}"
                            data-order="{{ $loop->index }}" data-buyers="{{ $age['buyers'] }}" data-qty="{{ $age['qty'] }}" data-total="{{ $age['total'] }}">
                            <td class="dw-rank-name">{{ $age['label'] }}</td>
                            <td class="dw-rank-qty">{{ $age['buyers'] ?: '–' }} @if ($age['buyers'])<small class="text-muted">{{ Fmt::pct($age['pct']) }}</small>@endif</td>
                            <td class="dw-rank-qty">{{ $age['qty'] ? $qty($age['qty']) : '–' }}</td>
                            <td class="dw-rank-val">{{ $age['total'] ? Fmt::rpShort($age['total']) : '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="col-lg-5">
            <div class="dw-sublabel mt-0">Jenis kelamin pembeli</div>
            <x-dash.stack :segments="$detail['gender']" :legend="false" />
            <ul class="dw-legend">
                @foreach ($detail['gender'] as $g)
                    @continue($g['count'] === 0 && $g['label'] === 'Tidak diketahui')
                    <li><i class="dw-dot" style="background: {{ $g['color'] }}"></i><span class="dw-legend-label">{{ $g['label'] }}</span><span class="dw-legend-value">{{ $g['value'] }}</span><span class="dw-legend-pct">{{ Fmt::pct($g['pct']) }}</span></li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="dw-wilayah" data-wilayah data-wilayah-top="{{ \App\Support\Dashboard\Wilayah::TOP }}">
        <div class="dw-section-label">Pembeli per wilayah · periode {{ $detail['periodLabel'] }}</div>
        @include('dashboard.partials.wilayah_toolbar')
        @include('dashboard.partials.wilayah_panes', ['areas' => $detail['areas'], 'noWilayah' => $detail['noWilayah'], 'empty' => 'Belum ada pembeli dengan data wilayah.'])
    </div>
</div>
