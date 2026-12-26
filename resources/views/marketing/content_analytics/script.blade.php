{{-- tab Analitik: included inside the script of content_plan/index (uses its W, esc, BRAND_META, CAN_MANAGE, openPlan, openIgAccounts) --}}
(function () {
    var ENABLED = @json($insightEnabled);
    var DATA_URL = @json(route('marketing.content-analytics.data'));
    var PLAN_URL = @json(url('/marketing/content-plan'));
    var BRANDS = BRAND_META;
    var range = '30', sortBy = 'views', group = 'pilar', data = null, seq = 0;
    try { range = localStorage.getItem('ca_range') || '30'; } catch (e) {}

    // 12400 -> "12,4rb"
    function num(n) {
        if (n === null || n === undefined) return '–';
        if (Math.abs(n) >= 1000000) return (n / 1000000).toFixed(1).replace('.0', '').replace('.', ',') + 'jt';
        if (Math.abs(n) >= 10000) return (n / 1000).toFixed(1).replace('.0', '').replace('.', ',') + 'rb';
        return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }
    function pct(n) { return n === null || n === undefined ? '–' : String(n).replace('.', ',') + '%'; }

    // ---- period
    function periodDates() {
        var end = moment().startOf('day'), start;
        if (range === 'month') { start = moment().startOf('month'); }
        else if (range === 'lastmonth') { start = moment().subtract(1, 'month').startOf('month'); end = moment().subtract(1, 'month').endOf('month').startOf('day'); }
        else if (range === 'custom') {
            start = moment($('#caStart').val() || moment().subtract(29, 'days').format('YYYY-MM-DD'));
            end = moment($('#caEnd').val() || moment().format('YYYY-MM-DD'));
        } else { start = moment().subtract(parseInt(range, 10) - 1, 'days').startOf('day'); }
        return { start: start, end: end };
    }
    function setRangeUi() {
        $('#caRange button').each(function () { $(this).toggleClass('active', String($(this).data('range')) === range); });
        $('#caDates').toggleClass('is-on', range === 'custom');
        if (range === 'custom' && !$('#caStart').val()) {
            $('#caStart').val(moment().subtract(29, 'days').format('YYYY-MM-DD'));
            $('#caEnd').val(moment().format('YYYY-MM-DD'));
        }
    }
    $('#caRange').on('click', 'button', function () {
        range = String($(this).data('range'));
        try { localStorage.setItem('ca_range', range); } catch (e) {}
        setRangeUi();
        load();
    });
    $('#caStart, #caEnd, #caBrand, #caPilar, #caJenis').on('change', load);

    function drawCharts() {
        if (!data) return;
        renderTrend();
        renderFollowers();
    }

    function load() {
        var p = periodDates();
        if (p.end.isBefore(p.start)) return;
        var my = ++seq;
        $('#caBody').addClass('ca-loading');
        $.getJSON(DATA_URL, {
            start: p.start.format('YYYY-MM-DD'), end: p.end.format('YYYY-MM-DD'),
            brand: $('#caBrand').val(), pilar: $('#caPilar').val(), jenis: $('#caJenis').val(), account: selectedAccount
        }).done(function (r) {
            if (my !== seq) return;
            data = r;
            render();
        }).fail(function (xhr) {
            Swal.fire('Gagal', W.errorMessage(xhr), 'error');
        }).always(function () { if (my === seq) $('#caBody').removeClass('ca-loading'); });
    }

    function render() {
        var pd = data.period;
        $('#caPeriod').html('<strong>' + esc(W.date(pd.start, { weekday: false })) + ' – ' + esc(W.date(pd.end, { weekday: false, year: true })) + '</strong>'
            + ' (' + pd.days + ' hari) · dibanding ' + esc(W.date(pd.prev_start, { weekday: false })) + ' – ' + esc(W.date(pd.prev_end, { weekday: false })));
        renderKpis();
        drawCharts();
        renderHighlights();
        renderPostingTime();
        renderTeam();
        renderTable();
        renderBreakdown();
        $('#caFoot').html('<i class="fab fa-instagram mr-1"></i>Data dari Instagram (' + data.tracked + ' konten terlacak'
            + (data.last_update ? ', update terakhir ' + esc(W.date(data.last_update, { time: true })) : '') + '). '
            + 'Views periode = pertambahan views selama periode. Engagement rate = (likes + komentar + saves + shares) ÷ reach; konten dengan reach di bawah 50 tidak dihitung.');
    }

    // ---- figures: value + change against the previous period, like Live
    function arrow(ch, unit, invert) {
        if (ch === null || ch === undefined) return '';
        var good = invert ? ch < 0 : ch > 0, cls = ch === 0 ? '' : (good ? 'up' : 'down');
        return '<span class="pk-kpi-s" title="Dibanding periode sebelumnya"><span class="' + cls + '">' + (ch > 0 ? '▲ ' : (ch < 0 ? '▼ ' : '')) + num1(Math.abs(ch)) + unit + '</span></span>';
    }
    function num1(n) { return String(n).replace('.', ','); }
    function kpi(label, value, change, title) {
        return '<div class="pk-kpi"' + (title ? ' title="' + esc(title) + '"' : '') + '><div class="pk-kpi-l"><span>' + esc(label) + '</span></div>'
            + '<div class="pk-kpi-b"><span class="pk-kpi-v">' + value + '</span>' + change + '</div></div>';
    }
    var KPIS = [
        { key: 'views', label: 'Views baru', fmt: num, unit: '%' },
        { key: 'interactions', label: 'Interaksi baru', fmt: num, unit: '%', title: 'Likes + komentar + saves + shares selama periode' },
        { key: 'published', label: 'Konten tayang', fmt: num, unit: '%' },
        { key: 'avg_views', label: 'Rata-rata views', fmt: num, unit: '%', title: 'Per konten yang tayang di periode ini' },
        { key: 'avg_er', label: 'Engagement rate', fmt: pct, unit: ' poin' },
        { key: 'on_time', label: 'Tepat waktu', fmt: pct, unit: ' poin', title: 'Tayang paling lambat 30 menit dari jadwal' }
    ];
    function renderKpis() {
        $('#caKpis').html(KPIS.map(function (k) {
            var d = data.kpi[k.key] || {};
            return kpi(k.label, k.fmt(d.value), arrow(d.change, k.unit), k.title);
        }).join(''));
    }

    // ---- chart helpers: every chart is drawn at the real pixel width of its box, so lines and text
    // keep their shape on any screen (no stretching); they are redrawn when the window is resized
    function dayLabel(iso) { var m = moment(iso); return m.date() + ' ' + W.BULAN[m.month()]; }
    function boxWidth(sel) { return Math.max(300, Math.floor($(sel).width() || 600)); }
    function svgOpen(w, h, label) { return '<svg width="' + w + '" height="' + h + '" viewBox="0 0 ' + w + ' ' + h + '" role="img" aria-label="' + esc(label) + '">'; }
    // round axis steps (890, 891, 892 … or 0, 500, 1.000 …)
    function niceTicks(min, max, count) {
        if (min === max) { min = Math.max(0, min - 1); max += 1; }
        var raw = (max - min) / count, mag = Math.pow(10, Math.floor(Math.log10(raw))), r = raw / mag;
        var step = Math.max(1, (r <= 1 ? 1 : r <= 2 ? 2 : r <= 5 ? 5 : 10) * mag);
        var ticks = [];
        for (var v = Math.floor(min / step) * step; v <= Math.ceil(max / step) * step + step / 2; v += step) ticks.push(v);
        return ticks;
    }
    function labelEvery(n, width) { return Math.max(1, Math.ceil(n / Math.max(2, Math.floor(width / 70)))); }
    function xLabels(series, cx, every, y) {
        return series.map(function (d, i) {
            return i % every === 0 ? '<text x="' + cx(i).toFixed(1) + '" y="' + y + '" text-anchor="middle">' + esc(dayLabel(d.date)) + '</text>' : '';
        }).join('');
    }

    // ---- followers per clinic
    var selectedAccount = '';
    try { selectedAccount = localStorage.getItem('ca_account') || ''; } catch (e) {}

    function growthText(growth, change) {
        if (growth === null || growth === undefined) return { cls: 'flat', text: 'belum cukup data untuk dibandingkan' };
        if (growth === 0) return { cls: 'flat', text: 'tidak berubah di periode ini' };
        return {
            cls: growth > 0 ? 'up' : 'down',
            text: (growth > 0 ? '▲ naik ' : '▼ turun ') + num(Math.abs(growth)) + ' orang' + (change !== null && change !== undefined ? ' (' + String(Math.abs(change)).replace('.', ',') + '%)' : '') + ' di periode ini'
        };
    }
    function miniSpark(values) {
        if (!values || values.length < 2) return '';
        var max = Math.max.apply(null, values), min = Math.min.apply(null, values), span = max - min || 1;
        var d = values.map(function (v, i) { return (i ? 'L' : 'M') + (i * 200 / (values.length - 1)).toFixed(1) + ' ' + (26 - (v - min) / span * 24).toFixed(1); }).join(' ');
        return '<svg viewBox="0 0 200 28" preserveAspectRatio="none"><path d="' + d + '" vector-effect="non-scaling-stroke"/></svg>';
    }
    function clinicLogo(c) {
        if (!c || !c.logo) return '<span class="ca-clinic-logo"><i class="fab fa-instagram" style="color:#E4405F"></i></span>';
        return '<span class="ca-clinic-logo' + (c.logo_bg ? ' has-bg' : '') + '"' + (c.logo_bg ? ' style="background:' + c.logo_bg + '"' : '') + '><img src="' + esc(c.logo) + '" alt=""></span>';
    }
    function accountCard(clinic, a, selected) {
        var g = growthText(a.growth, a.change);
        return '<button type="button" class="ca-clinic' + (selected ? ' is-on' : '') + '" data-account="' + a.id + '" style="--clinic:' + esc((clinic && clinic.color) || '#E4405F') + '">'
            + '<span class="ca-clinic-head">' + clinicLogo(clinic) + '<strong>' + esc(clinic ? clinic.label : 'Klinik belum dipilih') + '</strong></span>'
            + '<span class="ca-clinic-user"><i class="fab fa-instagram mr-1"></i>@' + esc(a.username || '?') + '</span>'
            + (a.followers === null ? '<span class="ca-clinic-change flat">Belum ada data followers</span>'
                : '<span class="ca-clinic-num">' + num(a.followers) + ' <small>followers</small></span><span class="ca-clinic-change ' + g.cls + '">' + esc(g.text) + '</span>')
            + (clinic ? '' : '<span class="ca-warn"><i class="fas fa-exclamation-circle mr-1"></i>Pilih kliniknya di tab Jadwal: Atur, lalu Akun Instagram</span>')
            + (a.last_error ? '<span class="ca-warn"><i class="fas fa-exclamation-triangle mr-1"></i>' + esc(a.last_error) + '</span>' : '')
            + miniSpark(a.spark) + '</button>';
    }
    // Top right: how many followers each account has, what the views have to be read against
    function renderBase(f) {
        $('#caBase').toggle(!!f);
        $('#caKpisCol').toggleClass('col-lg-8', !!f).toggleClass('col-lg-12', !f);
        if (!f) return;
        var rows = [], unlinked = [], known = [];
        var row = function (clinic, a) {
            if (a.followers !== null) known.push(a.followers);
            var warn = a.last_error || (clinic ? '' : 'Pilih kliniknya di tab Jadwal: Atur, lalu Akun Instagram');
            var change = a.followers === null ? 'belum ada data' : (a.growth ? '<span class="' + (a.growth > 0 ? 'up' : 'down') + '">' + (a.growth > 0 ? '▲ ' : '▼ ') + num(Math.abs(a.growth)) + '</span>' : (a.growth === 0 ? 'tetap' : ''));
            rows.push('<div class="ca-base-row" title="Perubahan selama periode yang dipilih">' + clinicLogo(clinic) + '<span class="who">' + esc(clinic ? clinic.label : 'Klinik belum dipilih') + '<small>@' + esc(a.username || '?') + '</small></span>'
                + '<span class="n">' + num(a.followers) + (change ? '<small>' + change + '</small>' : '') + '</span></div>' + (warn ? '<div class="ca-warn">' + esc(warn) + '</div>' : ''));
        };
        f.clinics.forEach(function (c) {
            if (!c.accounts.length) unlinked.push(c.label);
            c.accounts.forEach(function (a) { row(c, a); });
        });
        f.unassigned.forEach(function (a) { row(null, a); });
        $('#caBaseList').html(rows.join(''));
        $('#caBaseTotal').text(known.length > 1 ? num(known.reduce(function (s, n) { return s + n; }, 0)) : '');
        $('#caUnlinked').html(unlinked.length ? 'Belum terhubung: ' + esc(unlinked.join(', ')) + '.'
            + (CAN_MANAGE ? ' <a href="#" class="js-ca-connect">Hubungkan akun</a>' : '') : '').toggle(unlinked.length > 0);
    }
    function renderClinics(f) {
        var cards = [];
        var all = [];
        f.clinics.forEach(function (c) { c.accounts.forEach(function (a) { all.push(a); }); });
        f.unassigned.forEach(function (a) { all.push(a); });
        if (all.length > 1) {
            var total = all.reduce(function (s, a) { return a.followers === null ? s : s + a.followers; }, 0);
            var growth = all.some(function (a) { return a.growth === null; }) ? null : all.reduce(function (s, a) { return s + a.growth; }, 0);
            var g = growthText(growth, null);
            cards.push('<button type="button" class="ca-clinic' + (!f.selected ? ' is-on' : '') + '" data-account="">'
                + '<span class="ca-clinic-head"><span class="ca-clinic-logo"><i class="fas fa-layer-group text-muted"></i></span><strong>Semua klinik</strong></span>'
                + '<span class="ca-clinic-user">' + all.length + ' akun Instagram</span>'
                + '<span class="ca-clinic-num">' + num(total) + ' <small>followers</small></span>'
                + '<span class="ca-clinic-change ' + g.cls + '">' + esc(g.text) + '</span></button>');
        }
        f.clinics.forEach(function (c) {
            c.accounts.forEach(function (a) { cards.push(accountCard(c, a, String(f.selected) === String(a.id) || (!f.selected && all.length === 1))); });
        });
        f.unassigned.forEach(function (a) { cards.push(accountCard(null, a, String(f.selected) === String(a.id) || (!f.selected && all.length === 1))); });
        // one account: nothing to choose, its figures follow directly
        $('#caClinics').html(cards.join('')).toggleClass('is-off', all.length < 2);
        return all.some(function (a) { return a.followers !== null; });
    }
    $(document).on('click', '#caClinics button.ca-clinic', function () {
        selectedAccount = String($(this).data('account') || '');
        try { localStorage.setItem('ca_account', selectedAccount); } catch (e) {}
        load();
    });

    // invert: for "berhenti follow" going up is bad (red), going down is good (green)
    function selectedInfo(f) {
        var found = null;
        f.clinics.forEach(function (c) { c.accounts.forEach(function (a) { if (String(a.id) === String(f.selected)) found = { clinic: c, account: a }; }); });
        f.unassigned.forEach(function (a) { if (String(a.id) === String(f.selected)) found = { clinic: null, account: a }; });
        if (!found && !f.selected) {
            var only = [];
            f.clinics.forEach(function (c) { c.accounts.forEach(function (a) { only.push({ clinic: c, account: a }); }); });
            f.unassigned.forEach(function (a) { only.push({ clinic: null, account: a }); });
            if (only.length === 1) found = only[0];
        }
        return found;
    }

    function renderFollowers() {
        var f = data.followers;
        renderBase(f);
        $('#caFollowersCard').toggle(!!f);
        if (!f) return;
        var anyone = renderClinics(f);
        var d = f.detail;
        if (!d) $('#caFollowersCard').hide(); // no account connected yet: said at the top
        $('#caFollowerDetail').toggle(!!d);
        if (!d) return;

        var info = selectedInfo(f);
        var who = info ? '@' + info.account.username : 'semua akun';
        $('#caFollowerTitle').html(info
            ? clinicLogo(info.clinic) + esc(info.clinic ? info.clinic.label : 'Klinik belum dipilih') + ' <span class="wf-muted font-weight-normal">· @' + esc(info.account.username || '') + '</span>'
            : '<i class="fas fa-layer-group text-muted"></i> Semua klinik');

        var k = d.kpi, days = data.period.days;
        var growth = k.growth.value, total = k.followers.value;
        var story = 'Dalam <b>' + days + ' hari</b> ini, followers ' + esc(who) + ' ';
        if (growth === null) story += 'belum bisa dibandingkan karena datanya baru sedikit.';
        else story += (growth > 0 ? '<b>bertambah ' + num(growth) + ' orang</b>' : growth < 0 ? '<b>berkurang ' + num(-growth) + ' orang</b>' : '<b>tidak berubah</b>')
            + (total !== null ? ' (dari ' + num(total - growth) + ' menjadi ' + num(total) + ')' : '') + '.';
        if (k.new.value !== null) {
            story += ' Ada <b>' + num(k.new.value) + ' orang mulai follow</b>' + (k.unfollows.value !== null ? ' dan <b>' + num(k.unfollows.value) + ' orang berhenti follow</b>' : '') + '.';
        }
        if (k.reach.value) story += ' Konten &amp; profilnya dilihat oleh <b>' + num(k.reach.value) + ' akun</b>.';
        if (k.new.change !== null && k.new.change !== undefined && k.new.change !== 0) {
            story += ' Followers baru ' + (k.new.change > 0 ? '<b class="text-success">lebih banyak ' : '<b class="text-danger">lebih sedikit ') + String(Math.abs(k.new.change)).replace('.', ',') + '%</b> dibanding periode sebelumnya.';
        }
        // nothing fetched yet: one sentence instead of empty figures and charts
        var hasLine = d.series.some(function (x) { return x.followers !== null; }), hasFollow = d.series.some(function (x) { return x.new !== null || x.unfollows !== null; });
        var hasDemo = !!(d.demographics && d.demographics.data), hasAny = hasLine || hasFollow || hasDemo || total !== null;
        $('#caFollowersCard').toggle(hasAny || anyone);
        $('#caFollowerData').toggle(hasAny);
        $('#caFollowerStory').html(hasAny ? story : 'Belum ada data followers. Klik <b>Update insight</b>; 30 hari terakhir langsung terisi.');
        if (!hasAny) return;
        $('#caFollowBox').toggle(hasFollow);
        $('#caDemoBox').toggle(hasDemo);
        var missing = [hasFollow ? '' : 'follow dan berhenti follow per hari', hasDemo ? '' : 'usia, gender dan kota followers'].filter(Boolean).join(', serta ');
        $('#caFollowerMissing').text(missing ? 'Belum tersedia: ' + missing + ' (butuh akun dengan minimal 100 followers).' : '');

        $('#caFollowerKpis').html(
            kpi('Jumlah followers', num(total), growth === null || growth === undefined ? '' : arrow(growth, ' orang'), 'Per ' + dayLabel(data.period.end))
            + kpi('Mulai follow', num(k.new.value), arrow(k.new.change, '%'), 'Orang baru follow')
            + kpi('Berhenti follow', num(k.unfollows.value), arrow(k.unfollows.change, '%', true), 'Unfollow')
            + kpi('Jangkauan akun', num(k.reach.value), arrow(k.reach.change, '%'), 'Akun yang melihat konten atau profil'));

        renderFollowerChart(d.series);
        renderFollowChart(d.series);
        renderDemographics(d.demographics);
    }

    function renderFollowerChart(s) {
        var sel = '#caFollowerChart';
        var pts = s.filter(function (d) { return d.followers !== null; });
        if (!pts.length) { $(sel).html('<div class="wf-empty">Belum ada data followers. Klik <strong>Update insight</strong>; 30 hari terakhir langsung terisi.</div>'); return; }
        var w = boxWidth(sel), h = 250, padL = 58, padR = 14, top = 14, bottom = 196;
        var vals = pts.map(function (d) { return d.followers; });
        var ticks = niceTicks(Math.min.apply(null, vals), Math.max.apply(null, vals), 4);
        var lo = ticks[0], hi = ticks[ticks.length - 1];
        var step = (w - padL - padR) / s.length;
        var cx = function (i) { return padL + i * step + step / 2; };
        var fy = function (v) { return bottom - (v - lo) / (hi - lo || 1) * (bottom - top); };
        var grid = ticks.map(function (t) {
            return '<line class="grid" x1="' + padL + '" x2="' + (w - padR) + '" y1="' + fy(t).toFixed(1) + '" y2="' + fy(t).toFixed(1) + '"/>'
                + '<text x="' + (padL - 8) + '" y="' + (fy(t) + 4).toFixed(1) + '" text-anchor="end">' + num(t) + '</text>';
        }).join('');
        var line = '', dots = '', posts = '', first = null, last = null;
        s.forEach(function (d, i) {
            if (d.followers !== null) {
                line += (first === null ? 'M' : 'L') + cx(i).toFixed(1) + ' ' + fy(d.followers).toFixed(1) + ' ';
                if (first === null) first = i;
                last = i;
                dots += '<circle class="fdot' + (d.estimated ? ' est' : '') + '" cx="' + cx(i).toFixed(1) + '" cy="' + fy(d.followers).toFixed(1) + '" r="' + (step > 14 ? 3.5 : 2.5) + '">'
                    + '<title>' + esc(dayLabel(d.date)) + ': ' + num(d.followers) + ' followers' + (d.estimated ? ' (perkiraan)' : '') + '</title></circle>';
            }
            if (d.posted && d.posted.length) {
                posts += '<circle class="post" cx="' + cx(i).toFixed(1) + '" cy="' + (bottom + 16) + '" r="5"><title>' + esc(dayLabel(d.date)) + ' tayang: '
                    + d.posted.map(function (p) { return esc(p.judul); }).join(', ') + '</title></circle>';
            }
        });
        var area = first === null ? '' : '<path class="farea" d="' + line + 'L' + cx(last).toFixed(1) + ' ' + bottom + ' L' + cx(first).toFixed(1) + ' ' + bottom + ' Z"/>';
        $(sel).html(svgOpen(w, h, 'Jumlah followers per hari') + grid + area + '<path class="fline" d="' + line + '"/>' + dots + posts
            + xLabels(s, cx, labelEvery(s.length, w - padL), h - 6) + '</svg>');
    }

    function renderFollowChart(s) {
        var sel = '#caFollowChart';
        if (!s.some(function (d) { return d.new !== null || d.unfollows !== null; })) {
            $(sel).html('<div class="wf-muted small py-2">Rincian follow / berhenti follow per hari belum tersedia (akun di bawah 100 followers, atau belum Update insight).</div>');
            return;
        }
        var w = boxWidth(sel), h = 190, padL = 58, padR = 14, top = 12, bottom = 160, mid = (top + bottom) / 2;
        var max = Math.max.apply(null, s.map(function (d) { return Math.max(d.new || 0, d.unfollows || 0); })) || 1;
        var ticks = niceTicks(0, max, 2), hi = ticks[ticks.length - 1];
        var step = (w - padL - padR) / s.length, bw = Math.max(2, Math.min(step * .6, 26));
        var cx = function (i) { return padL + i * step + step / 2; };
        var sc = function (v) { return v / hi * (mid - top); };
        var axis = '<line class="zero" x1="' + padL + '" x2="' + (w - padR) + '" y1="' + mid + '" y2="' + mid + '"/>'
            + '<text x="' + (padL - 8) + '" y="' + (top + 8) + '" text-anchor="end">+' + num(hi) + '</text>'
            + '<text x="' + (padL - 8) + '" y="' + (mid + 4) + '" text-anchor="end">0</text>'
            + '<text x="' + (padL - 8) + '" y="' + bottom + '" text-anchor="end">−' + num(hi) + '</text>';
        var showVal = step >= 22;
        var bars = s.map(function (d, i) {
            var out = '';
            if (d.new) {
                out += '<rect class="bnew" x="' + (cx(i) - bw / 2).toFixed(1) + '" y="' + (mid - sc(d.new)).toFixed(1) + '" width="' + bw.toFixed(1) + '" height="' + sc(d.new).toFixed(1) + '" rx="2">'
                    + '<title>' + esc(dayLabel(d.date)) + ': ' + num(d.new) + ' orang mulai follow</title></rect>'
                    + (showVal ? '<text class="val" x="' + cx(i).toFixed(1) + '" y="' + (mid - sc(d.new) - 3).toFixed(1) + '" text-anchor="middle">' + num(d.new) + '</text>' : '');
            }
            if (d.unfollows) {
                out += '<rect class="bunf" x="' + (cx(i) - bw / 2).toFixed(1) + '" y="' + mid + '" width="' + bw.toFixed(1) + '" height="' + sc(d.unfollows).toFixed(1) + '" rx="2">'
                    + '<title>' + esc(dayLabel(d.date)) + ': ' + num(d.unfollows) + ' orang berhenti follow</title></rect>'
                    + (showVal ? '<text class="val" x="' + cx(i).toFixed(1) + '" y="' + (mid + sc(d.unfollows) + 11).toFixed(1) + '" text-anchor="middle">' + num(d.unfollows) + '</text>' : '');
            }
            return out;
        }).join('');
        $(sel).html(svgOpen(w, h, 'Follow dan berhenti follow per hari') + axis + bars + xLabels(s, cx, labelEvery(s.length, w - padL), h - 6) + '</svg>');
    }

    var GENDER = { F: 'Perempuan', M: 'Laki-laki', U: 'Tidak diketahui' };
    var regionName = (function () {
        try { var dn = new Intl.DisplayNames(['id'], { type: 'region' }); return function (c) { try { return dn.of(c) || c; } catch (e) { return c; } }; }
        catch (e) { return function (c) { return c; }; }
    })();
    function demoLabel(kind, key) {
        if (kind === 'gender') return GENDER[key] || key;
        if (kind === 'country') return regionName(key);
        if (kind === 'age') return key + ' tahun';
        return key.replace(/, .*$/, '');
    }
    function topOf(values) {
        var total = 0, best = null;
        Object.keys(values || {}).forEach(function (k) { total += values[k]; if (best === null || values[k] > values[best]) best = k; });
        return best === null ? null : { key: best, pct: total ? Math.round(values[best] / total * 100) : 0 };
    }
    function renderDemographics(demo) {
        if (!demo || !demo.data) {
            $('#caDemoStory').html('');
            $('#caDemo').html('<div class="wf-muted small" style="grid-column:1/-1">Data usia, gender dan kota followers belum tersedia (butuh akun dengan minimal 100 followers dan sekali Update insight).</div>');
            return;
        }
        var parts = [];
        var g = topOf(demo.data.gender), a = topOf(demo.data.age), c = topOf(demo.data.city);
        if (g) parts.push('<b>' + esc(demoLabel('gender', g.key)) + '</b> (' + g.pct + '%)');
        if (a) parts.push('usia <b>' + esc(demoLabel('age', a.key)) + '</b> (' + a.pct + '%)');
        if (c) parts.push('dari <b>' + esc(demoLabel('city', c.key)) + '</b> (' + c.pct + '%)');
        $('#caDemoStory').html(parts.length ? 'Followers terbanyak: ' + parts.join(', ') + '.' : '');
        var blocks = [['age', 'Usia', 6], ['gender', 'Gender', 3], ['city', 'Kota teratas', 6], ['country', 'Negara teratas', 5]];
        $('#caDemo').html(blocks.map(function (b) {
            var values = demo.data[b[0]] || {};
            var total = Object.keys(values).reduce(function (s, k) { return s + values[k]; }, 0);
            var keys = Object.keys(values).sort(function (x, y) { return values[y] - values[x]; }).slice(0, b[2]);
            if (b[0] === 'age') keys.sort();
            if (!keys.length) return '';
            return '<div><div class="ca-demo-title">' + b[1] + '</div>' + keys.map(function (key) {
                var p = total ? values[key] / total * 100 : 0;
                return '<div class="ca-demo-row"><span class="lbl" title="' + esc(key) + '">' + esc(demoLabel(b[0], key)) + '</span><span class="bar"><span style="width:' + p.toFixed(1) + '%"></span></span><span class="pct">' + p.toFixed(0) + '%</span></div>';
            }).join('') + '</div>';
        }).join('') + '<div class="ca-note" style="grid-column:1/-1">Data per ' + esc(dayLabel(demo.as_of)) + '. Persentase dari seluruh followers akun yang dipilih.</div>');
    }

    // ---- views gained per day (all content)
    function renderTrend() {
        var sel = '#caTrend', t = data.trend || [];
        if (!t.some(function (d) { return d.tracked; })) {
            $('#caTrendStory').html('');
            $(sel).html('<div class="wf-empty">Belum ada data insight di periode ini. Klik <strong>Update insight</strong> setiap pagi agar grafik terisi.</div>');
            return;
        }
        var tracked = t.filter(function (d) { return d.tracked; });
        var sum = tracked.reduce(function (s, d) { return s + d.views; }, 0);
        var bestDay = tracked.slice().sort(function (a, b) { return b.views - a.views; })[0];
        $('#caTrendStory').html('Konten Instagram mendapat <b>+' + num(sum) + ' views baru</b> di periode ini, rata-rata <b>' + num(Math.round(sum / tracked.length)) + ' per hari</b>.'
            + (bestDay && bestDay.views ? ' Hari terbaik: <b>' + esc(dayLabel(bestDay.date)) + '</b> (+' + num(bestDay.views) + ').' : ''));

        var w = boxWidth(sel), h = 230, padL = 58, padR = 14, top = 14, bottom = 200;
        var ticks = niceTicks(0, Math.max.apply(null, t.map(function (d) { return d.views; })) || 1, 4), hi = ticks[ticks.length - 1];
        var step = (w - padL - padR) / t.length, bw = Math.max(2, Math.min(step * .65, 34));
        var cx = function (i) { return padL + i * step + step / 2; };
        var fy = function (v) { return bottom - v / hi * (bottom - top); };
        var grid = ticks.map(function (v) {
            return '<line class="grid" x1="' + padL + '" x2="' + (w - padR) + '" y1="' + fy(v).toFixed(1) + '" y2="' + fy(v).toFixed(1) + '"/>'
                + '<text x="' + (padL - 8) + '" y="' + (fy(v) + 4).toFixed(1) + '" text-anchor="end">' + num(v) + '</text>';
        }).join('');
        var bars = t.map(function (d, i) {
            var x = (cx(i) - bw / 2).toFixed(1);
            if (!d.tracked) return '<rect class="bar is-empty" x="' + x + '" y="' + (bottom - 2) + '" width="' + bw.toFixed(1) + '" height="2"><title>' + esc(dayLabel(d.date)) + ': tidak ada update insight</title></rect>';
            var y = fy(d.views);
            return '<rect class="bar" x="' + x + '" y="' + y.toFixed(1) + '" width="' + bw.toFixed(1) + '" height="' + Math.max(1, bottom - y).toFixed(1) + '" rx="2">'
                + '<title>' + esc(dayLabel(d.date)) + ': +' + num(d.views) + ' views</title></rect>';
        }).join('');
        $(sel).html(svgOpen(w, h, 'Views baru per hari') + grid + bars + xLabels(t, cx, labelEvery(t.length, w - padL), h - 6) + '</svg>');
    }

    // redraw the charts at the new width
    var resizeTimer = null;
    $(window).on('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            if (!data || !$('#analyticsTab').is(':visible')) return; // drawn again when the tab opens
            drawCharts();
        }, 200);
    });

    // ---- highlights
    function best(list, key) {
        return list.filter(function (i) { return i[key] !== null && i[key] !== undefined && (key !== 'er' || (i.reach || 0) >= 50); })
            .sort(function (a, b) { return b[key] - a[key]; })[0];
    }
    function link(i) { return '<a href="' + PLAN_URL + '?open=' + i.id + '" class="js-ca-open" data-id="' + i.id + '">' + esc(i.judul) + '</a>'; }
    function renderHighlights() {
        var fresh = data.items.filter(function (i) { return i.published_in_range; });
        var rows = [];
        var v = best(fresh, 'views'), e = best(fresh, 'er'), g = best(data.items, 'views_gain');
        var p = (data.breakdown.pilar || []).filter(function (x) { return x.avg_views !== null; })[0];
        if (v) rows.push(['Views terbanyak', num(v.views), link(v)]);
        if (e) rows.push(['Engagement tertinggi', pct(e.er), link(e)]);
        if (g && g.views_gain) rows.push(['Naik paling cepat', '+' + num(g.views_gain), link(g)]);
        if (p) rows.push(['Pilar terbaik, rata-rata views', num(p.avg_views), '<b>' + esc(p.label) + '</b>']);
        $('#caHighlights').html(rows.length ? '<table class="pk-dt"><tbody>' + rows.map(function (r) {
            return '<tr><td><small>' + r[0] + '</small>' + r[2] + '</td><td class="num">' + r[1] + '</td></tr>';
        }).join('') + '</tbody></table>' : '<div class="wf-muted small">Belum ada konten dengan data insight di periode ini.</div>');
    }

    // ---- team track record (values with an arrow against the previous period)
    function cmp(cur, prev, unit, lowerIsBetter) {
        if (cur === null || cur === undefined) return '<span class="wf-muted">–</span>';
        var out = String(cur).replace('.', ',') + (unit || '');
        if (prev === null || prev === undefined || prev === cur) return out;
        var better = lowerIsBetter ? cur < prev : cur > prev;
        return out + ' <span class="' + (better ? 'ca-gain' : 'text-danger') + '" title="Periode sebelumnya: ' + String(prev).replace('.', ',') + (unit || '') + '" style="font-size:.72rem">'
            + (cur > prev ? '▲' : '▼') + '</span>';
    }
    function hours(h) {
        if (h === null || h === undefined) return null;
        return h >= 48 ? Math.round(h / 24 * 10) / 10 + ' hari' : Math.round(h * 10) / 10 + ' jam';
    }
    function renderTeam() {
        var t = data.team || {};
        var c = t.creators || [], d = t.designers || [];
        $('#caCreators').html(c.length
            ? '<thead><tr><th>Nama</th><th class="num">Tayang</th><th class="num">Tepat waktu</th><th class="num">Revisi / konten</th><th class="num">Rata-rata views</th><th class="num">Konten rutin</th><th class="num">Tertunda</th></tr></thead><tbody>'
                + c.map(function (r) {
                    return '<tr><td class="title"><strong>' + esc(r.name) + '</strong></td>'
                        + '<td class="num">' + cmp(r.published, r.prev_published) + ' <span class="wf-muted">/ ' + r.planned + '</span></td>'
                        + '<td class="num">' + cmp(r.on_time, r.prev_on_time, '%') + '</td>'
                        + '<td class="num">' + cmp(r.revisions, r.prev_revisions, '×', true) + '</td>'
                        + '<td class="num">' + num(r.avg_views) + '</td>'
                        + '<td class="num">' + (r.routine ? r.routine.posted + '/' + r.routine.total + ' hari' : '<span class="wf-muted">–</span>') + '</td>'
                        + '<td class="num">' + (r.pending ? '<span class="text-danger font-weight-bold">' + r.pending + '</span>' : '0') + '</td></tr>';
                }).join('') + '</tbody>'
            : '<tr><td class="wf-empty">Belum ada konten dengan PIC di periode ini.</td></tr>');
        $('#caDesigners').html(d.length
            ? '<thead><tr><th>Nama</th><th class="num">Job diserahkan</th><th class="num">Tepat deadline</th><th class="num">Lama pengerjaan</th><th class="num">Revisi / job</th><th class="num">Terlambat (aktif)</th></tr></thead><tbody>'
                + d.map(function (r) {
                    return '<tr><td class="title"><strong>' + esc(r.name) + '</strong></td>'
                        + '<td class="num">' + r.delivered + (r.finished ? ' <span class="wf-muted">(' + r.finished + ' selesai)</span>' : '') + '</td>'
                        + '<td class="num">' + cmp(r.on_deadline, r.prev_on_deadline, '%') + '</td>'
                        + '<td class="num">' + (r.work_hours !== null ? hours(r.work_hours) + (r.prev_work_hours !== null && r.prev_work_hours !== r.work_hours
                            ? ' <span class="' + (r.work_hours < r.prev_work_hours ? 'ca-gain' : 'text-danger') + '" style="font-size:.72rem" title="Periode sebelumnya: ' + esc(hours(r.prev_work_hours)) + '">' + (r.work_hours > r.prev_work_hours ? '▲' : '▼') + '</span>' : '') : '<span class="wf-muted">–</span>') + '</td>'
                        + '<td class="num">' + (r.revisions !== null ? String(r.revisions).replace('.', ',') + '×' : '<span class="wf-muted">–</span>') + '</td>'
                        + '<td class="num">' + (r.late_active ? '<span class="text-danger font-weight-bold">' + r.late_active + '</span>' : '0') + '</td></tr>';
                }).join('') + '</tbody>'
            : '<tr><td class="wf-empty">Belum ada job designer yang diserahkan di periode ini.</td></tr>');
    }

    // ---- best posting time: per time slot and per weekday, best one marked
    var timeBy = 'slots';
    function renderPostingTime() {
        var t = data.posting_time;
        if (!t || !t.samples) {
            $('#caTimeStory').html('Belum cukup data. Analisa ini butuh konten yang sudah tayang minimal ' + (t ? t.after_days : 3) + ' hari dan rutin di-<b>Update insight</b>.');
            $('#caTime').empty();
            return;
        }
        var story = 'Dari <b>' + t.samples + ' konten</b>, rata-rata mendapat <b>' + num(t.overall_avg) + ' views</b> di ' + t.after_days + ' hari pertama.';
        if (t.best_slot) {
            story += ' Tayang jam <b>' + esc(t.best_slot.label) + '</b> paling bagus: rata-rata <b>' + num(t.best_slot.avg) + ' views</b>'
                + (t.best_slot.ratio > 1 ? ' (' + Math.round((t.best_slot.ratio - 1) * 100) + '% di atas rata-rata)' : '') + '.';
        }
        if (t.best_day) story += ' Hari terbaik: <b>' + esc(t.best_day.label) + '</b>.';
        if (!t.best_slot && !t.best_day) story += ' Untuk menentukan waktu terbaik, tiap jam/hari butuh minimal ' + t.min_posts + ' konten; terus isi datanya.';
        $('#caTimeStory').html(story);

        var bars = function (groups, best) {
            groups = groups.filter(function (g) { return g.count; }); // times without content say nothing
            var max = Math.max.apply(null, groups.map(function (g) { return g.avg || 0; })) || 1;
            return groups.map(function (g) {
                var isBest = best && best.label === g.label;
                return '<div class="ca-break-row' + (isBest ? ' is-best' : '') + '"><div class="ca-break-label">' + esc(g.label) + (isBest ? ' <span class="cp-tag" style="background:var(--st-green-bg);color:var(--st-green-fg)">terbaik</span>' : '') + '</div>'
                    + '<div class="ca-break-bar"><span style="width:' + ((g.avg || 0) / max * 100).toFixed(1) + '%"></span></div>'
                    + '<div class="ca-break-val"><strong>' + num(g.avg) + '</strong> views, ' + g.count + ' konten</div></div>';
            }).join('');
        };
        $('#caTime').html(timeBy === 'days' ? bars(t.days, t.best_day) : bars(t.slots, t.best_slot));
    }
    $('#caTimeBy').on('click', 'button', function () {
        timeBy = $(this).data('by');
        $('#caTimeBy button').removeClass('active');
        $(this).addClass('active');
        if (data) renderPostingTime();
    });

    // ---- ranking
    function logo(b) {
        var m = BRANDS[b];
        return m && m.logo ? '<span class="ca-logo" title="' + esc(m.label) + '"' + (m.logo_bg ? ' style="background:' + m.logo_bg + '"' : '') + '><img src="' + esc(m.logo) + '" alt=""></span>' : '';
    }
    function renderTable() {
        var only = $('#caOnlyNew').is(':checked');
        var list = data.items.filter(function (i) { return !only || i.published_in_range; })
            .filter(function (i) { return sortBy !== 'er' || (i.er !== null && (i.reach || 0) >= 50); })
            .sort(function (a, b) { return (b[sortBy] || 0) - (a[sortBy] || 0); }).slice(0, 20);
        if (!list.length) {
            $('#caTable').html('<tr><td class="wf-empty">Tidak ada konten dengan data insight' + (only ? ' yang tayang di periode ini' : '') + '.</td></tr>');
            return;
        }
        var cols = [['views', 'Views'], ['reach', 'Reach'], ['er', 'ER', 'Engagement rate: (likes + komentar + saves + shares) ÷ reach'], ['views_gain', 'Naik', 'Tambahan views di periode ini'], ['likes', 'Likes'], ['comments', 'Komen'], ['saves', 'Saves'], ['shares', 'Shares']];
        var head = '<thead><tr><th></th><th>Konten</th>' + cols.map(function (c) { 
            return '<th class="num"' + (c[0] === sortBy ? ' aria-sort="descending"' : '') + '><button type="button" class="ca-sort' + (c[0] === sortBy ? ' is-on' : '') + '" data-sort="' + c[0] + '" title="' + (c[2] || 'Urutkan') + '">' + c[1] + (c[0] === sortBy ? '<i class="fas fa-arrow-down"></i>' : '') + '</button></th>';
        }).join('') + '</tr></thead>';
        var body = list.map(function (i, n) {
            var meta = (i.brand || []).map(logo).join('')
                + (i.tanggal_publish ? '<span>' + esc(W.date(i.tanggal_publish, { weekday: false })) + '</span>' : '')
                + (i.pilar ? '<span>' + esc(i.pilar) + '</span>' : '')
                + ((i.jenis || []).length ? '<span>' + esc(i.jenis.join(', ')) + '</span>' : '')
                + (i.on_time === false ? '<span class="text-danger">Telat tayang</span>' : '');
            return '<tr><td class="ca-no">' + (n + 1) + '</td>'
                + '<td class="title">' + link(i) + '<div class="ca-meta">' + meta + '</div></td>'
                + cols.map(function (c) {
                    var v = c[0] === 'er' ? pct(i.er) : (c[0] === 'views_gain' ? (i.views_gain ? '<span class="ca-gain">+' + num(i.views_gain) + '</span>' : '–') : num(i[c[0]]));
                    return '<td class="num' + (c[0] === sortBy ? ' is-sort' : '') + '">' + v + '</td>';
                }).join('') + '</tr>';
        }).join('');
        $('#caTable').html(head + '<tbody>' + body + '</tbody>');
    }
    $('#caTable').on('click', '.ca-sort', function () {
        sortBy = $(this).data('sort');
        // growth is about all tracked content, the rest about content of the period
        if (sortBy === 'views_gain') $('#caOnlyNew').prop('checked', false);
        if (data) renderTable();
    });
    $('#caOnlyNew').on('change', function () { if (data) renderTable(); });

    // ---- per group
    function renderBreakdown() {
        var list = data.breakdown[group] || [];
        if (!list.length) { $('#caBreakdown').html('<div class="wf-muted small">Belum ada konten yang tayang dengan data insight di periode ini.</div>'); return; }
        var max = Math.max.apply(null, list.map(function (x) { return x.avg_views || 0; })) || 1;
        $('#caBreakdown').html(list.map(function (x) {
            var label = group === 'brand' && BRANDS[x.label] ? BRANDS[x.label].label : x.label;
            return '<div class="ca-break-row"><div class="ca-break-label" title="' + esc(label) + '">' + esc(label) + ' <small>' + x.count + ' konten</small></div>'
                + '<div class="ca-break-bar"><span style="width:' + ((x.avg_views || 0) / max * 100).toFixed(1) + '%"></span></div>'
                + '<div class="ca-break-val"><strong>' + num(x.avg_views) + '</strong> views, ER ' + pct(x.avg_er) + '</div></div>';
        }).join(''));
    }
    $('#caGroup').on('click', 'button', function () {
        group = $(this).data('group');
        $('#caGroup button').removeClass('active');
        $(this).addClass('active');
        if (data) renderBreakdown();
    });

    // ---- connect an account, open a content: the same windows as the schedule
    $('#analyticsTab').on('insight:updated', function () { if (ENABLED && $(this).is(':visible')) load(); })
        .on('click', '.js-ca-connect', function (e) { e.preventDefault(); openIgAccounts(); })
        .on('click', '.js-ca-open', function (e) {
            if (e.ctrlKey || e.metaKey || e.shiftKey) return; // still a normal link for a new browser tab
            e.preventDefault();
            openPlan($(this).data('id'));
        });

    setRangeUi();
    // the numbers are only asked for when the tab is opened
    $('#analytics-tab').on('shown.bs.tab', function () { if (ENABLED) load(); });
})();
