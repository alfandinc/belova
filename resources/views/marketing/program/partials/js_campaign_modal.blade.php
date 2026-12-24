    // ---------- + Campaign in a small window (program page, Campaign tab): name, period, PIC. Saved without leaving the page.
    // p = its program, or null to pick one from pilihan; done(saved { id, start, end, … }, program)
    var CQ_FP = null, CQ_P = null, cqDone = null;
    function openCampaign(p, done, pilihan) {
        cqDone = done;
        formErrors('#cqForm', []); formBusy('#cqForm', false);
        $('#cqNama, #cqDesk').val('');
        pkS2('#cqForm');
        if (pilihan) {
            var units = [];
            pilihan.forEach(function (x) { if (units.indexOf(x.brand) === -1) units.push(x.brand); });
            $('#cqProgram').html('<option value="">' + (pilihan.length ? 'Pilih program' : 'Belum ada program yang masih terbuka') + '</option>' + units.map(function (u) {
                return '<optgroup label="' + esc((BRAND[u] || {}).label || u) + '">' + pilihan.filter(function (x) { return x.brand === u; }).map(function (x) { return '<option value="' + x.id + '">' + esc(x.nama) + '</option>'; }).join('') + '</optgroup>';
            }).join('')).off('change.cq').on('change.cq', function () { var id = Number(this.value); setCampaignProgram(pilihan.filter(function (x) { return x.id === id; })[0] || null); });
            if (pilihan.length === 1) p = pilihan[0];
            $('#cqProgram').val(p ? p.id : '').trigger('change.select2');
        }
        setCampaignProgram(p);
        $('#cqModal').modal('show');
    }
    // dates only inside the program period; the end follows the start
    function setCampaignProgram(p) {
        CQ_P = p;
        $('#cqTitle').html('Tambah Campaign' + (p ? '<small>Program: ' + esc(p.nama) + ' (' + esc(rangeText(p.start, p.end)) + ')</small>' : ''));
        $('#cqFull').attr('href', p ? cgUrl(p.id) + '/baru' : '#').toggle(!!p);
        $('#cqPic').val((p && p.pic_id) || '').trigger('change.select2');
        if (CQ_FP) CQ_FP.forEach(function (f) { f.destroy(); });
        $('#cqMulai, #cqSelesai').val('').prop('disabled', !p).attr('placeholder', p ? '' : 'Pilih program dulu');
        CQ_FP = null;
        if (!p) return;
        CQ_FP = ['#cqMulai', '#cqSelesai'].map(function (el) {
            return flatpickr(el, { locale: (flatpickr.l10ns && flatpickr.l10ns.id) || 'default', disableMobile: true, dateFormat: 'Y-m-d', altInput: true, altFormat: 'j M Y', altInputClass: 'form-control pk-date-alt', minDate: p.start, maxDate: p.end });
        });
        CQ_FP[0].config.onChange.push(function (d, v) {
            CQ_FP[1].set('minDate', v || p.start);
            if (v && $('#cqSelesai').val() < v) CQ_FP[1].setDate(v, true);
        });
        var s = moment.max(moment(p.start), moment().startOf('day'));
        if (s.isAfter(moment(p.end))) s = moment(p.start);
        CQ_FP[0].setDate(s.format('YYYY-MM-DD'), true);
        CQ_FP[1].setDate(moment.min(s.clone().add(1, 'month'), moment(p.end)).format('YYYY-MM-DD'), true);
    }
    $('#cqModal').on('shown.bs.modal', function () { if (CQ_P) $('#cqNama').trigger('focus'); });
    $('#cqForm').on('submit', function (e) {
        e.preventDefault();
        var p = CQ_P, errs = [];
        var d = { nama: $.trim($('#cqNama').val()), tanggal_mulai: $('#cqMulai').val(), tanggal_selesai: $('#cqSelesai').val(), pic_id: $('#cqPic').val(), deskripsi: $('#cqDesk').val() };
        if (!p) errs.push({ $f: $('#cqProgram'), msg: 'Pilih programnya.' });
        if (!d.nama) errs.push({ $f: $('#cqNama'), msg: 'Isi nama campaign.' });
        if (p && !d.tanggal_mulai) errs.push({ $f: $('#cqMulai'), msg: 'Isi tanggal mulai.' });
        if (p && !d.tanggal_selesai) errs.push({ $f: $('#cqSelesai'), msg: 'Isi tanggal selesai.' });
        if (formErrors('#cqForm', errs)) return;
        formBusy('#cqForm', true);
        $.post(cgUrl(p.id), d).done(function (r) {
            $('#cqModal').modal('hide');
            cqDone($.extend({ start: d.tanggal_mulai, end: d.tanggal_selesai }, r), p);
        }).fail(function (xhr) {
            formErrors('#cqForm', serverErrors(xhr, function (n) { return { nama: $('#cqNama'), tanggal_mulai: $('#cqMulai'), tanggal_selesai: $('#cqSelesai'), deskripsi: $('#cqDesk') }[n]; })
                || [{ $f: null, msg: W.errorMessage(xhr, 'Gagal menyimpan campaign') }]);
        }).always(function () { formBusy('#cqForm', false); });
    });
