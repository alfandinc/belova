@php
    use App\Support\Dashboard\Fmt;
    $data = $widget->data;
    $all = $data['all'];
@endphp

<x-dash.card :widget="$widget" :subtitle="$data['periodLabel'] . ' · pasien yang sudah diperiksa'" :href="url('/erm/pasiens')" href-label="Data Pasien">

    @if ($all['patients'] === 0)
        <x-dash.empty icon="users" title="Belum ada pasien diperiksa pada periode ini" />
    @else
        <div class="dw-section-label">Semua klinik</div>
        <div class="dw-stats">
            <x-dash.stat label="Pasien" :value="Fmt::num($all['patients'])"
                :meta="Fmt::num($all['visits']) . ' kunjungan · ' . Fmt::num($all['visits'] / $all['patients'], 1) . 'x per pasien'" />
            <x-dash.stat label="Rata-rata pasien / hari" :value="Fmt::num($all['pasienPerHari'], 1)" :meta="Fmt::num($all['hari']) . ' hari pelayanan'" />
            <x-dash.stat label="Belanja rata-rata / pasien" :value="Fmt::rpShort($all['revenuePerPatient'])" :meta="'total ' . Fmt::rpShort($all['revenue'])" />
            <x-dash.stat label="Belanja rata-rata / kunjungan" :value="Fmt::rpShort($all['revenuePerVisit'])" />
            <x-dash.stat label="Usia rata-rata" :value="$all['averageAge'] ? Fmt::num($all['averageAge'], 1) . ' th' : '–'"
                :meta="$all['unknownAge'] > 0 ? Fmt::num($all['unknownAge']) . ' tanpa tanggal lahir' : null" />
        </div>

        <div class="dw-section-label">Per klinik</div>
        <div class="dw-clinics is-columns">
            @foreach ($data['clinics'] as $c)
                <x-dash.clinic :klinik="$c['klinik']" :meta="Fmt::num($c['patients']) . ' pasien · ' . Fmt::num($c['visits']) . ' kunjungan'">
                    <div class="dw-stats">
                        <x-dash.stat label="Pasien / hari" :value="Fmt::num($c['pasienPerHari'], 1)" :meta="Fmt::num($c['hari']) . ' hari pelayanan'" />
                        <x-dash.stat label="Belanja / pasien" :value="Fmt::rpShort($c['revenuePerPatient'])" :meta="'total ' . Fmt::rpShort($c['revenue'])" />
                        <x-dash.stat label="Usia rata-rata" :value="$c['averageAge'] ? Fmt::num($c['averageAge'], 1) . ' th' : '–'" />
                    </div>

                    <div class="dw-sublabel">Usia</div>
                    <table class="dw-rank">
                        <thead><tr><th>Usia</th><th class="dw-rank-qty">Pasien</th><th class="dw-rank-val">Belanja rata²</th></tr></thead>
                        <tbody>
                            @foreach ($c['ages'] as $age)
                                <tr>
                                    <td class="dw-rank-name">{{ $age['label'] }}</td>
                                    <td class="dw-rank-qty">{{ Fmt::num($age['count']) }} <small class="text-muted">{{ Fmt::pct($age['pct']) }}</small></td>
                                    <td class="dw-rank-val">{{ $age['count'] > 0 ? Fmt::rpShort($age['spend']) : '–' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @if ($c['unknownAge'] > 0)
                        <p class="dw-note mt-1 mb-0">{{ Fmt::num($c['unknownAge']) }} pasien tanpa tanggal lahir.</p>
                    @endif

                    <div class="dw-sublabel">Jenis kelamin</div>
                    <x-dash.stack :segments="$c['gender']" :legend="false" />
                    <ul class="dw-legend is-inline">
                        @foreach ($c['gender'] as $g)
                            @continue($g['count'] === 0 && $g['label'] === 'Tidak diketahui')
                            <li><i class="dw-dot" style="background: {{ $g['color'] }}"></i><span class="dw-legend-label">{{ $g['label'] }}</span><span class="dw-legend-value">{{ $g['value'] }}</span><span class="dw-legend-pct" style="width: auto;">{{ Fmt::pct($g['pct']) }}</span></li>
                        @endforeach
                    </ul>

                    <div class="dw-sublabel">Status pasien</div>
                    <p class="dw-note mt-0 mb-0">
                        {{ collect($c['statuses'])->map(fn ($s) => $s['label'] . ' ' . Fmt::num($s['count']) . ' (' . Fmt::pct($s['pct']) . ')')->implode(' · ') }}
                    </p>
                </x-dash.clinic>
            @endforeach
        </div>

        {{--
            Sebaran wilayah: its own section, so switching the level or searching never reloads the stats above.
            Every level is rendered (one table per level per clinic); the script in dashboard/index
            ([data-wilayah]) shows the chosen level and filters rows by the search text.
        --}}
        <div class="dw-wilayah" data-wilayah data-wilayah-top="{{ \App\Support\Dashboard\Wilayah::TOP }}">
            <div class="dw-section-row">
                <div class="dw-section-label">Sebaran wilayah pasien</div>
            </div>
            @include('dashboard.partials.wilayah_toolbar')

            <div class="dw-clinics is-columns">
                @foreach ($data['clinics'] as $c)
                    <x-dash.clinic :klinik="$c['klinik']" :meta="Fmt::num($c['patients']) . ' pasien'">
                        @include('dashboard.partials.wilayah_panes', ['areas' => $c['areas'], 'noWilayah' => $c['noWilayah']])
                    </x-dash.clinic>
                @endforeach
            </div>
            </div>
        </div>
        <p class="dw-note">Pasien yang diperiksa di lebih dari satu klinik dihitung di setiap klinik, dan sekali di "Semua klinik". Wilayah diambil dari kelurahan/desa di data pasien; pasien lama yang hanya punya alamat teks belum terpetakan.</p>
    @endif
</x-dash.card>
