@php
    use App\Support\Dashboard\Fmt;
    $data = $widget->data;
    $t = $data['total'];
@endphp

<x-dash.card :widget="$widget" :subtitle="'Per ' . $data['refLabel'] . ' · garis tipis pada bar = posisi target seharusnya hari ini'">
    <div class="dw-clinics is-columns">
        @foreach ($data['rows'] as $row)
            <x-dash.clinic :klinik="$row->klinik" :meta="Fmt::pct($row->share) . ' omset bulan ini'">
                <div class="dw-stats">
                    <x-dash.stat :label="'Omset ' . $data['monthLabel'] . ' (MTD)'" :value="Fmt::rp($row->mtd)" :trend="$row->mom" trend-label="vs bln lalu" />
                    <x-dash.stat label="Kunjungan (MTD)" :value="Fmt::num($row->kunjungan['mtd']['visits'])" :trend="$row->kunjungan['mtd']['trend']" trend-label="vs bln lalu"
                        :meta="Fmt::num($row->kunjungan['mtd']['pasien']) . ' pasien · ' . Fmt::num($row->kunjungan['mtd']['perHari'], 1) . '/hari'" />
                </div>
                @include('dashboard.partials.carry_over', ['carry' => $row->carry, 'monthTarget' => $row->monthTarget, 'monthLabel' => $data['monthLabel'], 'pace' => $data['pace'], 'mtd' => $row->mtd])

                <div class="dw-stats mt-3">
                    <x-dash.stat label="Omset YTD" :value="Fmt::rp($row->ytd)" :trend="$row->yoy" trend-label="vs thn lalu" />
                    <x-dash.stat label="Kunjungan YTD" :value="Fmt::num($row->kunjungan['ytd']['visits'])" :trend="$row->kunjungan['ytd']['trend']" trend-label="vs thn lalu"
                        :meta="Fmt::num($row->kunjungan['ytd']['pasien']) . ' pasien · ' . Fmt::num($row->kunjungan['ytd']['perHari'], 1) . '/hari'" />
                </div>
                <div class="dw-section-label">Target {{ $data['ytdTargetLabel'] }}</div>
                <x-dash.meter :pct="$row->ytdPct" />
                @if ($row->ytdTarget > 0)
                    <div class="dw-stat-meta">{{ Fmt::rpShort($row->ytd) }} / {{ Fmt::rpShort($row->ytdTarget) }}</div>
                    <x-dash.target-gap :gap="$row->ytdGap" />
                @endif
            </x-dash.clinic>
        @endforeach
    </div>

    <div class="dw-section-label">Semua klinik</div>
    <div class="dw-stats">
        <x-dash.stat :label="'Omset ' . $data['monthLabel'] . ' (MTD)'" :value="Fmt::rp($t->mtd)" :trend="$t->mom" trend-label="vs bln lalu"
            :meta="$t->monthPct !== null ? 'Target ' . Fmt::pct($t->monthPct) . ' tercapai' : null" />
        <x-dash.stat label="Omset YTD" :value="Fmt::rp($t->ytd)" :trend="$t->yoy" trend-label="vs thn lalu"
            :meta="$t->ytdPct !== null ? 'Target ' . Fmt::pct($t->ytdPct) . ' tercapai' : null" />
        <x-dash.stat label="Kunjungan (MTD)" :value="Fmt::num($t->kunjungan['mtd']['visits'])" :trend="$t->kunjungan['mtd']['trend']" trend-label="vs bln lalu"
            :meta="Fmt::num($t->kunjungan['mtd']['pasien']) . ' pasien · ' . Fmt::num($t->kunjungan['mtd']['perHari'], 1) . '/hari'" />
        <x-dash.stat label="Kunjungan YTD" :value="Fmt::num($t->kunjungan['ytd']['visits'])" :trend="$t->kunjungan['ytd']['trend']" trend-label="vs thn lalu"
            :meta="Fmt::num($t->kunjungan['ytd']['pasien']) . ' pasien · ' . Fmt::num($t->kunjungan['ytd']['perHari'], 1) . '/hari'" />
    </div>
    <div class="row">
        <div class="col-md-6">
            @include('dashboard.partials.carry_over', ['carry' => $t->carry, 'monthTarget' => $t->monthTarget, 'monthLabel' => $data['monthLabel'], 'pace' => $data['pace'], 'mtd' => $t->mtd])
        </div>
        <div class="col-md-6">
            @if ($t->ytdGap)
                <div class="dw-section-label">Target {{ $data['ytdTargetLabel'] }}</div>
                <x-dash.target-gap :gap="$t->ytdGap" />
            @endif
        </div>
    </div>
    <p class="dw-note">MTD dibanding tanggal yang sama bulan lalu; YTD dibanding tanggal yang sama tahun lalu. Kunjungan = kunjungan dengan invoice yang sudah ditransaksikan (dasar yang sama dengan omset); /hari = rata-rata per hari pelayanan. Target bulan ini memakai saldo bawaan: kekurangan bulan-bulan sebelumnya (sejak Januari) ditambahkan, kelebihan dikurangkan. Omset = invoice lunas/sebagian berdasarkan tanggal bayar.</p>
</x-dash.card>
