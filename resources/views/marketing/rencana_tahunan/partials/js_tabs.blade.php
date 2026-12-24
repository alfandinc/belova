// Tabs of this page. A tab registers show(year, unit, changed), called every time it becomes visible: year and unit are shared by
// every tab, changed = another tab saved something since. The address follows the tab, the year (when not this one) and the unit,
// so reload, bookmark and Back open the same view.
window.RencanaTabs = (function () {
    var W = window.MkWf, THIS_YEAR = new Date().getFullYear(), panes = {}, stale = {}, active = @json($tab);
    var PATH = @json(array_map(fn ($t) => $t[1], $tabs)), BRANDS = @json($brands);
    function param(k) { return new URLSearchParams(window.location.search).get(k); }
    function brand(v) { return BRANDS.filter(function (b) { return b.value === v; })[0] || {}; }
    function readUrl() {
        var y = parseInt(param('tahun'), 10), u = param('unit') || '';
        year = y >= 2020 && y <= 2100 ? y : THIS_YEAR;
        unit = brand(u).value || '';
    }
    var year, unit;
    readUrl();
    function url(tab) {
        var q = new URLSearchParams();
        if (year !== THIS_YEAR) q.set('tahun', year);
        if (unit) q.set('unit', unit);
        q = q.toString();
        return PATH[tab] + (q ? '?' + q : '');
    }
    function links() { $('.wf-pagetabs a').attr('href', function () { return url($(this).data('tab')); }); }
    function samePath(a, b) { return new URL(a, window.location.href).pathname.replace(/\/$/, '') === new URL(b, window.location.href).pathname.replace(/\/$/, ''); }
    function isLink(a) { return /^(https?:|\/)/.test(a.getAttribute('href') || ''); } // not a "#" item (Jadwal)
    // the sidebar item of a tab: its own address, Program Kerja shares the Timeline item
    function menuOf(tab) {
        var $a = $('.left-sidenav a.nav-link').filter(function () { return isLink(this) && samePath(this.href, PATH[tab]); });
        return $a.length || tab !== 'program' ? $a : menuOf('timeline');
    }
    function show(tab) {
        active = tab;
        $('[data-pane]').each(function () { this.hidden = $(this).data('pane') !== tab; });
        $('.wf-pagetabs a').each(function () {
            var on = $(this).data('tab') === tab;
            $(this).toggleClass('active', on);
            if (on) { $(this).attr('aria-current', 'page'); document.title = $(this).data('title'); this.parentNode.scrollLeft = this.offsetLeft - this.parentNode.offsetLeft - 60; } else $(this).removeAttr('aria-current');
        });
        var $menu = menuOf(tab);
        if ($menu.length) {
            Object.keys(PATH).forEach(function (t) { menuOf(t).removeClass('active').closest('.nav-item').removeClass('active'); });
            $menu.addClass('active').closest('.nav-item').addClass('active');
        }
        links();
        var changed = !!stale[tab];
        stale[tab] = false;
        if (panes[tab]) panes[tab](year, unit, changed);
    }
    function go(tab) {
        if (tab === active) return;
        window.history.pushState(null, '', url(tab));
        show(tab);
    }
    function set(y, u) {
        y = Math.max(2020, Math.min(2100, y));
        if (y === year && u === unit) return;
        year = y; unit = u; links();
        window.history.replaceState(null, '', url(active));
    }
    function setYear(y) { set(y, unit); }
    function setUnit(u) { set(year, u || ''); }

    // ---------- the table tabs (Program Kerja, Campaign, Event, Promo): one list, so they look and work the same
    var PROGRAM_STATUS = @json(\App\Models\Marketing\Program::STATUS), DASH = '<span class="wf-muted">–</span>';
    /** A column: show(row) = html, val(row) = plain value to sort and search on. */
    function col(title, show, val, opt) {
        return $.extend({ data: null, title: title, render: function (d, type, r) { return type === 'display' ? show(r) || DASH : val ? val(r) : ''; } }, val ? {} : { orderable: false, searchable: false }, opt);
    }
    /** Campaign names [{ nama, status, url }] with a status icon, each opening its own page. */
    function campaigns(list) {
        return (list || []).map(function (c) {
            var status = PROGRAM_STATUS[c.status] || c.status || '';
            var inner = '<i class="fas ' + (W.KERJA_ICON[c.status] || 'fa-circle') + '" style="color:var(--st-' + (W.KERJA_COLOR[c.status] || 'gray') + '-fg)" aria-hidden="true"></i><span>' + W.esc(c.nama) + '</span><span class="sr-only">(' + W.esc(status) + ')</span>';
            var tip = ' title="' + W.esc(c.nama + ' (' + status + ')') + '"';
            return c.url ? '<a class="pk-cg-link" href="' + W.esc(c.url) + '"' + tip + '>' + inner + '</a>' : '<span class="pk-cg-link"' + tip + '>' + inner + '</span>';
        }).join('');
    }
    /** Days left of a period, "" once it is over. */
    function sisa(a, b) {
        var today = moment().startOf('day');
        if (a && today.isBefore(a, 'day')) return 'mulai ' + moment(a).startOf('day').diff(today, 'days') + ' hari lagi';
        return b && !today.isAfter(b, 'day') ? 'sisa ' + moment(b).startOf('day').diff(today, 'days') + ' hari' : '';
    }
    /**
     * List of a tab: filter tahun · unit · status, then Unit | name | Periode | Status | own columns | Aksi. cfg:
     *   noun, title            what a row is ("event"), head of the name column
     *   url                    JSON { data: [rows] } for ?year
     *   status                 [[key, label, colour]] in the order of the filter; rank = keys in the order of the table (default the same)
     *   row(r)                 { unit, nama, sub, tip, cari, href, start, end, periode, ket, status, catatan, off }; href opens on a click on the row
     *   open(r)                instead of following href
     *   columns, actions(r)    own columns (col), buttons [[label, btn colour, href or class]]
     *   loaded(response)       after each load
     *   perlu                  text when nothing waits for this user (adds the "Perlu tindakan" filter)
     * Returns { load, saved(start, end, unit) after a change, row(element) }.
     */
    function table(tab, cfg) {
        var $p = $('[data-pane="' + tab + '"]'), $t = $p.find('table.pk-list-table'), rows = [], status = '', seen = null, ticket = 0;
        var perlu = !!cfg.perlu && active === tab && param('perlu') === '1', perluTotal = 0;
        var LABEL = {}, rank = cfg.rank || cfg.status.map(function (s) { return s[0]; });
        cfg.status.forEach(function (s) { LABEL[s[0]] = s; });
        function of(r) { return r._ || (r._ = cfg.row(r)); }
        function sub(t) { return t ? '<span class="pk-cell-sub">' + W.esc(t) + '</span>' : ''; }
        function unitName(v) { return brand(v).label || v || ''; }
        var dt = $t.DataTable({
            data: [], pageLength: 25, autoWidth: false, order: [[3, 'asc'], [2, 'desc']],
            dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>><'pk-scrollx't><'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            columns: [
                col('Unit', function (r) { var u = of(r).unit; return u ? '<span title="' + W.esc(unitName(u)) + '">' + W.unitLogo(brand(u), u, true) + '</span>' : '<span class="wf-muted" title="Semua unit">–</span>'; },
                    function (r) { return unitName(of(r).unit); }, { className: 'text-center', width: 44, orderable: false }),
                col(cfg.title, function (r) { var x = of(r); return '<a class="pk-cell-name" href="' + W.esc(x.href) + '" title="' + W.esc(x.tip || '') + '">' + W.esc(x.nama || '-') + '</a>' + sub(x.sub); },
                    function (r) { var x = of(r); return [x.nama, x.sub, x.cari].filter(Boolean).join(' '); }, { className: 'pk-col-program' }),
                col('Periode', function (r) { var x = of(r), t = x.periode || rangeText(x.start, x.end); return t ? W.esc(t) + sub(x.ket) : ''; }, function (r) { return of(r).start || ''; }, { className: 'pk-col-periode', searchable: false }),
                col('Status', function (r) { var x = of(r), s = LABEL[x.status] || [0, x.status, 'gray']; return badge(s[1], s[2]) + (x.catatan || []).map(function (t) { return '<small class="pk-perlu">' + W.esc(t) + '</small>'; }).join(''); },
                    function (r) { return rank.indexOf(of(r).status); }, { searchable: false })
            ].concat(cfg.columns, [col('Aksi', function (r) {
                return '<div class="btn-group btn-group-sm" role="group">' + cfg.actions(r).map(function (b) {
                    return b[2].charAt(0) === '.' ? '<button type="button" class="btn ' + b[1] + ' ' + b[2].slice(1) + '">' + b[0] + '</button>' : '<a class="btn ' + b[1] + '" href="' + W.esc(b[2]) + '">' + b[0] + '</a>';
                }).join('') + '</div>';
            }, null, { className: 'text-nowrap' })]),
            createdRow: function (tr, r) { $(tr).addClass('pk-link' + (of(r).off ? ' is-off' : '')); },
            drawCallback: function () { W.stackTable(this); },
            language: {
                lengthMenu: 'Tampilkan _MENU_ data', search: 'Cari:', info: '_START_–_END_ dari _TOTAL_ ' + cfg.noun, infoEmpty: 'Tidak ada ' + cfg.noun, infoFiltered: '(disaring dari _MAX_)',
                zeroRecords: 'Tidak ada ' + cfg.noun + ' yang cocok', emptyTable: 'Memuat…', paginate: { first: 'Pertama', last: 'Terakhir', next: 'Berikutnya', previous: 'Sebelumnya' }
            }
        });
        function say(text) { dt.settings()[0].oLanguage.sEmptyTable = W.esc(text); }
        function draw() {
            var inUnit = rows.filter(function (r) { var u = of(r).unit; return !unit || !u || u === unit; });
            $p.find('.pl-year-text').text(year); $p.find('.pl-unit').val(unit);
            $p.find('.pl-status').html('<option value="">Semua status (' + inUnit.length + ')</option>' + cfg.status.map(function (s) {
                return '<option value="' + s[0] + '">' + W.esc(s[1]) + ' (' + inUnit.filter(function (r) { return of(r).status === s[0]; }).length + ')</option>';
            }).join('')).val(status);
            $p.find('.pl-reset').toggleClass('d-none', !status && !unit && !perlu);
            $p.find('.pl-perlu').prop('hidden', !perluTotal && !perlu).toggleClass('active', perlu).attr('aria-pressed', perlu).find('b').text(perluTotal);
            $p.find('.pl-year').toggleClass('is-off', perlu).find('button').prop('disabled', perlu);
            dt.clear().rows.add(inUnit.filter(function (r) { return !status || of(r).status === status; })).draw();
        }
        function load() {
            var mine = ++ticket;
            rows = []; say('Memuat…'); draw();
            seen = { year: year, unit: unit };
            return $.getJSON(cfg.url, perlu ? { year: year, perlu: 1 } : { year: year }).done(function (r) {
                if (mine !== ticket) return; // the user moved on meanwhile
                rows = r.data || []; perluTotal = r.perlu_total || 0;
                say(rows.length ? 'Tidak ada ' + cfg.noun + ' yang cocok dengan filter.' : perlu ? cfg.perlu : 'Belum ada ' + cfg.noun + ' di tahun ' + year + '.');
                if (cfg.loaded) cfg.loaded(r);
                draw();
            }).fail(function (xhr) { if (mine === ticket) { say(W.errorMessage(xhr, 'Gagal memuat ' + cfg.noun + '.')); draw(); } });
        }
        function pick(u) { setUnit(u); seen.unit = unit; draw(); }
        $p.on('click', '.pl-year [data-step]', function () { setYear(year + Number($(this).data('step'))); load(); });
        $p.on('change', '.pl-unit', function () { pick(this.value); });
        $p.on('change', '.pl-status', function () { status = this.value; draw(); });
        $p.on('click', '.pl-perlu', function () { perlu = !perlu; status = ''; load(); });
        $p.on('click', '.pl-reset', function () { var all = perlu; status = ''; perlu = false; pick(''); if (all) load(); });
        // a click anywhere on the row (its buttons and other links keep their own behaviour)
        $t.on('click', 'tbody tr.pk-link', function (e) {
            var $a = $(e.target).closest('a, button', this), isName = $a.hasClass('pk-cell-name');
            if (($a.length && !isName) || e.ctrlKey || e.metaKey || e.shiftKey) return;
            var r = dt.row(this).data();
            if (cfg.open) { e.preventDefault(); cfg.open(r); } else if (!isName) window.location.href = of(r).href;
        });
        panes[tab] = function (y, u, changed) {
            if (!seen || seen.year !== y || changed) load();
            else if (seen.unit !== u) { seen.unit = u; draw(); }
        };
        return {
            row: function (el) { return dt.row($(el).closest('tr')).data() || {}; },
            // the other tabs reload when opened; the saved item stays in view even when the filters would hide it
            saved: function (start, end, itemUnit) {
                Object.keys(panes).forEach(function (t) { if (t !== tab) stale[t] = true; });
                if (start && (moment(start).year() > year || moment(end || start).year() < year)) setYear(moment(start).year());
                if (start) { status = ''; if (unit && itemUnit && itemUnit !== unit) setUnit(''); }
                load();
            }
        };
    }
    function day(m) { return m.date() + ' ' + W.BULAN[m.month()] + ' ' + m.year(); }
    /** "5 – 6 Des 2026"; an open side: "sejak …" / "s.d. …". */
    function rangeText(a, b) {
        if (!a || !b) return a ? 'sejak ' + day(moment(a)) : b ? 's.d. ' + day(moment(b)) : '';
        a = moment(a); b = moment(b);
        if (a.isSame(b, 'day')) return day(a);
        if (a.isSame(b, 'month')) return a.date() + ' – ' + day(b);
        return (a.year() === b.year() ? a.date() + ' ' + W.BULAN[a.month()] : day(a)) + ' – ' + day(b);
    }
    function badge(text, color) { return '<span class="pk-st" style="--c:var(--st-' + color + '-fg);--cb:var(--st-' + color + '-bg)">' + W.esc(text) + '</span>'; }

    return {
        register: function (tab, fn) { panes[tab] = fn; },
        year: function () { return year; }, unit: function () { return unit; },
        setYear: setYear, setUnit: setUnit,
        isActive: function (tab) { return active === tab; },
        brand: brand,
        unitOfKlinik: function (nama) { return (BRANDS.filter(function (b) { return b.title === nama; })[0] || {}).value || null; },
        unitLogo: function (v) { return W.unitLogo(brand(v), v, true); },
        table: table, col: col, badge: badge, campaigns: campaigns, rangeText: rangeText, sisa: sisa, DASH: DASH,
        start: function () {
            show(active);
            function newTab(e) { return e.ctrlKey || e.metaKey || e.shiftKey || e.which > 1; } // new tab / window: a normal link
            $('.wf-pagetabs').on('click', 'a', function (e) {
                if (newTab(e)) return;
                e.preventDefault();
                go($(this).data('tab'));
            });
            // the sidebar items of these tabs switch here too
            $('.left-sidenav').on('click', 'a.nav-link', function (e) {
                if (newTab(e) || !isLink(this) || new URL(this.href).search) return;
                var a = this, tab = Object.keys(PATH).filter(function (t) { return samePath(a.href, PATH[t]); })[0];
                if (!tab) return;
                e.preventDefault();
                go(tab);
            });
            $(window).on('popstate', function () {
                readUrl();
                show(Object.keys(PATH).filter(function (t) { return samePath(window.location.href, PATH[t]); })[0] || 'timeline');
            });
        }
    };
})();
