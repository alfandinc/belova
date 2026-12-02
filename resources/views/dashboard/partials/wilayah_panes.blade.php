{{--
    Sebaran wilayah tables, one per level (App\Support\Dashboard\Wilayah::breakdown): # · wilayah · pasien (+%) · omset.
    Inside a [data-wilayah] box; the script in dashboard/index shows the chosen level, sorts and searches.
    $areas [level => rows], $noWilayah, optional $empty text.
--}}
@php
    use App\Support\Dashboard\Fmt;
    use App\Support\Dashboard\Wilayah;
@endphp

@foreach (Wilayah::LEVELS as $levelKey => $levelLabel)
    @php($rows = $areas[$levelKey] ?? [])
    <div data-wilayah-pane="{{ $levelKey }}" @if ($levelKey !== Wilayah::DEFAULT_LEVEL) hidden @endif>
        @if (empty($rows))
            <p class="dw-rank-empty">{{ $empty ?? 'Belum ada pasien dengan data wilayah.' }}</p>
        @else
            <table class="dw-rank is-wrap dw-wilayah-table">
                <thead><tr>
                    <th class="dw-rank-no">#</th>
                    <th>{{ $levelLabel }}</th>
                    <th class="dw-rank-qty"><button type="button" data-wilayah-sort="count" class="is-sorted" aria-label="Urutkan menurut jumlah pasien">Pasien <span class="dw-rank-arrow" aria-hidden="true">↓</span></button></th>
                    <th class="dw-rank-val"><button type="button" data-wilayah-sort="revenue" aria-label="Urutkan menurut omset">Omset <span class="dw-rank-arrow" aria-hidden="true"></span></button></th>
                </tr></thead>
                <tbody>
                    @foreach ($rows as $area)
                        <tr data-wilayah-row="{{ $area['search'] }}" data-count="{{ $area['count'] }}" data-revenue="{{ $area['revenue'] }}"
                            @if ($loop->iteration > Wilayah::TOP) hidden @endif>
                            <td class="dw-rank-no">{{ $loop->iteration }}</td>
                            <td class="dw-rank-name" title="{{ $area['label'] }}{{ $area['parent'] ? ' — ' . $area['parent'] : '' }}">
                                {{ $area['label'] }}
                                @if ($area['parent'])
                                    <small class="dw-rank-parent">{{ $area['parent'] }}</small>
                                @endif
                            </td>
                            <td class="dw-rank-qty">{{ Fmt::num($area['count']) }} <small class="text-muted">{{ Fmt::pct($area['pct'], $area['pct'] > 0 && $area['pct'] < 1 ? 1 : 0) }}</small></td>
                            <td class="dw-rank-val">{{ $area['revenue'] > 0 ? Fmt::rpShort($area['revenue']) : '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{-- Filled by the script: "+N lainnya" or "N cocok" / "tidak ada yang cocok" --}}
            <p class="dw-note mt-1 mb-0" data-wilayah-info data-total="{{ count($rows) }}">
                @if (count($rows) > Wilayah::TOP)
                    +{{ Fmt::num(count($rows) - Wilayah::TOP) }} {{ strtolower($levelLabel) }} lain · ketik di kotak cari untuk melihatnya
                @endif
            </p>
        @endif
    </div>
@endforeach
@if ($noWilayah > 0)
    <p class="dw-note mt-1 mb-0">{{ Fmt::num($noWilayah) }} pasien belum ada data wilayah.</p>
@endif
