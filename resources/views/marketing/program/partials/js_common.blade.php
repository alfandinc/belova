    var W = window.MkWf, esc = W.esc;
    var CAN_MANAGE = @json($canManage), CAN_APPROVE = @json($canApprove);
    var BRANDS = @json($brands), STATUS = @json($status), METRIK = @json($metrik), ACTION_LABELS = @json($actionLabels);
    var BASE = @json(url('/marketing/program'));
    var LEVEL = @json($levelMetrik), PERSEN = @json($persenMetrik), TUJUAN = @json($tujuan), KATEGORI_KEB = @json($kategoriKebutuhan);
    var TYPE_LABEL = { event: 'Event', promo: 'Promo', konten: 'Konten', live: 'Live' }, TYPE_ICON = { event: 'fas fa-flag', promo: 'fas fa-percent', konten: 'fas fa-photo-video', live: 'fas fa-video' };
    function cgUrl(pid, cid) { return BASE + '/' + pid + '/campaign' + (cid ? '/' + cid : ''); }
    function isPersen(m) { return PERSEN.indexOf(m) !== -1; }
    var STATUS_COLOR = W.KERJA_COLOR, STATUS_ICON = W.KERJA_ICON;
    var ACTION_BTN = {
        ajukan: ['Ajukan ke Manager', 'btn-primary', 'fas fa-paper-plane'],
        setujui: ['Setujui', 'btn-primary', 'fas fa-check'],
        tolak: ['Tolak', 'btn-outline-danger', 'fas fa-times'],
        mulai: ['Mulai program', 'btn-primary', 'fas fa-play'],
        selesai: ['Selesaikan', 'btn-primary', 'fas fa-flag-checkered'],
        batal: ['Batalkan', 'btn-outline-secondary', 'fas fa-ban']
    };
    var ACTION_DONE = { ajukan: 'Diajukan ke Manager', setujui: 'Disetujui', tolak: 'Ditolak', mulai: 'Dimulai', selesai: 'Diselesaikan', batal: 'Dibatalkan' };
    // Tolak before Setujui: the main action is always the last one
    function sortActions(list) { var o = ['tolak']; return (list || []).slice().sort(function (a, b) { return o.indexOf(b.action) - o.indexOf(a.action); }); }

    // ---------- money fields: shown as 1.000.000 while typing, .val() gives and takes the plain number (1000000)
    function moneyText(v) {
        if (v === '' || v === null || v === undefined) return '';
        var p = String(v).split('.'), dec = (p[1] || '').replace(/0+$/, '').slice(0, 2);
        return p[0].replace(/\D/g, '').replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.') + (dec ? ',' + dec : '');
    }
    function moneyRaw(t) { return String(t || '').replace(/[^\d,]/g, '').replace(',', '.').replace(/,/g, '').replace(/\.$/, ''); }
    $.valHooks.text = {
        get: function (el) { return el.classList.contains('pk-money') ? moneyRaw(el.value) : undefined; },
        set: function (el, v) { if (el.classList.contains('pk-money')) { el.value = moneyText(v); return true; } }
    };
    $(document).on('input', '.pk-money', function () {
        var after = this.value.slice(this.selectionStart).replace(/[^\d,]/g, '').length, p = this.value.replace(/[^\d,]/g, '').split(',');
        var text = moneyText(p[0]) + (p.length > 1 ? ',' + p.slice(1).join('').slice(0, 2) : '');
        this.value = text;
        var at = text.length;
        while (after > 0 && at > 0) { at--; if (/[\d,]/.test(text.charAt(at))) after--; }
        this.setSelectionRange(at, at);
    });
    // a field that holds money only for some choices (target in Rp)
    function setMoney($i, on) {
        if ($i.hasClass('pk-money') === on) return;
        var v = $i.val();
        $i.attr({ type: on ? 'text' : 'number', inputmode: on ? 'decimal' : null }).toggleClass('pk-money', on).val(v);
    }
    var MONEY = 'type="text" inputmode="decimal"'; // attributes of a money field, together with class pk-money

    var BRAND = {};
    BRANDS.forEach(function (b) { BRAND[b.value] = b; });

    function hexA(hex, a) {
        var h = String(hex || '#64748b').replace('#', '');
        var n = parseInt(h.length === 3 ? h.replace(/(.)/g, '$1$1') : h, 16);
        return 'rgba(' + ((n >> 16) & 255) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',' + a + ')';
    }
    function brandColor(v) { return (BRAND[v] || {}).color || '#64748b'; }
    // the unit's clinic logo (Klinik Setting), else its initials on the unit colour
    function unitLogo(v, sm) {
        return W.unitLogo(BRAND[v] || { color: brandColor(v) }, v, sm);
    }
    var TYPE_CLASS = { event: 't-event', promo: 't-promo', konten: 't-konten' };
    function typeIcon(t) { return '<span class="pk-type-ic ' + (TYPE_CLASS[t] || '') + '" title="' + esc(TYPE_LABEL[t] || t) + '"><i class="' + (TYPE_ICON[t] || 'fas fa-circle') + '" aria-hidden="true"></i></span>'; }
    // DataTables defaults for this module (Indonesian, no paging chrome)
    var DT_LANG = { search: '', searchPlaceholder: 'Cari…', zeroRecords: 'Tidak ada yang cocok.', emptyTable: 'Belum ada data.', info: '', infoEmpty: '', infoFiltered: '' };
    // ---------- form errors: all of them at once, each under its own field, gone as soon as that field is changed
    // errs: [{ $f: field (or null), msg }]
    function fieldBox($f) { // the visible part of a field: select2 box, flatpickr's own input
        if ($f.hasClass('select2-hidden-accessible')) return $f.next('.select2-container');
        var fp = $f[0]._flatpickr;
        return fp && fp.altInput ? $(fp.altInput) : $f;
    }
    function formErrors(form, errs) {
        var $f = $(form), $bar = $f.find('.pk-step-error'), first = null;
        $f.find('.pk-ferr').remove();
        $f.find('.is-bad-field').removeClass('is-bad-field');
        if (!errs.length) { $bar.prop('hidden', true).text(''); return false; }
        var loose = [];
        errs.forEach(function (e) {
            if (!e.$f || !e.$f.length) { loose.push(e.msg); return; }
            var $b = fieldBox(e.$f.first()).addClass('is-bad-field');
            $b.closest('.form-group, td').append('<small class="pk-ferr" role="alert">' + esc(e.msg) + '</small>');
            first = first || $b;
        });
        $bar.data('loose', loose.length).text(loose.length ? loose.join(' ') : errs.length === 1 ? errs[0].msg : errs.length + ' isian perlu diperbaiki, lihat tanda merah.')
            .prop('hidden', !loose.length && $f.find('.pk-errform').length > 0); // a small window: the message at the field is enough
        (first || $bar)[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        return true;
    }
    $(document).on('input change', '.pk-oneform :input, .pk-errform :input', function () { fieldFixed($(this)); });
    function fieldFixed($i) {
        var $form = $i.closest('.pk-oneform, .pk-errform'), $at = $i.closest('.form-group, td');
        if (!$at.find('.pk-ferr').length) return;
        $at.find('.pk-ferr').remove(); $at.find('.is-bad-field').removeClass('is-bad-field');
        var left = $form.find('.pk-ferr').length, $bar = $form.find('.pk-step-error');
        if ($bar.data('loose')) return;
        if (left) $bar.text(left === 1 ? $form.find('.pk-ferr').text() : left + ' isian perlu diperbaiki, lihat tanda merah.'); else $bar.prop('hidden', true).text('');
    }
    // 422 of the server → the same list; find(name, index, sub) gives the field of "targets.1.target" etc.
    function serverErrors(xhr, find) {
        var e = xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors;
        return e ? Object.keys(e).map(function (k) { var p = k.split('.'); return { $f: find(p[0], p[1], p[2]) || null, msg: [].concat(e[k])[0] }; }) : null;
    }
    function formBusy(form, on) { $(form).find("[type=submit]").prop("disabled", on).toggleClass("is-loading", on); }
    // select2 on every plain select inside root (always with a search box); showSel hides a select with its select2 box
    function pkS2(root) {
        $(root).find("select.form-control").not(".select2-hidden-accessible").each(function () {
            var $s = $(this), modal = $s.closest(".modal");
            $s.select2({ width: "100%", minimumResultsForSearch: 0, dropdownParent: modal.length ? modal : $(document.body) });
        });
    }
    function showSel($s, on) { $s.toggle(on); $s.next(".select2-container").toggle(on); }
    // "dari plafon Rp X" (red when the budget passes it); empty without a plafon
    function plafonText(p) {
        if (p.plafon === null || p.plafon === undefined) return "";
        return p.anggaran > p.plafon ? '<span class="pk-over">melewati plafon ' + rpShort(p.plafon) + '</span>' : 'dari plafon ' + rpShort(p.plafon);
    }
    function unitTag(v) { return '<span class="pg-unit" style="background:' + hexA(brandColor(v), .18) + '">' + esc((BRAND[v] || {}).label || v) + '</span>'; }
    function statusPill(s) { return '<span class="wf-pill st-' + (STATUS_COLOR[s] || 'gray') + '">' + esc(STATUS[s] || s) + '</span>'; }
    function num(v) { return v === null || v === undefined ? '–' : Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 }); }
    function rp(v) { return v === null || v === undefined || v === '' ? '–' : 'Rp ' + Number(v).toLocaleString('id-ID'); }
    function fmtD(d) { var m = moment(d); return m.date() + ' ' + W.BULAN[m.month()] + ' ' + m.year(); }
    // mark (0-100, optional): thin line on the bar for how much of the period has passed
    function barHtml(p, color, mark) {
        var w = p === null || p === undefined ? 0 : Math.min(p, 100);
        var bar = '<div class="pg-bar"><span style="width:' + w + '%;background:' + (color || '#64748b') + '"></span></div>';
        return mark === null || mark === undefined ? bar : '<div class="pg-bar-mark">' + bar + '<i style="left:' + mark + '%"></i></div>';
    }

    var HASIL_ST = ['disetujui', 'berjalan', 'selesai'];
    // achievement of a program is shown only while it runs (from its start date) and once it is finished
    function showCapaian(p) { return p.capaian !== null && ['berjalan', 'selesai'].indexOf(p.status) !== -1 && moment().isSameOrAfter(p.start, 'day'); }
    // % of the period that has passed, for a running program (null otherwise)
    function waktuLewat(p) { return p.status === 'berjalan' ? Math.round(pct(moment().startOf('day'), p.start, moment(p.end).add(1, 'day'))) : null; }
    function daysText(p) {
        if (['selesai', 'batal', 'ditolak'].indexOf(p.status) !== -1) return '';
        var today = moment().startOf('day'), s = moment(p.start), e = moment(p.end);
        if (today.isBefore(s)) return 'mulai ' + s.diff(today, 'days') + ' hari lagi';
        if (today.isAfter(e)) return 'periode sudah lewat';
        return 'sisa ' + e.diff(today, 'days') + ' hari';
    }
    var q = new URLSearchParams(window.location.search);
    function detailUrl(id, cid) { return BASE + '/' + id + (cid ? '?campaign=' + cid : ''); }
    // proposal file of a campaign (url = the campaign URL)
    function uploadProposal(campaignUrl, file) {
        var fd = new FormData();
        fd.append('proposal', file);
        return $.ajax({ url: campaignUrl + '/proposal', type: 'POST', data: fd, processData: false, contentType: false });
    }
    // short money for summaries (tables keep the full number)
    function rpShort(v) {
        if (v === null || v === undefined || v === '') return '–';
        var a = Math.abs(v), f = function (x) { return x.toLocaleString('id-ID', { maximumFractionDigits: 1 }); };
        if (a >= 1e9) return 'Rp ' + f(v / 1e9) + ' M';
        if (a >= 1e6) return 'Rp ' + f(v / 1e6) + ' jt';
        return rp(v);
    }
    // status as a coloured dot + word, not a filled pill
    function statusDot(s) { var c = STATUS_COLOR[s] || 'gray'; return '<span class="pk-st" style="--c:var(--st-' + c + '-fg);--cb:var(--st-' + c + '-bg)">' + esc(STATUS[s] || s) + '</span>'; }
    // page header of a program / campaign: name with its status, then one quiet line of facts (html, empty ones left out)
    function headTitle(brand, nama, status, facts) {
        return '<div class="pk-title">' + unitLogo(brand) + '<div class="pk-head-text"><div class="pk-h1"><h1>' + esc(nama) + '</h1>' + statusDot(status) + '</div>'
            + '<div class="pk-meta">' + facts.filter(Boolean).map(function (f) { return '<span>' + f + '</span>'; }).join('') + '</div></div></div>';
    }
    function rangeText(s, e) {
        var a = moment(s), b = moment(e);
        if (a.isSame(b, 'day')) return fmtD(e);
        if (a.isSame(b, 'month')) return a.date() + ' – ' + fmtD(e);
        return a.year() === b.year() ? a.date() + ' ' + W.BULAN[a.month()] + ' – ' + fmtD(e) : fmtD(s) + ' – ' + fmtD(e);
    }
    // a period drawn on an axis (from..to): the shared visual of the list and the program page
    function pct(d, from, to) { var t = moment(to).diff(moment(from), 'days') || 1; return Math.max(0, Math.min(100, moment(d).diff(moment(from), 'days') / t * 100)); }
    function periodBar(s, e, from, to, color, faded) {
        var l = pct(s, from, to), r = pct(moment(e).add(1, 'day'), from, to);
        return '<div class="pk-track"><span class="' + (faded ? 'is-faded' : '') + '" style="left:' + l + '%;width:' + Math.max(r - l, 1.2) + '%;--c:' + esc(color) + '"></span></div>';
    }
    function todayLine(from, to) {
        var t = moment().startOf('day');
        return t.isBefore(from) || t.isAfter(to) ? '' : '<span class="pk-today" style="left:' + pct(t, from, to) + '%" title="Hari ini"></span>';
    }
    function monthAxis(from, to) {
        var m = moment(from).startOf('month'), end = moment(to), out = '', n = end.diff(m, 'months') + 1, step = n > 14 ? 2 : 1;
        for (var i = 0; m.isSameOrBefore(end); i++, m.add(1, 'month')) {
            if (i % step) continue;
            var l = pct(moment.max(m.clone(), moment(from)), from, to);
            out += '<span style="left:' + l + '%">' + W.BULAN[m.month()] + '</span>';
        }
        return '<div class="pk-axis">' + out + '</div>';
    }
    // a target value in its own unit: money short, percent with %, counts with their unit
    function fmtVal(v, satuan) {
        if (v === null || v === undefined || v === '') return '–';
        if (satuan === 'Rp') return rpShort(v);
        if (satuan === '%') return num(v) + '%';
        return num(v) + (satuan ? ' ' + esc(satuan) : '');
    }

    // "2 event · 1 promo" of a campaign or program
    function typeCounts(n) {
        if (!n || !(n.event || n.promo || n.konten || n.live)) return '<span class="wf-muted">belum ada item</span>';
        return '<span class="pk-types">' + ['event', 'promo', 'konten', 'live'].filter(function (t) { return n && n[t]; }).map(function (t) {
            return '<span title="' + TYPE_LABEL[t] + '"><i class="' + TYPE_ICON[t] + '" aria-hidden="true"></i><b>' + n[t] + '</b> ' + TYPE_LABEL[t].toLowerCase() + '</span>';
        }).join('') + '</span>';
    }

    var stackTable = W.stackTable;
