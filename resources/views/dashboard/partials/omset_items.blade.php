{{--
    "Lihat semua" (DashboardController@omsetItems): every sold item of one category, one table per jenis
    ($groups: tindakan medis / vaksin / slimming, obat / produk / lainnya; lab is one table), of one clinic
    ($klinik) or with omset and qty per clinic. A row opens the item detail ($detailUrl, script in dashboard/index).
--}}
@php
    use App\Support\Dashboard\Fmt;
    $qty = fn ($v) => Fmt::num($v, floor($v) == $v ? 0 : 1);
@endphp

@if ($klinik)
    <x-dash.clinic :klinik="$klinik" :meta="$periodLabel . ' · ' . Fmt::num($items->count()) . ' item · total ' . Fmt::rp($total)" class="dw-clinic-banner mb-3"></x-dash.clinic>
@else
    <div class="dw-note mt-0 mb-2">
        Semua klinik · {{ $periodLabel }} · {{ Fmt::num($items->count()) }} item · total {{ Fmt::rp($total) }}
    </div>
@endif

{{-- Daftar / Per bulan / Per wilayah / Per usia (script in dashboard/index, [data-items-view]) --}}
<div class="dw-seg dw-items-views mb-3" role="group" aria-label="Tampilan">
    <button type="button" data-items-view="list" class="is-active" aria-pressed="true">Daftar</button>
    <button type="button" data-items-view="month" aria-pressed="false">Per bulan</button>
    <button type="button" data-items-view="area" aria-pressed="false">Per wilayah</button>
    <button type="button" data-items-view="age" aria-pressed="false">Per usia</button>
</div>

{{-- Jenis filter (Tindakan medis / Vaksin / Slimming, Obat / Produk / Lainnya), for every view; [data-items-jenis] --}}
@if (!empty($analysis['jenis']))
    <div class="dw-seg dw-items-jenis mb-3" role="group" aria-label="Jenis">
        <button type="button" data-items-jenis="all" class="is-active" aria-pressed="true">Semua jenis</button>
        @foreach ($analysis['jenis'] as $jenisKey => $jenisLabel)
            <button type="button" data-items-jenis="{{ $jenisKey }}" aria-pressed="false">{{ $jenisLabel }}</button>
        @endforeach
    </div>
@endif

@include('dashboard.partials.items_analysis')

<div data-items-view-pane="list">
@if ($items->isEmpty())
    <x-dash.empty icon="inbox" title="Belum ada penjualan pada periode ini" />
@else
    <p class="dw-note mt-0 mb-2">Klik sebuah item untuk melihat penjualan per bulan, usia, dan wilayah pembelinya.</p>

    @foreach ($groups as $group)
        @php($groupTotal = (float) $group['items']->sum('total'))
        @if ($group['label'])
            <div class="dw-section-row dw-items-group" data-items-group data-jenis="{{ $group['key'] }}">
                <div class="dw-section-label">{{ $group['label'] }}</div>
                <span class="dw-stat-meta mt-0">{{ Fmt::num($group['items']->count()) }} item · {{ Fmt::rp($groupTotal) }} · {{ Fmt::pct(Fmt::share($groupTotal, $total), 1) }}</span>
            </div>
        @endif
        <div class="dw-table-wrap" data-items-group-table data-jenis="{{ $group['key'] ?? '' }}">
            <table class="dw-grid-table is-clickable" data-dash-items-table style="width: 100%;"
                data-item-detail="{{ $detailUrl }}" data-category="{{ $category }}" data-klinik="{{ $klinik->id ?? '' }}">
                <thead>
                    <tr>
                        <th class="text-right">#</th>
                        <th>Item</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Omset</th>
                        @foreach ($clinics as $c)
                            <th class="text-right" title="{{ $c->nama }}">
                                <i class="dw-dot" style="background: {{ $c->color }}"></i> {{ $c->nama }}
                            </th>
                        @endforeach
                        <th class="text-right">Porsi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($group['items'] as $i => $item)
                        <tr data-item-name="{{ $item->name }}" tabindex="0" title="Klik untuk detail penjualan {{ $item->name }}">
                            <td class="text-right" data-order="{{ $i + 1 }}">{{ $i + 1 }}</td>
                            <td><div class="dw-cell-title">{{ $item->name }}</div></td>
                            <td class="text-right" data-order="{{ $item->qty }}">{{ $qty($item->qty) }}</td>
                            <td class="text-right" data-order="{{ $item->total }}"><div class="dw-cell-num">{{ Fmt::rp($item->total) }}</div></td>
                            @foreach ($clinics as $c)
                                @php($amount = (float) ($item->byKlinik[(string) $c->id] ?? 0))
                                <td class="text-right" data-order="{{ $amount }}">
                                    @if ($amount > 0)
                                        <div class="dw-cell-num">{{ Fmt::rp($amount) }}</div>
                                        <div class="dw-stat-meta mt-0">{{ $qty($item->qtyByKlinik[(string) $c->id] ?? 0) }}x</div>
                                    @else
                                        <span class="dw-stat-meta">–</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="text-right" data-order="{{ $item->total }}">{{ Fmt::pct(Fmt::share($item->total, $total), 1) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    {{-- A jenis without sales: shown only when the jenis filter picks it --}}
    @foreach (\App\Support\Dashboard\Revenue::JENIS[$category] ?? [] as $jenisKey => $jenisLabel)
        @continue($groups->contains('key', $jenisKey))
        <p class="dw-rank-empty mt-2" data-jenis-only="{{ $jenisKey }}" hidden>
            Belum ada {{ mb_strtolower($jenisLabel) }} terjual pada periode ini.
            @if ($jenisKey === 'vaksin' || $jenisKey === 'slimming')
                Pastikan paketnya dicentang "{{ $jenisLabel }}" di Marketing › Tindakan.
            @endif
        </p>
    @endforeach
@endif
</div>
