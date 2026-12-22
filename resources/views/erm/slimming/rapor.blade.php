@php
    // Rapor program slimming (SlimmingController::rapor). ?embed=1: inside the preview modal, which has its own Print button.
    $embedded = request()->boolean('embed');
    $isMale = in_array($pasienGender, ['l', 'male', 'man', 'pria', 'laki-laki', 'lakilaki'], true);
    $tgl = function ($value, $format = 'D MMM YYYY') {
        if (!$value) {
            return '-';
        }
        try {
            return \Carbon\Carbon::parse($value)->locale('id')->isoFormat($format);
        } catch (\Throwable $e) {
            return (string) $value;
        }
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapor Slimming - {{ $pasien->nama }}</title>
    <style>
        @page { size: A4; margin: 10mm 12mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11.5px; line-height: 1.4; color: #1f2937; margin: 0; background: #e5e7eb; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .page { background: #fff; width: 210mm; min-height: 297mm; margin: 12px auto; padding: 10mm 12mm; }
        .page + .page { page-break-before: always; }
        table { width: 100%; border-collapse: collapse; }

        /* Kop */
        .kop-banner { display: block; width: calc(100% + 24mm); margin: -10mm -12mm 4mm; }
        .kop { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #1e293b; padding-bottom: 6px; margin-bottom: 8px; }
        .kop img { max-height: 46px; }
        .kop-text { text-align: right; font-size: 10px; color: #475569; }
        .kop-text b { display: block; font-size: 12px; color: #1e293b; }
        .kop-mini { display: flex; justify-content: space-between; font-size: 10px; color: #475569; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; margin-bottom: 8px; }

        h1 { font-size: 17px; margin: 2px 0 2px; letter-spacing: .4px; color: #0f172a; }
        .subtitle { color: #475569; margin-bottom: 8px; }
        h2 { font-size: 12px; margin: 12px 0 5px; padding-bottom: 3px; border-bottom: 1.5px solid #1e293b; color: #0f172a; text-transform: uppercase; letter-spacing: .4px; }
        h2 small { text-transform: none; letter-spacing: 0; font-weight: 400; color: #64748b; font-size: 10.5px; }

        .identitas td { padding: 2px 4px; vertical-align: top; }
        .identitas td.l { width: 15%; color: #475569; }
        .identitas td.v { width: 35%; font-weight: 700; }

        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; margin: 6px 0; }
        .stat { border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px 8px; }
        .stat .l { color: #475569; font-size: 10.5px; }
        .stat .v { font-size: 17px; font-weight: 700; color: #0f172a; line-height: 1.25; }
        .stat .s { color: #475569; font-size: 10px; }
        .stat.good { background: #ecfdf5; border-color: #86efac; }
        .stat.good .v { color: #166534; }
        .stat.bad { background: #fef2f2; border-color: #fca5a5; }
        .stat.bad .v { color: #991b1b; }

        .progress-wrap { margin: 4px 0 2px; }
        .progress-label { display: flex; justify-content: space-between; color: #475569; font-size: 10.5px; margin-bottom: 2px; }
        .progress-label b { color: #0f172a; }
        .progress { height: 10px; background: #e2e8f0; border-radius: 5px; overflow: hidden; }
        .progress > div { height: 100%; background: #16a34a; }

        .chart { border: 1px solid #e2e8f0; border-radius: 6px; padding: 4px; }
        .chart svg { display: block; width: 100%; height: auto; }
        .legend { display: flex; gap: 14px; justify-content: center; font-size: 10px; color: #475569; margin-top: 2px; }
        .legend i { display: inline-block; width: 18px; height: 0; border-top: 2.5px solid #2563eb; vertical-align: middle; margin-right: 4px; }
        .legend i.proj { border-top: 2px dashed #64748b; }
        .legend i.tgt { border-top: 2px dashed #16a34a; }

        .grid th, .grid td { border: 1px solid #cbd5e1; padding: 4px 5px; }
        .grid th { background: #f1f5f9; font-weight: 700; text-align: left; font-size: 10.5px; color: #334155; }
        .grid td.n, .grid th.n { text-align: right; white-space: nowrap; }
        .grid td.c, .grid th.c { text-align: center; }
        .grid tr.zebra td { background: #fafafa; }
        .better { color: #166534; font-weight: 700; }
        .worse { color: #b91c1c; font-weight: 700; }
        .muted { color: #64748b; }
        .pill { display: inline-block; padding: 0 6px; border-radius: 9px; font-size: 10px; }
        .pill-ok { background: #dcfce7; color: #166534; }
        .pill-warn { background: #fef3c7; color: #92400e; }
        .pill-bad { background: #fee2e2; color: #991b1b; }
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }

        .meal td { padding: 3px 5px; vertical-align: top; border-bottom: 1px solid #eef2f7; }
        .meal .section td { font-weight: 700; padding-top: 7px; border-bottom: 1px solid #94a3b8; color: #0f172a; }
        .meal td.l { width: 24%; color: #475569; }
        .slimming-mealplan-option-atau { font-size: 9.5px; letter-spacing: .5px; color: #64748b; padding: 0 3px; }
        .kalori { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin-bottom: 6px; }

        .catatan { border: 1px solid #cbd5e1; border-radius: 6px; min-height: 34mm; padding: 6px 8px; white-space: pre-wrap;
            background-image: repeating-linear-gradient(transparent, transparent 6.4mm, #e5e7eb 6.4mm, #e5e7eb calc(6.4mm + 1px)); }
        .catatan:empty::before { content: attr(data-placeholder); color: #94a3b8; }
        .tips { margin: 4px 0 0; padding-left: 16px; }
        .tips li { margin-bottom: 2px; }
        .ttd { display: flex; justify-content: space-between; margin-top: 14px; }
        .ttd > div { width: 42%; text-align: center; }
        .ttd .line { margin-top: 48px; font-weight: 700; }
        .foot { margin-top: 10px; font-size: 9.5px; color: #64748b; display: flex; justify-content: space-between; }

        .print-controls { text-align: center; padding: 10px; }
        .print-controls button { padding: 6px 16px; margin: 0 4px; cursor: pointer; }
        @media print {
            body { background: none; }
            .page { margin: 0; width: auto; min-height: 0; padding: 0; }
            .kop-banner { width: 100%; margin: 0 0 4mm; }
            .print-controls { display: none; }
            .catatan:empty::before { content: ''; }
        }
    </style>
</head>
<body>
@unless($embedded)
<div class="print-controls">
    <button type="button" onclick="window.print()">Print / Simpan PDF</button>
    <button type="button" onclick="window.close()">Tutup</button>
</div>
@endunless

{{-- ===================== Halaman 1: ringkasan progress ===================== --}}
<div class="page">
    @if($kop['header'])
        <img class="kop-banner" src="{{ $kop['header'] }}" alt="{{ $kop['nama'] }}">
    @else
        <div class="kop">
            <div>@if($kop['logo'])<img src="{{ $kop['logo'] }}" alt="Logo">@endif</div>
            <div class="kop-text"><b>{{ $kop['nama'] }}</b>@foreach($kop['lines'] as $line){{ $line }}<br>@endforeach</div>
        </div>
    @endif

    <h1>RAPOR PROGRAM SLIMMING</h1>
    <div class="subtitle" id="r_periode">-</div>

    <table class="identitas">
        <tr>
            <td class="l">Nama</td><td class="v">{{ $pasien->nama }}</td>
            <td class="l">No. RM</td><td class="v">{{ $pasien->id }}</td>
        </tr>
        <tr>
            <td class="l">Usia / JK</td><td class="v"><span id="r_usia">-</span> / {{ $isMale ? 'Laki-laki' : 'Perempuan' }}</td>
            <td class="l">Tinggi badan</td><td class="v" id="r_tb">-</td>
        </tr>
        <tr>
            <td class="l">Dokter</td><td class="v">{{ $dokterNama ?: '-' }}</td>
            <td class="l">Paket</td>
            <td class="v">
                @forelse($paket as $p)
                    {{ $p['nama'] }}
                    @if($p['paket'] && $p['sesi_total']) <span style="font-weight:400">&middot; sesi {{ $p['sesi'] }}/{{ $p['sesi_total'] }}</span>
                    @else <span style="font-weight:400">&middot; {{ $p['sesi'] }}&times; satuan</span>
                    @endif<br>
                @empty
                    -
                @endforelse
            </td>
        </tr>
    </table>

    <h2>Ringkasan</h2>
    <div class="stats">
        <div class="stat"><div class="l">BB awal</div><div class="v" id="r_bb_awal">-</div><div class="s" id="r_bb_awal_tgl"></div></div>
        <div class="stat"><div class="l">BB terakhir</div><div class="v" id="r_bb_akhir">-</div><div class="s" id="r_bb_akhir_tgl"></div></div>
        <div class="stat" id="r_turun_box"><div class="l">Perubahan</div><div class="v" id="r_turun">-</div><div class="s" id="r_turun_s"></div></div>
        <div class="stat"><div class="l" id="r_target_l">Target</div><div class="v" id="r_target">-</div><div class="s" id="r_target_s"></div></div>
    </div>
    <div class="progress-wrap">
        <div class="progress-label"><span>Progress menuju target</span><b id="r_progress_text">-</b></div>
        <div class="progress"><div id="r_progress_bar" style="width:0"></div></div>
    </div>

    <h2>Grafik berat badan <small>aktual vs proyeksi (defisit 500 kkal diet + 350 kkal olahraga per hari)</small></h2>
    <div class="chart"><svg id="r_chart" viewBox="0 0 720 230" role="img" aria-label="Grafik berat badan"></svg></div>
    <div class="legend"><span><i></i>Aktual</span><span><i class="proj"></i>Proyeksi</span><span><i class="tgt"></i>Target</span></div>

    <h2>Perubahan komposisi tubuh <small>pengukuran pertama dibanding terakhir</small></h2>
    <table class="grid">
        <thead><tr><th>Parameter</th><th class="n">Awal</th><th class="n">Terakhir</th><th class="n">Perubahan</th><th>Status terakhir</th><th>Normal</th></tr></thead>
        <tbody id="r_komposisi"></tbody>
    </table>
</div>

{{-- ===================== Halaman 2: riwayat ===================== --}}
<div class="page">
    <div class="kop-mini"><span><b>{{ $pasien->nama }}</b> &middot; RM {{ $pasien->id }}</span><span>Rapor Program Slimming &middot; {{ $kop['nama'] }}</span></div>

    <h2>Riwayat pengukuran per kunjungan</h2>
    <table class="grid">
        <thead>
            <tr>
                <th class="c">#</th><th>Tanggal</th><th class="n">BB</th><th class="n">&Delta;</th><th class="n">BMI</th>
                <th class="n">Fat</th><th class="n">Visceral</th><th class="n">Skeletal</th><th class="n">L. perut</th>
                <th class="n">Proyeksi</th><th class="n">vs proyeksi</th>
            </tr>
        </thead>
        <tbody id="r_kunjungan"></tbody>
    </table>
    <div class="muted" style="font-size:10px;margin-top:3px">&Delta; = perubahan dari pengukuran sebelumnya. "vs proyeksi" negatif = lebih cepat turun dari rencana.</div>

    <h2>Riwayat tindakan</h2>
    <table class="grid">
        <thead><tr><th class="c">#</th><th>Tanggal</th><th>Tindakan</th><th class="c">Sesi</th><th class="n">RF</th><th class="n">Inject</th></tr></thead>
        <tbody>
            @forelse($tindakan as $i => $row)
                <tr class="{{ $i % 2 ? 'zebra' : '' }}">
                    <td class="c">{{ $i + 1 }}</td>
                    <td>{{ $tgl($row['tanggal']) }}</td>
                    <td>{{ $row['nama'] }}</td>
                    <td class="c">{{ $row['sesi'] ?? '-' }}</td>
                    <td class="n">{{ $row['rf'] ?: '-' }}</td>
                    <td class="n">{{ $row['inject'] ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">Belum ada tindakan slimming.</td></tr>
            @endforelse
        </tbody>
    </table>
    @foreach($paket as $p)
        @if($p['paket'] && ($p['rf_total'] !== null || $p['inject_total'] !== null))
            <div style="margin-top:4px">
                <b>{{ $p['nama'] }}</b>:
                @if($p['rf_total'] !== null) RF {{ $p['rf_used'] }}/{{ $p['rf_total'] }} (sisa {{ max($p['rf_total'] - $p['rf_used'], 0) }})@endif
                @if($p['rf_total'] !== null && $p['inject_total'] !== null) &middot; @endif
                @if($p['inject_total'] !== null) Inject {{ $p['inject_used'] }}/{{ $p['inject_total'] }} (sisa {{ max($p['inject_total'] - $p['inject_used'], 0) }})@endif
            </div>
        @endif
    @endforeach

    <h2>Suplemen &amp; obat <small>dari resep farmasi kunjungan slimming</small></h2>
    <table class="grid">
        <thead><tr><th>Tanggal</th><th>Nama</th><th class="n">Jumlah</th><th>Aturan pakai</th></tr></thead>
        <tbody>
            @forelse($suplemen as $i => $row)
                <tr class="{{ $i % 2 ? 'zebra' : '' }}">
                    <td>{{ $tgl($row['tanggal']) }}</td>
                    <td>{{ $row['nama'] }}@if($row['racikan']) <span class="muted">({{ $row['racikan'] }})</span>@endif</td>
                    <td class="n">{{ $row['jumlah'] ?? '-' }}</td>
                    <td>{{ $row['aturan_pakai'] ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">Belum ada resep suplemen.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- ===================== Halaman 3: meal plan + catatan ===================== --}}
<div class="page">
    <div class="kop-mini"><span><b>{{ $pasien->nama }}</b> &middot; RM {{ $pasien->id }}</span><span>Rapor Program Slimming &middot; {{ $kop['nama'] }}</span></div>

    <h2>Meal plan <small id="r_meal_dasar">-</small></h2>
    <div class="kalori">
        <div class="stat"><div class="l">Kebutuhan kalori</div><div class="v" id="r_kcal">-</div><div class="s" id="r_kcal_s"></div></div>
        <div class="stat good"><div class="l">Saran diet per hari</div><div class="v" id="r_diet">-</div><div class="s">kebutuhan &minus; 500 kkal</div></div>
        <div class="stat"><div class="l">Target tercapai</div><div class="v" id="r_goal">-</div><div class="s" id="r_goal_s"></div></div>
    </div>
    <table class="meal" id="r_plan">
        <tr class="section"><td colspan="2">Makan pagi (07.00&ndash;09.00)</td></tr>
        <tr><td class="l">Protein hewani</td><td data-field="breakfast_protein">-</td></tr>
        <tr><td class="l">Sayur</td><td data-field="breakfast_vegetable">-</td></tr>
        <tr><td class="l">Lemak</td><td data-field="breakfast_fat">-</td></tr>
        <tr><td class="l">Buah</td><td data-field="breakfast_fruit">-</td></tr>
        <tr class="section"><td colspan="2">Selingan pagi (10.00&ndash;11.00)</td></tr>
        <tr><td class="l">Buah</td><td data-field="snack_morning">-</td></tr>
        <tr class="section"><td colspan="2">Makan siang (12.00&ndash;14.00)</td></tr>
        <tr><td class="l">Karbohidrat</td><td data-field="lunch_carb">-</td></tr>
        <tr><td class="l">Protein hewani</td><td data-field="lunch_animal_protein">-</td></tr>
        <tr><td class="l">Protein nabati</td><td data-field="lunch_plant_protein">-</td></tr>
        <tr><td class="l">Sayur</td><td data-field="lunch_vegetable">-</td></tr>
        <tr><td class="l">Lemak</td><td data-field="lunch_fat">-</td></tr>
        <tr class="section"><td colspan="2">Selingan sore (15.00&ndash;16.00)</td></tr>
        <tr><td class="l">Buah</td><td data-field="snack_afternoon">-</td></tr>
        <tr class="section"><td colspan="2">Makan malam (18.00&ndash;20.00)</td></tr>
        <tr><td class="l">Karbohidrat</td><td data-field="dinner_carb">-</td></tr>
        <tr><td class="l">Protein hewani</td><td data-field="dinner_animal_protein">-</td></tr>
        <tr><td class="l">Sayur</td><td data-field="dinner_vegetable">-</td></tr>
        <tr><td class="l">Lemak</td><td data-field="dinner_fat">-</td></tr>
    </table>
    <ul class="tips">
        <li>Minum air putih minimal 2 liter per hari; hindari minuman manis dan gorengan.</li>
        <li>Olahraga sekitar 350 kkal per hari (misalnya jalan cepat 45&ndash;60 menit).</li>
        <li>Timbang di jam yang sama dan datang kontrol sesuai jadwal.</li>
    </ul>

    <h2>Catatan dokter</h2>
    <div class="catatan" contenteditable="true" data-placeholder="Klik di sini untuk menulis catatan sebelum mencetak (boleh dikosongkan untuk ditulis tangan)."></div>

    <div class="ttd">
        <div>Pasien,<div class="line">{{ $pasien->nama }}</div></div>
        <div>Dokter,<div class="line">{{ $dokterNama ?: '...........................................' }}</div></div>
    </div>
    <div class="foot">
        <span>Dicetak {{ now()->locale('id')->isoFormat('D MMMM YYYY HH:mm') }}@if($dicetakOleh) oleh {{ $dicetakOleh }}@endif</span>
        <span>{{ $kop['nama'] }}</span>
    </div>
</div>

@include('erm.slimming.partials.calc-js')
<script>
    (function () {
        const C = window.SlimmingCalc;
        const records = @json($records);
        const gender = @json($pasienGender);
        const target = @json($target);
        const n = C.num;
        const d = C.formatDecimal;
        const el = function (id) { return document.getElementById(id); };
        const text = function (id, value) { el(id).textContent = (value === null || value === undefined || value === '') ? '-' : value; };
        const esc = function (value) { return String(value).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
        const short = function (value) { const date = C.parseVisitDate(value); return date ? C.formatShortDate(date) : '-'; };
        const kg = function (value) { return value === null ? '-' : d(value) + ' kg'; };

        if (!records.length) {
            text('r_periode', 'Belum ada data pengukuran slimming.');
            return;
        }

        const first = records[0];
        const last = records[records.length - 1];
        const profile = C.genderProfile(gender);
        const startW = C.recordWeight(first);
        const lastW = C.recordWeight(last);
        const tb = n(last.tb);
        const ideal = C.idealWeight(tb);
        const targetW = target && target.bb !== null ? n(target.bb) : ideal;
        const goal = target && target.tanggal ? C.parseVisitDate(target.tanggal) : C.goalDate(first.visitation_date);
        const plan = C.projection(first.visitation_date, startW);

        // ---------- Header ----------
        text('r_periode', (records.length > 1
            ? 'Periode ' + short(first.visitation_date) + ' – ' + short(last.visitation_date) + ' · ' + records.length + ' kali pengukuran'
            : 'Pengukuran ' + short(first.visitation_date) + ' · rapor awal program'));
        text('r_usia', n(last.usia) !== null ? n(last.usia) + ' tahun' : null);
        text('r_tb', tb !== null ? d(tb) + ' cm' : null);

        // ---------- Ringkasan ----------
        text('r_bb_awal', kg(startW));
        text('r_bb_awal_tgl', short(first.visitation_date));
        text('r_bb_akhir', kg(lastW));
        text('r_bb_akhir_tgl', short(last.visitation_date));
        if (startW !== null && lastW !== null) {
            const change = lastW - startW;
            text('r_turun', (change < 0 ? '−' : (change > 0 ? '+' : '')) + d(Math.abs(change)) + ' kg');
            el('r_turun_box').classList.add(change < 0 ? 'good' : (change > 0 ? 'bad' : 'x'));
            const days = Math.max(Math.round((C.parseVisitDate(last.visitation_date) - C.parseVisitDate(first.visitation_date)) / 86400000), 0);
            text('r_turun_s', days > 0 ? 'dalam ' + days + ' hari' : 'pengukuran pertama');
        }
        text('r_target_l', target && (target.bb !== null || target.tanggal) ? 'Target dokter' : 'Target (BB ideal)');
        text('r_target', kg(targetW));
        text('r_target_s', goal ? 's/d ' + C.formatShortDate(goal) : '');
        if (startW !== null && lastW !== null && targetW !== null && startW > targetW) {
            const pct = Math.min(Math.max((startW - lastW) / (startW - targetW) * 100, 0), 100);
            el('r_progress_bar').style.width = pct.toFixed(1) + '%';
            text('r_progress_text', Math.round(pct) + '% · sisa ' + d(Math.max(lastW - targetW, 0)) + ' kg');
        } else if (targetW !== null && lastW !== null && lastW <= targetW) {
            el('r_progress_bar').style.width = '100%';
            text('r_progress_text', 'Target tercapai');
        }

        // ---------- Grafik (SVG, prints sharp) ----------
        (function drawChart() {
            const svg = el('r_chart');
            const W = 720, H = 230, L = 44, R = 14, T = 14, B = 30;
            const actual = records.map(function (r) { return { t: C.parseVisitDate(r.visitation_date), w: C.recordWeight(r) }; })
                .filter(function (p) { return p.t && p.w !== null; });
            if (!actual.length) { svg.innerHTML = '<text x="360" y="115" text-anchor="middle" fill="#64748b" font-size="12">Belum ada data berat badan</text>'; return; }
            const proj = [];
            if (plan) {
                plan.months.flat().forEach(function (day) { if (day.index % 7 === 0 || day.index === 154) { proj.push({ t: day.date, w: day.weight }); } });
            }
            const t0 = actual[0].t.getTime();
            const t1 = Math.max(actual[actual.length - 1].t.getTime(), proj.length ? proj[proj.length - 1].t.getTime() : 0, goal ? goal.getTime() : 0, t0 + 86400000 * 30);
            const values = actual.map(function (p) { return p.w; }).concat(proj.map(function (p) { return p.w; }));
            if (targetW !== null) { values.push(targetW); }
            let lo = Math.floor(Math.min.apply(null, values) - 2), hi = Math.ceil(Math.max.apply(null, values) + 2);
            if (hi - lo < 6) { hi = lo + 6; }
            const x = function (t) { return L + (t - t0) / (t1 - t0) * (W - L - R); };
            const y = function (w) { return T + (hi - w) / (hi - lo) * (H - T - B); };
            let out = '';
            const step = Math.max(Math.ceil((hi - lo) / 5), 1);
            for (let v = Math.ceil(lo / step) * step; v <= hi; v += step) {
                out += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + y(v) + '" y2="' + y(v) + '" stroke="#e5e7eb"/>'
                    + '<text x="' + (L - 6) + '" y="' + (y(v) + 4) + '" text-anchor="end" font-size="10" fill="#475569">' + v + '</text>';
            }
            const m = new Date(t0); m.setDate(1); m.setMonth(m.getMonth() + 1);
            while (m.getTime() <= t1) {
                out += '<line x1="' + x(m.getTime()) + '" x2="' + x(m.getTime()) + '" y1="' + T + '" y2="' + (H - B) + '" stroke="#f1f5f9"/>'
                    + '<text x="' + x(m.getTime()) + '" y="' + (H - B + 14) + '" text-anchor="middle" font-size="10" fill="#475569">'
                    + new Intl.DateTimeFormat('id-ID', { month: 'short', year: '2-digit' }).format(m) + '</text>';
                m.setMonth(m.getMonth() + 1);
            }
            if (targetW !== null) {
                out += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + y(targetW) + '" y2="' + y(targetW) + '" stroke="#16a34a" stroke-width="1.5" stroke-dasharray="5 4"/>'
                    + '<text x="' + (W - R - 4) + '" y="' + (y(targetW) - 5) + '" text-anchor="end" font-size="10.5" fill="#166534" font-weight="700">Target ' + esc(d(targetW)) + ' kg</text>';
            }
            if (proj.length) {
                out += '<polyline fill="none" stroke="#64748b" stroke-width="1.6" stroke-dasharray="6 4" points="'
                    + proj.map(function (p) { return x(p.t.getTime()) + ',' + y(p.w); }).join(' ') + '"/>';
            }
            out += '<polyline fill="none" stroke="#2563eb" stroke-width="2.5" points="'
                + actual.map(function (p) { return x(p.t.getTime()) + ',' + y(p.w); }).join(' ') + '"/>';
            actual.forEach(function (p) {
                const px = x(p.t.getTime());
                const nearAxis = px - L < 24; // first point sits on the axis: label to its right
                out += '<circle cx="' + px + '" cy="' + y(p.w) + '" r="4" fill="#2563eb" stroke="#fff" stroke-width="1.5"/>'
                    + '<text x="' + (nearAxis ? px + 7 : px) + '" y="' + (y(p.w) - 8) + '" text-anchor="' + (nearAxis ? 'start' : 'middle') + '" font-size="10.5" font-weight="700" fill="#1e3a8a">' + esc(d(p.w)) + '</text>';
            });
            out += '<line x1="' + L + '" x2="' + L + '" y1="' + T + '" y2="' + (H - B) + '" stroke="#94a3b8"/>'
                + '<text x="12" y="' + (T + (H - T - B) / 2) + '" font-size="10" fill="#475569" transform="rotate(-90 12 ' + (T + (H - T - B) / 2) + ')" text-anchor="middle">kg</text>';
            svg.innerHTML = out;
        })();

        // ---------- Perubahan komposisi ----------
        (function composition() {
            const usia = n(last.usia);
            const rows = [
                ['Berat badan', function (r) { return C.recordWeight(r); }, ' kg', -1, function (v) { return C.weightInterpretation(v, tb); }, C.weightRange(tb)],
                ['BMI', function (r) { return n(r.base_bmi); }, '', -1, C.bmiInterpretation, '18,5 – 22,9'],
                ['Body fat', function (r) { return n(r.base_fat); }, '%', -1, profile.bodyFatInterpretation, profile.bodyFatNormal],
                ['Subcutaneous fat', function (r) { return n(r.subcutaneous_whole_body); }, '%', -1, profile.subcutaneousInterpretation, profile.subcutaneousNormal],
                ['Visceral fat', function (r) { return n(r.base_visceral_fat); }, '', -1, C.visceralFatInterpretation, '1 – 9'],
                ['Skeletal muscle', function (r) { return n(r.skeletal_whole_body); }, '%', 1, profile.skeletalInterpretation, profile.skeletalNormal],
                ['Body age', function (r) { return n(r.base_body_age); }, ' th', -1, function (v) { return C.bodyAgeInterpretation(v, usia); }, C.bodyAgeNormal(usia)],
                ['Lingkar perut', function (r) { return n(r.lingkar_perut); }, ' cm', -1, null, '-'],
                ['Lingkar lengan (ka/ki)', function (r) { return avg(n(r.lingkar_lengan_kanan), n(r.lingkar_lengan_kiri)); }, ' cm', -1, null, '-'],
                ['Lingkar paha (ka/ki)', function (r) { return avg(n(r.lingkar_paha_kanan), n(r.lingkar_paha_kiri)); }, ' cm', -1, null, '-'],
            ];
            function avg(a, b) { const list = [a, b].filter(function (v) { return v !== null && v > 0; }); return list.length ? list.reduce(function (s, v) { return s + v; }, 0) / list.length : null; }
            function tone(label) {
                if (!label || label === '-') { return ''; }
                if (/normal|ideal|baik|sangat baik/i.test(label)) { return 'pill-ok'; }
                if (/obes|buruk|sangat tinggi/i.test(label)) { return 'pill-bad'; }
                return 'pill-warn';
            }
            el('r_komposisi').innerHTML = rows.map(function (row, i) {
                const a = row[1](first), b = row[1](last);
                let change = '-';
                if (a !== null && b !== null && records.length > 1) {
                    const diff = b - a;
                    const cls = diff === 0 ? '' : ((diff * row[3]) > 0 ? 'better' : 'worse');
                    change = '<span class="' + cls + '">' + (diff > 0 ? '+' : (diff < 0 ? '−' : '')) + esc(d(Math.abs(diff))) + esc(row[2]) + '</span>';
                }
                const status = row[4] && b !== null ? row[4](b) : '';
                return '<tr class="' + (i % 2 ? 'zebra' : '') + '"><td>' + esc(row[0]) + '</td>'
                    + '<td class="n">' + (a !== null ? esc(d(a) + row[2]) : '-') + '</td>'
                    + '<td class="n"><b>' + (b !== null ? esc(d(b) + row[2]) : '-') + '</b></td>'
                    + '<td class="n">' + change + '</td>'
                    + '<td>' + (status && status !== '-' ? '<span class="pill ' + tone(status) + '">' + esc(status) + '</span>' : '<span class="muted">-</span>') + '</td>'
                    + '<td class="muted">' + esc(row[5] || '-') + '</td></tr>';
            }).join('');
        })();

        // ---------- Riwayat per kunjungan ----------
        el('r_kunjungan').innerHTML = records.map(function (r, i) {
            const w = C.recordWeight(r);
            const prev = i > 0 ? C.recordWeight(records[i - 1]) : null;
            const delta = w !== null && prev !== null ? w - prev : null;
            const p = plan && i > 0 ? plan.weightAt(r.visitation_date) : null;
            const vs = w !== null && p !== null ? w - p : null;
            const signed = function (v, unit) {
                if (v === null) { return '<span class="muted">-</span>'; }
                const cls = v < 0 ? 'better' : (v > 0 ? 'worse' : '');
                return '<span class="' + cls + '">' + (v > 0 ? '+' : (v < 0 ? '−' : '')) + esc(d(Math.abs(v))) + unit + '</span>';
            };
            const cell = function (v, unit) { return v === null ? '<span class="muted">-</span>' : esc(d(v) + (unit || '')); };
            return '<tr class="' + (i % 2 ? 'zebra' : '') + '">'
                + '<td class="c">' + (i + 1) + '</td><td>' + esc(short(r.visitation_date)) + '</td>'
                + '<td class="n"><b>' + cell(w, ' kg') + '</b></td><td class="n">' + signed(delta, '') + '</td>'
                + '<td class="n">' + cell(n(r.base_bmi)) + '</td><td class="n">' + cell(n(r.base_fat), '%') + '</td>'
                + '<td class="n">' + cell(n(r.base_visceral_fat)) + '</td><td class="n">' + cell(n(r.skeletal_whole_body), '%') + '</td>'
                + '<td class="n">' + cell(n(r.lingkar_perut), ' cm') + '</td>'
                + '<td class="n">' + (p !== null ? esc(d(p)) : '<span class="muted">-</span>') + '</td><td class="n">' + signed(vs, '') + '</td></tr>';
        }).join('');

        // ---------- Meal plan (pengukuran terakhir) ----------
        const kcal = C.effectiveKcal(last, gender);
        const diet = C.dietKcal(kcal.value);
        text('r_meal_dasar', 'berdasarkan pengukuran ' + short(last.visitation_date));
        text('r_kcal', kcal.value !== null ? C.formatMealPlanNumber(kcal.value) + ' kkal' : null);
        text('r_kcal_s', kcal.source === 'harris-benedict' ? 'rumus Harris-Benedict' : 'hasil Karada');
        text('r_diet', diet !== null ? C.formatMealPlanNumber(diet) + ' kkal' : null);
        text('r_goal', goal ? C.formatShortDate(goal) : null);
        text('r_goal_s', targetW !== null ? 'BB ' + d(targetW) + ' kg' : '');
        const meal = C.mealPlan(diet);
        if (meal) {
            document.querySelectorAll('#r_plan [data-field]').forEach(function (cell) {
                cell.innerHTML = meal[cell.getAttribute('data-field')];
            });
        } else {
            // No usable calorie need on the last measurement: say why instead of a table of dashes
            el('r_plan').innerHTML = '<tr><td class="muted" style="padding:10px 4px">Meal plan belum dapat dihitung: '
                + (kcal.value !== null && kcal.value <= 500
                    ? 'kebutuhan kalori di pengukuran terakhir hanya ' + esc(C.formatMealPlanNumber(kcal.value)) + ' kkal, periksa isian Kcal Karada.'
                    : 'kebutuhan kalori belum tersedia (isi Kcal Karada atau BB, TB dan usia).') + '</td></tr>';
        }
    })();
</script>
</body>
</html>
