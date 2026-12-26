    // ================= program page =================
    // header (unit logo) · 4 KPI cards · tabs Target / Campaign / Anggaran / Info. Campaign & Anggaran are DataTables;
    // a campaign opens on its own page. Forms are one-page forms.
    var current = null, activeTab = 'target', REVIEW = false;
    var TABS_DETAIL = [['target', 'Target', 'fas fa-bullseye'], ['campaign', 'Campaign', 'fas fa-layer-group'], ['anggaran', 'Anggaran', 'fas fa-wallet'], ['info', 'Info', 'fas fa-info-circle']];

    function loadDetail(opt) {
        opt = opt || {};
        if (opt.tab) activeTab = opt.tab === 'ringkasan' ? 'target' : opt.tab;
        $.getJSON(BASE + '/' + PROGRAM_ID).done(function (p) {
            current = p;
            renderDetail(p);
            // right after making a program: go on with its first campaign (once, not again on reload)
            if (opt.baru && p.can_add_campaign && !(p.campaigns || []).length) { window.history.replaceState(null, '', BASE + '/' + p.id + '?tab=campaign'); newCampaign(); }
        }).fail(function (xhr) { $('#pdRoot').html('<div class="pk-empty"><p>' + esc(W.errorMessage(xhr, 'Program tidak bisa dimuat.')) + '</p></div>'); });
    }

    function newCampaign() {
        openCampaign(current, function (r) {
            W.toast(r.perlu_acc_sendiri ? 'Campaign dibuat (Draft), tambahkan isinya lalu ajukan' : 'Campaign dibuat, tambahkan event atau promo di barisnya');
            loadDetail({ tab: 'campaign' });
        });
    }
    $('#pdRoot').on('click', '.cg-new', newCampaign);

    function actionButtons(p) {
        var html = '', acts = sortActions(p.actions);
        // a draft is simply deleted; Batalkan (kept in the history) is for a program that was sent in
        if (CAN_MANAGE && ['draft', 'ditolak', 'batal'].indexOf(p.status) !== -1) html += '<button type="button" class="btn btn-outline-danger" id="pgDelete">Hapus</button>';
        acts.forEach(function (a) { if (a.action === 'batal' && p.status !== 'draft') html += '<button type="button" class="btn btn-outline-danger pg-act" data-action="batal" data-note="' + (a.note || '') + '">Batalkan</button>'; });
        if (html) html += '<span class="pk-act-sep" aria-hidden="true"></span>';
        if (p.editable) html += '<a class="btn btn-light" href="' + esc(BASE + '/' + p.id + '/edit') + '"><i class="fas fa-pen mr-1"></i>Edit</a>';
        acts.forEach(function (a) {
            if (a.action === 'batal') return;
            var b = ACTION_BTN[a.action], blocked = a.action === 'ajukan' && !(p.anggaran > 0);
            html += '<button type="button" class="btn ' + (a.action === 'tolak' ? 'btn-outline-danger' : 'btn-primary') + ' pg-act" data-action="' + a.action + '" data-note="' + (a.note || '') + '"'
                + (blocked ? ' disabled title="Isi biaya di campaign dulu"' : '') + '><i class="' + b[2] + ' mr-1"></i>' + b[0] + '</button>';
        });
        return html;
    }

    // one plain sentence on what happens next, only when the reader has something to do or wait for
    function nextLine(p) {
        var aktif = (p.campaigns || []).filter(function (c) { return c.aktif; }).length;
        var say = function (text, btn, tone) { return '<p class="pk-next' + (tone ? ' ' + tone : '') + '">' + text + (btn || '') + '</p>'; };
        var addBtn = p.can_add_campaign ? '<button type="button" class="btn btn-link btn-sm cg-new">Tambah campaign</button>' : '';
        if (p.status === 'draft' || p.status === 'ditolak') {
            var tolak = (p.riwayat || []).filter(function (r) { return r.action === 'tolak'; }).pop();
            var pre = p.status === 'ditolak' && tolak && tolak.notes ? '<span class="pk-reject">Catatan Manager: “' + esc(tolak.notes) + '”</span>' : '';
            if (!aktif) return pre + say('Berikutnya: tambahkan campaign beserta event, promo atau konten di dalamnya.', addBtn);
            if (!(p.anggaran > 0)) return pre + say('Berikutnya: isi biaya di campaign. Program tanpa anggaran belum bisa diajukan.');
            return pre + say('Siap diajukan ke Manager. Campaign di dalamnya ikut disetujui.');
        }
        if (p.status === 'diajukan') {
            return (p.actions || []).some(function (a) { return a.action === 'setujui'; })
                ? say('Program ini menunggu keputusan Anda.', '', 'is-attn') : say('Menunggu persetujuan Manager.');
        }
        if (p.status === 'disetujui') return say(moment().isBefore(p.start, 'day') ? 'Disetujui. Mulai program saat periodenya tiba (' + esc(daysText(p)) + ').' : 'Disetujui dan sudah masuk periode. Campaign yang tanggalnya sudah tiba ikut dimulai bersama program.');
        var wait = (p.campaigns || []).filter(function (c) { return c.status === 'diajukan'; });
        if (p.status === 'berjalan' && CAN_APPROVE && wait.length) return say(wait.length + ' campaign menunggu approval Anda: ' + wait.map(function (c) { return '<a href="' + esc(cgUrl(p.id, c.id)) + '">' + esc(c.nama) + '</a>'; }).join(', '), '', 'is-attn');
        if (p.status === 'selesai' && !p.evaluasi && CAN_MANAGE) return say('Program selesai, evaluasinya belum ditulis.', '<button type="button" class="btn btn-link btn-sm pg-eval">Tulis evaluasi</button>');
        return '';
    }

    function kpis(p) {
        var showCap = showCapaian(p), lewat = showCap ? waktuLewat(p) : null;
        var nTarget = (p.coverage || []).filter(function (t) { return t.target_besar !== null; }).length;
        var cgs = p.campaigns || [], aktif = cgs.filter(function (c) { return c.aktif; });
        var n = { event: 0, promo: 0, konten: 0, live: 0 };
        aktif.forEach(function (c) { Object.keys(n).forEach(function (t) { n[t] += (c.item_counts || {})[t] || 0; }); });
        var umum = p.anggaran_umum || 0;
        return '<div class="pk-kpis">'
            + kpi('Capaian target', showCap ? p.capaian + '%' : '–', showCap ? nTarget + ' KPI' + (lewat !== null ? ', waktu berjalan ' + lewat + '%' : '') : p.status === 'berjalan' ? 'dihitung mulai ' + esc(fmtD(p.start)) : 'dihitung setelah program berjalan', showCap ? barHtml(p.capaian, brandColor(p.brand), lewat) : '')
            + budgetKpis(p.anggaran, p.realisasi_biaya, plafonText(p) || ('campaign ' + rpShort(p.anggaran - umum) + (umum ? ' · umum ' + rpShort(umum) : '')))
            + kpi('Campaign', aktif.length + (cgs.length > aktif.length ? ' <small>dari ' + cgs.length + '</small>' : ''), aktif.length ? typeCounts(n) : 'belum ada campaign aktif')
            + '</div>';
    }

    // targets of the program (with the share its campaigns plan), measured over the whole program year; evaluasi under them
    // one row per KPI; planned share of the campaigns: amounts only, no percentage or bar, so it can't be read as achievement
    function paneTarget(p, color, canHasil) {
        var started = showCapaian($.extend({}, p, { capaian: 0 })); // same moment as the Capaian card: once the program runs
        var main = (p.coverage || []).filter(function (t) { return t.target_besar !== null; });
        var manual = main.some(function (t) { return t.id && !t.otomatis; });
        var head = '<div class="pk-pane-head"><p>Target / KPI program. Capaian dihitung selama periode program (' + esc(p.periode_label) + ').</p>'
            + (canHasil && manual ? '<button type="button" class="btn btn-sm ' + (p.status === 'selesai' ? 'btn-light' : 'btn-primary') + '" id="pgCapaian"><i class="fas fa-edit mr-1"></i>Catat capaian</button>' : '') + '</div>';
        var eva = HASIL_ST.indexOf(p.status) !== -1 ? evaluasiBlock(p, canHasil, 'pg-eval', 'program') : '';
        if (!main.length) return head + '<div class="pk-empty"><p>Belum ada target / KPI. Tambahkan lewat Edit.</p></div>' + eva;
        var bagi = main.some(function (t) { return t.dari_campaign > 0; }); // the two plan columns only when a campaign planned something
        var none = '<span class="wf-muted">–</span>';
        var body = main.map(function (t) {
            var persen = started && t.persen !== null && t.persen !== undefined ? t.persen : null, plan = t.dari_campaign > 0, sisa = t.target_besar - t.dari_campaign;
            return '<tr><td><span class="pk-cell-name">' + esc(t.nama) + '</span></td>'
                + '<td>' + (t.otomatis ? 'Otomatis' : 'Manual') + '</td>'
                + '<td class="num">' + fmtVal(t.target_besar, t.satuan) + '</td>'
                + (bagi ? '<td class="num">' + (plan ? fmtVal(t.dari_campaign, t.satuan) : none) + '</td><td class="num">' + (plan ? (sisa > 0 ? fmtVal(sisa, t.satuan) : 'terbagi semua') : none) + '</td>' : '')
                // nothing to show in these two until the program runs
                + (started ? '<td class="num"><b>' + fmtVal(t.realisasi, t.satuan) + '</b></td><td class="pk-col-prog">' + (persen !== null ? '<div class="pk-prog">' + barHtml(persen, color) + '<b>' + persen + '%</b></div>' : none) + '</td>' : '') + '</tr>';
        }).join('');
        return head + '<div class="pk-dtwrap"><table class="pk-dt" id="pkTargetTable"><thead><tr><th>KPI</th><th title="Otomatis: dihitung sistem. Manual: diisi tim lewat Catat capaian">Pencatatan</th><th class="num">Target</th>'
            + (bagi ? '<th class="num" title="Bagian target yang direncanakan campaign">Rencana campaign</th><th class="num" title="Bagian target yang belum direncanakan di campaign mana pun">Belum terbagi</th>' : '')
            + (started ? '<th class="num">Capaian</th><th class="pk-col-prog">Progres</th>' : '') + '</tr></thead><tbody>' + body + '</tbody></table></div>' + eva;
    }

    // campaigns as a searchable table; a row opens the campaign page
    function paneCampaign(p) {
        var head = '<div class="pk-pane-head"><p>' + ((p.campaigns || []).length ? 'Klik campaign untuk melihat isinya' + (p.can_add_campaign ? ', atau langsung tambahkan event dan promo dari sini.' : '.') : 'Buat campaign dulu, lalu isi dengan event, promo dan konten.') + '</p>'
            + (p.can_add_campaign ? '<button type="button" class="btn btn-sm cg-new ' + ((p.campaigns || []).length ? 'btn-outline-secondary' : 'btn-primary') + '"><i class="fas fa-plus mr-1"></i>Campaign</button>' : '') + '</div>';
        var rows = (p.campaigns || []).slice().sort(function (a, b) { return a.start < b.start ? -1 : a.start > b.start ? 1 : 0; }).map(function (c) {
            var cap = c.capaian !== null && HASIL_ST.indexOf(c.status) !== -1;
            return '<tr class="pk-link' + (c.aktif ? '' : ' is-off') + '" data-href="' + esc(cgUrl(p.id, c.id)) + '"' + (c.aktif ? '' : ' title="Tidak dihitung di anggaran dan hasil program"') + '>'
                + '<td><a class="pk-cell-name" href="' + esc(cgUrl(p.id, c.id)) + '">' + esc(c.nama) + '</a></td>'
                + '<td>' + (c.pic ? esc(c.pic) : '<span class="wf-muted">–</span>') + '</td>'
                + '<td data-order="' + esc(c.start) + '" class="text-nowrap">' + esc(rangeText(c.start, c.end)) + '</td>'
                + '<td data-order="' + esc(STATUS[c.status] || c.status) + '">' + statusDot(c.status)
                + (CAN_MANAGE && c.status === 'disetujui' && p.status === 'berjalan' ? ' <button type="button" class="btn btn-sm btn-outline-secondary cg-start" data-id="' + c.id + '"><i class="fas fa-play mr-1"></i>Mulai</button>' : '') + '</td>'
                + '<td data-order="' + c.item_count + '">' + (c.item_count ? typeCounts(c.item_counts) : '<span class="wf-muted">–</span>') + '</td>'
                + '<td class="num" data-order="' + (cap ? c.capaian : -1) + '">' + (cap ? c.capaian + '%' : '<span class="wf-muted">–</span>') + '</td>'
                + '<td class="num" data-order="' + c.anggaran + '">' + rp(c.anggaran) + '</td>'
                + '<td class="num" data-order="' + (c.realisasi_biaya === null ? -1 : c.realisasi_biaya) + '">' + (c.realisasi_biaya === null ? '<span class="wf-muted">–</span>' : '<span class="' + (c.realisasi_biaya > c.anggaran ? 'pk-over' : '') + '">' + rp(c.realisasi_biaya) + '</span>') + '</td>'
                + (p.can_add_campaign ? '<td class="text-nowrap pk-col-aksi">' + (['selesai', 'batal'].indexOf(c.status) === -1 ? '<div class="btn-group btn-group-sm">' + ['event', 'promo'].map(function (t) {
                    return '<button type="button" class="btn btn-outline-secondary cg-add" data-id="' + c.id + '" data-type="' + t + '" aria-label="Tambah ' + t + ' ke ' + esc(c.nama) + '"><i class="fas fa-plus mr-1"></i>' + TYPE_LABEL[t] + '</button>';
                }).join('') + '</div>' : '') + '</td>' : '') + '</tr>';
        }).join('');
        return head + '<div class="pk-dtwrap"><table class="pk-dt" id="pkCgTable"><thead><tr><th>Campaign</th><th>PIC</th><th>Periode</th><th>Status</th><th>Isi</th><th class="num" title="Rata-rata ukuran kegiatan event, promo dan konten. Bukan capaian target program.">Hasil kegiatan</th><th class="num">Anggaran</th><th class="num">Terpakai</th>' + (p.can_add_campaign ? '<th class="pk-col-aksi">Tambah</th>' : '') + '</tr></thead><tbody>' + rows + '</tbody></table></div>';
    }

    // Hasil campaign: what each campaign that ran cost and brought in, side by side
    function hasilRows(p) { return (p.campaigns || []).filter(function (c) { return c.hasil; }); }
    function paneHasil(p) {
        var none = '<span class="wf-muted">–</span>';
        var rows = hasilRows(p).sort(function (a, b) { return b.hasil.omset - a.hasil.omset; });
        return '<div class="pk-pane-head"><p>Biaya dan omset campaign yang sudah berjalan, dari omset terbesar.</p></div>'
            + '<div class="pk-dtwrap"><table class="pk-dt" id="pkHasilTable"><thead><tr><th>Campaign</th><th>Periode</th><th class="num">Biaya terpakai</th><th class="num" title="Invoice lunas pasien event dan item invoice yang memakai promo">Omset event &amp; promo</th><th class="num" title="Omset dibagi biaya terpakai">Omset / biaya</th><th class="num">Transaksi</th><th class="num" title="Rata-rata ukuran kegiatan event, promo dan konten">Hasil kegiatan</th></tr></thead><tbody>'
            + rows.map(function (c) {
                return '<tr class="pk-link" data-href="' + esc(cgUrl(p.id, c.id)) + '"><td><a class="pk-cell-name" href="' + esc(cgUrl(p.id, c.id)) + '">' + esc(c.nama) + '</a></td><td class="text-nowrap">' + esc(rangeText(c.start, c.end)) + '</td>'
                    + '<td class="num">' + (c.realisasi_biaya === null ? '<span class="wf-muted">belum dicatat</span>' : rp(c.realisasi_biaya)) + '</td><td class="num"><b>' + omsetText(c.hasil) + '</b></td><td class="num">' + (kaliBiaya(c) || none) + '</td>'
                    + '<td class="num">' + num(c.hasil.transaksi) + '</td><td class="num">' + (c.capaian !== null ? c.capaian + '%' : none) + '</td></tr>';
            }).join('') + '</tbody></table></div>'
            + (rows.some(function (c) { return c.hasil.perkiraan; }) ? '<p class="pk-foot">Tanda ± berarti sebagian perkiraan: invoice lama belum mencatat promo yang dipakai.</p>' : '');
    }

    // Anggaran: a meter of the total against the plafon (the one loud element), then a quiet ledger:
    // campaign → its cost lines (grouped per event / promo / konten when it has them), then the program's general costs.
    function paneAnggaran(p, canHasil) {
        var has = function (v) { return v !== null && v !== undefined; };
        var cgs = p.campaigns || [], um = p.kebutuhan || [];
        // Terpakai / Sisa only once some spending is recorded: until then they would be columns of dashes
        var spentAny = has(p.realisasi_biaya);
        var cols = spentAny ? 4 : 2;
        var money = function (a, used, strong) {
            var cell = function (v, cls) { return '<td class="num' + (cls || '') + '">' + (strong ? '<b>' + v + '</b>' : v) + '</td>'; };
            if (!spentAny) return cell(rp(a));
            var sisa = has(used) ? a - used : null;
            return cell(rp(a)) + cell(has(used) ? rp(used) : '–', has(used) ? '' : ' is-nil')
                + cell(sisa !== null ? rp(sisa) : '–', sisa === null ? ' is-nil' : sisa < 0 ? ' pk-over' : '');
        };
        var detail = function (b) { return esc(b.kategori_label) + ', ' + num(b.qty) + ' ' + esc(b.satuan || '') + ' × ' + rp(b.harga); };
        var line = function (b, deep, off) {
            return '<tr class="pk-led-line' + (deep ? ' is-deep' : '') + (off ? ' is-off' : '') + '"><td><span class="pk-led-name">' + esc(b.nama) + '</span><span class="pk-led-sub">' + detail(b) + '</span></td>' + money(b.subtotal, b.realisasi) + '</tr>';
        };
        var section = function (title, sub, a, used, off) {
            return '<tr class="pk-led-head' + (off ? ' is-off' : '') + '"><td><span class="pk-led-name">' + title + '</span>' + (sub ? '<span class="pk-led-sub">' + sub + '</span>' : '') + '</td>' + money(a, used, true) + '</tr>';
        };

        var body = '', anyOff = false;
        cgs.forEach(function (c) {
            anyOff = anyOff || !c.aktif;
            body += section('<a href="' + esc(cgUrl(p.id, c.id)) + '">' + esc(c.nama) + '</a>', c.aktif ? esc(rangeText(c.start, c.end)) : 'tidak dihitung, ' + esc((STATUS[c.status] || c.status).toLowerCase()), c.anggaran, c.realisasi_biaya, !c.aktif);
            var pos = c.pos || [];
            if (!pos.length) body += '<tr class="pk-led-empty"><td colspan="' + cols + '">Belum ada biaya di campaign ini.</td></tr>';
            // only general costs: list them straight under the campaign, no extra group row
            var flat = pos.length === 1 && pos[0].type === 'umum';
            pos.forEach(function (g) {
                if (!flat) body += '<tr class="pk-led-group' + (c.aktif ? '' : ' is-off') + '"><td>' + (g.type === 'umum' ? 'Biaya umum campaign' : esc(TYPE_LABEL[g.type] || g.type) + ': ' + esc(g.nama)) + '</td>' + money(g.anggaran, g.realisasi_biaya) + '</tr>';
                g.rows.forEach(function (b) { body += line(b, !flat, !c.aktif); });
            });
        });
        if (um.length) {
            var umTotal = um.reduce(function (s, k) { return s + (+k.subtotal || 0); }, 0);
            var umSpent = um.filter(function (k) { return has(k.realisasi); });
            body += section('Biaya umum program', 'di luar campaign', umTotal, umSpent.length ? umSpent.reduce(function (s, k) { return s + (+k.realisasi || 0); }, 0) : null, false);
            um.forEach(function (k) { body += line(k, false, false); });
        }
        if (!body) body = '<tr class="pk-led-empty"><td colspan="' + cols + '">Belum ada anggaran. Isi biaya di campaign atau di biaya umum program (Edit).</td></tr>';

        var head = '<thead><tr><th>Pos anggaran</th><th class="num">Anggaran</th>' + (spentAny ? '<th class="num">Terpakai</th><th class="num">Sisa</th>' : '') + '</tr></thead>';
        var foot = '<tfoot><tr><td>Total</td>' + money(p.anggaran, p.realisasi_biaya, true) + '</tr></tfoot>';
        return '<div class="pk-pane-head"><p>Semua biaya program: per campaign, lalu biaya umum.</p>'
            + (canHasil && terpakaiRows(p).length ? '<button type="button" class="btn btn-sm ' + (p.status === 'selesai' ? 'btn-light' : 'btn-primary') + '" id="pgTerpakai"><i class="fas fa-receipt mr-1"></i>Catat biaya terpakai</button>' : '') + '</div>'
            + '<div class="pk-budget" style="--unit:' + esc(brandColor(p.brand)) + '">' + budgetMeter(p)
            + '<div class="pk-ledger-wrap"><table class="pk-ledger' + (spentAny ? ' has-spent' : '') + '" id="pkBudgetTable">' + head + '<tbody>' + body + '</tbody>' + foot + '</table></div>'
            + (anyOff ? '<p class="pk-foot">Campaign yang batal atau ditolak (dicoret) tidak ikut dijumlahkan.</p>' : '') + '</div>';
    }

    // total budget against the plafon: the bar spans the larger of the two; the part past the plafon is red
    function budgetMeter(p) {
        var a = +p.anggaran || 0, hasPlafon = p.plafon !== null && p.plafon !== undefined, pl = hasPlafon ? +p.plafon : 0;
        var spent = p.realisasi_biaya !== null && p.realisasi_biaya !== undefined ? +p.realisasi_biaya : null;
        var top = '<div class="pk-meter-top"><div><span class="pk-meter-l">Total anggaran</span><span class="pk-meter-v">' + rp(a) + '</span></div>'
            + (hasPlafon ? '<div class="pk-meter-right"><span class="pk-meter-l">Plafon</span><span class="pk-meter-v is-sm">' + rp(pl) + '</span></div>' : '') + '</div>';
        if (!hasPlafon) {
            return '<div class="pk-meter">' + top + '<p class="pk-meter-note">Program ini tanpa plafon anggaran' + (spent !== null ? '. Terpakai ' + rp(spent) + '.' : '.') + '</p></div>';
        }
        var span = Math.max(a, pl) || 1, over = a > pl;
        var inW = Math.min(a, pl) / span * 100, overW = over ? (a - pl) / span * 100 : 0, mark = pl / span * 100;
        var note = over ? '<b class="pk-over">Lebih ' + rp(a - pl) + ' dari plafon.</b> Kurangi biaya atau naikkan plafon lewat Edit.'
            : Math.round(a / (pl || 1) * 100) + '% plafon sudah direncanakan, sisa ' + rp(pl - a) + '.';
        return '<div class="pk-meter' + (over ? ' is-over' : '') + '">' + top
            + '<div class="pk-meter-bar" role="img" aria-label="Anggaran ' + esc(rp(a)) + ' dari plafon ' + esc(rp(pl)) + '"><span class="pk-meter-in" style="width:' + inW + '%"></span>'
            + (over ? '<span class="pk-meter-out" style="left:' + inW + '%;width:' + overW + '%"></span>' : '')
            + '<span class="pk-meter-mark" style="left:' + mark + '%"></span></div>'
            + '<p class="pk-meter-note">' + note + (spent !== null ? ' Uang keluar sampai sekarang ' + rp(spent) + '.' : '') + '</p></div>';
    }

    function paneInfo(p) {
        var dl = [['Unit bisnis', unitLogo(p.brand, true) + ' ' + esc((BRAND[p.brand] || {}).label || p.brand)], ['Tujuan', esc(p.tujuan_label)], ['Periode', esc(p.periode_label)], ['Plafon anggaran', p.plafon !== null && p.plafon !== undefined ? rp(p.plafon) : '<span class="wf-muted">Tidak ditentukan</span>'],
            ['PIC', esc(p.pic || 'Belum ditentukan')], ['Dibuat oleh', esc(p.created_by || '–')],
            ['Disetujui', p.approved_by ? esc(p.approved_by) + ', ' + esc(W.date(p.approved_at, { time: true, year: true })) : 'Belum']];
        return '<div class="pk-info"><dl>' + dl.map(function (r) { return '<dt>' + r[0] + '</dt><dd>' + r[1] + '</dd>'; }).join('') + '</dl>'
            + '<div><h6>Riwayat</h6>' + W.timeline((p.riwayat || []).slice().reverse(), ACTION_LABELS) + '</div></div>';
    }

    function renderDetail(p) {
        var color = brandColor(p.brand), canHasil = CAN_MANAGE && HASIL_ST.indexOf(p.status) !== -1;
        document.title = p.nama + ' – Program Kerja';
        var n = { campaign: (p.campaigns || []).length };
        // the approver reads targets, campaigns and budget in one go, without tabs
        REVIEW = p.status === 'diajukan' && (p.actions || []).some(function (a) { return a.action === 'setujui'; });
        var titleOf = function (i) { return REVIEW ? '<div class="pk-sec-title"><h6><i class="' + TABS_DETAIL[i][2] + '"></i>' + (i === 3 ? 'Info &amp; riwayat' : TABS_DETAIL[i][1]) + '</h6></div>' : ''; };
        // the comparison exists once a campaign has run
        var adaHasil = !REVIEW && hasilRows(p).length > 0;
        var tabs = TABS_DETAIL.slice(0, 3).concat(adaHasil ? [['hasil', 'Hasil campaign', 'fas fa-chart-bar']] : [], TABS_DETAIL.slice(3));
        if (activeTab === 'hasil' && !adaHasil) activeTab = 'campaign';
        destroyTables('#pdRoot');
        $('#pdRoot').html(
            '<header class="pk-head" style="--unit:' + esc(color) + '">'
            + headTitle(p.brand, p.nama, p.status, [esc((BRAND[p.brand] || {}).label || p.brand), esc(p.periode_label), p.pic ? 'PIC: ' + esc(p.pic) : 'Belum ada PIC'])
            + '<div class="pk-head-actions">' + actionButtons(p) + '</div></header>'
            + nextLine(p)
            + '<div style="--unit:' + esc(color) + '">' + kpis(p) + '</div>'
            + '<nav class="pk-tabs" role="tablist"' + (REVIEW ? ' hidden' : '') + '>' + tabs.map(function (t) {
                return '<button type="button" class="pk-tab" data-tab="' + t[0] + '" role="tab"><i class="' + t[2] + ' mr-2" aria-hidden="true"></i>' + t[1] + (n[t[0]] !== undefined ? '<span>' + n[t[0]] + '</span>' : '') + '</button>';
            }).join('') + '</nav>'
            + '<section class="pk-pane" data-pane="target">' + titleOf(0) + paneTarget(p, color, canHasil) + '</section>'
            + '<section class="pk-pane" data-pane="campaign">' + titleOf(1) + paneCampaign(p) + '</section>'
            + '<section class="pk-pane" data-pane="anggaran">' + titleOf(2) + paneAnggaran(p, canHasil) + '</section>'
            + (adaHasil ? '<section class="pk-pane" data-pane="hasil">' + paneHasil(p) + '</section>' : '')
            + '<section class="pk-pane" data-pane="info">' + titleOf(3) + paneInfo(p) + '</section>');
        $('#pkCgTable').DataTable({ dom: '<"pk-dt-tools"f>t', paging: false, info: false, autoWidth: false, searching: (p.campaigns || []).length > 6, ordering: (p.campaigns || []).length > 6, order: [[2, 'asc']], columnDefs: [{ targets: p.can_add_campaign ? [4, 8] : 4, orderable: false }],
            language: $.extend({}, DT_LANG, { emptyTable: 'Belum ada campaign di program ini.' }) });
        stackTable('#pkCgTable');
        stackTable('#pkTargetTable');
        if (adaHasil) stackTable('#pkHasilTable');
        showTab(activeTab);
        // from the campaign page ("Kembali & ajukan program"): open the question right away, once
        if (q.get('ajukan') === '1') { q.delete('ajukan'); $('#pdRoot .pg-act[data-action=ajukan]:not(:disabled)').trigger('click'); }
    }
    function showTab(t) {
        activeTab = t;
        if (REVIEW) { $('#pdRoot .pk-pane').prop('hidden', false); return; }
        $('#pdRoot .pk-tab').each(function () { var on = $(this).data('tab') === t; $(this).toggleClass('active', on).attr('aria-selected', on); });
        $('#pdRoot .pk-pane').each(function () { $(this).prop('hidden', $(this).data('pane') !== t); });
        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        var u = new URL(window.location.href); u.searchParams.set('tab', t); u.searchParams.delete('campaign'); u.searchParams.delete('ajukan');
        window.history.replaceState(null, '', u.toString());
    }
    $('#pdRoot').on('click', '.pk-tab', function () { showTab($(this).data('tab')); });
    // a row opens its page (links inside the row keep their own behaviour)
    $('#pdRoot').on('click', 'tr.pk-link', function (e) { if (!$(e.target).closest('a, button, input, label').length) window.location.href = $(this).data('href'); });

    // ---------- workflow
    $('#pdRoot').on('click', '.pg-act', function () {
        var action = $(this).data('action'), note = $(this).data('note') || null;
        // closing: the evaluasi window (summary filled in, evaluasi required)
        if (action === 'selesai') {
            openEvaluasi('Selesaikan program: ' + current.nama, (current.evaluasi_bagian || {}).catatan, current.ringkasan_closing, null, function () { loadDetail({ tab: 'target' }); }, BASE + '/' + current.id + '/selesai', current.campaign_closing);
            return;
        }
        var titles = { ajukan: 'Ajukan program ke Manager?', setujui: 'Setujui program ini?', tolak: 'Tolak program ini?', mulai: 'Mulai program sekarang?', batal: 'Batalkan program?' };
        W.askNote({
            title: titles[action], html: '<b>' + esc(current.nama) + '</b>' + (action === 'mulai' ? ikutMulai(current) : ''), note: note,
            placeholder: action === 'tolak' ? 'Apa yang perlu diperbaiki…' : undefined,
            confirmText: ACTION_BTN[action][0], confirmColor: ['tolak', 'batal'].indexOf(action) !== -1 ? '#f5325c' : undefined
        }).then(function (res) {
            if (!res) return;
            $.post(BASE + '/' + current.id + '/' + action, { notes: res.notes })
                .done(function () { W.toast('Program ' + (ACTION_DONE[action] || 'tersimpan').toLowerCase().replace('manager', 'Manager')); loadDetail(); })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menyimpan'), 'error'); });
        });
    });

    // which campaigns start along with the program (same rule as the server: approved, start date reached)
    function ikutMulai(p) {
        var c = (p.campaigns || []).filter(function (x) { return x.status === 'disetujui' && !moment().isBefore(x.start, 'day'); });
        return c.length ? '<br><small>Campaign ikut dimulai: ' + c.map(function (x) { return esc(x.nama); }).join(', ') + '</small>' : '';
    }
    $('#pdRoot').on('click', '.cg-add', function () {
        var id = $(this).data('id'), c = current.campaigns.filter(function (x) { return x.id === id; })[0];
        openItem(c, $(this).data('type'), null, function () { loadDetail(); });
    });
    $('#pdRoot').on('click', '.cg-start', function () {
        var $b = $(this).prop('disabled', true);
        $.post(cgUrl(current.id, $b.data('id')) + '/mulai').done(function () { W.toast('Campaign dimulai'); loadDetail(); })
            .fail(function (xhr) { $b.prop('disabled', false); Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menyimpan'), 'error'); });
    });
    // every cost line of the program: per campaign that was approved, then the general costs
    function terpakaiRows(p) {
        var out = [];
        (p.campaigns || []).forEach(function (c) {
            if (HASIL_ST.indexOf(c.status) === -1) return;
            var rows = [];
            (c.pos || []).forEach(function (g) { g.rows.forEach(function (b) { rows.push(hsInput('hs-used', b.id, b.realisasi, esc(b.nama) + '<small>' + (g.type === 'umum' ? 'biaya umum' : esc(g.nama)) + ', anggaran ' + rp(b.subtotal) + '</small>', 'Rp')); }); });
            out = out.concat(hsGroup(c.nama, rows));
        });
        return out.concat(hsGroup('Biaya umum program', (p.kebutuhan || []).map(function (k) { return hsInput('hs-used', k.id, k.realisasi, esc(k.nama) + '<small>anggaran ' + rp(k.subtotal) + '</small>', 'Rp'); })));
    }

    // ---------- Catat capaian · Catat biaya terpakai · Tulis evaluasi (program)
    var reload = function () { loadDetail(); };
    $('#pdRoot').on('click', '#pgCapaian', function () {
        var rows = (current.coverage || []).filter(function (t) { return t.id && !t.otomatis && t.target_besar !== null; })
            .map(function (t) { return hsInput('hs-real', t.id, t.realisasi, esc(t.nama) + '<small>target ' + fmtVal(t.target_besar, t.satuan) + '</small>', t.satuan); });
        openCapaian('Catat capaian: ' + current.nama, rows, BASE + '/' + current.id + '/hasil', reload);
    });
    $('#pdRoot').on('click', '#pgTerpakai', function () {
        openTerpakai('Catat biaya terpakai: ' + current.nama, terpakaiRows(current), BASE + '/' + current.id + '/hasil', reload);
    });
    $('#pdRoot').on('click', '.pg-eval', function () {
        openEvaluasi('Evaluasi: ' + current.nama, (current.evaluasi_bagian || {}).catatan, (current.evaluasi_bagian || {}).ringkasan || current.ringkasan_closing, BASE + '/' + current.id + '/hasil', reload);
    });

    $('#pdRoot').on('click', '#pgDelete', function () {
        Swal.fire({ title: 'Hapus program?', html: '<b>' + esc(current.nama) + '</b>', icon: 'warning', showCancelButton: true,
            confirmButtonText: 'Hapus program', cancelButtonText: 'Batal', confirmButtonColor: '#dc3545', reverseButtons: true
        }).then(function (r) {
            if (!(r.isConfirmed || r.value)) return;
            $.ajax({ url: BASE + '/' + current.id, type: 'DELETE' })
                .done(function () { W.toast('Program dihapus'); window.location.href = BASE; })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menghapus'), 'error'); });
        });
    });
