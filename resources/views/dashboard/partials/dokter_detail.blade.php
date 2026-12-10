{{-- Body of the doctor detail modal (DashboardController@dokterDetail, App\Support\Dashboard\DokterDetail) --}}
@php
    use App\Support\Dashboard\Fmt;
    $qty = fn ($v) => Fmt::num($v, floor($v) == $v ? 0 : 1);
    $d = $detail['dokter'];
    $itemTitles = ['tindakan' => 'Tindakan', 'obat' => 'Obat & produk', 'lab' => 'Lab'];
@endphp

<div class="dw-item-detail">
    <div class="dw-dokter dw-dokter-head mb-3">
        @if ($d && $d->photo)
            <img src="{{ $d->photo }}" alt="" class="dw-dokter-photo is-large">
        @else
            <span class="dw-dokter-photo is-initial is-large" aria-hidden="true">{{ $d->initials ?? '?' }}</span>
        @endif
        <span class="dw-dokter-text">
            <span class="dw-dokter-name">{{ $d->nama ?? 'Dokter' }}</span>
            <small class="dw-rank-parent">{{ $d->spesialis ?? 'Dokter' }} · {{ $detail['klinik']->nama }} · periode {{ $detail['periodLabel'] }}</small>
        </span>
    </div>

    <div class="dw-stats">
        <x-dash.stat label="Kunjungan" :value="Fmt::num($detail['visits'])" :meta="Fmt::num($detail['patients']) . ' pasien'" />
        <x-dash.stat label="Omset" :value="Fmt::rp($detail['omset'])" meta="setelah retur" />
        <x-dash.stat label="Omset / kunjungan" :value="Fmt::rpShort($detail['perVisit'])" />
        <x-dash.stat label="Pasien datang lagi" :value="Fmt::num($detail['returning'])"
            :meta="Fmt::pct(Fmt::share($detail['returning'], $detail['patients'])) . ' pasien > 1 kunjungan'" />
    </div>

    {{-- Hari praktek (jadwal HRD) / libur in the period; a click lists the libur dates --}}
    <x-dash.hari-praktek :hari="$detail['hari']" class="mb-3"
        :empty="'Jadwal praktek belum diisi · ' . $detail['hari']['visitDays'] . ' hari ada pasien'" />

    {{-- Per periode: 12 months --}}
    <div class="dw-section-label">Kunjungan & omset per bulan · {{ $detail['monthsLabel'] }}</div>
    <div class="row">
        <div class="col-lg-7">
            <div class="dw-chart" data-dash-chart='@json($detail['chart'])' role="img" aria-label="Kunjungan per bulan"></div>
        </div>
        <div class="col-lg-5">
            <table class="dw-rank" data-sort-table>
                <thead><tr>
                    @include('dashboard.partials.sort_th', ['key' => 'order', 'label' => 'Bulan', 'active' => true])
                    @include('dashboard.partials.sort_th', ['key' => 'visits', 'label' => 'Kunjungan', 'class' => 'dw-rank-qty'])
                    @include('dashboard.partials.sort_th', ['key' => 'patients', 'label' => 'Pasien', 'class' => 'dw-rank-qty'])
                    @include('dashboard.partials.sort_th', ['key' => 'total', 'label' => 'Omset', 'class' => 'dw-rank-val'])
                </tr></thead>
                <tbody>
                    @foreach (array_reverse($detail['months']) as $month)
                        <tr class="{{ $month['visits'] == 0 && $month['total'] == 0 ? 'text-muted' : '' }}"
                            data-order="{{ $loop->index }}" data-visits="{{ $month['visits'] }}" data-patients="{{ $month['patients'] }}" data-total="{{ $month['total'] }}">
                            <td class="dw-rank-name">{{ $month['label'] }}</td>
                            <td class="dw-rank-qty">{{ $month['visits'] ?: '–' }}</td>
                            <td class="dw-rank-qty">{{ $month['patients'] ?: '–' }}</td>
                            <td class="dw-rank-val">{{ $month['total'] ? Fmt::rpShort($month['total']) : '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Layanan: omset per category --}}
    <div class="dw-section-label">Omset per layanan · periode {{ $detail['periodLabel'] }}</div>
    @if ($detail['omset'] == 0)
        <p class="dw-rank-empty">Belum ada omset pada periode ini.</p>
    @else
        <x-dash.pie :chart="$detail['categoryChart']" :slices="$detail['categories']" label="Omset per layanan" />
    @endif

    {{-- Items given most --}}
    <div class="dw-section-label">Paling sering diberikan · periode {{ $detail['periodLabel'] }}</div>
    <div class="row">
        @foreach ($itemTitles as $category => $title)
            <div class="col-lg-4 mb-3">
                <div class="dw-sublabel mt-0">{{ $title }}</div>
                @if (empty($detail['items'][$category]))
                    <p class="dw-rank-empty">Belum ada.</p>
                @else
                    <table class="dw-rank is-wrap" data-sort-table>
                        <thead><tr>
                            <th class="dw-rank-no">#</th>
                            <th>Item</th>
                            @include('dashboard.partials.sort_th', ['key' => 'qty', 'label' => 'Jumlah', 'active' => true, 'class' => 'dw-rank-qty'])
                            @include('dashboard.partials.sort_th', ['key' => 'total', 'label' => 'Omset', 'class' => 'dw-rank-val'])
                        </tr></thead>
                        <tbody>
                            @foreach ($detail['items'][$category] as $item)
                                <tr data-order="{{ $loop->index }}" data-qty="{{ $item->qty }}" data-total="{{ $item->total }}">
                                    <td class="dw-rank-no">{{ $loop->iteration }}</td>
                                    <td class="dw-rank-name">
                                        {{ $item->name }}
                                        <small class="dw-rank-parent">{{ collect([$item->jenis, Fmt::num($item->patients) . ' pasien'])->filter()->implode(' · ') }}</small>
                                    </td>
                                    <td class="dw-rank-qty">{{ $qty($item->qty) }}</td>
                                    <td class="dw-rank-val">{{ Fmt::rpShort($item->total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Patients: age, gender, wilayah --}}
    <div class="dw-section-label">Pasien dokter ini · periode {{ $detail['periodLabel'] }}</div>
    @if ($detail['patients'] === 0)
        <p class="dw-rank-empty">Belum ada pasien diperiksa pada periode ini.</p>
    @else
        <div class="row">
            <div class="col-lg-7">
                <table class="dw-rank" data-sort-table>
                    <thead><tr>
                        @include('dashboard.partials.sort_th', ['key' => 'order', 'label' => 'Usia', 'active' => true])
                        @include('dashboard.partials.sort_th', ['key' => 'count', 'label' => 'Pasien', 'class' => 'dw-rank-qty'])
                        @include('dashboard.partials.sort_th', ['key' => 'revenue', 'label' => 'Omset', 'class' => 'dw-rank-val'])
                    </tr></thead>
                    <tbody>
                        @foreach ($detail['ages'] as $age)
                            <tr class="{{ $age['count'] === 0 ? 'text-muted' : '' }}" data-order="{{ $loop->index }}" data-count="{{ $age['count'] }}" data-revenue="{{ $age['revenue'] }}">
                                <td class="dw-rank-name">{{ $age['label'] }}</td>
                                <td class="dw-rank-qty">{{ $age['count'] ?: '–' }} @if ($age['count'])<small class="text-muted">{{ Fmt::pct($age['pct']) }}</small>@endif</td>
                                <td class="dw-rank-val">{{ $age['revenue'] ? Fmt::rpShort($age['revenue']) : '–' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="col-lg-5">
                <div class="dw-sublabel mt-0">Jenis kelamin</div>
                <x-dash.stack :segments="$detail['gender']" :legend="false" />
                <ul class="dw-legend">
                    @foreach ($detail['gender'] as $g)
                        @continue($g['count'] === 0 && $g['label'] === 'Tidak diketahui')
                        <li><i class="dw-dot" style="background: {{ $g['color'] }}"></i><span class="dw-legend-label">{{ $g['label'] }}</span><span class="dw-legend-value">{{ $g['value'] }}</span><span class="dw-legend-pct">{{ Fmt::pct($g['pct']) }}</span></li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="dw-wilayah mt-3" data-wilayah data-wilayah-top="{{ \App\Support\Dashboard\Wilayah::TOP }}">
            <div class="dw-sublabel mt-0">Wilayah pasien</div>
            @include('dashboard.partials.wilayah_toolbar')
            @include('dashboard.partials.wilayah_panes', ['areas' => $detail['areas'], 'noWilayah' => $detail['noWilayah']])
        </div>
    @endif
</div>
