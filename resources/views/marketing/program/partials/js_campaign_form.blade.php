    // ================= Campaign form page: one page (Info · Rencana kontribusi · Biaya umum). Event / promo / konten are added on the campaign page. =================
    var PROG = null, CAMP = null;

    function biayaRow(b) {
        b = b || { kategori: 'ads', nama: '', qty: 1, harga: '' };
        var opts = Object.keys(KATEGORI_KEB).map(function (c) { return '<option value="' + c + '"' + (c === b.kategori ? ' selected' : '') + '>' + esc(KATEGORI_KEB[c]) + '</option>'; }).join('');
        return '<tr class="cf-brow"><td><select class="form-control form-control-sm cf-b-kat" aria-label="Kategori">' + opts + '</select></td>'
            + '<td><input type="text" class="form-control form-control-sm cf-b-nama" maxlength="150" placeholder="Nama biaya" aria-label="Nama biaya" value="' + esc(b.nama || '') + '"></td>'
            + '<td><input type="number" class="form-control form-control-sm cf-b-qty" min="0" step="any" aria-label="Jumlah" value="' + esc(b.qty) + '"></td>'
            + '<td><input ' + MONEY + ' class="form-control form-control-sm cf-b-harga pk-money" placeholder="Rp" aria-label="Harga satuan" value="' + esc(moneyText(b.harga)) + '"></td>'
            + '<td class="num cf-b-sub">Rp 0</td>'
            + '<td><button type="button" class="btn btn-sm btn-light cf-del" aria-label="Hapus biaya"><i class="fas fa-times"></i></button></td></tr>';
    }
    function addBiaya(b) { var $r = $(biayaRow(b)); $('#cfBiaya').append($r); pkS2($r); return $r; }
    function total() {
        var t = 0;
        $('#cfBiaya .cf-brow').each(function () {
            var sub = (parseFloat($(this).find('.cf-b-qty').val()) || 0) * (parseFloat($(this).find('.cf-b-harga').val()) || 0);
            t += sub; $(this).find('.cf-b-sub').text(rp(Math.round(sub)));
        });
        $('#cfTotal').text(rp(Math.round(t)));
        $('#cfBiaya').closest('.table-responsive').toggle($('#cfBiaya .cf-brow').length > 0);
    }
    function filled($r) { return $.trim($r.find('.cf-b-nama').val()) !== '' || $r.find('.cf-b-harga').val() !== ''; }
    $('#cfAddBiaya').on('click', function () { addBiaya(); total(); $('#cfBiaya .cf-b-nama').last().trigger('focus'); });
    $('#cfBiaya').on('input change', 'input, select', total);
    $('#cfForm').on('click', '.cf-del', function () { $(this).closest('tr').remove(); total(); });

    // one row per program target that can be shared out (a percentage can't); others = plan of the other campaigns
    function kontribusiRows() {
        var own = {};
        ((CAMP && CAMP.kontribusi) || []).forEach(function (k) { own[k.key] = k.target; });
        var rows = (PROG.coverage || []).filter(function (t) { return t.target_besar !== null && PERSEN.indexOf(t.metrik) === -1; });
        $('#cfKontribusi').html(rows.map(function (t) {
            var mine = own[t.key] || 0, lain = Math.max(0, (t.dari_campaign || 0) - (CAMP && CAMP.aktif ? mine : 0));
            var uang = t.satuan === 'Rp';
            return '<tr class="cf-krow" data-metrik="' + esc(t.metrik) + '" data-label="' + esc(t.label || '') + '"><td>' + esc(t.nama) + '</td>'
                + '<td class="num">' + fmtVal(t.target_besar, t.satuan) + '</td><td class="num">' + (lain ? fmtVal(lain, t.satuan) : '–') + '</td>'
                + '<td><input ' + (uang ? MONEY : 'type="number" min="0" step="any"') + ' class="form-control form-control-sm cf-k-target' + (uang ? ' pk-money' : '') + '" placeholder="' + esc(t.satuan || '0') + '" aria-label="Kontribusi ' + esc(t.nama) + '" value="' + esc(uang ? moneyText(mine || '') : mine || '') + '"></td></tr>';
        }).join(''));
        $('#cfKontribusiSec').toggleClass('d-none', !rows.length);
        // optional: open only when this campaign already has a plan
        var has = ((CAMP && CAMP.kontribusi) || []).length > 0;
        $('#cfKontribusi').closest('.table-responsive').toggle(has); $('#cfAddKontribusi').toggle(!has);
    }

    $('#cfAddKontribusi').on('click', function () { $(this).hide(); $('#cfKontribusi').closest('.table-responsive').show(); $('#cfKontribusi input').first().trigger('focus'); });

    // every problem at once, each with its own field
    function validate() {
        var errs = [], add = function ($f, msg) { errs.push({ $f: $f, msg: msg }); };
        if (!$.trim($('#cfNama').val())) add($('#cfNama'), 'Isi nama campaign.');
        var s = $('#cfMulai').val(), e = $('#cfSelesai').val();
        if (!s) add($('#cfMulai'), 'Isi tanggal mulai.');
        if (!e) add($('#cfSelesai'), 'Isi tanggal selesai.');
        else if (s && e < s) add($('#cfSelesai'), 'Tidak boleh sebelum tanggal mulai.');
        if (s && e && (s < PROG.start || e > PROG.end)) add($(s < PROG.start ? '#cfMulai' : '#cfSelesai'), 'Harus di dalam periode program (' + rangeText(PROG.start, PROG.end) + ').');
        $('#cfBiaya .cf-brow').each(function () {
            var $r = $(this);
            if (!filled($r)) return;
            if (!$.trim($r.find('.cf-b-nama').val())) add($r.find('.cf-b-nama'), 'Isi nama biaya.');
            if ($r.find('.cf-b-harga').val() === '') add($r.find('.cf-b-harga'), 'Isi harga satuan.');
        });
        var f = $('#cfProposal')[0].files[0];
        if (f && f.size > 20 * 1024 * 1024) add($('#cfProposal'), 'Proposal lebih dari 20 MB.');
        return errs;
    }
    function fieldOf(name, i, sub) {
        var one = { nama: '#cfNama', deskripsi: '#cfDesk', tanggal_mulai: '#cfMulai', tanggal_selesai: '#cfSelesai' }[name];
        if (one) return $(one);
        if (name === 'kontribusi' && i !== undefined) return $('#cfKontribusi .cf-krow').eq(i).find('.cf-k-target');
        if (name === 'biaya' && i !== undefined) return $('#cfBiaya .cf-brow').filter(function () { return filled($(this)); }).eq(i).find(sub === 'kategori' ? '.cf-b-kat' : '.cf-b-' + sub);
        return null;
    }
    function payload() {
        var d = {
            nama: $.trim($('#cfNama').val()), deskripsi: $('#cfDesk').val(), tanggal_mulai: $('#cfMulai').val(), tanggal_selesai: $('#cfSelesai').val(), pic_id: $('#cfPic').val(),
            // every row is sent, also the empty ones: an empty list would not reach the server and nothing could be cleared
            kontribusi: $('#cfKontribusi .cf-krow').map(function () {
                return { metrik: $(this).data('metrik'), label: String($(this).data('label')), target: $(this).find('.cf-k-target').val() };
            }).get(),
            biaya: $('#cfBiaya .cf-brow').filter(function () { return filled($(this)); }).map(function () {
                var $r = $(this);
                return { kategori: $r.find('.cf-b-kat').val(), nama: $.trim($r.find('.cf-b-nama').val()), qty: $r.find('.cf-b-qty').val() || 1, harga: $r.find('.cf-b-harga').val() };
            }).get()
        };
        if (CAMPAIGN_ID) d._method = 'PUT';
        return d;
    }
    $('#cfForm').on('submit', function (ev) {
        ev.preventDefault();
        if (formErrors('#cfForm', validate())) return;
        formBusy('#cfForm', true);
        $.post(cgUrl(PROGRAM_ID, CAMPAIGN_ID), payload())
            .done(function (r) {
                var url = cgUrl(PROGRAM_ID, CAMPAIGN_ID || r.id), file = $('#cfProposal')[0].files[0];
                var finish = function (reapprove, warn) {
                    var go = function () { window.location.href = url + (CAMPAIGN_ID ? '' : '?tambah=1'); };
                    W.toast(reapprove ? 'Campaign disimpan — menunggu approval ulang Manager'
                        : CAMPAIGN_ID ? 'Campaign diperbarui' : (r.perlu_acc_sendiri ? 'Campaign dibuat (Draft) — tambahkan isinya lalu ajukan' : 'Campaign dibuat — tambahkan event, promo & konten'));
                    if (warn) Swal.fire('Campaign tersimpan, proposal gagal', warn, 'warning').then(go); else setTimeout(go, 400);
                };
                if (!file) { finish(r.reapprove); return; }
                uploadProposal(url, file)
                    .done(function (u) { finish(r.reapprove || u.reapprove); })
                    .fail(function (xhr) { finish(r.reapprove, W.errorMessage(xhr, 'Gagal mengunggah proposal')); });
            })
            .fail(function (xhr) {
                formBusy('#cfForm', false);
                var errs = serverErrors(xhr, fieldOf);
                if (errs) formErrors('#cfForm', errs);
                else Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menyimpan campaign'), 'error');
            });
    });

    // ---------- load program (+ campaign when editing)
    function fill() {
        var p = PROG;
        $('#cfCrumbProgram').text(p.nama);
        // dates only inside the program period; the end can't go before the start
        var pick = function (el) {
            return flatpickr(el, {
                locale: (flatpickr.l10ns && flatpickr.l10ns.id) || 'default', disableMobile: true,
                dateFormat: 'Y-m-d', altInput: true, altFormat: 'j M Y', altInputClass: 'form-control pk-date-alt',
                minDate: p.start, maxDate: p.end
            });
        };
        var fpS = pick('#cfMulai'), fpE = pick('#cfSelesai');
        fpS.config.onChange.push(function () {
            var s = $('#cfMulai').val();
            fpE.set('minDate', s || p.start);
            if (s && $('#cfSelesai').val() < s) fpE.setDate(s, true);
        });
        $('#cfPeriodeHint').html('Periode program: ' + esc(rangeText(p.start, p.end)));
        if (CAMP) {
            var c = CAMP;
            $('#cfTitle').text('Edit campaign'); $('#cfCrumbCampaign').text(c.nama);
            document.title = 'Edit ' + c.nama + ' – Program Kerja';
            $('#cfReapprove').toggleClass('d-none', !(c.perlu_acc_sendiri && (c.status === 'disetujui' || c.status === 'berjalan')));
            $('#cfNama').val(c.nama); fpS.setDate(c.start, true); fpE.setDate(c.end, true); $('#cfPic').val(c.pic_id || ''); $('#cfDesk').val(c.deskripsi || '');
            (c.biaya_umum || []).forEach(function (b) { addBiaya(b); });
            $('#cfProposalNow').text(c.proposal ? 'Sekarang: ' + c.proposal.nama + ' — pilih file baru untuk mengganti' : '');
        } else {
            var s = moment.max(moment(p.start), moment().startOf('day'));
            if (s.isAfter(moment(p.end))) s = moment(p.start);
            fpS.setDate(s.format('YYYY-MM-DD'), true);
            fpE.setDate(moment.min(s.clone().add(1, 'month'), moment(p.end)).format('YYYY-MM-DD'), true);
        }
        kontribusiRows();
        total();
        pkS2('#cfForm [data-sec=info]');
        formBusy('#cfForm', false);
        $('#cfNama').trigger('focus');
    }
    formBusy('#cfForm', true);
    $.when($.getJSON(BASE + '/' + PROGRAM_ID), CAMPAIGN_ID ? $.getJSON(cgUrl(PROGRAM_ID, CAMPAIGN_ID)) : null).done(function (pr, cr) {
        PROG = pr[0] || pr; CAMP = cr ? (cr[0] || cr) : null;
        var back = CAMP ? cgUrl(PROGRAM_ID, CAMPAIGN_ID) : BASE + '/' + PROGRAM_ID + '?tab=campaign';
        if ((CAMP && !CAMP.editable) || (!CAMP && !PROG.can_add_campaign)) {
            Swal.fire('Tidak bisa diubah', CAMP ? 'Campaign ini tidak bisa diubah lagi.' : 'Program ini sudah selesai atau batal.', 'info').then(function () { window.location.href = back; });
            return;
        }
        if (CAMP) CAMP.aktif = (PROG.campaigns || []).some(function (x) { return x.id === CAMP.id && x.aktif; });
        fill();
    }).fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Data tidak bisa dimuat.'), 'error'); });
    // chosen proposal file name next to the button
    $('#cfProposal').on('change', function () {
        var file = this.files[0];
        $('#cfProposalName').text(file ? file.name + ' · ' + (file.size / 1024 / 1024).toFixed(1) + ' MB' : 'PDF / Word / Excel / PowerPoint, maks 20 MB');
    });
