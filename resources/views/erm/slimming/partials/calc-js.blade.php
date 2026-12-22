{{-- Slimming formulas shared by the Slimming page and Cetak BIA (window.SlimmingCalc).
     Mirrors the clinic's "Hitungan Kalori Slimming" sheet: Karada interpretations, BB ideal (BMI 22),
     Harris-Benedict as fallback for kcal, diet = kcal - 500, meal plan scaled to the 1061 kkal reference,
     goal = first visit + 5 months - 1 day, projection = (500 diet + 350 olahraga) / 7700 kg per day. --}}
<script>
    window.SlimmingCalc = (function () {
        const MEAL_PLAN_REFERENCE_KCAL = 1061;
        const DIET_DEFICIT_KCAL = 500;
        const EXERCISE_KCAL = 350;
        const KCAL_PER_KG = 7700;
        const PROJECTION_MONTHS = 5;
        const PROJECTION_DAYS_PER_MONTH = 31;

        function num(value) {
            if (value === null || value === undefined || value === '') {
                return null;
            }
            const n = parseFloat(value);
            return Number.isFinite(n) ? n : null;
        }

        function formatDecimal(value) {
            if (value === null || value === undefined || value === '' || Number.isNaN(Number(value))) {
                return '-';
            }

            return Number(value).toFixed(2).replace('.', ',');
        }

        function formatRange(min, max, unit) {
            return formatDecimal(min) + ' - ' + formatDecimal(max) + unit;
        }

        function formatMealPlanNumber(value) {
            if (value === null || value === undefined || value === '' || Number.isNaN(Number(value))) {
                return '-';
            }

            const number = Number(value);
            if (Number.isInteger(number)) {
                return String(number);
            }

            return number.toFixed(1).replace('.', ',');
        }

        function parseVisitDate(value) {
            if (!value || value === '-') {
                return null;
            }
            if (value instanceof Date) {
                return Number.isNaN(value.getTime()) ? null : value;
            }

            // "YYYY-MM-DD" (optionally with time) as a local date, not UTC midnight
            const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (match) {
                return new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
            }

            const parsedDate = new Date(value);
            return Number.isNaN(parsedDate.getTime()) ? null : parsedDate;
        }

        function formatVisitDate(value) {
            if (!value || value === '-') {
                return '-';
            }

            const parsedDate = parseVisitDate(value);
            if (!parsedDate) {
                return String(value);
            }

            return new Intl.DateTimeFormat('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            }).format(parsedDate);
        }

        function formatShortDate(date) {
            return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(date);
        }

        function addDays(date, days) {
            const result = new Date(date.getTime());
            result.setDate(result.getDate() + days);
            return result;
        }

        function addMonths(date, months) {
            if (!(date instanceof Date) || Number.isNaN(date.getTime())) {
                return null;
            }

            const result = new Date(date.getTime());
            result.setMonth(result.getMonth() + months);
            return result;
        }

        function isMale(gender) {
            return ['l', 'male', 'man', 'pria', 'laki-laki', 'lakilaki'].includes(String(gender || '').toLowerCase());
        }

        function idealWeight(heightCm) {
            if (heightCm === null || Number.isNaN(heightCm) || heightCm <= 0) {
                return null;
            }

            const heightMeter = heightCm / 100;
            return 22 * heightMeter * heightMeter;
        }

        function weightRange(heightCm) {
            if (heightCm === null || Number.isNaN(heightCm) || heightCm <= 0) {
                return '-';
            }

            const heightMeter = heightCm / 100;
            return formatRange(18.5 * heightMeter * heightMeter, 22.9 * heightMeter * heightMeter, ' kg');
        }

        function weightInterpretation(weight, heightCm) {
            if (weight === null || heightCm === null || Number.isNaN(heightCm) || heightCm <= 0) {
                return '-';
            }

            const heightMeter = heightCm / 100;
            const min = 18.5 * heightMeter * heightMeter;
            const max = 22.9 * heightMeter * heightMeter;

            if (weight < min) {
                return 'Kurang';
            }
            if (weight <= max) {
                return 'Normal';
            }
            return 'Overweight';
        }

        function bmiInterpretation(value) {
            if (value === null) {
                return '-';
            }
            if (value >= 30) {
                return 'Obes 2';
            }
            if (value >= 25) {
                return 'Obes 1';
            }
            if (value >= 23) {
                return 'Overweight';
            }
            if (value >= 18.5) {
                return 'Normal';
            }
            return 'Underweight';
        }

        // Sheet: body age at or below the patient's own age is good
        function bodyAgeInterpretation(value, usia) {
            if (value === null || usia === null || usia === undefined) {
                return '-';
            }
            return value <= usia ? 'Baik' : 'Buruk';
        }

        function bodyAgeNormal(usia) {
            return usia === null || usia === undefined ? '-' : '≤ ' + usia + ' Tahun';
        }

        function visceralFatInterpretation(value) {
            if (value === null) {
                return '-';
            }
            if (value <= 9) {
                return 'Ideal';
            }
            if (value <= 12) {
                return 'Borderline';
            }
            if (value <= 15) {
                return 'Tinggi';
            }
            return 'Sangat Tinggi';
        }

        function genderProfile(gender) {
            if (isMale(gender)) {
                return {
                    bodyFatNormal: '10-20%',
                    subcutaneousNormal: '10-22%',
                    skeletalNormal: '33-39%',
                    bodyFatInterpretation: function (value) {
                        if (value === null) { return '-'; }
                        if (value < 8) { return 'Rendah'; }
                        if (value <= 12) { return 'Atlet'; }
                        if (value <= 20) { return 'Normal'; }
                        if (value <= 25) { return 'Tinggi'; }
                        return 'Obesitas';
                    },
                    subcutaneousInterpretation: function (value) {
                        if (value === null) { return '-'; }
                        if (value < 10) { return 'Rendah'; }
                        if (value <= 22) { return 'Normal'; }
                        if (value <= 27) { return 'Tinggi'; }
                        return 'Obesitas';
                    },
                    skeletalInterpretation: function (value) {
                        if (value === null) { return '-'; }
                        if (value < 33) { return 'Rendah'; }
                        if (value <= 39) { return 'Normal'; }
                        return 'Sangat baik';
                    },
                    segmentalFatThresholds: {
                        arm: { normalMin: 12, overMin: 21 },
                        trunk: { normalMin: 12, overMin: 23 },
                        leg: { normalMin: 15, overMin: 26 }
                    },
                    segmentalSkeletalThresholds: {
                        arm: { normalMin: 34, veryGoodMin: 43 },
                        trunk: { normalMin: 30, veryGoodMin: 39 },
                        leg: { normalMin: 38, veryGoodMin: 47 }
                    }
                };
            }

            return {
                bodyFatNormal: '21-33%',
                subcutaneousNormal: '20-32%',
                skeletalNormal: '24-30%',
                bodyFatInterpretation: function (value) {
                    if (value === null) { return '-'; }
                    if (value < 18) { return 'Rendah'; }
                    if (value <= 20) { return 'Atlet'; }
                    if (value <= 33) { return 'Normal'; }
                    if (value <= 39) { return 'Tinggi'; }
                    return 'Obesitas';
                },
                subcutaneousInterpretation: function (value) {
                    if (value === null) { return '-'; }
                    if (value < 20) { return 'Rendah'; }
                    if (value <= 32) { return 'Normal'; }
                    if (value <= 38) { return 'Tinggi'; }
                    return 'Obesitas';
                },
                skeletalInterpretation: function (value) {
                    if (value === null) { return '-'; }
                    if (value < 24) { return 'Rendah'; }
                    if (value <= 30) { return 'Normal'; }
                    return 'Baik';
                },
                segmentalFatThresholds: {
                    arm: { normalMin: 22, overMin: 33 },
                    trunk: { normalMin: 20, overMin: 31 },
                    leg: { normalMin: 25, overMin: 36 }
                },
                segmentalSkeletalThresholds: {
                    arm: { normalMin: 26, veryGoodMin: 35 },
                    trunk: { normalMin: 22, veryGoodMin: 31 },
                    leg: { normalMin: 30, veryGoodMin: 39 }
                }
            };
        }

        function segmentalFatInterpretation(value, thresholds) {
            if (value === null || !thresholds) {
                return '-';
            }
            if (value < thresholds.normalMin) {
                return 'Rendah';
            }
            if (value < thresholds.overMin) {
                return 'Normal';
            }
            return 'Over';
        }

        function segmentalSkeletalInterpretation(value, thresholds) {
            if (value === null || !thresholds) {
                return '-';
            }
            if (value < thresholds.normalMin) {
                return 'Rendah';
            }
            if (value < thresholds.veryGoodMin) {
                return 'Normal';
            }
            return 'Sangat Baik';
        }

        // Sheet "Rumus Kalori" (Harris-Benedict)
        function harrisBenedict(gender, weightKg, heightCm, usia) {
            if (weightKg === null || heightCm === null || usia === null || weightKg <= 0 || heightCm <= 0) {
                return null;
            }
            if (isMale(gender)) {
                return 66.5 + (13.75 * weightKg) + (5.003 * heightCm) - (6.75 * usia);
            }
            return 655.1 + (9.563 * weightKg) + (1.850 * heightCm) - (4.676 * usia);
        }

        function recordWeight(record) {
            if (!record) {
                return null;
            }
            const base = num(record.base_weight);
            return base !== null ? base : num(record.bb);
        }

        // Kcal from the Karada; without it the Harris-Benedict estimate
        function effectiveKcal(record, gender) {
            if (!record) {
                return { value: null, source: null };
            }
            const karada = num(record.base_kcal);
            if (karada !== null && karada > 0) {
                return { value: karada, source: 'karada' };
            }
            const estimate = harrisBenedict(gender, recordWeight(record), num(record.tb), num(record.usia));
            return estimate !== null
                ? { value: Math.round(estimate), source: 'harris-benedict' }
                : { value: null, source: null };
        }

        function dietKcal(kcal) {
            return kcal !== null && Number.isFinite(kcal) ? Math.max(kcal - DIET_DEFICIT_KCAL, 0) : null;
        }

        function goalDate(firstVisitDate) {
            const date = parseVisitDate(firstVisitDate);
            return date ? addDays(addMonths(date, PROJECTION_MONTHS), -1) : null;
        }

        function mealPlanOr(items) {
            return items.filter(Boolean).join(' <span class="slimming-mealplan-option-atau">ATAU</span> ');
        }

        // Sheet "Rumuss Meal Plan": every portion of the 1061 kkal reference scaled by diet / reference
        function mealPlan(dietKcalValue) {
            if (dietKcalValue === null || Number.isNaN(dietKcalValue) || dietKcalValue <= 0) {
                return null;
            }

            const scale = dietKcalValue / MEAL_PLAN_REFERENCE_KCAL;
            const eggWhites = Math.max(1, Math.round(3 * scale));
            const riceTablespoons = Math.max(1, Math.round(4 * scale));
            const shiratakiTablespoons = Math.max(1, Math.round(6 * scale));
            const potatoGrams = Math.max(1, Math.round(105 * scale));
            const animalProteinGrams = Math.max(10, Math.round(100 * scale));
            const leanBeefGrams = Math.max(10, Math.round(85 * scale));
            const tofuGrams = Math.max(10, Math.round(55 * scale));
            const tempeGrams = Math.max(10, Math.round(50 * scale));
            const f = formatMealPlanNumber;

            const animalProtein = mealPlanOr([
                'Ayam tanpa kulit ' + f(animalProteinGrams) + ' gram',
                'Ikan ' + f(animalProteinGrams) + ' gram',
                'Daging sapi rendah lemak ' + f(leanBeefGrams) + ' gram'
            ]);

            return {
                scale: scale,
                breakfast_protein: f(eggWhites) + ' putih telur',
                breakfast_vegetable: '1 mangkok (100 gram)',
                breakfast_fat: '1 sdm olive oil',
                breakfast_fruit: '1 porsi',
                snack_morning: '1 porsi',
                lunch_carb: mealPlanOr([
                    'Nasi putih ' + f(riceTablespoons) + ' sdm',
                    'Nasi merah ' + f(riceTablespoons) + ' sdm',
                    'Kentang dengan kulit 1 biji sedang (' + f(potatoGrams) + ' gram)',
                    'Nasi shirataki ' + f(shiratakiTablespoons) + ' sdm'
                ]),
                lunch_animal_protein: animalProtein,
                lunch_plant_protein: mealPlanOr([
                    '1 biji besar tahu (' + f(tofuGrams) + ' gram)',
                    '1 potong sedang tempe (' + f(tempeGrams) + ' gram)'
                ]),
                lunch_vegetable: '1 mangkok (100 gram)',
                lunch_fat: '1 sdm olive oil',
                snack_afternoon: '1 porsi',
                dinner_carb: mealPlanOr([
                    'Nasi putih ' + f(riceTablespoons) + ' sdm',
                    'Nasi merah ' + f(riceTablespoons) + ' sdm',
                    'Nasi shirataki ' + f(shiratakiTablespoons) + ' sdm'
                ]),
                dinner_animal_protein: animalProtein,
                dinner_vegetable: '1 mangkok (100 gram)',
                dinner_fat: '1 sdm olive oil'
            };
        }

        // Sheet "Proyeksi Progress": day 1 = the day after the measurement, at the measured weight,
        // then -(diet deficit + olahraga) / 7700 kg every day; 5 blocks ("Bulan") of 31 days
        function projection(startDate, startWeight) {
            const date = parseVisitDate(startDate);
            if (!date || startWeight === null || !Number.isFinite(startWeight) || startWeight <= 0) {
                return null;
            }

            const dailyLoss = (DIET_DEFICIT_KCAL + EXERCISE_KCAL) / KCAL_PER_KG;
            const months = [];
            for (let m = 0; m < PROJECTION_MONTHS; m++) {
                const days = [];
                for (let d = 0; d < PROJECTION_DAYS_PER_MONTH; d++) {
                    const index = m * PROJECTION_DAYS_PER_MONTH + d;
                    days.push({
                        index: index,
                        date: addDays(date, index + 1),
                        weight: Math.max(startWeight - index * dailyLoss, 0)
                    });
                }
                months.push(days);
            }

            return {
                dailyLoss: dailyLoss,
                monthlyLoss: dailyLoss * PROJECTION_DAYS_PER_MONTH,
                months: months,
                weightAt: function (when) {
                    const target = parseVisitDate(when);
                    if (!target) {
                        return null;
                    }
                    const index = Math.round((target - date) / 86400000) - 1;
                    if (index < 0) {
                        return startWeight;
                    }
                    return Math.max(startWeight - index * dailyLoss, 0);
                }
            };
        }

        return {
            MEAL_PLAN_REFERENCE_KCAL: MEAL_PLAN_REFERENCE_KCAL,
            DIET_DEFICIT_KCAL: DIET_DEFICIT_KCAL,
            EXERCISE_KCAL: EXERCISE_KCAL,
            KCAL_PER_KG: KCAL_PER_KG,
            num: num,
            formatDecimal: formatDecimal,
            formatRange: formatRange,
            formatMealPlanNumber: formatMealPlanNumber,
            parseVisitDate: parseVisitDate,
            formatVisitDate: formatVisitDate,
            formatShortDate: formatShortDate,
            addDays: addDays,
            addMonths: addMonths,
            isMale: isMale,
            idealWeight: idealWeight,
            weightRange: weightRange,
            weightInterpretation: weightInterpretation,
            bmiInterpretation: bmiInterpretation,
            bodyAgeInterpretation: bodyAgeInterpretation,
            bodyAgeNormal: bodyAgeNormal,
            visceralFatInterpretation: visceralFatInterpretation,
            genderProfile: genderProfile,
            segmentalFatInterpretation: segmentalFatInterpretation,
            segmentalSkeletalInterpretation: segmentalSkeletalInterpretation,
            harrisBenedict: harrisBenedict,
            recordWeight: recordWeight,
            effectiveKcal: effectiveKcal,
            dietKcal: dietKcal,
            goalDate: goalDate,
            mealPlan: mealPlan,
            projection: projection
        };
    })();
</script>
