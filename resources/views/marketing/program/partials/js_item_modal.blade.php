    // ---------- + Event / + Promo / + Konten (campaign page): pick or make one, then activity targets + budget
    // used on the campaign page and, per campaign row, on the program page. camp: { id, nama, start, end }.
    // openItem(camp, type) adds, openItem(camp, type, item) changes one already in the campaign. after(): reload the page data.
    var IT = null, IT_OPTIONS = {}, IT_TIMER = null;

    function itTargetRow(type, t) {
        t = t || { metrik: LEVEL[type][0], target: '' };
        // an older row may hold a metrik that is no longer offered: keep it selectable
        var opts = LEVEL[type].indexOf(t.metrik) === -1 ? LEVEL[type].concat(t.metrik) : LEVEL[type];
        return '<tr class="it-trow"><td><select class="form-control form-control-sm it-t-metrik" aria-label="Ukuran">'
            + opts.map(function (k) { return '<option value="' + k + '"' + (k === t.metrik ? ' selected' : '') + '>' + esc((METRIK[k] || {}).label || k) + '</option>'; }).join('') + '</select></td>'
            + '<td style="width:150px"><input type="number" class="form-control form-control-sm it-t-target" min="0" step="any" placeholder="Rencana" aria-label="Angka rencana" value="' + esc(t.target === null ? '' : t.target) + '"></td>'
            + '<td style="width:44px"><button type="button" class="btn btn-sm btn-light it-del" aria-label="Hapus"><i class="fas fa-times"></i></button></td></tr>';
    }
    function itBiayaRow(b) {
        b = b || { kategori: 'ads', nama: '', qty: 1, harga: '' };
        return '<tr class="it-brow"><td style="width:170px"><select class="form-control form-control-sm it-b-kat" aria-label="Kategori">'
            + Object.keys(KATEGORI_KEB).map(function (k) { return '<option value="' + k + '"' + (k === b.kategori ? ' selected' : '') + '>' + esc(KATEGORI_KEB[k]) + '</option>'; }).join('') + '</select></td>'
            + '<td><input type="text" class="form-control form-control-sm it-b-nama" maxlength="150" placeholder="mis. Sewa booth" aria-label="Nama biaya" value="' + esc(b.nama || '') + '"></td>'
            + '<td style="width:80px"><input type="number" class="form-control form-control-sm it-b-qty" min="0" step="any" aria-label="Jumlah" value="' + esc(b.qty) + '"></td>'
            + '<td style="width:150px"><input ' + MONEY + ' class="form-control form-control-sm it-b-harga pk-money" placeholder="Harga satuan" aria-label="Harga satuan" value="' + esc(moneyText(b.harga)) + '"></td>'
            + '<td style="width:44px"><button type="button" class="btn btn-sm btn-light it-del" aria-label="Hapus"><i class="fas fa-times"></i></button></td></tr>';
    }
    function itTotal() {
        var t = 0;
        $('#itBiaya .it-brow').each(function () { t += (parseFloat($(this).find('.it-b-qty').val()) || 0) * (parseFloat($(this).find('.it-b-harga').val()) || 0); });
        $('#itTotal').text(rp(Math.round(t)));
        $('#itBiaya').closest('table').find('thead, tfoot').toggle($('#itBiaya .it-brow').length > 0);
    }
    function itBaruForm(type) {
        if (type === 'konten') {
            var c = IT.camp, tgl = moment().isAfter(c.start) && moment().isBefore(c.end) ? moment().format('YYYY-MM-DD') : c.start;
            return '<p class="mb-2">Konten baru dibuat di <b>Content Plan</b> dengan campaign ini sudah terpilih. Setelah disimpan di sana, konten langsung masuk ke campaign.</p>'
                + '<a class="btn btn-sm btn-primary" href="' + esc(@json(url('/marketing/content-plan')) + '?' + $.param({ new: 1, tanggal: tgl, campaign: c.id })) + '"><i class="fas fa-photo-video mr-1"></i>Buka Content Plan</a>';
        }
        var ev = type === 'event';
        return '<div class="form-row">'
            + '<div class="form-group ' + (ev ? 'col-md-8' : 'col-12') + '"><label for="itNama">Nama ' + (ev ? 'event' : 'promo') + ' <span class="text-danger">*</span></label><input type="text" id="itNama" class="form-control form-control-sm" maxlength="255" placeholder="' + (ev ? 'mis. Booth Mall Solo' : 'mis. Promo Facial Akhir Tahun') + '"></div>'
            + (ev ? '<div class="form-group col-md-4"><label for="itKode">Kode referral <span class="text-danger">*</span></label><input type="text" id="itKode" class="form-control form-control-sm" maxlength="100" title="Dipakai sebagai kode referral pasien. Terisi otomatis dari nama, boleh diubah."></div>' : '')
            + '<div class="form-group col-md-4"><label for="itMulai">Mulai' + (ev ? ' <span class="text-danger">*</span>' : '') + '</label><input type="text" id="itMulai" class="form-control form-control-sm" value="' + esc(IT.camp.start) + '"></div>'
            + '<div class="form-group col-md-4"><label for="itSelesai">Selesai</label><input type="text" id="itSelesai" class="form-control form-control-sm" value="' + esc(IT.camp.end) + '"></div>'
            + (ev ? '<div class="form-group col-md-4"><label for="itLokasi">Lokasi</label><input type="text" id="itLokasi" class="form-control form-control-sm" maxlength="255"></div>'
                : '<div class="col-md-4 small wf-muted d-flex align-items-center">Item diskon diisi setelah ini lewat link di baris promo.</div>')
            + '</div>';
    }
    // same calendar as the campaign form; the end follows the start
    function itDates() {
        var pick = function (id) { return $(id).length ? flatpickr(id, { locale: (flatpickr.l10ns && flatpickr.l10ns.id) || 'default', disableMobile: true, dateFormat: 'Y-m-d', altInput: true, altFormat: 'j M Y', altInputClass: 'form-control form-control-sm pk-date-alt' }) : null; };
        var s = pick('#itMulai'), e = pick('#itSelesai');
        if (s && e) s.config.onChange.push(function (d, v) { if (v && $('#itSelesai').val() && $('#itSelesai').val() < v) e.setDate(v, true); });
    }
    // referral code proposed from the name (BOOTH-MALL-SOLO-1226) until it is typed by hand
    $('#itBaru').on('input', '#itKode', function () { $(this).data('own', this.value !== ''); });
    $('#itBaru').on('input change', '#itNama, #itMulai', function () {
        var $k = $('#itKode'); if (!$k.length || $k.data('own')) return;
        var n = $.trim($('#itNama').val()).toUpperCase().replace(/[^A-Z0-9]+/g, '-').replace(/^-|-$/g, '').split('-').slice(0, 4).join('-');
        $k.val(n ? n + '-' + moment($('#itMulai').val() || undefined).format('MMYY') : ''); fieldFixed($k);
    });
    function itMode(mode) {
        IT.mode = mode;
        formErrors('#itForm', []);
        $('#itMode .btn').removeClass('active').filter('[data-mode="' + mode + '"]').addClass('active');
        $('#itPilih').prop('hidden', mode !== 'pilih'); $('#itBaru').prop('hidden', mode !== 'baru');
        var konten = IT.type === 'konten' && mode === 'baru';
        $('#itTargets, #itBiaya').closest('table').add('#itAddTarget, #itAddBiaya, .pk-it-h').prop('hidden', konten).toggle(!konten);
        $('#itSave').prop('hidden', konten); $('#itSaveMore').prop('hidden', konten);
    }
    function itList() {
        var q = $.trim($('#itSearch').val()), cacheKey = IT.type + '|' + q;
        var draw = function (rows) {
            // taken ones are only in the way while browsing; a search still shows where they are
            var taken = rows.filter(function (o) { return o.dipakai; }).length;
            if (!q) rows = rows.filter(function (o) { return !o.dipakai; });
            // nothing to pick from: go straight to the form for a new one
            if (!rows.length && !q && IT.auto && IT.type !== 'konten') itMode('baru');
            IT.auto = false;
            $('#itTaken').text(taken && !q ? taken + ' ' + TYPE_LABEL[IT.type].toLowerCase() + ' lain sudah masuk campaign, tidak ditampilkan.' : '');
            if (!rows.length) { $('#itList').html('<p class="wf-muted small mb-0 p-2">' + (q ? 'Tidak ada yang cocok.' : 'Tidak ada ' + TYPE_LABEL[IT.type].toLowerCase() + ' yang bisa dipilih. Cari nama, atau klik Buat baru.') + '</p>'); return; }
            $('#itList').html(rows.map(function (o) {
                var mine = o.dipakai && o.dipakai.campaign_id === IT.camp.id, used = o.dipakai && !mine;
                return '<label class="pk-it-opt' + (used || mine ? ' is-off' : '') + '"><input type="radio" name="itPick" value="' + o.id + '"' + (used || mine ? ' disabled' : '') + (IT.pick === o.id ? ' checked' : '') + '>'
                    + '<span><b>' + esc(o.nama) + '</b><small>' + esc(o.periode || '') + (o.info ? ' · ' + esc(o.info) : '') + '</small></span>'
                    + (mine ? '<em>sudah di campaign ini</em>' : used ? '<em>dipakai di ' + esc(o.dipakai.nama) + '</em>' : '') + '</label>';
            }).join(''));
        };
        if (IT_OPTIONS[cacheKey]) { draw(IT_OPTIONS[cacheKey]); return; }
        $('#itList').html('<p class="wf-muted small p-2 mb-0">Memuat…</p>');
        $.getJSON(BASE + '/' + PROGRAM_ID + '/campaign/items', q ? { q: q } : {}).done(function (r) {
            IT_OPTIONS[cacheKey] = r[IT.type] || [];
            if (IT && IT.type + '|' + $.trim($('#itSearch').val()) === cacheKey) draw(IT_OPTIONS[cacheKey]);
        }).fail(function (xhr) { $('#itList').html('<p class="text-danger small p-2 mb-0">' + esc(W.errorMessage(xhr, 'Gagal memuat')) + '</p>'); });
    }

    function openItem(camp, type, item, after, mode) {
        IT = { camp: camp, type: type, item: item || null, after: after, pick: null, mode: 'pilih', auto: !mode };
        $('#itTitle').html(esc((item ? 'Ubah ' : 'Tambah ') + TYPE_LABEL[type].toLowerCase()) + '<small>Campaign: ' + esc(camp.nama) + '</small>');
        formErrors('#itForm', []);
        $('#itSearch').val('');
        $('#itBaru').html(itBaruForm(type));
        itDates();
        $('#itTargets').html(((item && item.target_rows) || []).map(function (t) { return itTargetRow(type, t); }).join(''));
        $('#itBiaya').html(((item && item.biaya) || []).map(itBiayaRow).join(''));
        pkS2('#itForm');
        itTotal();
        $('#itMode').prop('hidden', !!item); $('#itSaveMore').prop('hidden', !!item);
        $('#itFixed').prop('hidden', !item).html(item ? '<div class="pk-ctx">' + typeIcon(type) + '<div><b>' + esc(item.nama) + '</b><small>' + esc(item.periode || '') + '</small></div></div>' : '');
        if (item) { $('#itPilih, #itBaru').prop('hidden', true); IT.mode = 'fixed'; $('#itSave').prop('hidden', false); $('#itTargets, #itBiaya').closest('table').add('#itAddTarget, #itAddBiaya, .pk-it-h').prop('hidden', false).show(); }
        else { itMode(mode || 'pilih'); itList(); }
        $('#itForm').modal('show');
    }

    $('#itMode').on('click', '.btn', function () { itMode($(this).data('mode')); });
    $('#itSearch').on('input', function () { clearTimeout(IT_TIMER); IT_TIMER = setTimeout(itList, 300); });
    $('#itList').on('change', 'input[name=itPick]', function () { IT.pick = parseInt(this.value, 10); });
    $('#itAddTarget').on('click', function () { $('#itTargets').append(itTargetRow(IT.type)); pkS2('#itTargets'); $('#itTargets .it-t-target').last().trigger('focus'); });
    $('#itAddBiaya').on('click', function () { $('#itBiaya').append(itBiayaRow()); pkS2('#itBiaya'); itTotal(); $('#itBiaya .it-b-nama').last().trigger('focus'); });
    $('#itForm').on('click', '.it-del', function () { $(this).closest('tr').remove(); itTotal(); });
    $('#itBiaya').on('input change', 'input, select', itTotal);

    $('#itSave, #itSaveMore').on('click', function () {
        var more = this.id === 'itSaveMore', errs = [], add = function ($f, m) { errs.push({ $f: $f, msg: m }); };
        var d = { type: IT.type, targets: [], biaya: [] };
        if (IT.mode === 'fixed') d.id = IT.item.id;
        else if (IT.mode === 'pilih') { if (!IT.pick) add(null, 'Pilih salah satu ' + TYPE_LABEL[IT.type].toLowerCase() + ', atau klik Buat baru.'); d.id = IT.pick; }
        else {
            d.baru = { nama: $.trim($('#itNama').val()), tanggal_mulai: $('#itMulai').val(), tanggal_selesai: $('#itSelesai').val() };
            if (IT.type === 'event') { d.baru.kode_event = $.trim($('#itKode').val()); d.baru.lokasi = $.trim($('#itLokasi').val()); }
            if (!d.baru.nama) add($('#itNama'), 'Isi nama ' + TYPE_LABEL[IT.type].toLowerCase() + '.');
            if (IT.type === 'event' && !d.baru.kode_event) add($('#itKode'), 'Isi kode referral.');
            if (IT.type === 'event' && !d.baru.tanggal_mulai) add($('#itMulai'), 'Isi tanggal mulai.');
            if (d.baru.tanggal_mulai && d.baru.tanggal_selesai && d.baru.tanggal_selesai < d.baru.tanggal_mulai) add($('#itSelesai'), 'Tidak boleh sebelum tanggal mulai.');
        }
        $('#itTargets .it-trow').each(function () {
            var v = $(this).find('.it-t-target').val();
            if (!(parseFloat(v) > 0)) add($(this).find('.it-t-target'), 'Isi angkanya, atau hapus baris ini.');
            d.targets.push({ metrik: $(this).find('.it-t-metrik').val(), target: v });
        });
        $('#itBiaya .it-brow').each(function () {
            var $r = $(this), nama = $.trim($r.find('.it-b-nama').val()), harga = $r.find('.it-b-harga').val();
            if (!nama && harga === '') return; // empty line: ignored
            if (!nama) add($r.find('.it-b-nama'), 'Isi nama biaya.');
            if (harga === '') add($r.find('.it-b-harga'), 'Isi harga.');
            d.biaya.push({ kategori: $r.find('.it-b-kat').val(), nama: nama, qty: $r.find('.it-b-qty').val() || 1, harga: harga });
        });
        if (formErrors('#itForm', errs)) return;
        var $b = $('#itSave, #itSaveMore').prop('disabled', true), was = IT;
        $.post(cgUrl(PROGRAM_ID, was.camp.id) + '/item', d)
            .done(function () {
                W.toast(TYPE_LABEL[was.type] + (was.item ? ' diperbarui' : ' ditambahkan')); IT_OPTIONS = {};
                if (more) openItem(was.camp, was.type, null, was.after, was.mode); else $('#itForm').modal('hide');
                if (was.after) was.after();
            })
            .fail(function (xhr) {
                formErrors('#itForm', serverErrors(xhr, function (name, i) {
                    return name === 'baru' ? { nama: $('#itNama'), kode_event: $('#itKode'), tanggal_mulai: $('#itMulai'), tanggal_selesai: $('#itSelesai'), lokasi: $('#itLokasi') }[i] : null;
                }) || [{ $f: null, msg: W.errorMessage(xhr, 'Gagal menyimpan') }]);
            })
            .always(function () { $b.prop('disabled', false); });
    });

    function releaseItem(it, after) {
        Swal.fire({ title: 'Lepas dari campaign?', html: '<b>' + esc(it.nama) + '</b><br><small>Ukuran kegiatan dan biayanya di campaign ini ikut dihapus. ' + esc(TYPE_LABEL[it.type]) + '-nya sendiri tetap ada.</small>',
            icon: 'warning', showCancelButton: true, confirmButtonText: 'Lepas', cancelButtonText: 'Batal', confirmButtonColor: '#dc3545', reverseButtons: true
        }).then(function (r) {
            if (!(r.isConfirmed || r.value)) return;
            $.ajax({ url: cgUrl(PROGRAM_ID, CAMP.id) + '/item/' + it.type + '/' + it.id, type: 'DELETE' })
                .done(function () { W.toast('Item dilepas'); IT_OPTIONS = {}; if (after) after(); })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal melepas'), 'error'); });
        });
    }
