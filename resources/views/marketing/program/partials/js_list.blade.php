$(function () {
@include('marketing.program.partials.js_common')

    var T = window.RencanaTabs, active = T.isActive('program');
    // old links (?open=ID&campaign=ID) go to the program / campaign page; ?new=1 (Timeline) to the program form
    if (active && q.get('open')) { window.location.replace(q.get('campaign') ? cgUrl(q.get('open'), q.get('campaign')) : detailUrl(q.get('open'))); return; }
    if (active && q.get('new') === '1' && CAN_MANAGE) { window.location.replace(BASE + '/baru' + (/^\d{4}-\d{2}-\d{2}$/.test(q.get('tanggal') || '') ? '?tanggal=' + q.get('tanggal') : '')); return; }

    // what needs work first, closed ones last (table order); the filter lists them in the order of the approval flow
    var URUTAN = ['draft', 'diajukan', 'disetujui', 'berjalan', 'selesai', 'ditolak', 'batal'];
    var STATUS_LIST = URUTAN.map(function (s) { return [s, STATUS[s] || s, STATUS_COLOR[s] || 'gray']; });
    var CLOSED = ['selesai', 'batal'];
    function sisaText(r) { return CLOSED.indexOf(r.status) !== -1 || r.status === 'ditolak' ? '' : T.sisa(r.start, r.end) || 'periode sudah lewat'; }
    // budget with what is spent of it; opens its details
    function uangCol(href) {
        return T.col('Anggaran', function (r) {
            var pct = r.realisasi_biaya !== null && r.anggaran > 0 ? Math.round(r.realisasi_biaya / r.anggaran * 100) : null;
            return '<a class="pk-num-link" href="' + esc(href(r)) + '" title="Lihat rincian anggaran"><b>' + rp(r.anggaran) + '</b></a>'
                + (pct !== null ? '<small class="' + (pct > 100 ? 'pk-over' : '') + '">' + pct + '% terpakai</small>' : '')
                + (r.plafon !== null && r.plafon !== undefined && r.anggaran > r.plafon ? '<small class="pk-over">melewati plafon ' + rpShort(r.plafon) + '</small>' : '');
        }, function (r) { return r.anggaran; }, { className: 'num pk-col-uang', searchable: false });
    }

    T.table('program', {
        noun: 'program', title: 'Program', url: BASE + '/data', status: STATUS_LIST, perlu: 'Tidak ada program yang menunggu tindakan Anda.',
        row: function (r) {
            var tujuan = (r.tujuan || [])[0];
            return { unit: r.brand, nama: r.nama, sub: tujuan ? TUJUAN[tujuan] || tujuan : '', tip: r.tujuan_label, cari: r.tujuan_label, href: detailUrl(r.id),
                start: r.start, end: r.end, periode: r.periode_label, ket: sisaText(r), status: r.status, catatan: r.status === 'diajukan' ? [] : r.perlu, off: ['batal', 'ditolak'].indexOf(r.status) !== -1 };
        },
        columns: [
            T.col('Campaign', function (r) { return T.campaigns((r.campaign_list || []).map(function (c) { return { nama: c.nama, status: c.status, url: cgUrl(r.id, c.id) }; })); },
                function (r) { return (r.campaign_list || []).map(function (c) { return c.nama; }).join(' '); }, { className: 'pk-cg-cell', orderable: false }),
            T.col('Capaian <small class="pk-cap-legend"><i></i>waktu berjalan</small>', function (r) {
                if (!showCapaian(r)) return '';
                var lewat = waktuLewat(r);
                return '<div class="pk-mini"' + (lewat !== null ? ' title="Capaian ' + r.capaian + '%, waktu berjalan ' + lewat + '%"' : '') + '>' + barHtml(r.capaian, brandColor(r.brand), lewat) + '<b>' + r.capaian + '%</b></div>';
            }, function (r) { return showCapaian(r) ? r.capaian : -1; }, { className: 'pk-col-capaian', searchable: false }),
            uangCol(function (r) { return detailUrl(r.id) + '?tab=anggaran'; })
        ],
        actions: function (r) {
            return [['Detail', 'btn-primary', detailUrl(r.id)]].concat(CAN_MANAGE && CLOSED.indexOf(r.status) === -1 ? [['Edit', 'btn-info', BASE + '/' + r.id + '/edit']] : []);
        },
        loaded: function (r) { $('#tabPerlu').text(r.perlu_total || 0).prop('hidden', !r.perlu_total); } // the menu badge is cached for a moment, this one is exact
    });

    // ---------- Campaign tab
    var programs = [];
    var campaignList = T.table('campaign', {
        noun: 'campaign', title: 'Campaign', url: @json(route('marketing.campaign.data')), status: STATUS_LIST,
        row: function (r) {
            return { unit: r.brand, nama: r.nama, tip: r.deskripsi, cari: r.program, href: cgUrl(r.program_id, r.id), start: r.start, end: r.end, ket: sisaText(r), status: r.status, off: ['batal', 'ditolak'].indexOf(r.status) !== -1 };
        },
        columns: [
            T.col('Program', function (r) { return '<a href="' + esc(detailUrl(r.program_id)) + '">' + esc(r.program) + '</a>'; }, function (r) { return r.program; }),
            T.col('Isi', function (r) { return ['event', 'promo', 'konten', 'live'].filter(function (t) { return r.item_counts[t]; }).map(function (t) { return '<span class="text-nowrap">' + r.item_counts[t] + ' ' + t + '</span>'; }).join(', '); }, function (r) { return r.item_count; }, { className: 'pk-col-isi', searchable: false }),
            uangCol(function (r) { return cgUrl(r.program_id, r.id) + '?tab=biaya'; })
        ],
        actions: function (r) {
            return [['Detail', 'btn-primary', cgUrl(r.program_id, r.id)]].concat(r.editable ? [['Edit', 'btn-info', cgUrl(r.program_id, r.id) + '/edit']] : []);
        },
        loaded: function (r) { programs = r.programs || []; }
    });
@if($canManage)
@include('marketing.program.partials.js_campaign_modal')
    $('#cgAdd').on('click', function () {
        var u = T.unit();
        openCampaign(null, function (r, p) {
            W.toast('Campaign dibuat, buka Detail untuk menambah event, promo atau konten');
            campaignList.saved(r.start, r.end, p.brand);
        }, programs.filter(function (p) { return !u || p.brand === u; }));
    });
@endif
});
