{{--
    Panes "Per bulan" / "Per wilayah" / "Per usia" of the "Lihat semua" modal (App\Support\Dashboard\ItemAnalysis),
    switched by [data-items-view] in dashboard/index. Rows of the month table open the item detail too.
--}}
@php
    use App\Support\Dashboard\Fmt;
    use App\Support\Dashboard\Wilayah;
    $qty = fn ($v) => Fmt::num($v, floor($v) == $v ? 0 : 1);
    // Vaksin / Slimming come from the Paket's checkbox: an empty one most likely means nothing is ticked yet
    $jenisHint = fn ($key) => in_array($key, ['vaksin', 'slimming'], true)
        ? 'Pastikan paketnya dicentang "' . ($analysis['jenis'][$key] ?? $key) . '" di Marketing › Tindakan.'
        : null;
    $itemList = fn ($items) => collect($items)->map(fn ($i) => e($i['name']) . ' <span class="text-muted">' . $qty($i['qty']) . '×</span>')->implode(' · ');
@endphp

{{-- Per bulan: quantity per item per month, one hue whose strength follows the number (always printed) --}}
<div data-items-view-pane="month" hidden>
    <p class="dw-note mt-0 mb-2">Jumlah terjual per bulan · {{ $analysis['monthsLabel'] }}. Makin gelap makin banyak; angka minus = retur di bulan itu.</p>
    @foreach ($analysis['sets'] as $setKey => $a)
    <div data-items-jenis-pane="{{ $setKey }}" @if ($setKey !== 'all') hidden @endif>
    @if (empty($a['monthItems']))
        <x-dash.empty icon="calendar" title="Belum ada penjualan dalam 12 bulan ini" :text="$jenisHint($setKey)" />
    @else
        <div class="dw-table-wrap">
            <table class="dw-grid-table dw-month-table is-clickable" data-dash-items-table
                data-item-detail="{{ $detailUrl }}" data-category="{{ $category }}" data-klinik="{{ $klinik->id ?? '' }}">
                <thead>
                    <tr>
                        <th class="text-right">#</th>
                        <th>Item</th>
                        @foreach ($analysis['months'] as $month)
                            <th class="text-center">{{ $month }}</th>
                        @endforeach
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($a['monthItems'] as $i => $item)
                        <tr data-item-name="{{ $item['name'] }}" tabindex="0" title="Klik untuk detail penjualan {{ $item['name'] }}">
                            <td class="text-right" data-order="{{ $i + 1 }}">{{ $i + 1 }}</td>
                            <td>
                                <div class="dw-cell-title">{{ $item['name'] }}</div>
                                @if ($item['jenis'])
                                    <div class="dw-stat-meta mt-0">{{ $item['jenis'] }}</div>
                                @endif
                            </td>
                            @foreach ($item['cells'] as $value)
                                @php($alpha = $value > 0 ? 0.08 + min(1, $value / $a['monthMax']) * 0.8 : 0)
                                <td class="dw-heat text-center" data-order="{{ $value }}"
                                    @if ($alpha > 0) style="background: rgba(var(--dw-heat-rgb), {{ number_format($alpha, 2, '.', '') }}); color: {{ $alpha > 0.5 ? '#fff' : 'var(--dsh-ink)' }};" @endif>
                                    {{ $value != 0 ? $qty($value) : '' }}
                                </td>
                            @endforeach
                            <td class="text-right" data-order="{{ $item['qty'] }}"><span class="dw-cell-num">{{ $qty($item['qty']) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td></td>
                        <td><span class="dw-cell-title">{{ $setKey === 'all' ? 'Semua item' : 'Semua ' . mb_strtolower($analysis['jenis'][$setKey] ?? 'item') }}</span></td>
                        @foreach ($a['monthTotals'] as $value)
                            <td class="text-center"><span class="dw-cell-num">{{ $value != 0 ? $qty($value) : '–' }}</span></td>
                        @endforeach
                        <td class="text-right"><span class="dw-cell-num">{{ $qty(array_sum($a['monthTotals'])) }}</span></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @if ($a['monthMore'] > 0)
            <p class="dw-note mb-0">{{ Fmt::num($a['monthMore']) }} item lain dengan omset lebih kecil tidak ditampilkan (tetap dihitung di baris "Semua item").</p>
        @endif
    @endif
    </div>
    @endforeach
</div>

{{-- Per wilayah: buyers, omset and the items bought most in each area (level + search as in Statistik Pasien) --}}
<div data-items-view-pane="area" hidden>
    @foreach ($analysis['sets'] as $setKey => $a)
    <div data-items-jenis-pane="{{ $setKey }}" @if ($setKey !== 'all') hidden @endif>
    <div class="dw-wilayah" data-wilayah data-wilayah-top="{{ Wilayah::TOP }}">
        <p class="dw-note mt-0 mb-2">Pembeli periode {{ $periodLabel }} menurut kelurahan/desa di data pasien, dengan item yang paling banyak dibeli di wilayah itu.</p>
        @include('dashboard.partials.wilayah_toolbar')
        @foreach (Wilayah::LEVELS as $levelKey => $levelLabel)
            @php($rows = $a['areas'][$levelKey] ?? [])
            <div data-wilayah-pane="{{ $levelKey }}" @if ($levelKey !== Wilayah::DEFAULT_LEVEL) hidden @endif>
                @if (empty($rows))
                    <p class="dw-rank-empty">Belum ada pembeli dengan data wilayah.</p>
                @else
                    <table class="dw-rank is-wrap dw-wilayah-table dw-area-items">
                        <thead><tr>
                            <th class="dw-rank-no">#</th>
                            <th>{{ $levelLabel }}</th>
                            <th class="dw-rank-qty"><button type="button" data-wilayah-sort="count" class="is-sorted" aria-label="Urutkan menurut jumlah pembeli">Pembeli <span class="dw-rank-arrow" aria-hidden="true">↓</span></button></th>
                            <th class="dw-rank-val"><button type="button" data-wilayah-sort="revenue" aria-label="Urutkan menurut omset">Omset <span class="dw-rank-arrow" aria-hidden="true"></span></button></th>
                            <th>Paling banyak dibeli</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($rows as $area)
                                <tr data-wilayah-row="{{ $area['search'] . ' ' . mb_strtolower(collect($area['items'])->pluck('name')->implode(' ')) }}"
                                    data-count="{{ $area['count'] }}" data-revenue="{{ $area['revenue'] }}" @if ($loop->iteration > Wilayah::TOP) hidden @endif>
                                    <td class="dw-rank-no">{{ $loop->iteration }}</td>
                                    <td class="dw-rank-name">
                                        {{ $area['label'] }}
                                        @if ($area['parent'])
                                            <small class="dw-rank-parent">{{ $area['parent'] }}</small>
                                        @endif
                                    </td>
                                    <td class="dw-rank-qty">{{ Fmt::num($area['count']) }} <small class="text-muted">{{ Fmt::pct($area['pct']) }}</small></td>
                                    <td class="dw-rank-val">{{ $area['revenue'] > 0 ? Fmt::rpShort($area['revenue']) : '–' }}</td>
                                    <td class="dw-area-top">{!! $itemList($area['items']) ?: '–' !!}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="dw-note mt-1 mb-0" data-wilayah-info data-total="{{ count($rows) }}">
                        @if (count($rows) > Wilayah::TOP)
                            +{{ Fmt::num(count($rows) - Wilayah::TOP) }} {{ strtolower($levelLabel) }} lain · ketik di kotak cari untuk melihatnya
                        @endif
                    </p>
                @endif
            </div>
        @endforeach
        @if ($a['noWilayah'] > 0)
            <p class="dw-note mt-1 mb-0">{{ Fmt::num($a['noWilayah']) }} dari {{ Fmt::num($a['buyers']) }} pembeli belum ada data wilayah.</p>
        @endif
    </div>
    </div>
    @endforeach
</div>

{{-- Per usia: buyers, omset and the items bought most in each age group --}}
<div data-items-view-pane="age" hidden>
    <p class="dw-note mt-0 mb-2">Pembeli periode {{ $periodLabel }} menurut usia (di akhir periode), dengan item yang paling banyak dibeli di usia itu.</p>
    @foreach ($analysis['sets'] as $setKey => $a)
    <div data-items-jenis-pane="{{ $setKey }}" @if ($setKey !== 'all') hidden @endif>
    @if ($a['buyers'] === 0)
        <x-dash.empty icon="users" title="Belum ada pembeli pada periode ini" :text="$jenisHint($setKey)" />
    @else
        <table class="dw-rank is-wrap dw-age-items">
            <thead><tr>
                <th>Usia</th>
                <th class="dw-rank-qty">Pembeli</th>
                <th class="dw-rank-val">Omset</th>
                <th>Paling banyak dibeli</th>
            </tr></thead>
            <tbody>
                @foreach ($a['ages'] as $age)
                    <tr class="{{ $age['buyers'] === 0 ? 'text-muted' : '' }}">
                        <td class="dw-rank-name">{{ $age['label'] }}</td>
                        <td class="dw-rank-qty">{{ $age['buyers'] ?: '–' }} @if ($age['buyers'])<small class="text-muted">{{ Fmt::pct($age['pct']) }}</small>@endif</td>
                        <td class="dw-rank-val">{{ $age['revenue'] ? Fmt::rpShort($age['revenue']) : '–' }}</td>
                        <td class="dw-area-top">{!! $itemList($age['items']) ?: '–' !!}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
    </div>
    @endforeach
</div>
