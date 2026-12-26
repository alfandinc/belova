    // ================= campaign page =================
    // built like the program page: header · figures · tabs Isi (event / promo / konten / live + evaluasi), Biaya (every cost line), Info
    var PROG = null, CAMP = null;
    var CD_TABS = [['isi', 'Event, promo, konten & live', 'fas fa-list-ul'], ['biaya', 'Biaya', 'fas fa-wallet'], ['info', 'Info', 'fas fa-info-circle']];
    var cdTab = ['isi', 'biaya', 'info'].indexOf(q.get('tab')) !== -1 ? q.get('tab') : 'isi', cdReview = false;

    function load() {
        $.when($.getJSON(BASE + '/' + PROGRAM_ID), $.getJSON(cgUrl(PROGRAM_ID, CAMPAIGN_ID))).done(function (pr, cr) {
            PROG = pr[0]; CAMP = cr[0];
            render();
        }).fail(function (xhr) { $('#cdRoot').html('<div class="pk-empty"><p>' + esc(W.errorMessage(xhr, 'Campaign tidak bisa dimuat.')) + '</p></div>'); });
    }

    function actionButtons(c) {
        var left = '', right = '';
        if (CAN_MANAGE && ['draft', 'ditolak', 'batal'].indexOf(c.status) !== -1) left += '<button type="button" class="btn btn-outline-danger" id="cdDelete">Hapus</button>';
        (c.actions || []).forEach(function (a) { if (a.action === 'batal' && c.status !== 'draft') left += '<button type="button" class="btn btn-outline-danger cd-act" data-action="batal" data-note="' + (a.note || '') + '">Batalkan</button>'; });
        if (left) left += '<span class="pk-act-sep" aria-hidden="true"></span>';
        if (CAN_MANAGE && (c.salin_ke || []).length) right += '<button type="button" class="btn btn-light" id="cdSalin"><i class="far fa-copy mr-1"></i>Salin</button>';
        if (c.editable) right += '<a class="btn btn-light" href="' + esc(cgUrl(PROGRAM_ID, c.id) + '/edit') + '"><i class="fas fa-pen mr-1"></i>Edit</a>';
        sortActions(c.actions).forEach(function (a) {
            if (a.action === 'batal') return;
            var b = ACTION_BTN[a.action];
            right += '<button type="button" class="btn ' + (a.action === 'tolak' ? 'btn-outline-danger' : 'btn-primary') + ' cd-act" data-action="' + a.action + '" data-note="' + (a.note || '') + '"><i class="' + b[2] + ' mr-1"></i>' + (a.action === 'mulai' ? 'Mulai campaign' : b[0]) + '</button>';
        });
        return left + right;
    }

    var DASH = '<span class="wf-muted">–</span>';
    var overCls = function (used, plan) { return used !== null && used > plan ? 'pk-over' : ''; };
    function usedCell(used, plan) { return '<td class="num" data-order="' + (used === null ? -1 : used) + '">' + (used === null ? DASH : '<span class="' + overCls(used, plan) + '">' + rp(used) + '</span>') + '</td>'; }

    // ---------- Isi: one row per event / promo / konten / live; its costs are in the Biaya tab. A live is recorded in the Live page
    // what a live brought in, as recorded from the platform's report (GMV is not the clinic's omset)
    function liveRows(l) {
        return [['Penonton', num(l.penonton)]].concat(l.gmv === null ? [] : [['Produk terjual', num(l.produk_terjual)], ['GMV', rp(l.gmv)]]).map(function (r) {
            return '<div class="pk-uk"><span>' + r[0] + '</span><span class="wf-muted">' + r[1] + '</span><b></b></div>';
        }).join('');
    }
    function paneIsi(c, canHasil) {
        var many = (c.items || []).length > 6, cap = HASIL_ST.indexOf(c.status) !== -1;
        var add = c.editable ? '<div class="pk-sec-actions">' + ['event', 'promo', 'konten'].map(function (t) {
            return '<button type="button" class="btn btn-sm btn-outline-secondary cd-it-add" data-type="' + t + '"><i class="fas fa-plus mr-1"></i>' + TYPE_LABEL[t] + '</button>';
        }).join('') + '<a class="btn btn-sm btn-outline-secondary" href="' + esc(@json(url('/marketing/live')) + '?new=1&campaign=' + c.id) + '"><i class="fas fa-plus mr-1"></i>Live</a></div>' : '';
        var eva = cap ? evaluasiBlock(c, canHasil, 'cd-eval', 'campaign') : '';
        var head = '<div class="pk-pane-head"><p>Kegiatan di campaign ini beserta ukuran hasilnya (opsional).</p>' + add + '</div>';
        if (!(c.items || []).length) return head + '<div class="pk-empty"><p>Belum ada event, promo, konten atau live.' + (c.editable ? ' Tambahkan lewat tombol di kanan atas.' : '') + '</p></div>' + eva;
        var rows = c.items.map(function (it, i) { return [it, i]; }).sort(function (a, b) { var x = a[0].start || '9999', y = b[0].start || '9999'; return x < y ? -1 : x > y ? 1 : 0; }).map(function (r) {
            var it = r[0], i = r[1];
            return '<tr><td>' + (it.url ? '<a class="pk-cell-name" href="' + esc(it.url) + '" target="_blank" rel="noopener">' + esc(it.nama) + '</a>' : '<span class="pk-cell-name">' + esc(it.nama) + '</span>') + '</td>'
                + '<td>' + esc(TYPE_LABEL[it.type]) + (it.info ? '<span class="wf-muted">, ' + esc(it.info) + '</span>' : '') + (it.tanpa_diskon ? '<a class="pk-warn-link" href="' + esc(it.url) + '" target="_blank" rel="noopener" title="Diskon belum berlaku di kasir sampai itemnya diisi">Isi item diskon</a>' : '') + '</td>'
                + '<td data-order="' + esc(it.start || '') + '" class="text-nowrap">' + (it.start ? esc(rangeText(it.start, it.end || it.start)) : DASH) + '</td>'
                + '<td>' + (it.live ? liveRows(it.live) : (it.targets || []).map(function (t) {
                    var u = t.satuan === 'Rp' || t.satuan === '%' ? t.satuan : '';
                    return '<div class="pk-uk"><span>' + esc(t.nama) + '</span><span class="wf-muted">' + (cap ? fmtVal(t.realisasi, u) + ' dari ' : 'target ') + fmtVal(t.target, t.satuan) + '</span><b>' + (cap && t.persen !== null && t.persen !== undefined ? t.persen + '%' : '') + '</b></div>';
                }).join('') || DASH) + '</td>'
                + '<td class="num" data-order="' + it.anggaran + '">' + (it.anggaran > 0 ? rp(it.anggaran) : DASH) + '</td>' + usedCell(it.realisasi_biaya, it.anggaran)
                + (c.hasil ? '<td class="num" data-order="' + (it.hasil ? it.hasil.omset : -1) + '">' + (it.hasil ? omsetText(it.hasil) : DASH) + '</td>' : '')
                + (c.editable ? '<td class="text-nowrap pk-col-aksi">' + (it.type === 'live' ? '</td>' : '<div class="btn-group btn-group-sm"><button type="button" class="btn btn-outline-secondary cd-it-edit" data-i="' + i + '">Ubah</button><button type="button" class="btn btn-outline-secondary cd-it-del" data-i="' + i + '">Lepas</button></div></td>') : '')
                + '</tr>';
        }).join('');
        return head + '<div class="pk-dtwrap"><table class="pk-dt" id="pkItemTable" data-many="' + (many ? 1 : 0) + '"><thead><tr><th>Nama</th><th>Jenis</th><th>Periode</th><th>Ukuran kegiatan</th><th class="num">Anggaran</th><th class="num">Terpakai</th>' + (c.hasil ? '<th class="num" title="Event: invoice lunas pasien event. Promo: item invoice lunas yang memakai promo.">Omset</th>' : '') + (c.editable ? '<th class="pk-col-aksi">Aksi</th>' : '') + '</tr></thead><tbody>' + rows + '</tbody></table></div>' + eva;
    }

    // ---------- Biaya: every cost line of the campaign in one table, general costs last
    function paneBiaya(c, canHasil) {
        var lines = [];
        (c.items || []).forEach(function (it) { (it.biaya || []).forEach(function (b) { lines.push([b, esc(it.nama)]); }); });
        (c.biaya_umum || []).forEach(function (b) { lines.push([b, '<span class="wf-muted">Umum</span>']); });
        var head = '<div class="pk-pane-head"><p>Semua biaya campaign: per event, promo, konten, lalu biaya umum.</p>'
            + (canHasil && lines.length ? '<button type="button" class="btn btn-sm ' + (c.status === 'selesai' ? 'btn-light' : 'btn-primary') + '" id="cdTerpakai"><i class="fas fa-receipt mr-1"></i>Catat biaya terpakai</button>' : '') + '</div>';
        if (!lines.length) return head + '<div class="pk-empty"><p>Belum ada biaya.' + (c.editable ? ' Biaya umum diisi lewat Edit, biaya kegiatan lewat Ubah di tab sebelumnya.' : '') + '</p></div>';
        return head + '<div class="pk-dtwrap"><table class="pk-dt" id="pkBiayaTable"><thead><tr><th>Kebutuhan</th><th>Untuk</th><th>Kategori</th><th class="num">Jumlah × harga</th><th class="num">Anggaran</th><th class="num">Terpakai</th></tr></thead><tbody>'
            + lines.map(function (l) {
                var b = l[0];
                return '<tr><td><span class="pk-cell-name">' + esc(b.nama) + '</span></td><td>' + l[1] + '</td><td>' + esc(b.kategori_label) + '</td><td class="num wf-muted">' + num(b.qty) + ' × ' + rp(b.harga) + '</td><td class="num">' + rp(b.subtotal) + '</td>' + usedCell(b.realisasi, b.subtotal) + '</tr>';
            }).join('')
            + '<tr class="is-total"><td colspan="4">Total</td><td class="num" data-label="Anggaran">' + rp(c.anggaran) + '</td>' + usedCell(c.realisasi_biaya, c.anggaran).replace('<td ', '<td data-label="Terpakai" ') + '</tr></tbody></table></div>';
    }

    // ---------- Info: facts + proposal + planned share of the program targets (a plan only, judged on the program) · riwayat
    function paneInfoCampaign(p, c) {
        var dl = [['Program', '<a href="' + esc(BASE + '/' + p.id + '?tab=campaign') + '">' + esc(p.nama) + '</a>'], ['Periode', esc(rangeText(c.start, c.end))], ['PIC', esc(c.pic || 'Belum ditentukan')], ['Proposal', proposalLine(c)]];
        return '<div class="pk-info"><div><dl>' + dl.map(function (r) { return '<dt>' + r[0] + '</dt><dd>' + r[1] + '</dd>'; }).join('') + '</dl>'
            + ((c.kontribusi || []).length ? '<h6 class="pk-info-h">Rencana kontribusi ke target program</h6><table class="pk-dt" id="pkKontribusi"><thead><tr><th>KPI</th><th class="num">Rencana campaign</th><th class="num">Target program</th></tr></thead><tbody>'
                + c.kontribusi.map(function (k) { return '<tr><td>' + esc(k.nama) + '</td><td class="num"><b>' + fmtVal(k.target, k.satuan) + '</b></td><td class="num">' + fmtVal(k.target_program, k.satuan) + '</td></tr>'; }).join('') + '</tbody></table>' : '')
            + '</div><div><h6>Riwayat</h6>' + W.timeline((c.riwayat || []).slice().reverse(), ACTION_LABELS) + '</div></div>';
    }

    // a campaign of a program that is still a draft goes to the Manager with that program: the way back is one click
    function ajukanLine(p, c) {
        if (!CAN_MANAGE || !c.aktif || ['draft', 'ditolak'].indexOf(p.status) === -1 || !(c.anggaran > 0)) return '';
        return '<div class="pk-next pk-next-row"><span>Campaign ini diajukan bersama programnya. Isinya sudah lengkap?</span><a class="btn btn-sm btn-primary" href="' + esc(BASE + '/' + p.id + '?tab=campaign&ajukan=1') + '"><i class="fas fa-paper-plane mr-1"></i>Kembali &amp; ajukan program</a></div>';
    }

    function render() {
        var p = PROG, c = CAMP, color = brandColor(p.brand), canHasil = CAN_MANAGE && HASIL_ST.indexOf(c.status) !== -1;
        document.title = c.nama + ' – Campaign';
        $('#cdCrumbProgram').text(p.nama); $('#cdCrumbCampaign').text(c.nama);
        var cap = c.capaian !== null && HASIL_ST.indexOf(c.status) !== -1;
        var nTarget = (c.items || []).reduce(function (s, it) { return s + (it.targets || []).length; }, 0);
        // the approver reads everything in one go, without tabs
        cdReview = c.status === 'diajukan' && (c.actions || []).some(function (a) { return a.action === 'setujui'; });
        var pane = function (i, html) { return '<section class="pk-pane" data-pane="' + CD_TABS[i][0] + '">' + (cdReview ? '<div class="pk-sec-title"><h6><i class="' + CD_TABS[i][2] + '"></i>' + esc(CD_TABS[i][1]) + '</h6></div>' : '') + html + '</section>'; };

        destroyTables('#cdRoot');
        $('#cdRoot').html(
            '<header class="pk-head" style="--unit:' + esc(color) + '">'
            + headTitle(p.brand, c.nama, c.status, [esc((BRAND[p.brand] || {}).label || p.brand), esc(rangeText(c.start, c.end)), esc(daysText(c)), c.pic ? 'PIC: ' + esc(c.pic) : 'Belum ada PIC'])
            + '<div class="pk-head-actions">' + actionButtons(c) + '</div></header>'
            + ajukanLine(p, c) + (!c.aktif ? '<p class="pk-next">Campaign ' + esc((STATUS[c.status] || c.status).toLowerCase()) + ': anggarannya tidak dihitung di program.</p>' : '')
            + (c.deskripsi ? '<p class="pk-desc">' + esc(c.deskripsi) + '</p>' : '')
            + '<div class="pk-kpis" style="--unit:' + esc(color) + '">'
            + kpi('Hasil kegiatan', cap && nTarget ? c.capaian + '%' : '–', nTarget ? (cap ? 'rata-rata ' + nTarget + ' ukuran' : nTarget + ' ukuran, dihitung setelah disetujui') : 'opsional, diisi per item', cap && nTarget ? barHtml(c.capaian, color) : '')
            + budgetKpis(c.anggaran, c.realisasi_biaya, (c.biaya_umum || []).length ? 'termasuk biaya umum' : '')
            // once it runs, what it brought in matters more than how many items it has (the tab shows that number)
            + (c.hasil ? kpi('Omset event & promo', omsetText(c.hasil), c.hasil.transaksi + ' transaksi' + (kaliBiaya(c) ? ', ' + kaliBiaya(c) + ' biaya' : ''))
                : kpi('Isi campaign', String(c.item_count), c.item_count ? typeCounts(c.item_counts) : 'belum ada item'))
            + '</div>'
            + '<nav class="pk-tabs" role="tablist"' + (cdReview ? ' hidden' : '') + '>' + CD_TABS.map(function (t) {
                return '<button type="button" class="pk-tab" data-tab="' + t[0] + '" role="tab"><i class="' + t[2] + ' mr-2" aria-hidden="true"></i>' + esc(t[1]) + (t[0] === 'isi' ? '<span>' + (c.items || []).length + '</span>' : '') + '</button>';
            }).join('') + '</nav>'
            + pane(0, paneIsi(c, canHasil)) + pane(1, paneBiaya(c, canHasil)) + pane(2, paneInfoCampaign(p, c)));
        if ($('#pkItemTable').data('many')) $('#pkItemTable').DataTable({ dom: '<"pk-dt-tools"f>t', paging: false, info: false, autoWidth: false, order: [[2, 'asc']],
            columnDefs: [{ targets: c.editable ? [3, c.hasil ? 7 : 6] : [3], orderable: false }], language: DT_LANG });
        ['#pkItemTable', '#pkBiayaTable'].forEach(stackTable);
        showCdTab(cdTab);
    }
    function showCdTab(t) {
        cdTab = t;
        if (cdReview) return;
        $('#cdRoot .pk-tab').each(function () { var on = $(this).data('tab') === t; $(this).toggleClass('active', on).attr('aria-selected', on); });
        $('#cdRoot .pk-pane').each(function () { $(this).prop('hidden', $(this).data('pane') !== t); });
        var u = new URL(window.location.href); u.searchParams.set('tab', t); u.searchParams.delete('tambah');
        window.history.replaceState(null, '', u.toString());
    }
    $('#cdRoot').on('click', '.pk-tab', function () { showCdTab($(this).data('tab')); });

    // ---------- Salin: the campaign again at another date, as a draft
    $('#cdRoot').on('click', '#cdSalin', function () {
        var c = CAMP, punya = c.salin_ke.some(function (p) { return p.id === c.program_id; });
        formErrors('#csForm', []); formBusy('#csForm', false);
        $('#csProgram').html(c.salin_ke.map(function (p) { return '<option value="' + p.id + '">' + esc(p.nama) + ' (' + esc(rangeText(p.start, p.end)) + ')</option>'; }).join('')).val(punya ? c.program_id : c.salin_ke[0].id);
        $('#csNama').val(c.nama);
        $('#csItem').prop('checked', true).closest('.form-group').toggle((c.item_counts.event + c.item_counts.promo) > 0);
        aturTanggalSalin();
        $('#csModal').modal('show');
    });
    var CS_FP = null;
    function aturTanggalSalin() {
        var p = CAMP.salin_ke.filter(function (x) { return String(x.id) === $('#csProgram').val(); })[0];
        if (CS_FP) CS_FP.destroy();
        CS_FP = flatpickr('#csMulai', { locale: (flatpickr.l10ns && flatpickr.l10ns.id) || 'default', disableMobile: true, dateFormat: 'Y-m-d', altInput: true, altFormat: 'j M Y', altInputClass: 'form-control pk-date-alt', minDate: p.start, maxDate: p.end });
        // right after the original, when that still falls inside the program
        var next = moment.max(moment(CAMP.end).add(1, 'day'), moment(p.start));
        if (!next.isAfter(moment(p.end))) CS_FP.setDate(next.format('YYYY-MM-DD'), true);
    }
    $('#csProgram').on('change', aturTanggalSalin);
    $('#csForm').on('submit', function (e) {
        e.preventDefault();
        var d = { program_id: $('#csProgram').val(), nama: $.trim($('#csNama').val()), tanggal_mulai: $('#csMulai').val(), sertakan_item: $('#csItem').is(':checked') ? 1 : 0 }, errs = [];
        if (!d.nama) errs.push({ $f: $('#csNama'), msg: 'Isi nama campaign.' });
        if (!d.tanggal_mulai) errs.push({ $f: $('#csMulai'), msg: 'Isi tanggal mulai.' });
        if (formErrors('#csForm', errs)) return;
        formBusy('#csForm', true);
        $.post(cgUrl(PROGRAM_ID, CAMP.id) + '/salin', d).done(function (r) { window.location.href = r.url; }).fail(function (xhr) {
            formBusy('#csForm', false);
            formErrors('#csForm', serverErrors(xhr, function (n) { return { program_id: $('#csProgram'), nama: $('#csNama'), tanggal_mulai: $('#csMulai') }[n]; })
                || [{ $f: null, msg: W.errorMessage(xhr, 'Gagal menyalin campaign') }]);
        });
    });

    // ---------- items
    $('#cdRoot').on('click', '.cd-it-add', function () { openItem(CAMP, $(this).data('type'), null, load); });
    $('#cdRoot').on('click', '.cd-it-edit', function () { var it = CAMP.items[$(this).data('i')]; openItem(CAMP, it.type, it, load); });
    $('#cdRoot').on('click', '.cd-it-del', function () { releaseItem(CAMP.items[$(this).data('i')], load); });

    // ---------- Catat biaya terpakai · Tulis evaluasi
    $('#cdRoot').on('click', '#cdTerpakai', function () {
        var c = CAMP, by = [];
        (c.items || []).forEach(function (it) { (it.biaya || []).forEach(function (b) { by.push(hsInput('hs-used', b.id, b.realisasi, esc(b.nama) + '<small>' + esc(it.nama) + ', anggaran ' + rp(b.subtotal) + '</small>', 'Rp')); }); });
        (c.biaya_umum || []).forEach(function (b) { by.push(hsInput('hs-used', b.id, b.realisasi, esc(b.nama) + '<small>biaya umum, anggaran ' + rp(b.subtotal) + '</small>', 'Rp')); });
        openTerpakai('Catat biaya terpakai: ' + c.nama, by, cgUrl(PROGRAM_ID, c.id) + '/hasil', load);
    });
    $('#cdRoot').on('click', '.cd-eval', function () {
        openEvaluasi('Evaluasi: ' + CAMP.nama, (CAMP.evaluasi_bagian || {}).catatan, (CAMP.evaluasi_bagian || {}).ringkasan || CAMP.ringkasan_closing, cgUrl(PROGRAM_ID, CAMP.id) + '/hasil', load);
    });

    // ---------- workflow (Selesaikan opens the evaluasi window: evaluasi is required to close)
    $('#cdRoot').on('click', '.cd-act', function () {
        var c = CAMP, action = $(this).data('action'), note = $(this).data('note') || null;
        if (action === 'selesai') {
            openEvaluasi('Selesaikan campaign: ' + c.nama, (c.evaluasi_bagian || {}).catatan, c.ringkasan_closing, null, load, cgUrl(PROGRAM_ID, c.id) + '/selesai');
            return;
        }
        var titles = { ajukan: 'Ajukan campaign ke Manager?', setujui: 'Setujui campaign ini?', tolak: 'Tolak campaign ini?', mulai: 'Mulai campaign sekarang?', batal: 'Batalkan campaign?' };
        W.askNote({
            title: titles[action], html: '<b>' + esc(c.nama) + '</b>' + (action === 'batal' ? '<br><small>Anggarannya tidak dihitung lagi di program.</small>' : ''), note: note,
            placeholder: action === 'tolak' ? 'Apa yang perlu diperbaiki…' : undefined,
            confirmText: ACTION_BTN[action][0], confirmColor: ['tolak', 'batal'].indexOf(action) !== -1 ? '#f5325c' : undefined
        }).then(function (res) {
            if (!res) return;
            $.post(cgUrl(PROGRAM_ID, c.id) + '/' + action, { notes: res.notes })
                .done(function () { W.toast('Campaign ' + (ACTION_DONE[action] || 'tersimpan').toLowerCase().replace('manager', 'Manager')); load(); })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menyimpan'), 'error'); });
        });
    });
    $('#cdRoot').on('click', '#cdDelete', function () {
        Swal.fire({ title: 'Hapus campaign?', html: '<b>' + esc(CAMP.nama) + '</b><br><small>Event, promo dan konten di dalamnya dilepas, tidak ikut terhapus.</small>', icon: 'warning', showCancelButton: true,
            confirmButtonText: 'Hapus campaign', cancelButtonText: 'Batal', confirmButtonColor: '#dc3545', reverseButtons: true
        }).then(function (r) {
            if (!(r.isConfirmed || r.value)) return;
            $.ajax({ url: cgUrl(PROGRAM_ID, CAMP.id), type: 'DELETE' })
                .done(function () { W.toast('Campaign dihapus'); window.location.href = BASE + '/' + PROGRAM_ID + '?tab=campaign'; })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menghapus'), 'error'); });
        });
    });

    load();

    // ---------- proposal of the campaign: view / ganti / hapus (changing it after approval sends the campaign back)
    var PROP_ACCEPT = '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx';
    function proposalLine(c) {
        var pick = function (txt, cls) { return '<label class="btn btn-sm mb-0 ' + cls + '">' + txt + '<input type="file" class="d-none cd-prop-input" accept="' + PROP_ACCEPT + '"></label>'; };
        if (c.proposal) {
            return '<span class="pk-prop"><a href="' + esc(c.proposal.url) + '">' + esc(c.proposal.nama) + '</a>'
                + (c.editable ? pick('Ganti', 'btn-link pk-quiet') + '<button type="button" class="btn btn-link btn-sm pk-quiet text-danger" id="cdPropDel">Hapus</button>' : '') + '</span>';
        }
        return '<span class="pk-prop">Belum ada' + (c.editable ? pick('<i class="fas fa-paperclip mr-1"></i>Unggah proposal', 'btn-outline-secondary') : '') + '</span>';
    }
    function needsReacc() { return ['disetujui', 'berjalan'].indexOf(CAMP.status) !== -1 && CAMP.perlu_acc_sendiri; }
    function proposalDone(r) { W.toast(r && r.reapprove ? 'Proposal disimpan, menunggu approval ulang Manager' : 'Proposal disimpan'); load(); }
    $('#cdRoot').on('change', '.cd-prop-input', function () {
        var file = this.files[0];
        this.value = '';
        if (!file) return;
        if (file.size > 20 * 1024 * 1024) { Swal.fire('Terlalu besar', 'Proposal maksimal 20 MB.', 'warning'); return; }
        var go = function () { uploadProposal(cgUrl(PROGRAM_ID, CAMPAIGN_ID), file).done(proposalDone).fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal mengunggah proposal'), 'error'); }); };
        if (!needsReacc()) { go(); return; }
        Swal.fire({ title: 'Ganti proposal?', text: 'Campaign ini sudah disetujui. Proposal baru akan dikirim ulang ke Manager.', icon: 'warning',
            showCancelButton: true, confirmButtonText: 'Ya, simpan', cancelButtonText: 'Batal', reverseButtons: true
        }).then(function (r) { if (r.isConfirmed || r.value) go(); });
    });
    $('#cdRoot').on('click', '#cdPropDel', function () {
        Swal.fire({ title: 'Hapus proposal?', html: '<b>' + esc(CAMP.proposal.nama) + '</b>' + (needsReacc() ? '<br><small>Campaign akan dikirim ulang ke Manager.</small>' : ''),
            icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus proposal', cancelButtonText: 'Batal', confirmButtonColor: '#dc3545', reverseButtons: true
        }).then(function (r) {
            if (!(r.isConfirmed || r.value)) return;
            $.ajax({ url: cgUrl(PROGRAM_ID, CAMPAIGN_ID) + '/proposal', type: 'DELETE' }).done(proposalDone)
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menghapus'), 'error'); });
        });
    });
