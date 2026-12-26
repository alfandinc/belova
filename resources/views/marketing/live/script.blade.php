$(function () {
    var W = window.MkWf, esc = W.esc;
    var BASE = @json(url('/marketing/live')), CAN_MANAGE = @json($canManage);
    var KOLOM = @json($kolom), PLATFORMS = @json($platforms), BRANDS = @json($brands), CAMPAIGNS = @json($campaigns);
    var DASH = '<span class="wf-muted">–</span>';
    var q = new URLSearchParams(window.location.search);
    var thisMonth = moment().startOf('month');
    var F = { bulan: /^20\d\d-(0[1-9]|1[0-2])$/.test(q.get('bulan') || '') ? moment(q.get('bulan') + '-01') : thisMonth.clone(), unit: q.get('unit') || '', platform: q.get('platform') || '', host: q.get('host') || '',
        tab: q.get('tab') === 'analitik' ? 'analitik' : 'laporan', rentang: ['3', '6', '12'].indexOf(q.get('rentang')) >= 0 ? q.get('rentang') : '6', ukur: { gmv: 1, gmv_per_jam: 1, penonton: 1, produk_terjual: 1 }[q.get('ukur')] ? q.get('ukur') : 'gmv' };

    // ---------- figures as text
    function num(v, d) { return Number(v).toLocaleString('id-ID', { maximumFractionDigits: d || 0 }); }
    function durasi(menit) { var j = Math.floor(menit / 60), m = menit % 60; return (j ? j + ' jam' : '') + (j && m ? ' ' : '') + (m || !j ? m + ' mnt' : ''); }
    function angka(k, v) {
        if (v === null || v === undefined) return '–';
        var type = KOLOM[k][1];
        if (type === 'rp') return 'Rp ' + num(v);
        if (type === 'persen') return num(v, 2) + '%';
        if (type === 'detik') return v >= 60 ? Math.floor(v / 60) + ' mnt ' + v % 60 + ' dtk' : v + ' dtk';
        return num(v);
    }
    function cell(k, v) { return v === null || v === undefined ? DASH : angka(k, v); }
    function brand(v) { return BRANDS.filter(function (b) { return b.value === v; })[0]; }
    function logo(p) { return '<svg class="lv-ic is-' + p + '" aria-hidden="true"><use href="#lvIc' + p + '"/></svg>'; }
    function arah(p, teks) { return '<span class="' + (p > 0 ? 'up' : p < 0 ? 'down' : 'wf-muted') + '">' + (p > 0 ? '▲ ' : p < 0 ? '▼ ' : '') + teks + '</span>'; }

    // ---------- report of the month
    function params() {
        var o = { bulan: F.bulan.format('YYYY-MM') };
        ['unit', 'platform', 'host'].forEach(function (k) { if (F[k]) o[k] = F[k]; });
        return o;
    }
    var dt = $('#lvTable').DataTable({
        data: [], pageLength: 25, autoWidth: false, order: [[1, 'desc']],
        dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>><'pk-scrollx't><'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        columns: [
            { title: 'Unit', data: 'brand', orderable: false, className: 'text-center', width: 44, render: function (v, t) { return t === 'display' ? '<span title="' + esc(v) + '">' + W.unitLogo(brand(v), v, true) + '</span>' : v; } },
            { title: 'Tanggal', data: 'mulai', className: 'text-nowrap', render: function (v, t) { return t === 'display' ? moment(v).date() + ' ' + W.BULAN[moment(v).month()] : v; } },
            { title: 'Jam', data: null, className: 'text-nowrap', render: function (r) { return r.mulai.slice(11).replace(':', '.') + ' – ' + r.selesai.slice(11).replace(':', '.'); } },
            { title: 'Durasi', data: 'menit', className: 'num', render: function (v, t) { return t === 'display' ? durasi(v) : v; } },
            { title: 'Platform', data: 'platform', render: function (v, t) { return t === 'display' ? '<span class="lv-pf">' + logo(v) + esc(v) + '</span>' : v; } },
            { title: 'Host', data: 'host', render: function (v, t) { return t === 'display' ? esc(v) : v; } },
            { title: 'Topik', data: 'topik', className: 'pk-col-program', render: function (v, t, r) { return t === 'display' ? '<a class="pk-cell-name" href="' + BASE + '?open=' + r.session_id + '">' + esc(v) + '</a>' : v; } }
        ].concat(['penonton', 'tayangan', 'produk_terjual', 'gmv'].map(function (k) {
            return { title: { penonton: 'Penonton', tayangan: 'Tayangan', produk_terjual: 'Terjual', gmv: 'GMV' }[k], data: k, className: 'num', searchable: false, render: function (v, t) { return t === 'display' ? cell(k, v) : v === null ? -1 : v; } };
        }), [
            { title: 'Campaign', data: 'campaign', render: function (c, t) { return !c ? (t === 'display' ? DASH : '') : t !== 'display' ? c.nama : c.url ? '<a href="' + esc(c.url) + '">' + esc(c.nama) + '</a>' : esc(c.nama); } },
            { title: 'Aksi', data: null, orderable: false, searchable: false, className: 'text-nowrap', render: function () {
                return '<div class="btn-group btn-group-sm" role="group"><button type="button" class="btn btn-primary lv-open">Detail</button>'
                    + (CAN_MANAGE ? '<button type="button" class="btn btn-info lv-edit">Edit</button><button type="button" class="btn btn-danger lv-del">Hapus</button>' : '') + '</div>';
            } }
        ]),
        createdRow: function (tr) { $(tr).addClass('pk-link'); },
        drawCallback: function () { W.stackTable(this); },
        language: {
            lengthMenu: 'Tampilkan _MENU_ data', search: 'Cari:', info: '_START_–_END_ dari _TOTAL_ baris', infoEmpty: 'Tidak ada live', infoFiltered: '(disaring dari _MAX_)',
            zeroRecords: 'Tidak ada live yang cocok', emptyTable: 'Memuat…', paginate: { first: 'Pertama', last: 'Terakhir', next: 'Berikutnya', previous: 'Sebelumnya' }
        }
    });

    function kpi(label, nilai, ini, lalu, ket) {
        var p = lalu > 0 && ini !== null ? Math.round((ini - lalu) / lalu * 100) : null;
        return '<div class="pk-kpi"><div class="pk-kpi-l"><span>' + label + '</span></div><div class="pk-kpi-b"><span class="pk-kpi-v">' + nilai + '</span>'
            + (p !== null ? '<span class="pk-kpi-s" title="Dibanding ' + esc(ket) + '">' + arah(p, Math.abs(p) + '%') + '</span>' : '') + '</div></div>';
    }
    function rekap(id, rows) {
        $('#' + id + ' tbody').html(rows.length ? rows.map(function (r) {
            return '<tr><td>' + esc(r.nama) + '</td><td class="num">' + r.sesi + '</td><td class="num">' + num(r.penonton_per_sesi) + '</td><td class="num">' + cell('gmv', r.gmv) + '</td><td class="num">' + cell('gmv_per_jam', r.gmv_per_jam) + '</td></tr>';
        }).join('') : '<tr class="pk-empty-row"><td colspan="5">Belum ada live.</td></tr>');
    }
    function fillHosts(hosts) {
        $('.lv-filter[data-k=host]').html('<option value="">Semua host</option>' + hosts.map(function (h) { return '<option value="' + esc(h) + '">' + esc(h) + '</option>'; }).join('')).val(F.host);
        $('#lvHosts').html(hosts.map(function (h) { return '<option value="' + esc(h) + '">'; }).join(''));
    }
    function kpis(a, b, k) {
        $('#lvKpi').html(kpi('Live', num(a.sesi), a.sesi, b.sesi, k) + kpi('Jam live', durasi(a.menit), a.menit, b.menit, k) + kpi('Penonton', num(a.penonton), a.penonton, b.penonton, k)
            + kpi('Produk terjual', angka('produk_terjual', a.produk_terjual), a.produk_terjual, b.produk_terjual, k) + kpi('GMV', angka('gmv', a.gmv), a.gmv, b.gmv, k)
            + kpi('GMV per jam', angka('gmv_per_jam', a.gmv_per_jam), a.gmv_per_jam, b.gmv_per_jam, k));
    }

    // ---------- analytics: one figure (F.ukur) is ranked and drawn everywhere, the month table shows them all
    var UKUR = { gmv: 'GMV', gmv_per_jam: 'GMV per jam', penonton: 'penonton', produk_terjual: 'produk terjual' }, AN = null, chart = null;
    var HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'], JAM = ['Pagi (05–11)', 'Siang (11–15)', 'Sore (15–18)', 'Malam (18–05)'];
    function isRp() { return F.ukur.indexOf('gmv') === 0; }
    function pendek(v) { // short figure for the axis and the heatmap: 7,45 jt
        var a = Math.abs(v), s = a >= 1e9 ? [1e9, ' M'] : a >= 1e6 ? [1e6, ' jt'] : a >= 1e4 ? [1e3, ' rb'] : [1, ''];
        return num(v / s[0], s[0] > 1 && a / s[0] < 100 ? 1 : 0) + s[1];
    }
    function beda(ini, lalu, ket) {
        if (!(lalu > 0) || ini === null || ini === undefined) return '';
        var p = Math.round((ini - lalu) / lalu * 100);
        return '<small title="' + esc(ket) + '">' + arah(p, num(Math.abs(p)) + '%') + '</small>';
    }
    function tabs() {
        var an = F.tab === 'analitik';
        $('#lvTabs .pk-tab').each(function () { var on = $(this).data('tab') === F.tab; $(this).toggleClass('active', on).attr('aria-selected', on ? 'true' : 'false'); });
        $('#lvPaneLaporan').prop('hidden', an); $('#lvPaneAnalitik').prop('hidden', !an);
        $('#lvExcel').toggleClass('d-none', an); $('#lvRentang, #lvUkur').toggleClass('d-none', !an);
        $('#lvRentang').val(F.rentang);
        $('#lvUkur button').each(function () { var on = $(this).data('k') === F.ukur; $(this).toggleClass('active', on).attr('aria-pressed', on ? 'true' : 'false'); });
    }
    function alamat() {
        var p = params();
        if (F.tab === 'analitik') { p.tab = F.tab; p.rentang = F.rentang; p.ukur = F.ukur; }
        window.history.replaceState(null, '', BASE + '?' + $.param(p));
    }
    function analitik(mine, p) {
        $('#lvPaneAnalitik').addClass('lv-muat');
        $.getJSON(BASE + '/analitik', $.extend({ rentang: F.rentang }, p)).done(function (r) {
            if (mine !== ticket) return;
            AN = r; fillHosts(r.hosts); kpis(r.ringkasan, r.sebelum, r.sebelum_label); gambar();
        }).fail(function (xhr) { if (mine === ticket) Swal.fire('Gagal', W.errorMessage(xhr, 'Analitik live tidak bisa dimuat.'), 'error'); })
            .always(function () { if (mine === ticket) $('#lvPaneAnalitik').removeClass('lv-muat'); });
    }
    /** Highest first; without the figure, or at zero, there is nothing to rank. */
    function ranking(id, rows, max, nama, ket, kosong) {
        var u = F.ukur;
        rows = rows.filter(function (r) { return r[u] > 0; }).sort(function (a, b) { return b[u] - a[u]; }).slice(0, max);
        $('#' + id + ' tbody').html(rows.length ? rows.map(function (r, i) {
            return '<tr><td class="lv-no">' + (i + 1) + '</td><td>' + nama(r) + '<small>' + ket(r) + '</small></td><td class="lv-col-bar"><span class="lv-bar" style="width:' + (r[u] / rows[0][u] * 100).toFixed(1) + '%"></span></td>'
                + '<td class="num">' + angka(u, r[u]) + (r.sebelum ? beda(r[u], r.sebelum[u], AN.sebelum_label + ': ' + angka(u, r.sebelum[u])) : '') + '</td></tr>';
        }).join('') : '<tr class="pk-empty-row"><td>' + kosong + '</td></tr>');
    }
    function gambar() {
        var u = F.ukur, r = AN, tgl = function (v) { var d = moment(v); return d.date() + ' ' + W.BULAN[d.month()] + ' ' + d.year(); };
        var jumlah = function (x) { return x.sesi + ' live · ' + durasi(x.menit); }, kosong = 'Belum ada ' + UKUR[u] + ' di periode dan filter ini.';
        $('.lv-ukur').each(function () { $(this).text($(this).parent().is('h6') ? UKUR[u].charAt(0).toUpperCase() + UKUR[u].slice(1) : UKUR[u]); });
        $('#anPerLive').toggle(u !== 'gmv_per_jam');
        $('#anPeriode').text(r.periode); $('#anLalu').text(r.sebelum_label);
        $('#anBerjalan').text(r.hari_ini ? ' ' + W.BULAN_PANJANG[F.bulan.month()] + ' masih berjalan, jadi dibanding tanggal 1–' + r.hari_ini + ' bulan sebelumnya.' : '');
        // months, the newest on top
        $('#anBulan tbody').html(r.per_bulan.slice().reverse().map(function (b) {
            var m = moment(b.bulan + '-01'), s = b.sebelum, ket = 'Sebelumnya ';
            var td = function (k, teks, lama) { return '<td class="num">' + teks + beda(b[k], s[k], ket + lama) + '</td>'; };
            return '<tr' + (b.sesi ? '' : ' class="is-off"') + '><td class="text-nowrap">' + W.BULAN_PANJANG[m.month()] + ' ' + m.year() + (b.berjalan ? '<small>berjalan</small>' : '') + '</td>'
                + td('sesi', b.sesi, s.sesi) + td('menit', b.menit ? durasi(b.menit) : DASH, durasi(s.menit))
                + ['penonton', 'produk_terjual', 'gmv', 'gmv_per_jam'].map(function (k) { return td(k, b.sesi ? cell(k, b[k]) : DASH, angka(k, s[k])); }).join('') + '</tr>';
        }).join(''));
        grafik();
        ranking('anLive', r.live, 10, function (x) { return '<a class="pk-cell-name an-open" data-id="' + x.session_id + '" href="' + BASE + '?open=' + x.session_id + '">' + esc(x.topik) + '</a>'; },
            function (x) { return tgl(x.mulai) + ' · ' + esc(x.host) + ' · ' + esc((brand(x.brand) || {}).label || x.brand) + ' · ' + durasi(x.menit) + ' · <span title="' + x.platforms.map(esc).join(' + ') + '">' + x.platforms.map(logo).join(' ') + '</span><span class="sr-only">' + x.platforms.map(esc).join(' + ') + '</span>'; }, kosong);
        ranking('anHost', r.per_host, 10, function (x) { return '<button type="button" class="lv-pilih" data-f="host" data-v="' + esc(x.nama) + '">' + esc(x.nama) + '</button>'; }, jumlah, kosong);
        ranking('anPlat', r.per_platform, 5, function (x) { return '<button type="button" class="lv-pilih" data-f="platform" data-v="' + esc(x.nama) + '">' + logo(x.nama) + ' ' + esc(x.nama) + '</button>'; }, jumlah, kosong);
        ranking('anCampaign', r.per_campaign, 5, function (x) { return x.url ? '<a class="pk-cell-name" href="' + esc(x.url) + '">' + esc(x.nama) + '</a>' : esc(x.nama); }, jumlah, r.per_campaign.length ? kosong : 'Belum ada live yang masuk campaign di periode ini.');
        // weekday x time of day
        var puncak = Math.max.apply(null, [0].concat(r.per_waktu.map(function (w) { return w[u] || 0; })));
        $('#anWaktu').html('<thead><tr><th></th>' + JAM.map(function (j) { var x = j.split(' '); return '<th scope="col">' + x[0] + '<small>' + x[1].slice(1, -1) + '</small></th>'; }).join('') + '</tr></thead><tbody>'
            + HARI.map(function (h, i) {
                return '<tr><th scope="row">' + h + '</th>' + JAM.map(function (j) {
                    var w = r.per_waktu.filter(function (x) { return x.hari === i + 1 && x.jam === j; })[0];
                    if (!w) return '<td></td>';
                    var v = w[u], kuat = v > 0 && puncak ? 10 + Math.round(v / puncak * 40) : 0;
                    return '<td title="' + h + ' ' + esc(j) + ': ' + (v === null ? 'tidak ada ' + UKUR[u] : angka(u, Math.round(v))) + ', ' + w.sesi + ' live"' + (kuat ? ' style="background:color-mix(in srgb, var(--wf-accent) ' + kuat + '%, transparent)"' : '') + '>'
                        + (v === null ? '–' : pendek(Math.round(v))) + '<small>' + w.sesi + ' live</small></td>';
                }).join('') + '</tr>';
            }).join('') + '</tbody>');
    }
    function grafik() {
        var u = F.ukur, css = getComputedStyle(document.documentElement), warna = function (k) { return css.getPropertyValue(k).trim(); };
        var rows = AN.per_bulan, v = rows.map(function (b) { return b[u] || 0; }), max = Math.max.apply(null, v), tahun = rows[0].bulan.slice(0, 4) === rows[rows.length - 1].bulan.slice(0, 4) ? 1 : 2, rp = isRp() ? 'Rp ' : '';
        if (chart) { chart.destroy(); chart = null; }
        if (!max) { $('#anChart').html('<p class="wf-muted py-5 text-center mb-0">Belum ada ' + UKUR[u] + ' di periode dan filter ini.</p>'); return; }
        $('#anChart').empty();
        chart = new ApexCharts($('#anChart')[0], {
            chart: { type: 'bar', height: rows.length > 6 ? 420 : 300, toolbar: { show: false }, animations: { enabled: false }, background: 'transparent', fontFamily: 'inherit', foreColor: warna('--wf-muted') },
            series: [{ name: UKUR[u], data: v }], colors: [warna('--wf-accent')],
            plotOptions: { bar: { columnWidth: rows.length > 6 ? '55%' : rows.length > 3 ? '32%' : '18%', borderRadius: 4, dataLabels: { position: 'top' } } },
            // only the best month carries its figure; the table beside it has them all
            dataLabels: { enabled: true, offsetY: -20, style: { fontSize: '12px', fontWeight: 700, colors: [warna('--wf-text')] }, formatter: function (x, o) { return o.dataPointIndex === v.indexOf(max) ? rp + pendek(x) : ''; } },
            xaxis: { categories: rows.map(function (b) { var m = moment(b.bulan + '-01'); return W.BULAN[m.month()] + (tahun > 1 ? ' ' + String(m.year()).slice(2) : ''); }), axisBorder: { color: warna('--wf-border') }, axisTicks: { show: false }, labels: { rotate: -45, rotateAlways: false, hideOverlappingLabels: false }, tooltip: { enabled: false } },
            yaxis: { min: 0, forceNiceScale: true, tickAmount: 4, labels: { formatter: function (x) { return rp + pendek(x); } } },
            grid: { borderColor: warna('--wf-border'), strokeDashArray: 0 }, legend: { show: false }, states: { active: { filter: { type: 'none' } } },
            tooltip: { theme: document.documentElement.classList.contains('theme-dark') ? 'dark' : 'light', y: { formatter: function (x, o) { var b = rows[o.dataPointIndex]; return angka(u, Math.round(x)) + ' (' + b.sesi + ' live)'; } } }
        });
        chart.render();
    }
    new MutationObserver(function () { if (AN && F.tab === 'analitik') grafik(); }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    $('#lvTabs').on('click', '.pk-tab', function () { if (F.tab !== $(this).data('tab')) { F.tab = $(this).data('tab'); load(); } });
    $('#lvRentang').on('change', function () { F.rentang = this.value; load(); });
    $('#lvUkur').on('click', 'button', function () { F.ukur = $(this).data('k'); tabs(); alamat(); if (AN) gambar(); });
    $('#lvPaneAnalitik').on('click', '.lv-pilih', function () { F[$(this).data('f')] = String($(this).data('v')); load(); });
    $('#lvPaneAnalitik').on('click', '.an-open', function (e) { if (e.ctrlKey || e.metaKey || e.shiftKey) return; e.preventDefault(); openDetail($(this).data('id')); });

    var ticket = 0;
    function load() {
        var mine = ++ticket, p = params();
        $('#lvBulan').text(W.monthTitle(F.bulan));
        $('.lv-step[data-step=1]').prop('disabled', !F.bulan.isBefore(thisMonth));
        $('.lv-filter').each(function () { this.value = F[$(this).data('k')]; });
        $('#lvReset').toggleClass('d-none', !(F.unit || F.platform || F.host));
        $('#lvExcel').attr('href', BASE + '/excel?' + $.param(p));
        tabs(); alamat();
        if (F.tab === 'analitik') return analitik(mine, p);
        $.getJSON(BASE + '/data', p).done(function (r) {
            if (mine !== ticket) return;
            var a = r.ringkasan, b = r.sebelum, k = r.sebelum_label;
            fillHosts(r.hosts); kpis(a, b, k);
            dt.settings()[0].oLanguage.sEmptyTable = 'Belum ada live di ' + esc(W.monthTitle(F.bulan)) + (F.unit || F.platform || F.host ? ' dengan filter ini' : '') + '.';
            dt.clear().rows.add(r.data).draw();
            rekap('lvHost', r.per_host); rekap('lvJam', r.per_jam); rekap('lvPlat', r.per_platform);
        }).fail(function (xhr) { if (mine === ticket) Swal.fire('Gagal', W.errorMessage(xhr, 'Laporan live tidak bisa dimuat.'), 'error'); });
    }
    $('.lv-step').on('click', function () { F.bulan.add(Number($(this).data('step')), 'month'); load(); });
    $('.lv-filter').on('change', function () { F[$(this).data('k')] = this.value; load(); });
    $('#lvReset').on('click', function () { F.unit = F.platform = F.host = ''; load(); });

    // ---------- detail
    var CUR = null, buka = 0;
    /** Shows the window at once and fills it when the live has arrived; a closed or reopened window ignores the answer. */
    function ambil(id, $m, isi) {
        var mine = ++buka, siap = false, gagal = false;
        $m.off('.lv').on('shown.bs.modal.lv', function () { siap = true; if (gagal) $m.modal('hide'); }).on('hide.bs.modal.lv', function () { if (mine === buka) buka++; }).modal('show');
        get(id).done(function (s) { if (mine === buka) isi(s); }).fail(function () { gagal = true; if (siap && mine === buka) $m.modal('hide'); });
    }
    function get(id) { return $.getJSON(BASE + '/' + id).fail(function (xhr) { Swal.fire('Gagal', xhr.status === 404 ? 'Live ini sudah dihapus.' : W.errorMessage(xhr, 'Live tidak bisa dibuka.'), 'error'); }); }
    function metric(h, k) {
        var p = h.banding[k];
        return '<div class="lv-m"><small>' + esc(KOLOM[k][0]) + '</small><b>' + angka(k, h.angka[k]) + '</b>' + (p ? arah(p, num(Math.abs(p), 2) + '%') : '') + '</div>';
    }
    /** The table already has the figures: they are shown at once, the comparison and the screenshot follow. */
    function openDetail(id) {
        var urut = Object.keys(PLATFORMS), rows = dt.rows().data().toArray().filter(function (r) { return r.session_id === Number(id); }), r = rows[0];
        rows.sort(function (a, b) { return urut.indexOf(a.platform) - urut.indexOf(b.platform); });
        CUR = null; $('#lvDetailEdit').prop('disabled', true);
        if (r) detail({ topik: r.topik, brand: r.brand, host: r.host, tanggal: r.mulai.slice(0, 10), jam_mulai: r.mulai.slice(11), jam_selesai: r.selesai.slice(11), menit: r.menit, campaign: r.campaign, catatan: r.catatan, dibuat_oleh: r.dibuat_oleh,
            hasil: rows.map(function (x) { return { platform: x.platform, muat: true, banding: {}, angka: x }; }) });
        else { $('#lvDetailTitle').text('Live'); $('#lvDetailBody').html('<p class="wf-muted mb-0">Memuat…</p>'); }
        ambil(id, $('#lvDetail'), function (s) { CUR = s; $('#lvDetailEdit').prop('disabled', false); detail(s); });
    }
    function detail(s) {
        var d = moment(s.tanggal);
        $('#lvDetailTitle').text(s.topik);
        var info = [['Unit', esc((brand(s.brand) || {}).label || s.brand)], ['Host', esc(s.host)], ['Waktu', esc(W.dayTitle(d)) + ', ' + s.jam_mulai.replace(':', '.') + ' – ' + s.jam_selesai.replace(':', '.') + ' (' + durasi(s.menit) + ')'],
            ['Campaign', s.campaign ? (s.campaign.url ? '<a href="' + esc(s.campaign.url) + '">' + esc(s.campaign.nama) + '</a>' : esc(s.campaign.nama)) : DASH]];
        if (s.catatan) info.push(['Catatan', '<span style="white-space:pre-wrap">' + esc(s.catatan) + '</span>']);
        if (s.dibuat_oleh) info.push(['Dicatat oleh', esc(s.dibuat_oleh)]);
        $('#lvDetailBody').html('<div class="pk-info d-block mb-3"><dl>' + info.map(function (r) { return '<dt>' + r[0] + '</dt><dd>' + r[1] + '</dd>'; }).join('') + '</dl></div>'
            + s.hasil.map(function (h) {
                var ks = PLATFORMS[h.platform].kolom, i = ks.indexOf('penonton') + 1;
                return '<section class="lv-det"><div class="lv-det-head"><b>' + logo(h.platform) + esc(h.platform) + '</b>' + (h.screenshot ? '<a class="btn btn-sm btn-outline-secondary" href="' + esc(h.screenshot) + '" target="_blank" rel="noopener"><i class="far fa-image mr-1"></i>Lihat screenshot</a>' : '') + '</div>'
                    + '<div class="lv-grid is-top">' + ks.slice(0, i).map(function (k) { return metric(h, k); }).join('') + '</div><div class="lv-grid">' + ks.slice(i).map(function (k) { return metric(h, k); }).join('') + '</div>'
                    + '<p class="wf-muted small mb-0 mt-2">' + (h.muat ? 'Memuat pembanding…' : h.jumlah_pembanding ? 'Panah: dibanding rata-rata ' + h.jumlah_pembanding + ' live ' + esc(h.platform) + ' sebelumnya di unit ini.' : 'Live ' + esc(h.platform) + ' pertama di unit ini, belum ada pembanding.') + '</p></section>';
            }).join(''));
    }
    function rowOf(el) { return dt.row($(el).closest('tr')).data(); }
    $('#lvTable').on('click', 'tbody tr.pk-link', function (e) {
        var $a = $(e.target).closest('a, button', this);
        if (($a.length && !$a.is('.pk-cell-name, .lv-open')) || e.ctrlKey || e.metaKey || e.shiftKey) return;
        e.preventDefault();
        openDetail(rowOf(this).session_id);
    });

    // ---------- tambah / edit
    if (CAN_MANAGE) {
        var $form = $('#lvForm'), ID = null;
        $('#lvUnits').html(BRANDS.map(function (b) {
            return '<button type="button" class="pk-unit-opt" role="radio" aria-checked="false" data-v="' + esc(b.value) + '">' + W.unitLogo(b, b.value) + '<span>' + esc(b.label) + '</span></button>';
        }).join(''));
        var setUnit = function (v) {
            $('#lvBrand').val(v || ''); $('#lvUnits').toggleClass('has-on', !!v);
            $('#lvUnits .pk-unit-opt').each(function () { var on = $(this).data('v') === v; $(this).toggleClass('is-on', on).attr('aria-checked', on ? 'true' : 'false'); });
        };
        $('#lvCampaign').select2({ width: '100%', minimumResultsForSearch: 0, dropdownParent: $('#lvModal'), language: { noResults: function () { return 'Campaign tidak ditemukan'; } } });

        // ---- fill the TikTok figures from the picture (read in this browser; the reader is loaded the first time it is needed)
        var OCR = @json(asset('vendor/tesseract')), OCR_JS = [OCR + '/tesseract.min.js', @json(asset('js/marketing-live-ocr.js') . '?v=' . @filemtime(public_path('js/marketing-live-ocr.js')))], pembaca = null, giliran = 0;
        var muat = function () {
            pembaca = pembaca || OCR_JS.reduce(function (p, url) { return p.then(function () { return $.ajax({ url: url, dataType: 'script', cache: true }); }); }, $.Deferred().resolve()).then(function () { LiveOcr.base(OCR); });
            pembaca.catch(function () { pembaca = null; });
            return pembaca;
        };
        var nama = function (keys) { return keys.map(function (k) { return esc(KOLOM[k][0]); }).join(', '); };
        var isiDariGambar = function ($s, gambar) {
            var mine = ++giliran, $sec = $s.closest('.lv-plat'), $info = $s.find('.lv-baca-info').prop('hidden', false), $b = $s.find('.lv-baca').prop('disabled', true);
            var masih = function () { return mine === giliran; };
            var tulis = function (baris) { $info.html(baris.map(function (b) { return '<div class="' + (b[0] || '') + '">' + b[1] + '</div>'; }).join('')); };
            tulis([['wf-muted', 'Menyiapkan pembaca gambar…']]);
            $sec.find('.lv-terisi').val('').trigger('input'); // figures of an earlier picture
            Promise.resolve(muat()).then(function () {
                return LiveOcr.read(gambar, PLATFORMS.TikTok.kolom.map(function (k) { return { key: k, label: KOLOM[k][0], type: KOLOM[k][1] }; }), function (p) {
                    if (masih()) tulis([['wf-muted', 'Membaca gambar… ' + Math.round(p * 100) + '%']]);
                    return masih();
                });
            }).then(function (r) {
                if (!r || !masih()) return;
                if (r.nama.length < 4) { tulis([['text-danger', 'Laporan LIVE TikTok tidak ditemukan di gambar ini. Isi angkanya manual.']]); return; }
                var isi = 0, beda = [], kosong = [], baris = [], v = {};
                $.each(r.nilai, function (k, t) { v[k] = Number(t.replace(',', '.')); });
                $sec.find('[data-k]').each(function () {
                    var $f = $(this), k = $f.data('k'), t = r.nilai[k], ada = $.trim($f.val());
                    if (t === undefined) { if (!ada) kosong.push(k); return; }
                    var teks = KOLOM[k][1] === 'detik' ? t : num(v[k], 2);
                    if (ada && ada !== teks) { beda.push(esc(KOLOM[k][0]) + ' (di gambar ' + teks + ')'); return; } // typed by hand: kept
                    if (!ada) { $f.val(teks).trigger('input').addClass('lv-terisi'); isi++; }
                });
                baris.push(['', isi ? '<b>' + isi + ' angka terisi dari gambar.</b> Cek dulu sebelum disimpan.' : 'Tidak ada isian kosong yang bisa diisi dari gambar.']);
                if (kosong.length) baris.push(['text-danger', 'Tidak terbaca, isi manual: ' + nama(kosong) + '.']);
                if (beda.length) baris.push(['text-danger', 'Berbeda dengan isian Anda, tidak diubah: ' + beda.join(', ') + '.']);
                // TikTok's own calculated figures check the ones they are made of
                var cek = function (hasil, a, b, kali, toleransi) { return v[hasil] === undefined || v[a] === undefined || !v[b] || Math.abs(v[a] / v[b] * kali - v[hasil]) <= toleransi; };
                if (!cek('rasio_ketuk', 'tayangan', 'impresi', 100, 0.02)) baris.push(['text-danger', 'Impresi, Tayangan dan Rasio ketuk tayang di gambar tidak cocok. Cek ketiganya.']);
                if (!cek('gpm', 'gmv', 'tayangan', 1000, 1)) baris.push(['text-danger', 'GMV, Tayangan dan GPM di gambar tidak cocok. Cek ketiganya.']);
                tulis(baris);
            }).catch(function () { if (masih()) tulis([['text-danger', 'Gambar tidak bisa dibaca. Isi angkanya manual, atau coba lagi.']]); })
                .then(function () { if (masih()) $b.prop('disabled', false); });
        };
        var berhentiBaca = function ($s) { giliran++; $s.find('.lv-baca-info').prop('hidden', true).empty(); $s.find('.lv-baca').prop('disabled', false); };
        $form.on('input', '.lv-terisi', function () { $(this).removeClass('lv-terisi'); });
        $form.on('click', '.lv-baca', function () {
            var $s = $(this).closest('.lv-shot'), f = $s.find('input[type=file]')[0].files[0];
            if (f) { isiDariGambar($s, f); return; }
            fetch($s.data('url')).then(function (r) { if (!r.ok) throw r; return r.blob(); }).then(function (b) { isiDariGambar($s, b); }).catch(function () { Swal.fire('Gagal', 'Screenshot tersimpan tidak bisa dibuka.', 'error'); });
        });

        // screenshot: s = { url, nama } shows the picture, null shows the drop area
        var shot = function ($s, s) {
            var lama = $s.data('blob');
            if (lama) URL.revokeObjectURL(lama);
            if ($s.find('.lv-baca').length) berhentiBaca($s);
            $s.data('blob', s && s.blob ? s.url : null);
            $s.find('.lv-drop').prop('hidden', !!s); $s.find('.lv-shot-on').prop('hidden', !s);
            if (!s) return;
            $s.find('.lv-shot-on a').attr('href', s.url); $s.find('.lv-shot-on img').attr('src', s.url);
            $s.find('.lv-shot-ket').text(s.nama).attr('title', s.nama);
        };
        var tersimpan = function ($s) { return $s.data('url') && !$s.find('.lv-shot-hapus').val() ? { url: $s.data('url'), nama: 'Screenshot tersimpan' } : null; };
        $form.on('change', '.lv-shot input[type=file]', function () {
            var $s = $(this).closest('.lv-shot'), f = this.files[0], salah = !f ? '' : !/^image\/(jpeg|png|webp)$/.test(f.type) ? 'Screenshot harus JPG, PNG atau WEBP.' : f.size > 5 * 1024 * 1024 ? 'Screenshot maksimal 5 MB.' : '';
            $s.find('.lv-err').remove();
            if (salah) { this.value = ''; f = null; $s.append('<div class="lv-err" role="alert">' + salah + '</div>'); }
            shot($s, f ? { url: URL.createObjectURL(f), blob: true, nama: f.name } : tersimpan($s));
            if (f && $s.find('.lv-baca').length) isiDariGambar($s, f);
        });
        $form.on('click', '.lv-shot-del', function () {
            var $s = $(this).closest('.lv-shot');
            $s.find('.lv-err').remove(); $s.find('input[type=file]').val('').removeClass('is-invalid'); $s.find('.lv-shot-hapus').val($s.data('url') ? 1 : '');
            shot($s, null);
        });
        $('#lvModal').on('dragover drop', function (e) { e.preventDefault(); }); // a picture dropped beside the area must not replace the page
        $form.on('dragover dragleave drop', '.lv-shot', function (e) {
            $(this).find('.lv-drop').toggleClass('is-over', e.type === 'dragover');
            var files = e.type === 'drop' ? e.originalEvent.dataTransfer.files : [];
            if (!files.length) return;
            var d = new DataTransfer(), el = $(this).find('input[type=file]')[0];
            d.items.add(files[0]); el.files = d.files; $(el).trigger('change');
        });
        var baca = function (v, type) { // same reading as the server, only for the calculated figures
            v = $.trim(v || '');
            if (!/^[\d.,]+$/.test(v)) return null;
            return type === 'persen' ? null : Number(v.replace(/[.,]/g, ''));
        };
        var menit = function () {
            var a = $('#lvMulai').val(), b = $('#lvSelesai').val();
            if (!a || !b || a === b) return null;
            var m = moment.duration(b).asMinutes() - moment.duration(a).asMinutes();
            return m < 0 ? m + 1440 : m;
        };
        var hitung = function () {
            var m = menit(), lewat = m !== null && $('#lvSelesai').val() < $('#lvMulai').val();
            $('#lvDurasi').text(m === null ? '' : '(' + durasi(m) + (lewat ? ', hari berikutnya' : '') + ')').toggleClass('text-danger', m > 720);
            $('.lv-plat').each(function () {
                var $s = $(this), v = function (k) { return baca($s.find('[data-k=' + k + ']').val(), KOLOM[k][1]); };
                var bagi = function (a, b, kali, d) { return a === null || a === undefined || !b ? null : Number((a / b * kali).toFixed(d)); };
                var o = { gmv_per_jam: bagi(v('gmv'), m, 60, 0), impresi_per_jam: bagi(v('impresi'), m, 60, 0), gpm: bagi(v('gmv'), v('tayangan'), 1000, 0), rasio_ketuk: bagi(v('tayangan'), v('impresi'), 100, 2) };
                $s.find('[data-auto]').each(function () { $(this).text(angka($(this).data('auto'), o[$(this).data('auto')])); });
            });
        };
        var campaigns = function (pilih, nama) {
            var unit = $('#lvBrand').val(), rows = CAMPAIGNS.filter(function (c) { return c.brand === unit; });
            var ada = pilih && rows.some(function (c) { return c.id === Number(pilih); });
            $('#lvCampaign').html('<option value="">' + (unit ? (rows.length || pilih ? 'Tidak termasuk campaign' : 'Tidak ada campaign terbuka') : 'Pilih unit dulu') + '</option>'
                + (pilih && !ada && nama ? '<option value="' + pilih + '">' + esc(nama) + '</option>' : '') // its campaign is closed: keep it
                + rows.map(function (c) { return '<option value="' + c.id + '">' + esc(c.text) + '</option>'; }).join('')).val(ada || nama ? String(pilih) : '').trigger('change.select2');
        };
        var platforms = function () { $('.lv-pick').each(function () { var on = this.checked; $(this).closest('.lv-pf-opt').toggleClass('is-on', on); $('.lv-plat[data-plat="' + this.value + '"]').prop('hidden', !on).find(':input').prop('disabled', !on); }); };
        var errors = function (errs) {
            $form.find('.lv-err').remove(); $form.find('.is-invalid').removeClass('is-invalid');
            var rest = [], first = null, n = 0;
            $.each(errs || {}, function (key, msgs) {
                var part = key.split('.'), msg = [].concat(msgs)[0];
                var $f = part[0] === 'platform' ? $form.find('.lv-pick').first() : $form.find('[name="' + part[0] + part.slice(1).map(function (x) { return '[' + x + ']'; }).join('') + '"]');
                n++;
                if (!$f.length) { rest.push(msg); return; }
                if (part[0] === 'platform') $f.closest('.form-group').append('<div class="lv-err">' + esc(msg) + '</div>');
                else $f.addClass('is-invalid').closest('.lv-f, .form-group, .lv-shot').append('<div class="lv-err">' + esc(msg.replace(/^(TikTok|Shopee|Instagram)(: |, )/, '').replace(/^./, function (x) { return x.toUpperCase(); })) + '</div>');
                if (!first || $f[0].compareDocumentPosition(first) & Node.DOCUMENT_POSITION_FOLLOWING) first = $f[0];
            });
            $('#lvError').prop('hidden', !n).text(rest.length ? rest.join(' ') : n ? n + ' isian perlu diperbaiki.' : '');
            if (first && first.id === 'lvBrand') first = $('#lvUnits .pk-unit-opt')[0];
            $('#lvUnits').toggleClass('is-bad-field', $('#lvBrand').hasClass('is-invalid'));
            if (first) first.focus(); else if (n) $('#lvModal').scrollTop(0);
        };
        // one line until the note needs more
        var tinggiCatatan = function () { var e = $('#lvCatatan').css('height', '')[0]; if (e.scrollHeight > e.clientHeight) e.style.height = Math.min(e.scrollHeight + 2, 140) + 'px'; };
        $('#lvCatatan').on('input', tinggiCatatan); $('#lvModal').on('shown.bs.modal', tinggiCatatan);
        var openForm = function (s, isi) {
            ID = s ? s.id : null;
            $('#lvModal').off('.lv').removeClass('is-muat').find('[type=submit]').prop('disabled', false);
            $form[0].reset(); errors(); isi = isi || {}; $form.find('.lv-terisi').removeClass('lv-terisi');
            $form.find('.lv-shot').each(function () { $(this).data('url', null).find('.lv-shot-hapus').val(''); shot($(this), null); });
            $('#lvTitle').text(s ? 'Edit Live' : 'Tambah Live');
            setUnit(s ? s.brand : isi.unit || F.unit);
            campaigns(s ? s.campaign_id : isi.campaign, s && s.campaign ? s.campaign.nama : null);
            $('#lvTanggal').val(s ? s.tanggal : moment().format('YYYY-MM-DD')).attr('max', moment().format('YYYY-MM-DD'));
            if (s) {
                ['topik', 'host', 'jam_mulai', 'jam_selesai', 'catatan'].forEach(function (k) { $form.find('[name="' + k + '"]').val(s[k] || ''); });
                s.hasil.forEach(function (h) {
                    $form.find('.lv-pick[value="' + h.platform + '"]').prop('checked', true);
                    var $s = $form.find('.lv-plat[data-plat="' + h.platform + '"]');
                    $s.find('[data-k]').each(function () { var v = h.angka[$(this).data('k')]; $(this).val(v === null || v === undefined ? '' : KOLOM[$(this).data('k')][1] === 'detik' ? v : num(v, 2)); });
                    var $x = $s.find('.lv-shot').data('url', h.screenshot || null);
                    shot($x, tersimpan($x));
                });
            } else {
                $form.find('.lv-pick[value="TikTok"]').prop('checked', true);
            }
            platforms(); hitung(); tinggiCatatan();
            $('#lvModal').modal('show');
        };
        $('#lvAdd').on('click', function () { openForm(null); });
        $('#lvUnits').on('click', '.pk-unit-opt', function () {
            var v = $(this).data('v');
            $('#lvUnits').removeClass('is-bad-field');
            if (v === $('#lvBrand').val()) return;
            setUnit(v); campaigns(null);
            $('#lvBrand').trigger('change'); // clears its error
        });
        $form.on('change', '.lv-pick', function () { platforms(); hitung(); });
        $form.on('input change', '#lvMulai, #lvSelesai, [data-k]', hitung);
        $form.on('input change', '.is-invalid', function () { $(this).removeClass('is-invalid').closest('.lv-f, .form-group, .lv-shot').find('.lv-err').remove();
            var n = $form.find('.lv-err').length;
            $('#lvError').prop('hidden', !n).text(n ? n + ' isian perlu diperbaiki.' : '');
        });
        $form.on('submit', function (e) {
            e.preventDefault();
            errors();
            giliran++; // a reading still running must not change what is being saved
            $form.find('.lv-baca').prop('disabled', false);
            var $b = $form.find('[type=submit]').prop('disabled', true);
            $.ajax({ url: BASE + (ID ? '/' + ID : ''), method: 'POST', data: new FormData(this), processData: false, contentType: false }).done(function (r) {
                $('#lvModal').modal('hide');
                W.toast('Live disimpan');
                F.bulan = moment(r.bulan + '-01'); // the saved live stays in view
                if (F.unit && F.unit !== $('#lvBrand').val()) F.unit = '';
                F.platform = F.host = '';
                load();
            }).fail(function (xhr) {
                var j = xhr.responseJSON || {};
                errors(xhr.status === 422 && j.errors ? j.errors : { _: W.errorMessage(xhr, 'Live gagal disimpan. Coba lagi.') });
            }).always(function () { $b.prop('disabled', false); });
        });
        var edit = function (id) {
            errors(); $('#lvTitle').text('Edit Live');
            $('#lvModal').addClass('is-muat').find('[type=submit]').prop('disabled', true);
            ambil(id, $('#lvModal'), openForm);
        };
        $('#lvTable').on('click', '.lv-edit', function () { edit(rowOf(this).session_id); });
        $('#lvDetailEdit').on('click', function () { $('#lvDetail').one('hidden.bs.modal', function () { openForm(CUR); }).modal('hide'); });
        $('#lvTable').on('click', '.lv-del', function () {
            var r = rowOf(this);
            Swal.fire({ icon: 'warning', title: 'Hapus live ini?', html: '<b>' + esc(r.topik) + '</b><br>' + esc(W.date(r.mulai)) + '<br><small>Hasil di semua platform dan screenshot-nya ikut terhapus.</small>', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#f5325c' }).then(function (x) {
                if (!x.isConfirmed) return;
                $.ajax({ url: BASE + '/' + r.session_id, method: 'DELETE' }).done(function () { W.toast('Live dihapus'); load(); }).fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Live tidak bisa dihapus.'), 'error'); });
            });
        });
        if (q.get('new') === '1') { // from a campaign page
            var cg = CAMPAIGNS.filter(function (c) { return String(c.id) === q.get('campaign'); })[0];
            openForm(null, cg ? { unit: cg.brand, campaign: cg.id } : {});
        }
    }
    if (/^\d+$/.test(q.get('open') || '')) openDetail(q.get('open'));
    load();
});
