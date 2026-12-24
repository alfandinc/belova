    // ================= Program form page: one page (Info · Tujuan & Target / KPI · Biaya umum) =================
    var SUMBER = @json($sumberPasien), KATEGORI_UNIT = @json($kategoriUnit), LAYANAN_LAMA = @json($layananLama), KPI_TUJUAN = @json($kpiTujuan), KPI_INFO = @json($kpiInfo);
    var P = null; // the program being edited (null = new)

    // ---------- unit bisnis: click a logo
    $('#pfUnits').html(BRANDS.map(function (b) {
        return '<button type="button" class="pk-unit-opt" role="radio" aria-checked="false" data-v="' + esc(b.value) + '" title="' + esc(b.label) + '" aria-label="' + esc(b.label) + '">' + unitLogo(b.value) + '<span>' + esc(b.label) + '</span></button>';
    }).join(''));
    function setUnit(v) {
        $('#pfBrand').val(v || ''); $('#pfUnits').toggleClass('has-on', !!v);
        $('#pfUnits .pk-unit-opt').each(function () { var on = $(this).data('v') === v; $(this).toggleClass('is-on', on).attr('aria-checked', on ? 'true' : 'false'); });
        lockTargets();
    }
    // Tujuan & Target / KPI waits for the unit: the KPI choices (layanan) depend on it
    function lockTargets() {
        var off = !$('#pfBrand').val(), $sec = $('#pfForm [data-sec=targets]');
        $sec.toggleClass('pk-locked', off).find('input, select, button').prop('disabled', off);
        $sec.find('select').trigger('change.select2');
        $('#pfTargetsLock').toggle(off);
    }
    $('#pfUnits').on('click', '.pk-unit-opt', function () {
        setUnit($(this).data('v'));
        fieldFixed($('#pfBrand'));
        // the omset KPI offers only the item categories of the chosen unit
        $('#pfTargets .pf-trow').each(function () {
            var $r = $(this), v = splitKpi($r.find('.pf-t-metrik').val());
            $r.find('.pf-t-metrik').html(kpiOptions($r.find('.pf-t-tujuan').val(), v.m, v.kat)).trigger('change.select2');
            syncTargetRow($r);
        });
    });

    // ---------- KPI rows: tujuan first, then a KPI that measures it. The program's tujuan = the tujuan of its rows.
    // Omset is offered straight per item category of the invoice ("omset_klinik:vaksin"); plain "omset_klinik" = every item.
    function splitKpi(v) { v = String(v || ''); var i = v.indexOf(':'); return i === -1 ? { m: v, kat: '' } : { m: v.slice(0, i), kat: v.slice(i + 1) }; }
    function omsetLabel(kat) {
        var list = KATEGORI_UNIT[$('#pfBrand').val()] || {};
        if (!kat) return 'Omset semua item';
        if (list[kat]) return 'Omset ' + list[kat];
        return LAYANAN_LAMA[kat] ? 'Omset layanan ' + LAYANAN_LAMA[kat] + ' (lama)' : 'Omset ' + kat;
    }
    function kpiLabel(k) { return k === 'lainnya' ? 'KPI lain (tulis sendiri)' : METRIK[k].label; }
    function tujuanOf(metrik) {
        // omset belongs to Penjualan first, though every tujuan may use it
        var hit = ['penjualan', 'akuisisi', 'retensi', 'awareness'].filter(function (t) { return metrik !== 'lainnya' && (KPI_TUJUAN[t] || []).indexOf(metrik) !== -1; });
        return hit[0] || null;
    }
    function kpiOptions(tujuan, sel, selKat) {
        var keys = (KPI_TUJUAN[tujuan] || ['lainnya']).slice();
        if (sel && keys.indexOf(sel) === -1 && METRIK[sel]) keys.unshift(sel); // an older KPI keeps showing on edit
        var opt = function (v, label, on) { return '<option value="' + esc(v) + '"' + (on ? ' selected' : '') + '>' + esc(label) + '</option>'; };
        return keys.map(function (k) {
            if (k !== 'omset_klinik') return opt(k, kpiLabel(k), k === sel);
            var kats = [''].concat(Object.keys(KATEGORI_UNIT[$('#pfBrand').val()] || {}));
            if (sel === k && selKat && kats.indexOf(selKat) === -1) kats.push(selKat); // an older layanan row
            return kats.map(function (c) { return opt(c ? k + ':' + c : k, omsetLabel(c), sel === k && (selKat || '') === c); }).join('');
        }).join('');
    }
    function targetRow(t) {
        t = t || {};
        var tujuan = t.tujuan || tujuanOf(t.metrik) || ($('#pfTargets .pf-t-tujuan').last().val() || 'akuisisi');
        var metrik = t.metrik || KPI_TUJUAN[tujuan][0];
        var tj = Object.keys(TUJUAN).map(function (k) { return '<option value="' + k + '"' + (k === tujuan ? ' selected' : '') + '>' + esc(TUJUAN[k]) + '</option>'; }).join('');
        var src = Object.keys(SUMBER).map(function (k) { return '<option value="' + k + '"' + (metrik === 'pasien_baru_sumber' && t.label === k ? ' selected' : '') + '>' + esc(SUMBER[k]) + '</option>'; }).join('');
        var $r = $('<tr class="pf-trow">'
            + '<td><select class="form-control form-control-sm pf-t-tujuan" aria-label="Tujuan">' + tj + '</select></td>'
            + '<td><select class="form-control form-control-sm pf-t-metrik" aria-label="KPI">' + kpiOptions(tujuan, metrik, metrik === 'omset_klinik' ? (t.label || '') : '') + '</select>'
            + '<input type="text" class="form-control form-control-sm mt-1 pf-t-label" maxlength="100" placeholder="Nama KPI, mis. Kerja sama korporat" aria-label="Nama KPI" value="' + esc(metrik === 'lainnya' ? (t.label || '') : '') + '">'
            + '<select class="form-control form-control-sm mt-1 pf-t-src" aria-label="Sumber pasien"><option value="">— pilih sumber pasien —</option>' + src + '</select>'
            + '<small class="pf-t-info"></small></td>'
            + '<td><input type="number" class="form-control form-control-sm pf-t-target" min="0" step="any" placeholder="mis. 500" aria-label="Angka target" value="' + esc(t.target === undefined || t.target === null ? '' : t.target) + '"></td>'
            + '<td><input type="text" class="form-control form-control-sm pf-t-satuan" maxlength="20" placeholder="satuan" aria-label="Satuan" value="' + esc(t.satuan || '') + '"></td>'
            + '<td><button type="button" class="btn btn-sm btn-light pf-del" aria-label="Hapus KPI"><i class="fas fa-times"></i></button></td></tr>');
        $r.find('.pf-t-satuan').data('auto', !t.satuan);
        return $r;
    }
    function syncTargetRow($r) {
        var m = splitKpi($r.find('.pf-t-metrik').val()).m;
        $r.find('.pf-t-label').toggle(m === 'lainnya');
        showSel($r.find('.pf-t-src'), m === 'pasien_baru_sumber');
        $r.find('.pf-t-info').text(KPI_INFO[m] || (METRIK[m].otomatis ? 'Otomatis' : 'Manual · capaian dicatat tim'));
        var $s = $r.find('.pf-t-satuan');
        if (!$s.val() || $s.data('auto')) $s.val(METRIK[m].satuan || '').data('auto', true);
        setMoney($r.find('.pf-t-target'), $.trim($s.val()).toLowerCase() === 'rp');
    }
    function targetName($r) {
        var v = splitKpi($r.find('.pf-t-metrik').val()), m = v.m;
        if (m === 'lainnya') return $.trim($r.find('.pf-t-label').val()) || 'KPI lain';
        if (m === 'pasien_baru_sumber') return 'Pasien baru dari ' + (SUMBER[$r.find('.pf-t-src').val()] || '…');
        if (m === 'omset_klinik') return omsetLabel(v.kat);
        return METRIK[m].label;
    }
    function addTarget(t) { var $r = targetRow(t); $('#pfTargets').append($r); pkS2($r); syncTargetRow($r); return $r; }
    function addKeb(k) { var $r = $(kebRow(k)); $('#pfKeb').append($r); pkS2($r); return $r; }
    function tujuanSelected() {
        var used = $('#pfTargets .pf-t-tujuan').map(function () { return this.value; }).get();
        return Object.keys(TUJUAN).filter(function (k) { return used.indexOf(k) !== -1; });
    }
    $('#pfAddTarget').on('click', function () { addTarget(); $('#pfTargets .pf-t-target').last().trigger('focus'); });
    $('#pfTargets').on('change', '.pf-t-tujuan', function () {
        var $r = $(this).closest('tr'), $m = $r.find('.pf-t-metrik');
        $m.html(kpiOptions(this.value, null)).trigger('change.select2'); $r.find('.pf-t-satuan').data('auto', true); syncTargetRow($r);
    });
    $('#pfTargets').on('change', '.pf-t-metrik', function () { var $r = $(this).closest('tr'); $r.find('.pf-t-satuan').data('auto', true); syncTargetRow($r); });
    $('#pfTargets').on('input', '.pf-t-satuan', function () { $(this).data('auto', false); });

    // ---------- biaya umum rows: subtotal = jumlah × harga
    function kebRow(k) {
        k = k || { kategori: 'ads', nama: '', qty: 1, satuan: '', harga: '', catatan: '' };
        var opts = Object.keys(KATEGORI_KEB).map(function (c) { return '<option value="' + c + '"' + (c === k.kategori ? ' selected' : '') + '>' + esc(KATEGORI_KEB[c]) + '</option>'; }).join('');
        return '<tr class="pf-krow">'
            + '<td><select class="form-control form-control-sm pf-k-kat" aria-label="Kategori">' + opts + '</select></td>'
            + '<td><input type="text" class="form-control form-control-sm pf-k-nama" maxlength="150" placeholder="mis. Retainer agency" aria-label="Nama kebutuhan" value="' + esc(k.nama || '') + '"></td>'
            + '<td><input type="number" class="form-control form-control-sm pf-k-qty" min="0" step="any" aria-label="Jumlah" value="' + esc(k.qty) + '"></td>'
            + '<td><input type="text" class="form-control form-control-sm pf-k-sat" maxlength="20" placeholder="bulan" aria-label="Satuan" value="' + esc(k.satuan || '') + '"></td>'
            + '<td><input ' + MONEY + ' class="form-control form-control-sm pf-k-harga pk-money" placeholder="Rp" aria-label="Harga satuan" value="' + esc(moneyText(k.harga)) + '"></td>'
            + '<td class="num pf-k-sub">Rp 0</td>'
            + '<td><input type="hidden" class="pf-k-cat" value="' + esc(k.catatan || '') + '"><button type="button" class="btn btn-sm btn-light pf-del" aria-label="Hapus biaya"><i class="fas fa-times"></i></button></td></tr>';
    }
    function kebFilled($r) { return $.trim($r.find('.pf-k-nama').val()) !== '' || $r.find('.pf-k-harga').val() !== ''; }
    function kebTotal() {
        var total = 0;
        $('#pfKeb .pf-krow').each(function () {
            var sub = (parseFloat($(this).find('.pf-k-qty').val()) || 0) * (parseFloat($(this).find('.pf-k-harga').val()) || 0);
            total += sub; $(this).find('.pf-k-sub').text(rp(Math.round(sub)));
        });
        $('#pfKebTotal').text(rp(Math.round(total)));
        $('#pfKeb').closest('.table-responsive').toggle($('#pfKeb .pf-krow').length > 0);
        return Math.round(total);
    }
    $('#pfAddKeb').on('click', function () { addKeb(); kebTotal(); $('#pfKeb .pf-k-nama').last().trigger('focus'); });
    $("#pfKeb").on("input change", "input, select", function () { kebTotal(); });
    $("#pfForm").on("click", ".pf-del", function () { $(this).closest("tr").remove(); kebTotal(); });

    // ---------- checks on Simpan
    // every problem at once, each with its own field
    function validate() {
        var errs = [], add = function ($f, msg) { errs.push({ $f: $f, msg: msg }); };
        if (!$('#pfBrand').val()) add($('#pfUnits'), 'Pilih unit bisnis.');
        if (!$.trim($('#pfNama').val())) add($('#pfNama'), 'Isi nama program.');
        if ($('#pfSelesai').val() < $('#pfMulai').val()) add($('#pfSelesai'), 'Bulan selesai tidak boleh sebelum bulan mulai.');
        var $rows = $('#pfTargets .pf-trow');
        if (!$rows.length) add(null, 'Tambahkan minimal satu KPI.');
        // the KPI rows are locked until a unit is chosen
        if ($('#pfBrand').val()) $rows.each(function () {
            var $r = $(this), m = splitKpi($r.find('.pf-t-metrik').val()).m;
            if (m === 'lainnya' && !$.trim($r.find('.pf-t-label').val())) add($r.find('.pf-t-label'), 'Beri nama KPI ini.');
            if (m === 'pasien_baru_sumber' && !$r.find('.pf-t-src').val()) add($r.find('.pf-t-src'), 'Pilih sumber pasien.');
            if (!(parseFloat($r.find('.pf-t-target').val()) > 0)) add($r.find('.pf-t-target'), 'Isi angka target.');
        });
        $('#pfKeb .pf-krow').each(function () {
            var $r = $(this);
            if (!kebFilled($r)) return;
            if (!$.trim($r.find('.pf-k-nama').val())) add($r.find('.pf-k-nama'), 'Isi nama biaya.');
            if ($r.find('.pf-k-harga').val() === '') add($r.find('.pf-k-harga'), 'Isi harga satuan.');
        });
        return errs;
    }
    function fieldOf(name, i, sub) {
        var one = { nama: '#pfNama', brand: '#pfUnits', bulan_mulai: '#pfMulai', bulan_selesai: '#pfSelesai', plafon_anggaran: '#pfPlafon' }[name];
        if (one) return $(one);
        if (name === 'targets' && i !== undefined) { var $t = $('#pfTargets .pf-trow').eq(i); return sub === 'label' ? $t.find(splitKpi($t.find('.pf-t-metrik').val()).m === 'pasien_baru_sumber' ? '.pf-t-src' : '.pf-t-label') : $t.find('.pf-t-' + sub); }
        if (name === 'kebutuhan' && i !== undefined) return $('#pfKeb .pf-krow').filter(function () { return kebFilled($(this)); }).eq(i).find({ kategori: '.pf-k-kat', satuan: '.pf-k-sat' }[sub] || '.pf-k-' + sub);
        return null;
    }

    function payload() {
        var data = {
            nama: $.trim($('#pfNama').val()), brand: $('#pfBrand').val(), tujuan: tujuanSelected(),
            bulan_mulai: $('#pfMulai').val(), bulan_selesai: $('#pfSelesai').val(), plafon_anggaran: $('#pfPlafon').val(), pic_id: $('#pfPic').val(),
            targets: $('#pfTargets .pf-trow').map(function () {
                var $r = $(this), v = splitKpi($r.find('.pf-t-metrik').val()), m = v.m;
                return { metrik: m, label: m === 'pasien_baru_sumber' ? $r.find('.pf-t-src').val() : (m === 'lainnya' ? $r.find('.pf-t-label').val() : (m === 'omset_klinik' ? v.kat : '')),
                    target: $r.find('.pf-t-target').val(), satuan: $r.find('.pf-t-satuan').val(), tujuan: $r.find('.pf-t-tujuan').val() };
            }).get(),
            kebutuhan: $('#pfKeb .pf-krow').filter(function () { return kebFilled($(this)); }).map(function () {
                var $r = $(this);
                return { kategori: $r.find('.pf-k-kat').val(), nama: $.trim($r.find('.pf-k-nama').val()), qty: $r.find('.pf-k-qty').val(),
                    satuan: $r.find('.pf-k-sat').val(), harga: $r.find('.pf-k-harga').val(), catatan: $r.find('.pf-k-cat').val() };
            }).get()
        };
        if (PROGRAM_ID) data._method = 'PUT';
        return data;
    }
    $('#pfForm').on('submit', function (e) {
        e.preventDefault();
        if (formErrors('#pfForm', validate())) return;
        formBusy('#pfForm', true);
        $.post(PROGRAM_ID ? BASE + '/' + PROGRAM_ID : BASE, payload())
            .done(function (r) {
                var pid = PROGRAM_ID || r.id, reapprove = r.reapprove;
                W.toast(reapprove ? 'Disimpan — menunggu approval ulang Manager' : (PROGRAM_ID ? 'Program diperbarui' : 'Program dibuat (Draft) — tambahkan campaign'));
                setTimeout(function () { window.location.href = BASE + '/' + pid + (PROGRAM_ID ? '' : '?tab=campaign&baru=1'); }, 400);
            })
            .fail(function (xhr) {
                formBusy('#pfForm', false);
                var errs = serverErrors(xhr, fieldOf);
                if (errs) formErrors('#pfForm', errs);
                else Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menyimpan'), 'error');
            });
    });

    // ---------- fill
    // periode: whole months, start and end picked on a month calendar; the inputs keep "YYYY-MM", shown as "Januari 2027"
    var monthPick = function (el) {
        return flatpickr(el, {
            locale: (flatpickr.l10ns && flatpickr.l10ns.id) || 'default', disableMobile: true,
            plugins: [new monthSelectPlugin({ shorthand: true, dateFormat: 'Y-m', altFormat: 'F Y' })],
            altInput: true, altInputClass: 'form-control pk-month-alt'
        });
    };
    var fpMulai = monthPick('#pfMulai'), fpSelesai = monthPick('#pfSelesai');
    // the end month moves along when the start goes past it
    fpMulai.config.onChange.push(function () {
        if ($('#pfSelesai').val() < $('#pfMulai').val()) fpSelesai.setDate(moment($('#pfMulai').val() + '-01').toDate(), true);
    });
    function monthOptions(start, end) { fpMulai.setDate(moment(start + '-01').toDate(), true); fpSelesai.setDate(moment(end + '-01').toDate(), true); }
    function fill(p) {
        P = p;
        if (p) {
            $('#pfTitle').text('Edit program'); $('#pfCrumbName').text(p.nama);
            document.title = 'Edit ' + p.nama + ' – Program Kerja';
            $('#pfReapprove').toggleClass('d-none', !(p.status === 'disetujui' || p.status === 'berjalan'));
            $('#pfNama').val(p.nama); setUnit(p.brand); $('#pfPic').val(p.pic_id || '');
            monthOptions(p.bulan_mulai, p.bulan_selesai); $('#pfPlafon').val(p.plafon === null ? '' : p.plafon);
            (p.target_rows || []).forEach(function (t) {
                if (!t.tujuan) t = $.extend({}, t, { tujuan: tujuanOf(t.metrik) || (p.tujuan || [])[0] || 'lainnya' });
                addTarget(t);
            });
            (p.kebutuhan || []).forEach(function (k) { addKeb(k); });
        } else {
            var d = /^\d{4}-\d{2}-\d{2}$/.test(q.get('tanggal') || '') ? q.get('tanggal') : null;
            var y = d ? moment(d).year() : moment().year();
            monthOptions(y + '-01', y + '-12');
        }
        if (!$('#pfTargets .pf-trow').length) addTarget();
        pkS2('#pfForm [data-sec=info]');
        lockTargets();
        kebTotal();
    }
    if (PROGRAM_ID) {
        formBusy('#pfForm', true);
        $.getJSON(BASE + '/' + PROGRAM_ID).done(function (p) {
            if (!p.editable) { Swal.fire('Tidak bisa diubah', 'Program ' + (STATUS[p.status] || p.status).toLowerCase() + ' tidak bisa diubah lagi.', 'info').then(function () { window.location.href = BASE + '/' + PROGRAM_ID; }); return; }
            fill(p); formBusy('#pfForm', false);
        }).fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Program tidak bisa dimuat.'), 'error'); });
    } else {
        fill(null);
    }
    $('#pfNama').trigger('focus');
