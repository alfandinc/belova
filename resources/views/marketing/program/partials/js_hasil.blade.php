    // ---------- three small windows instead of one "Isi hasil": Catat capaian · Catat biaya terpakai · Tulis evaluasi
    // each posts only its own part, so saving one never clears the others
    var HS = null;
    function hsInput(cls, id, val, label, unit) {
        return '<label class="pk-hs-row"><span>' + label + '</span><span class="pk-hs-in"><input ' + (unit === 'Rp' ? MONEY : 'type="number" min="0" step="any"') + ' class="form-control form-control-sm ' + cls + (unit === 'Rp' ? ' pk-money' : '') + '" data-id="' + id + '" value="' + esc(unit === 'Rp' ? moneyText(val) : val === null || val === undefined ? '' : val) + '">' + (unit ? '<small>' + esc(unit) + '</small>' : '') + '</span></label>';
    }
    function openHs(opt) {
        HS = opt;
        $('#hsTitle').text(opt.title);
        $('#hsBody').html(opt.body);
        $('#hsSave').text(opt.saveText || 'Simpan');
        $('#hsForm').modal('show');
    }
    // rows: hsInput('hs-real', …) of the manual targets
    function openCapaian(title, rows, url, after) {
        openHs({ title: title, url: url, after: after, done: 'Capaian disimpan',
            body: '<p class="pk-hs-hint">Hanya target yang <b>diisi manual</b>. Target lain dihitung otomatis oleh sistem.</p>' + (rows.join('') || '<p class="wf-muted">Tidak ada target manual.</p>'),
            collect: function () { var d = { realisasi: {} }; $('#hsBody .hs-real').each(function () { d.realisasi[$(this).data('id')] = $(this).val(); }); return d; } });
    }
    // rows: hsInput('hs-used', …) of the budget lines
    function openTerpakai(title, rows, url, after) {
        openHs({ title: title, url: url, after: after, done: 'Biaya terpakai disimpan',
            body: '<p class="pk-hs-hint">Isi uang yang benar-benar keluar untuk tiap baris anggaran. Kosongkan kalau belum ada.</p>' + (rows.join('') || '<p class="wf-muted">Belum ada baris anggaran.</p>'),
            collect: function () { var d = { terpakai: {} }; $('#hsBody .hs-used').each(function () { d.terpakai[$(this).data('id')] = $(this).val(); }); return d; } });
    }
    // The figures are saved with the evaluasi by the server; only the team's own note is typed.
    // closingUrl: posts the "selesai" transition (note required); ikut = campaigns that are closed along with the program
    function openEvaluasi(title, catatan, ringkasan, url, after, closingUrl, ikut) {
        ikut = ikut || [];
        openHs({ title: title, url: closingUrl || url, after: after, done: closingUrl ? 'Selesai, evaluasi tersimpan' : 'Evaluasi disimpan',
            saveText: closingUrl ? 'Selesaikan' : 'Simpan evaluasi',
            body: (ringkasan ? '<div class="pk-hs-sum"><div class="pk-hs-sum-h"><b>Ringkasan</b><small>' + (closingUrl ? 'ikut tersimpan otomatis' : 'dihitung otomatis') + '</small></div><pre>' + esc(ringkasan) + '</pre></div>' : '')
                + (ikut.length ? '<div class="pk-hs-ikut"><b>' + ikut.length + ' campaign belum selesai</b><ul>' + ikut.map(function (c) {
                    return '<li>' + esc(c.nama) + ' <small>' + esc(STATUS[c.status] || c.status) + ', akan ' + (c.jadi === 'selesai' ? 'diselesaikan' : 'dibatalkan karena belum berjalan') + '</small></li>';
                }).join('') + '</ul><label class="pk-check"><input type="checkbox" id="hsIkut"> Tutup campaign ini bersama program</label></div>' : '')
                + '<label for="hsEval" class="mb-1">Catatan evaluasi <span class="text-danger">*</span></label>'
                + '<textarea id="hsEval" class="form-control" rows="6" maxlength="9000" placeholder="Apa yang berhasil, apa yang tidak, dan saran untuk berikutnya">' + esc(catatan || '') + '</textarea>'
                + '<div class="pk-ferr" id="hsErr" role="alert" hidden></div>',
            collect: function () {
                var v = $.trim($('#hsEval').val()), fail = function (m, $f) { $('#hsErr').text(m).prop('hidden', false); $f.trigger('focus'); return false; };
                if (ikut.length && !$('#hsIkut').prop('checked')) return fail('Centang untuk menutup campaign di atas, atau selesaikan campaign itu dulu.', $('#hsIkut'));
                if (!v) return fail('Tulis catatan evaluasi dulu.', $('#hsEval'));
                return closingUrl ? { notes: v, campaign_ikut: ikut.length ? 1 : 0 } : { evaluasi: v };
            } });
    }
    $('#hsBody').on('input change', '#hsEval, #hsIkut', function () { $('#hsErr').prop('hidden', true); });
    // evaluasi on the program / campaign page: saved figures in a quiet box, then the note
    function evaluasiBlock(d, canHasil, cls, noun) {
        var b = d.evaluasi_bagian || {};
        return '<div class="pk-sec-title"><h6><i class="fas fa-clipboard-check"></i>Evaluasi</h6>' + (canHasil && d.evaluasi ? '<button type="button" class="btn btn-sm btn-light ' + cls + '">Ubah evaluasi</button>' : '') + '</div>'
            + (d.evaluasi ? '<div class="pk-eval">' + (b.ringkasan ? '<pre class="pk-eval-sum">' + esc(b.ringkasan) + '</pre>' : '') + '<p>' + esc(b.catatan) + '</p></div>'
                : '<div class="pk-eval-empty"><span>Belum ada evaluasi.' + (d.status === 'selesai' ? '' : ' Ditulis saat ' + noun + ' diselesaikan.') + '</span>' + (canHasil && d.status !== 'disetujui' ? '<button type="button" class="btn btn-sm btn-outline-secondary ' + cls + '"><i class="fas fa-pen mr-1"></i>Tulis evaluasi</button>' : '') + '</div>');
    }
    // rows of Catat biaya terpakai under a small heading
    function hsGroup(title, rows) { return rows.length ? ['<div class="pk-hs-group">' + esc(title) + '</div>'].concat(rows) : []; }
    $('#hsSave').on('click', function () {
        var payload = HS.collect();
        if (payload === false) return;
        var $b = $(this).prop('disabled', true);
        $.post(HS.url, payload)
            .done(function () { $('#hsForm').modal('hide'); W.toast(HS.done); if (HS.after) HS.after(); })
            .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menyimpan'), 'error'); })
            .always(function () { $b.prop('disabled', false); });
    });

    // ---------- shared header + KPI pieces of the program and campaign pages
    // two lines: label with its bar, then the figure with its note (bar only when there is something to show)
    // money an event / promo / campaign brought in; ± = partly estimated (invoices from before promos were recorded)
    function omsetText(h) { return (h.perkiraan ? '<span title="Sebagian perkiraan: invoice lama belum mencatat promo yang dipakai">±</span> ' : '') + rp(h.omset); }
    // "3,2×": omset against the money spent
    function kaliBiaya(c) { return c.hasil && c.realisasi_biaya > 0 ? (Math.round(c.hasil.omset / c.realisasi_biaya * 10) / 10).toLocaleString('id-ID') + '×' : ''; }
    function kpi(label, value, sub, bar, bad) {
        return '<div class="pk-kpi"><div class="pk-kpi-l"><span>' + label + '</span>' + (bar || '') + '</div>'
            + '<div class="pk-kpi-b"><span class="pk-kpi-v' + (bad ? ' is-bad' : '') + '">' + value + '</span>' + (sub ? '<span class="pk-kpi-s">' + sub + '</span>' : '') + '</div></div>';
    }
    function budgetKpis(anggaran, spent, subAnggaran) {
        var pct = spent !== null && anggaran > 0 ? Math.round(spent / anggaran * 100) : null, over = spent !== null && spent > anggaran;
        return kpi('Anggaran', rpShort(anggaran), subAnggaran)
            + kpi('Terpakai', spent !== null ? rpShort(spent) : 'Rp 0',
                spent === null ? 'belum ada yang dicatat' : over ? 'lebih ' + rpShort(spent - anggaran) : pct + '%, sisa ' + rpShort(anggaran - spent),
                spent === null ? '' : barHtml(pct || 0, over ? 'var(--wf-danger)' : 'var(--wf-muted)'), over);
    }
    function destroyTables(scope) {
        $(scope).find('table.dataTable').each(function () { if ($.fn.DataTable.isDataTable(this)) $(this).DataTable().destroy(); });
    }
