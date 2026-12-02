{{--
    Head to head of 2–3 doctors (DashboardController@dokterCompare): one column per doctor, each column a
    DokterDetail::build result. The highest value of a performance row is marked (is-best). Picking another
    doctor reloads the comparison ([data-dokter-compare-select], script in dashboard/index).
--}}
@php
    use App\Support\Dashboard\Fmt;
    use App\Support\Dashboard\Revenue;
    use App\Support\Dashboard\Usia;
    use App\Support\Dashboard\Wilayah;
    $qty = fn ($v) => Fmt::num($v, floor($v) == $v ? 0 : 1);
    $cols = count($details);
    $short = fn ($d) => trim(explode(',', $d['dokter']->nama ?? 'Dokter')[0]);
    $colors = ['--dw-series-1', '--dw-series-2', '--dw-series-3'];

    // One comparison row: values per doctor, formatted; the highest marked when $best
    $metric = function (string $label, array $values, callable $format, bool $best = true, ?string $hint = null) {
        $max = max($values);
        $marked = $best && $max > 0 && count(array_filter($values, fn ($v) => $v == $max)) < count($values);

        return ['label' => $label, 'hint' => $hint, 'cells' => array_map(fn ($v) => ['text' => $format($v), 'best' => $marked && $v == $max], $values)];
    };

    $performance = [
        $metric('Kunjungan', array_column($details, 'visits'), fn ($v) => Fmt::num($v)),
        $metric('Pasien', array_column($details, 'patients'), fn ($v) => Fmt::num($v)),
        $metric('Omset', array_column($details, 'omset'), fn ($v) => Fmt::rp($v), true, 'setelah retur'),
        $metric('Omset / kunjungan', array_column($details, 'perVisit'), fn ($v) => Fmt::rpShort($v)),
        $metric('Omset / pasien', array_map(fn ($d) => $d['patients'] > 0 ? $d['omset'] / $d['patients'] : 0, $details), fn ($v) => Fmt::rpShort($v)),
        $metric('Kunjungan / pasien', array_map(fn ($d) => $d['patients'] > 0 ? $d['visits'] / $d['patients'] : 0, $details), fn ($v) => Fmt::num($v, 1) . '×'),
        $metric('Pasien datang lagi', array_map(fn ($d) => Fmt::share($d['returning'], $d['patients']), $details), fn ($v) => Fmt::pct($v), true, 'lebih dari 1 kunjungan'),
    ];

    $services = collect(Revenue::CATEGORIES)->keys()->map(fn ($key, $i) => $metric(
        Revenue::CATEGORIES[$key],
        array_map(fn ($d) => $d['categories'][$i]['amount'], $details),
        fn ($v) => Fmt::rpShort($v)
    ))->map(function ($row, $i) use ($details) {
        // Share of the doctor's omset under the amount
        foreach ($row['cells'] as $c => $cell) {
            $row['cells'][$c]['sub'] = Fmt::pct($details[$c]['categories'][$i]['pct']);
        }

        return $row;
    })->all();

    $profile = collect(Usia::labels())->map(function ($label) use ($details, $metric) {
        $values = array_map(fn ($d) => collect($d['ages'])->firstWhere('label', $label)['pct'] ?? 0, $details);

        return $metric($label, $values, fn ($v) => $v > 0 ? Fmt::pct($v) : '–', false);
    })->filter(fn ($r) => collect($r['cells'])->contains(fn ($c) => $c['text'] !== '–'))->values()->all();
    $profile[] = $metric('Perempuan', array_map(fn ($d) => collect($d['gender'])->firstWhere('label', 'Perempuan')['pct'] ?? 0, $details), fn ($v) => Fmt::pct($v), false);
    $profile[] = $metric('Laki-laki', array_map(fn ($d) => collect($d['gender'])->firstWhere('label', 'Laki-laki')['pct'] ?? 0, $details), fn ($v) => Fmt::pct($v), false);

    $monthLabels = array_column($details[0]['months'], 'short');
    $visitChart = ['type' => 'bar', 'format' => 'number', 'height' => 230, 'categories' => $monthLabels,
        'series' => array_map(fn ($d, $i) => ['name' => $short($d), 'values' => array_column($d['months'], 'visits'), 'color' => $colors[$i]], $details, array_keys($details))];
    $omsetChart = ['type' => 'line', 'format' => 'rupiah', 'height' => 230, 'categories' => $monthLabels,
        'series' => array_map(fn ($d, $i) => ['name' => $short($d), 'values' => array_column($d['months'], 'total'), 'color' => $colors[$i]], $details, array_keys($details))];
@endphp

<div class="dw-compare" data-dokter-compare-box style="--dw-compare-cols: {{ $cols }};">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap: 8px;">
        <p class="dw-note m-0">Periode {{ $periodLabel }} · tren 12 bulan {{ $details[0]['monthsLabel'] }}. Tanda ★ = nilai tertinggi di baris itu.</p>
        @if ($cols < 3)
            <button type="button" class="dw-more-btn" data-dokter-compare-add><i data-feather="plus"></i> Tambah dokter ketiga</button>
        @else
            <button type="button" class="dw-more-btn" data-dokter-compare-remove><i data-feather="minus"></i> Bandingkan 2 dokter saja</button>
        @endif
    </div>

    {{-- Doctor pickers + profile header --}}
    <div class="dw-compare-grid dw-compare-heads">
        <div></div>
        @foreach ($details as $i => $d)
            <div class="dw-compare-head" style="--dw-compare-color: var({{ $colors[$i] }});">
                <select class="dw-select w-100 mb-2" data-dokter-compare-select aria-label="Dokter kolom {{ $i + 1 }}">
                    @foreach ($options as $klinikNama => $doctors)
                        <optgroup label="{{ $klinikNama }}">
                            @foreach ($doctors as $option)
                                <option value="{{ $option->id }}" @selected($option->id === $ids[$i])>{{ $option->nama }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <div class="dw-dokter">
                    @if ($d['dokter']->photo ?? null)
                        <img src="{{ $d['dokter']->photo }}" alt="" class="dw-dokter-photo is-large">
                    @else
                        <span class="dw-dokter-photo is-initial is-large" aria-hidden="true">{{ $d['dokter']->initials ?? '?' }}</span>
                    @endif
                    <span class="dw-dokter-text">
                        <span class="dw-dokter-name">{{ $d['dokter']->nama ?? 'Dokter' }}</span>
                        <small class="dw-rank-parent">{{ $d['dokter']->spesialis ?? 'Dokter' }} · {{ $d['klinik']->nama }}</small>
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    @foreach ([['Kinerja', $performance], ['Omset per layanan', $services], ['Profil pasien (% pasien)', $profile]] as [$title, $rows])
        <div class="dw-section-label">{{ $title }}</div>
        <table class="dw-rank dw-compare-table">
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td class="dw-rank-name">
                            {{ $row['label'] }}
                            @if ($row['hint'])<small class="dw-rank-parent">{{ $row['hint'] }}</small>@endif
                        </td>
                        @foreach ($row['cells'] as $cell)
                            <td class="dw-compare-cell {{ $cell['best'] ? 'is-best' : '' }}">
                                {{ $cell['text'] }}@if ($cell['best']) <span class="dw-compare-star" title="Tertinggi">★</span>@endif
                                @if (!empty($cell['sub']))<small class="dw-rank-parent">{{ $cell['sub'] }}</small>@endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                @if ($title === 'Profil pasien (% pasien)')
                    <tr>
                        <td class="dw-rank-name">Wilayah terbanyak<small class="dw-rank-parent">kab/kota</small></td>
                        @foreach ($details as $d)
                            @php($area = $d['areas'][Wilayah::DEFAULT_LEVEL][0] ?? null)
                            <td class="dw-compare-cell">
                                {{ $area['label'] ?? '–' }}
                                @if ($area)<small class="dw-rank-parent">{{ Fmt::pct($area['pct']) }} pasien</small>@endif
                            </td>
                        @endforeach
                    </tr>
                @endif
            </tbody>
        </table>
    @endforeach

    <div class="dw-section-label">Tren per bulan</div>
    <div class="row">
        <div class="col-lg-6">
            <div class="dw-sublabel mt-0">Kunjungan</div>
            <div class="dw-chart" data-dash-chart='@json($visitChart)' role="img" aria-label="Kunjungan per bulan per dokter"></div>
        </div>
        <div class="col-lg-6">
            <div class="dw-sublabel mt-0">Omset (setelah retur)</div>
            <div class="dw-chart" data-dash-chart='@json($omsetChart)' role="img" aria-label="Omset per bulan per dokter"></div>
        </div>
    </div>

    <div class="dw-section-label">Paling sering diberikan</div>
    @foreach (['tindakan' => 'Tindakan', 'obat' => 'Obat & produk', 'lab' => 'Lab'] as $category => $title)
        <div class="dw-sublabel">{{ $title }}</div>
        <div class="dw-compare-grid">
            <div></div>
            @foreach ($details as $i => $d)
                <div>
                    @if (empty($d['items'][$category]))
                        <p class="dw-rank-empty">Belum ada.</p>
                    @else
                        <table class="dw-rank is-wrap" data-sort-table>
                            <thead><tr>
                                <th class="dw-rank-no">#</th>
                                <th>Item</th>
                                @include('dashboard.partials.sort_th', ['key' => 'qty', 'label' => 'Jml', 'active' => true, 'class' => 'dw-rank-qty'])
                                @include('dashboard.partials.sort_th', ['key' => 'total', 'label' => 'Omset', 'class' => 'dw-rank-val'])
                            </tr></thead>
                            <tbody>
                                @foreach (array_slice($d['items'][$category], 0, 5) as $item)
                                    <tr data-order="{{ $loop->index }}" data-qty="{{ $item->qty }}" data-total="{{ $item->total }}">
                                        <td class="dw-rank-no">{{ $loop->iteration }}</td>
                                        <td class="dw-rank-name">{{ $item->name }}</td>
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
    @endforeach
</div>
