@php
    use App\Support\Dashboard\Fmt;
    $data = $widget->data;
@endphp

<x-dash.card :widget="$widget" :subtitle="$data['totalRooms'] . ' kamar · status hari ini, kas sesuai periode'"
    :href="route('bcl.rooms')" href-label="Buka Daftar Kamar">
    <x-dash.section-head icon="clipboard" title="Ringkasan" sub="Okupansi hari ini; kas dan piutang sesuai periode yang dipilih" />
    <div class="dw-stats">
        <x-dash.stat label="Okupansi" :value="Fmt::pct($data['occupancy'])"
            :meta="$data['filled'] . ' dari ' . $data['totalRooms'] . ' kamar terisi'" />
        <x-dash.stat label="Kas masuk" :value="Fmt::rp($data['cashIn'])" :trend="$data['cashInTrend']" trend-label="vs periode lalu"
            :meta="'Sewa ' . Fmt::rp($data['rentIncome'])" />
        <x-dash.stat label="Kas keluar" :value="Fmt::rp($data['cashOut'])" :trend="$data['cashOutTrend']" trend-label="vs periode lalu"
            :meta="'Selisih ' . ($data['net'] < 0 ? '−' : '') . Fmt::rp(abs($data['net']))" />
        <x-dash.stat label="Piutang sewa" :value="Fmt::rp($data['receivable'])" :tone="$data['receivable'] > 0 ? 'warning' : null"
            :meta="$data['unpaidCount'] . ' transaksi belum lunas'" />
    </div>

    {{-- Tingkat hunian (left) and pendapatan (right) side by side; stacked on narrow screens --}}
    <div class="dw-cols">
        <div class="dw-col">
            {{-- Tingkat hunian: per month of the year of the period (vs the year before) and the average per year --}}
            <x-dash.section-head icon="percent" :title="'Tingkat hunian ' . $data['year']" :sub="'Per bulan s/d ' . ($data['cutoffLabel'] ?? 'hari ini') . ', dibanding ' . ($data['year'] - 1) . ' (garis putus-putus) dan bulan sebelumnya'" />
            @php
                // Change in percentage points, green up / red down
                $poin = function ($d) {
                    if ($d === null) {
                        return '<span class="text-muted">–</span>';
                    }
                    $class = $d > 0 ? 'is-good' : ($d < 0 ? 'is-bad' : 'is-flat');
                    $icon = $d > 0 ? 'arrow-up-right' : ($d < 0 ? 'arrow-down-right' : 'minus');

                    return '<span class="dw-trend dw-delta mt-0 ' . $class . '"><i data-feather="' . $icon . '"></i>'
                        . ($d > 0 ? '+' : ($d < 0 ? '−' : '')) . Fmt::num(abs($d), 1) . ' poin</span>';
                };
            @endphp
            <div class="dw-chart" data-dash-chart='@json($data['occupancy12']['chart'])' role="img" aria-label="Tingkat hunian per bulan {{ $data['year'] }}"></div>
            @if (!empty($data['occupancy12']['rows']))
                <div class="dw-table-wrap mt-2">
                    <table class="dw-grid-table">
                        <thead><tr>
                            <th>Bulan</th>
                            <th class="text-right">Hunian {{ $data['year'] }}</th>
                            <th class="text-right">vs bulan sebelumnya</th>
                            <th class="text-right">Hunian {{ $data['year'] - 1 }}</th>
                            <th class="text-right">vs tahun lalu</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($data['occupancy12']['rows'] as $row)
                                <tr>
                                    <td><span class="dw-cell-title">{{ $row['label'] }}</span> @if ($row['partial'])<small class="text-muted">({{ $row['partial'] === true ? 's/d hari ini' : $row['partial'] }})</small>@endif</td>
                                    <td class="text-right"><span class="dw-cell-num">{{ Fmt::pct($row['pct'], 1) }}</span></td>
                                    <td class="text-right">{!! $poin($row['vsPrevMonth']) !!}</td>
                                    <td class="text-right"><span class="dw-cell-num">{{ $row['lastYear'] === null ? '–' : Fmt::pct($row['lastYear'], 1) }}</span></td>
                                    <td class="text-right">{!! $poin($row['vsLastYear']) !!}</td>
                                </tr>
                            @endforeach
                            @if (!empty($data['occupancyAvg']))
                                @php($avg = $data['occupancyAvg'])
                                <tr>
                                    <td><span class="dw-cell-title">Rata-rata periode</span></td>
                                    <td class="text-right">
                                        <span class="dw-cell-num"><strong>{{ $avg['current'] === null ? '–' : Fmt::pct($avg['current'], 1) }}</strong></span>
                                        @if ($avg['currentNote'])<small class="text-muted d-block">{{ $avg['currentNote'] }}</small>@endif
                                    </td>
                                    <td></td>
                                    <td class="text-right">
                                        <span class="dw-cell-num"><strong>{{ $avg['previous'] === null ? '–' : Fmt::pct($avg['previous'], 1) }}</strong></span>
                                        @if ($avg['previousNote'])<small class="text-muted d-block">{{ $avg['previousNote'] }}</small>@endif
                                    </td>
                                    <td class="text-right">{!! $poin($avg['delta']) !!}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                <p class="dw-note mt-1">Rata-rata periode = total malam terisi ÷ (jumlah kamar × hari) dari awal rentang tanggal yang dipilih s/d akhir rentang (paling jauh hari ini), dibanding tanggal yang sama tahun lalu. Pilih mis. Januari–November untuk cutoff di November. Poin = selisih persentase hunian (mis. 85% → 88% = +3 poin). Januari dibanding Desember tahun sebelumnya.</p>
            @endif
        </div>
        <div class="dw-col">
            {{-- Pendapatan diakui (contract value spread over the nights lived) next to the payments received --}}
            <x-dash.section-head icon="trending-up" title="Pendapatan diakui" sub="Nilai sewa dibagi rata ke malam masa sewa, dibanding pembayaran diterima" />
            <div class="dw-stats">
                <x-dash.stat label="Pendapatan diakui periode ini" :value="Fmt::rp($data['accrual']['earned'])"
                    meta="Nilai sewa dibagi rata ke malam-malam masa sewa" />
                <x-dash.stat label="Pembayaran sewa diterima" :value="Fmt::rp($data['accrual']['received'])"
                    meta="Uang sewa & tambahan yang dibayar pada periode ini" />
                <x-dash.stat label="Diterima di muka (hari ini)" :value="Fmt::rp($data['accrual']['unearned'])"
                    meta="Sudah dibayar, masa sewanya belum dijalani" />
            </div>
            <div class="dw-chart mt-2" data-dash-chart='@json($data['accrual']['chart'])' role="img" aria-label="Pendapatan diakui dan pembayaran diterima per bulan {{ $data['year'] }}"></div>
            <p class="dw-note mt-1">Per bulan {{ $data['year'] }}. Pendapatan diakui = nilai kontrak sewa kamar (dan tambahan: harga × lama × qty) dibagi rata ke setiap malam masa sewanya, termasuk malam gratis; sewa batal tidak dihitung; bulan mendatang berasal dari sewa yang sudah tercatat. Potongan jaminan diakui di tanggalnya. Belum lunas tetap diakui (kekurangannya ada di Piutang sewa).</p>

            {{-- Pendapatan of the period split by type: sewa kamar vs each tambahan (extra bed, extend, LAN, …) --}}
            <x-dash.section-head icon="layers" title="Pendapatan per jenis" sub="Sewa kamar, tambahan, dan pendapatan lain yang dibayar periode ini" :aside="Fmt::rp($data['income']['total'])" />
            @if (empty($data['income']['rows']))
                <p class="dw-note mt-0">Belum ada pendapatan pada periode ini.</p>
            @else
                <div class="dw-bars">
                    @foreach ($data['income']['rows'] as $row)
                        <x-dash.bar :label="$row['label']" :value="Fmt::rp($row['amount']) . ' · ' . Fmt::pct($row['pct'], 1)" :pct="$row['pct']" :color="$row['color']" />
                    @endforeach
                </div>
                <p class="dw-note mt-1 mb-0">Dari jurnal pendapatan (dibayar pada periode ini). Tambahan = item tambahan sewa (extra bed, extend kamar, dll.); potongan jaminan = pendapatan lain.</p>
            @endif

            @if (!empty($data['occupancyYears']))
                <x-dash.section-head icon="calendar" title="Rata-rata hunian per tahun" sub="Malam terisi dibanding kapasitas kamar setahun" />
                <div class="dw-table-wrap">
                    <table class="dw-grid-table">
                        <thead><tr><th>Tahun</th><th class="text-right">Tingkat hunian</th><th class="text-right">Malam terisi</th><th class="text-right">Kapasitas</th></tr></thead>
                        <tbody>
                            @foreach ($data['occupancyYears'] as $y)
                                <tr>
                                    <td><span class="dw-cell-title">{{ $y['year'] }}</span> @if ($y['note'])<small class="text-muted">({{ $y['note'] }})</small>@endif</td>
                                    <td class="text-right"><span class="dw-cell-num">{{ Fmt::pct($y['pct'], 1) }}</span></td>
                                    <td class="text-right"><span class="dw-cell-num">{{ Fmt::num($y['nights']) }}</span></td>
                                    <td class="text-right"><span class="dw-cell-num">{{ Fmt::num($y['capacity']) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <p class="dw-note mt-1">Tingkat hunian = malam kamar terisi ÷ (jumlah kamar × hari), sampai akhir rentang tanggal yang dipilih (paling jauh hari ini); sewa yang dibatalkan tidak dihitung. Memakai jumlah kamar saat ini.</p>
        </div>
    </div>

    {{-- Per kategori kamar: jumlah kamar, lama sewa yang disewa (berapa kali) and average occupancy --}}
    @php($cs = $data['categoryStats'] ?? null)
    @if ($cs && isset($cs['total']['rentals']))
        <x-dash.section-head icon="grid" title="Okupansi per jenis kamar"
            :sub="'Lama sewa = transaksi sewa periode ini; okupansi dihitung ' . Fmt::num($cs['occDays']) . ' hari (s/d ' . ($data['cutoffLabel'] ?? 'hari ini') . ')'"
            :aside="'Okupansi rata-rata ' . ($cs['total']['occupancy'] === null ? '–' : Fmt::pct($cs['total']['occupancy'], 1))" />
        @if (empty($cs['rows']))
            <p class="dw-note mt-0">Belum ada kamar.</p>
        @else
            <div class="dw-table-wrap">
                <table class="dw-grid-table">
                    <thead><tr>
                        <th>Jenis kamar</th>
                        <th class="text-right">Jumlah kamar</th>
                        <th>Lama sewa (berapa kali)</th>
                        <th class="text-right">Rata-rata okupansi</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($cs['rows'] as $row)
                            <tr>
                                <td><span class="dw-cell-title">{{ $row['label'] }}</span></td>
                                <td class="text-right"><span class="dw-cell-num">{{ Fmt::num($row['rooms']) }}</span></td>
                                <td>
                                    @forelse ($row['lengths'] as $len)
                                        <span class="d-block">{{ $len['label'] }} <span class="text-muted">× {{ Fmt::num($len['count']) }}</span></span>
                                    @empty
                                        <span class="text-muted">Tidak ada sewa baru</span>
                                    @endforelse
                                    @if (count($row['lengths']) > 1)
                                        <small class="text-muted d-block">Total {{ Fmt::num($row['rentals']) }} transaksi</small>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <span class="dw-cell-num">{{ $row['occupancy'] === null ? '–' : Fmt::pct($row['occupancy'], 1) }}</span>
                                    <small class="text-muted d-block">{{ Fmt::num($row['nights']) }} / {{ Fmt::num($row['capacity']) }} malam</small>
                                </td>
                            </tr>
                        @endforeach
                        <tr>
                            <td><span class="dw-cell-title">Total</span></td>
                            <td class="text-right"><span class="dw-cell-num"><strong>{{ Fmt::num($cs['total']['rooms']) }}</strong></span></td>
                            <td><strong>{{ Fmt::num($cs['total']['rentals']) }} transaksi</strong></td>
                            <td class="text-right">
                                <span class="dw-cell-num"><strong>{{ $cs['total']['occupancy'] === null ? '–' : Fmt::pct($cs['total']['occupancy'], 1) }}</strong></span>
                                <small class="text-muted d-block">{{ Fmt::num($cs['total']['nights']) }} / {{ Fmt::num($cs['total']['capacity']) }} malam</small>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="dw-note mt-1">Lama sewa = sewa yang ditransaksikan pada periode ini menurut jangka sewanya (sewa batal tidak dihitung). Okupansi = malam kamar terisi ÷ (jumlah kamar × hari periode, paling jauh s/d hari ini), memakai jumlah kamar saat ini.</p>
        @endif
    @endif

    {{-- Transaksi sewa periode ini (per jenis sewa, per jenis kamar) and room status today, as pies --}}
    <x-dash.section-head icon="pie-chart" title="Transaksi sewa & status kamar" sub="Sewa baru periode ini per jenis sewa dan jenis kamar; status kamar per hari ini"
        :aside="Fmt::num($data['trxCount']) . ' transaksi · ' . Fmt::rp($data['trxValue'])" />
    <div class="dw-cols dw-cols-3">
        <div class="dw-col">
            <div class="dw-col-title">Per jenis sewa <small class="text-muted">(nilai sewa)</small></div>
            @if (empty($data['durationPie']['slices']))
                <p class="dw-note mt-0">Belum ada transaksi sewa pada periode ini.</p>
            @else
                <x-dash.pie class="is-stacked" :chart="$data['durationPie']['chart']" :slices="$data['durationPie']['slices']" label="Nilai sewa per jenis sewa" :decimals="1" />
            @endif
        </div>
        <div class="dw-col">
            <div class="dw-col-title">Per jenis kamar <small class="text-muted">(nilai sewa)</small></div>
            @if (empty($data['categoryPie']['slices']))
                <p class="dw-note mt-0">Belum ada kamar.</p>
            @else
                <x-dash.pie class="is-stacked" :chart="$data['categoryPie']['chart']" :slices="$data['categoryPie']['slices']" label="Nilai sewa per jenis kamar" :decimals="1" />
            @endif
        </div>
        <div class="dw-col">
            <div class="dw-col-title">Status kamar hari ini <small class="text-muted">({{ $data['totalRooms'] }} kamar)</small></div>
            <x-dash.pie class="is-stacked" :chart="$data['statusPie']['chart']" :slices="$data['statusPie']['slices']" label="Status kamar hari ini" :decimals="1" />
        </div>
    </div>

    {{-- Penghuni: who stayed in the period (baru vs lama), who left, and their profile --}}
    @php($res = $data['residents'])
    <x-dash.section-head icon="users" title="Penghuni" sub="Semua yang menginap minimal 1 malam pada periode ini; aktif = per hari ini"
        :aside="Fmt::num($res['total']) . ' penghuni'" />
    <div class="dw-stats">
        <x-dash.stat label="Penghuni aktif hari ini" :value="Fmt::num($res['active'])"
            :meta="$res['overdue'] > 0 ? 'termasuk ' . $res['overdue'] . ' lewat masa sewa' : 'sedang menyewa kamar'" />
        <x-dash.stat label="Penghuni baru" :value="Fmt::num($res['new'])" :trend="$res['newTrend']" trend-label="vs periode lalu"
            meta="Sewa pertama kali pada periode ini" />
        <x-dash.stat label="Penghuni lama" :value="Fmt::num($res['old'])"
            meta="Sudah pernah sewa sebelum periode ini" />
        <x-dash.stat label="Penghuni keluar" :value="Fmt::num($res['left'])"
            meta="Sewa terakhir berakhir pada periode ini, tidak lanjut" />
    </div>
    <div class="dw-stats">
        <x-dash.stat label="Rata-rata usia" :value="$res['avgAge'] === null ? '–' : Fmt::num($res['avgAge'], 1) . ' th'"
            :meta="$res['avgAge'] === null ? 'Tanggal lahir belum diisi' : 'Termuda ' . $res['minAge'] . ' th, tertua ' . $res['maxAge'] . ' th · dari ' . $res['agesKnown'] . ' orang'" />
        <x-dash.stat label="Rata-rata lama tinggal" :value="$res['avgStay'] === null ? '–' : Fmt::num($res['avgStay'], 1) . ' bln'"
            meta="Sejak sewa pertama" />
        <x-dash.stat label="Dari Solo Raya" :value="Fmt::num($res['soloRaya'])"
            :meta="Fmt::num($res['placesRead'] - $res['soloRaya']) . ' dari luar Solo Raya'" />
        <x-dash.stat label="Membawa kendaraan" :value="Fmt::num($res['vehicle'])"
            :meta="'dari ' . Fmt::num($res['total']) . ' penghuni (data kendaraan terisi)'" />
    </div>
    @if ($res['total'] > 0)
        <div class="dw-cols dw-cols-3">
            <div class="dw-col">
                <div class="dw-col-title">Kelompok usia</div>
                <x-dash.pie class="is-stacked" :chart="$res['agePie']['chart']" :slices="$res['agePie']['slices']" label="Penghuni per kelompok usia" :decimals="1" />
            </div>
            <div class="dw-col">
                <div class="dw-col-title">Lama tinggal <small class="text-muted">(sejak sewa pertama)</small></div>
                <x-dash.pie class="is-stacked" :chart="$res['stayPie']['chart']" :slices="$res['stayPie']['slices']" label="Penghuni per lama tinggal" :decimals="1" />
            </div>
            <div class="dw-col">
                <div class="dw-col-title">Asal daerah</div>
                <x-dash.pie class="is-stacked" :chart="$res['placePie']['chart']" :slices="$res['placePie']['slices']" label="Penghuni per asal daerah" :decimals="1" />
            </div>
        </div>
        <p class="dw-note mt-1">Usia dari tanggal lahir data penyewa (di bawah 15 / di atas 80 tahun dianggap tidak wajar). Asal daerah dibaca otomatis dari teks alamat (nama kabupaten/kota atau kecamatan), jadi bisa meleset untuk alamat yang tidak lengkap.</p>
    @else
        <p class="dw-note mt-0">Belum ada penghuni pada periode ini.</p>
    @endif

    <x-dash.section-head icon="alert-circle" title="Perlu tindakan" sub="Sewa lewat, habis dalam 7 hari, belum lunas, dan inventaris yang telat dirawat" />
    @if (empty($data['attention']))
        <x-dash.empty icon="check-circle" title="Semua beres: tidak ada sewa lewat, tagihan, atau perawatan tertunda" />
    @else
        <ul class="dw-list">
            @foreach ($data['attention'] as $item)
                <li>
                    <a href="{{ $item['href'] }}" class="dw-item">
                        <span class="dw-item-icon"><i data-feather="{{ $item['icon'] }}"></i></span>
                        <span class="dw-item-main">
                            <span class="dw-item-title d-block">{{ $item['title'] }}</span>
                            <span class="dw-item-meta d-block">{{ $item['meta'] }}</span>
                        </span>
                        <x-dash.pill :tone="$item['tone']">{{ $item['count'] }}</x-dash.pill>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
    <x-slot:footer>Pembanding: {{ $data['previousLabel'] }}</x-slot:footer>
</x-dash.card>
