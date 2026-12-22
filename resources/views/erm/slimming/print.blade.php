@php
    // ?embed=1: shown in the Slimming page's preview modal, which has its own Print button
    $embedded = request()->boolean('embed');
    $genderLabel = in_array($pasienGender, ['l', 'male', 'man', 'pria', 'laki-laki', 'lakilaki'], true) ? 'Laki-laki' : 'Perempuan';
    try {
        $tanggalPeriksa = \Carbon\Carbon::parse($record['visitation_date'])->locale('id')->isoFormat('D MMMM YYYY');
    } catch (\Throwable $e) {
        $tanggalPeriksa = $record['visitation_date'];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Body Composition Analysis - {{ optional($pasien)->nama }}</title>
    <style>
        @page { size: A4; margin: 12mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111; margin: 0; background: #e5e7eb; }
        .page { background: #fff; width: 210mm; min-height: 297mm; margin: 12px auto; padding: 12mm; }
        .page + .page { page-break-before: always; }
        .klinik { font-size: 13px; font-weight: 700; color: #334155; }
        h1 { font-size: 18px; text-align: center; margin: 6px 0 12px; letter-spacing: .5px; }
        h2 { font-size: 13px; margin: 14px 0 6px; padding: 5px 8px; background: #1e293b; color: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        table { width: 100%; border-collapse: collapse; }
        .identitas td { padding: 3px 4px; }
        .identitas td.label { width: 18%; color: #475569; }
        .grid th, .grid td { border: 1px solid #94a3b8; padding: 5px 6px; text-align: left; }
        .grid th { background: #f1f5f9; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .status { font-weight: 700; }
        .segmental { display: flex; gap: 10px; }
        .segmental > div { flex: 1; border: 1px solid #94a3b8; padding: 6px; }
        .segmental-title { font-weight: 700; margin-bottom: 4px; }
        .figure { position: relative; height: 300px; background-repeat: no-repeat; background-position: center; background-size: contain; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .figure--fat { background-image: url('{{ asset('img/asesmen/slimming_segmentalfat.png') }}'); }
        .figure--skeletal { background-image: url('{{ asset('img/asesmen/slimming_segmentalskeletal.png') }}'); }
        .marker { position: absolute; left: 50%; transform: translateX(-50%); background: rgba(255,255,255,.9); border: 1px solid #cbd5e1; border-radius: 4px; padding: 2px 6px; text-align: center; font-size: 11px; white-space: nowrap; }
        .marker small { display: block; font-weight: 700; }
        .m-arm { top: 18%; } .m-trunk { top: 38%; } .m-waist { top: 54%; } .m-leg { top: 74%; }
        .side { position: absolute; font-size: 10px; background: rgba(255,255,255,.9); padding: 1px 4px; border-radius: 3px; text-align: center; }
        .s-arm-l { left: 2%; top: 30%; } .s-arm-r { right: 2%; top: 30%; }
        .s-leg-l { left: 12%; top: 88%; } .s-leg-r { right: 12%; top: 88%; }
        .ttd { margin-top: 28px; width: 40%; margin-left: auto; text-align: center; }
        .ttd .line { margin-top: 60px; }
        .summary td { padding: 3px 4px; }
        .summary td.label { width: 32%; }
        .meal td { padding: 3px 4px; vertical-align: top; }
        .meal .section td { font-weight: 700; padding-top: 8px; border-bottom: 1px solid #cbd5e1; }
        .meal td.label { width: 22%; }
        .slimming-mealplan-option-atau { font-weight: 700; color: #64748b; padding: 0 3px; }
        .note { font-size: 10px; color: #64748b; margin-top: 10px; }
        .print-controls { text-align: center; padding: 10px; }
        .print-controls button { padding: 6px 16px; margin: 0 4px; cursor: pointer; }
        @media print {
            body { background: none; }
            .page { margin: 0; width: auto; min-height: 0; padding: 0; }
            .print-controls { display: none; }
        }
    </style>
</head>
<body>
@unless($embedded)
<div class="print-controls">
    <button type="button" onclick="window.print()">Print</button>
    <button type="button" onclick="window.close()">Tutup</button>
</div>
@endunless

{{-- Halaman 1: sheet "BIA print" --}}
<div class="page">
    @if($klinikNama)
        <div class="klinik">{{ $klinikNama }}</div>
    @endif
    <h1>BODY COMPOSITION ANALYSIS</h1>

    <table class="identitas">
        <tr>
            <td class="label">Nama</td><td>: {{ optional($pasien)->nama ?? '-' }}</td>
            <td class="label">Usia</td><td>: <span id="p_usia">-</span></td>
        </tr>
        <tr>
            <td class="label">No. RM</td><td>: {{ optional($pasien)->id ?? '-' }}</td>
            <td class="label">Jenis Kelamin</td><td>: {{ $genderLabel }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Pemeriksaan</td><td>: {{ $tanggalPeriksa }}</td>
            <td class="label">Tinggi Badan</td><td>: <span id="p_tb">-</span></td>
        </tr>
    </table>

    <h2>BODY COMPOSITION ANALYSIS</h2>
    <table class="grid">
        <thead><tr><th>Parameter</th><th>Hasil</th><th>Normal</th><th>Interpretasi</th></tr></thead>
        <tbody>
            <tr><td>Berat Badan</td><td id="p_weight">-</td><td id="p_weight_normal">-</td><td id="p_weight_int" class="status">-</td></tr>
            <tr><td>BMI</td><td id="p_bmi">-</td><td>18,5 - 22,9</td><td id="p_bmi_int" class="status">-</td></tr>
            <tr><td>Body Age</td><td id="p_body_age">-</td><td id="p_body_age_normal">-</td><td id="p_body_age_int" class="status">-</td></tr>
        </tbody>
    </table>

    <h2>BODY INDEX ANALYSIS</h2>
    <table class="grid">
        <thead><tr><th>Parameter</th><th>Hasil</th><th>Normal</th><th>Interpretasi</th></tr></thead>
        <tbody>
            <tr><td>Whole Body Fat</td><td id="p_fat">-</td><td id="p_fat_normal">-</td><td id="p_fat_int" class="status">-</td></tr>
            <tr><td>Subcutaneous Body Fat</td><td id="p_subcut">-</td><td id="p_subcut_normal">-</td><td id="p_subcut_int" class="status">-</td></tr>
            <tr><td>Visceral Fat</td><td id="p_visceral">-</td><td>1 - 9</td><td id="p_visceral_int" class="status">-</td></tr>
            <tr><td>Skeletal Whole Body</td><td id="p_skeletal">-</td><td id="p_skeletal_normal">-</td><td id="p_skeletal_int" class="status">-</td></tr>
        </tbody>
    </table>

    <h2>SEGMENTAL ANALYSIS</h2>
    <div class="segmental">
        <div>
            <div class="segmental-title">Segmental Fat Analysis</div>
            <div class="figure figure--fat">
                <div class="side s-arm-l">Lengan Kiri<br><b id="p_lengan_kiri">-</b></div>
                <div class="side s-arm-r">Lengan Kanan<br><b id="p_lengan_kanan">-</b></div>
                <div class="marker m-arm"><small id="p_fat_arm">Arm: -</small><span id="p_fat_arm_int">-</span></div>
                <div class="marker m-trunk"><small id="p_fat_trunk">Trunk: -</small><span id="p_fat_trunk_int">-</span></div>
                <div class="marker m-waist"><small id="p_perut">Lingkar Perut: -</small></div>
                <div class="marker m-leg"><small id="p_fat_leg">Legs: -</small><span id="p_fat_leg_int">-</span></div>
                <div class="side s-leg-l">Paha Kiri<br><b id="p_paha_kiri">-</b></div>
                <div class="side s-leg-r">Paha Kanan<br><b id="p_paha_kanan">-</b></div>
            </div>
        </div>
        <div>
            <div class="segmental-title">Segmental Skeletal Analysis</div>
            <div class="figure figure--skeletal">
                <div class="marker m-arm"><small id="p_sk_arm">Arm: -</small><span id="p_sk_arm_int">-</span></div>
                <div class="marker m-trunk"><small id="p_sk_trunk">Trunk: -</small><span id="p_sk_trunk_int">-</span></div>
                <div class="marker m-leg"><small id="p_sk_leg">Legs: -</small><span id="p_sk_leg_int">-</span></div>
            </div>
        </div>
    </div>

    <div class="ttd">
        Diperiksa oleh,
        <div class="line">({{ $record['dokter_name'] && $record['dokter_name'] !== '-' ? $record['dokter_name'] : '...........................................' }})</div>
    </div>
</div>

{{-- Halaman 2: sheet "Meal Plan" --}}
<div class="page">
    @if($klinikNama)
        <div class="klinik">{{ $klinikNama }}</div>
    @endif
    <h1>MEAL PLAN</h1>
    <p><b>{{ optional($pasien)->nama ?? '-' }}</b>, <span id="m_usia">-</span> ({{ $genderLabel === 'Laki-laki' ? 'L' : 'P' }})</p>

    <table class="summary">
        <tr><td class="label">Tgl kedatangan pertama</td><td>: <span id="m_first">-</span></td></tr>
        <tr><td class="label">Berat badan</td><td>: <span id="m_weight">-</span></td></tr>
        <tr><td class="label">Tinggi badan</td><td>: <span id="m_tb">-</span></td></tr>
        <tr><td class="label">Indeks massa tubuh</td><td>: <span id="m_bmi">-</span></td></tr>
        <tr><td class="label">Berat badan ideal</td><td>: <span id="m_ideal">-</span></td></tr>
        <tr id="m_target_row" style="display:none"><td class="label">Target berat badan</td><td>: <span id="m_target">-</span></td></tr>
        <tr><td class="label">Kebutuhan kalori</td><td>: <span id="m_kcal">-</span></td></tr>
        <tr><td class="label">Saran diet</td><td>: <span id="m_diet">-</span></td></tr>
        <tr><td class="label">Tgl goal BB ideal tercapai</td><td>: <span id="m_goal">-</span></td></tr>
    </table>

    <table class="meal" id="m_plan">
        <tr class="section"><td colspan="2">Makan pagi (07.00-09.00)</td></tr>
        <tr><td class="label">Protein hewani</td><td data-field="breakfast_protein">-</td></tr>
        <tr><td class="label">Sayur</td><td data-field="breakfast_vegetable">-</td></tr>
        <tr><td class="label">Lemak</td><td data-field="breakfast_fat">-</td></tr>
        <tr><td class="label">Buah</td><td data-field="breakfast_fruit">-</td></tr>
        <tr class="section"><td colspan="2">Selingan pagi (10.00-11.00)</td></tr>
        <tr><td class="label">Buah</td><td data-field="snack_morning">-</td></tr>
        <tr class="section"><td colspan="2">Makan siang (12.00-14.00)</td></tr>
        <tr><td class="label">Karbohidrat</td><td data-field="lunch_carb">-</td></tr>
        <tr><td class="label">Protein hewani</td><td data-field="lunch_animal_protein">-</td></tr>
        <tr><td class="label">Protein nabati</td><td data-field="lunch_plant_protein">-</td></tr>
        <tr><td class="label">Sayur</td><td data-field="lunch_vegetable">-</td></tr>
        <tr><td class="label">Lemak</td><td data-field="lunch_fat">-</td></tr>
        <tr class="section"><td colspan="2">Selingan sore (15.00-16.00)</td></tr>
        <tr><td class="label">Buah</td><td data-field="snack_afternoon">-</td></tr>
        <tr class="section"><td colspan="2">Makan malam (18.00-20.00)</td></tr>
        <tr><td class="label">Karbohidrat</td><td data-field="dinner_carb">-</td></tr>
        <tr><td class="label">Protein hewani</td><td data-field="dinner_animal_protein">-</td></tr>
        <tr><td class="label">Sayur</td><td data-field="dinner_vegetable">-</td></tr>
        <tr><td class="label">Lemak</td><td data-field="dinner_fat">-</td></tr>
    </table>
    <p class="note" id="m_note"></p>
</div>

@include('erm.slimming.partials.calc-js')
<script>
    (function () {
        const C = window.SlimmingCalc;
        const record = @json($record);
        const gender = @json($pasienGender);
        const firstVisitDate = @json($firstVisitDate);
        const target = @json($target);
        const profile = C.genderProfile(gender);
        const n = C.num;
        const d = C.formatDecimal;
        const $ = function (id) { return document.getElementById(id); };
        const text = function (id, value) { $(id).textContent = (value === null || value === undefined || value === '') ? '-' : value; };
        const withUnit = function (value, unit) { return value === null ? '-' : d(value) + unit; };

        const usia = n(record.usia);
        const tb = n(record.tb);
        const weight = C.recordWeight(record);
        const bmi = n(record.base_bmi);
        const bodyAge = n(record.base_body_age);
        const fat = n(record.base_fat);
        const subcut = n(record.subcutaneous_whole_body);
        const visceral = n(record.base_visceral_fat);
        const skeletal = n(record.skeletal_whole_body);

        // Halaman 1
        text('p_usia', usia !== null ? usia + ' Tahun' : null);
        text('p_tb', tb !== null ? d(tb) + ' cm' : null);
        text('p_weight', withUnit(weight, ' kg'));
        text('p_weight_normal', C.weightRange(tb));
        text('p_weight_int', C.weightInterpretation(weight, tb));
        text('p_bmi', withUnit(bmi, ''));
        text('p_bmi_int', C.bmiInterpretation(bmi));
        text('p_body_age', bodyAge !== null ? String(bodyAge) : null);
        text('p_body_age_normal', C.bodyAgeNormal(usia));
        text('p_body_age_int', C.bodyAgeInterpretation(bodyAge, usia));
        text('p_fat', withUnit(fat, '%'));
        text('p_fat_normal', profile.bodyFatNormal);
        text('p_fat_int', profile.bodyFatInterpretation(fat));
        text('p_subcut', withUnit(subcut, '%'));
        text('p_subcut_normal', profile.subcutaneousNormal);
        text('p_subcut_int', profile.subcutaneousInterpretation(subcut));
        text('p_visceral', withUnit(visceral, ''));
        text('p_visceral_int', C.visceralFatInterpretation(visceral));
        text('p_skeletal', withUnit(skeletal, '%'));
        text('p_skeletal_normal', profile.skeletalNormal);
        text('p_skeletal_int', profile.skeletalInterpretation(skeletal));

        [['arm', 'subcutaneous_arms', 'skeletal_arms', 'Arm'], ['trunk', 'subcutaneous_trunk', 'skeletal_trunk', 'Trunk'], ['leg', 'subcutaneous_legs', 'skeletal_legs', 'Legs']]
            .forEach(function (seg) {
                const fatValue = n(record[seg[1]]);
                const skValue = n(record[seg[2]]);
                text('p_fat_' + seg[0], seg[3] + ': ' + withUnit(fatValue, '%'));
                text('p_fat_' + seg[0] + '_int', C.segmentalFatInterpretation(fatValue, profile.segmentalFatThresholds[seg[0]]));
                text('p_sk_' + seg[0], seg[3] + ': ' + withUnit(skValue, '%'));
                text('p_sk_' + seg[0] + '_int', C.segmentalSkeletalInterpretation(skValue, profile.segmentalSkeletalThresholds[seg[0]]));
            });
        text('p_perut', 'Lingkar Perut: ' + withUnit(n(record.lingkar_perut), ' cm'));
        text('p_lengan_kiri', withUnit(n(record.lingkar_lengan_kiri), ' cm'));
        text('p_lengan_kanan', withUnit(n(record.lingkar_lengan_kanan), ' cm'));
        text('p_paha_kiri', withUnit(n(record.lingkar_paha_kiri), ' cm'));
        text('p_paha_kanan', withUnit(n(record.lingkar_paha_kanan), ' cm'));

        // Halaman 2
        const ideal = C.idealWeight(tb);
        const targetBb = target && target.bb !== null ? n(target.bb) : null;
        const toLose = weight !== null && (targetBb !== null ? targetBb : ideal) !== null ? weight - (targetBb !== null ? targetBb : ideal) : null;
        const kcal = C.effectiveKcal(record, gender);
        const diet = C.dietKcal(kcal.value);
        const goal = target && target.tanggal ? C.parseVisitDate(target.tanggal) : C.goalDate(firstVisitDate || record.visitation_date);

        text('m_usia', usia !== null ? usia + ' tahun' : null);
        text('m_first', C.formatVisitDate(firstVisitDate || record.visitation_date));
        text('m_weight', withUnit(weight, ' kg'));
        text('m_tb', tb !== null ? d(tb) + ' cm' : null);
        text('m_bmi', bmi !== null ? d(bmi) + ' kg/m2 (' + C.bmiInterpretation(bmi) + ')' : null);
        text('m_ideal', ideal !== null ? d(ideal) + ' kg' + (targetBb === null && toLose > 0 ? '  ~  turun: ' + d(toLose) + ' kg' : '') : null);
        if (targetBb !== null) {
            $('m_target_row').style.display = '';
            text('m_target', d(targetBb) + ' kg' + (toLose > 0 ? '  ~  turun: ' + d(toLose) + ' kg' : ''));
        }
        text('m_kcal', kcal.value !== null ? C.formatMealPlanNumber(kcal.value) + ' kkal/hari' + (kcal.source === 'harris-benedict' ? ' (rumus Harris-Benedict)' : '') : null);
        text('m_diet', diet !== null ? C.formatMealPlanNumber(diet) + ' kkal/hari' : null);
        text('m_goal', goal ? C.formatVisitDate(goal) : null);

        const plan = C.mealPlan(diet);
        document.querySelectorAll('#m_plan [data-field]').forEach(function (cell) {
            cell.innerHTML = plan ? plan[cell.getAttribute('data-field')] : '-';
        });
        text('m_note', plan
            ? 'Porsi dihitung dari kalori acuan ' + C.MEAL_PLAN_REFERENCE_KCAL + ' kkal, diskalakan ke saran diet pasien.'
            : 'Kebutuhan kalori belum tersedia, meal plan belum dapat dihitung.');
    })();
</script>
</body>
</html>
