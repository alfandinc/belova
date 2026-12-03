@extends('layouts.marketing.app')
@section('title', 'Hari Penting | Marketing')
@section('navbar')
@include('layouts.marketing.navbar')
@endsection

@push('styles')
@include('marketing.partials.workflow_styles')
<style>
#calendar { max-width: 100%; }
.fc .fc-toolbar-title { font-size: 1.2rem; text-transform: capitalize; }
.fc .fc-event { cursor: pointer; }
:root.theme-dark .fc-theme-standard td, :root.theme-dark .fc-theme-standard th,
:root.theme-dark .fc-theme-standard .fc-scrollgrid, :root.theme-dark .fc-theme-standard .fc-list { border-color: var(--wf-border); }
:root.theme-dark .fc .fc-day-today { background: var(--wf-today) !important; }
:root.theme-dark .fc .fc-list-day-cushion, :root.theme-dark .fc .fc-list-event:hover td { background: var(--wf-surface-2); }
.hp-legend { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
.hp-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; flex: 0 0 auto; }
.hp-up { display: flex; gap: 10px; padding: 10px 0; border-bottom: 1px solid var(--wf-border); }
.hp-up:last-child { border-bottom: 0; }
.hp-up-date { flex: 0 0 52px; text-align: center; border-radius: 8px; background: var(--wf-surface); border: 1px solid var(--wf-border); padding: 4px 0; line-height: 1.1; }
.hp-up-date b { display: block; font-size: 1.15rem; }
.hp-up-date small { color: var(--wf-muted); font-size: .7rem; text-transform: uppercase; }
.hp-up-body { flex: 1 1 auto; min-width: 0; }
.hp-up-title { font-weight: 700; word-break: break-word; cursor: pointer; }
.hp-up-title:hover { color: var(--wf-accent); }
.hp-when { font-size: .72rem; font-weight: 700; padding: 1px 8px; border-radius: 999px; background: var(--st-gray-bg); color: var(--st-gray-fg); white-space: nowrap; }
.hp-when.today { background: var(--st-red-bg); color: var(--st-red-fg); }
.hp-when.soon { background: var(--st-amber-bg); color: var(--st-amber-fg); }
.hp-desc { white-space: pre-wrap; word-break: break-word; }
/* kategori picker: coloured chips, the colour of the event follows the kategori */
.hp-kat-pick { display: flex; flex-wrap: wrap; gap: 8px; }
.hp-kat { margin: 0; cursor: pointer; }
.hp-kat input { position: absolute; opacity: 0; pointer-events: none; }
.hp-kat span { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 999px; border: 1px solid var(--wf-border);
    background: var(--wf-surface); color: var(--wf-text); font-weight: 600; font-size: .85rem; transition: background .15s, border-color .15s, color .15s; }
.hp-kat .hp-dot { background: var(--k); }
.hp-kat:hover span { border-color: var(--k); }
.hp-kat input:checked + span { background: var(--k); border-color: var(--k); color: #fff; }
.hp-kat input:checked + span .hp-dot { background: #fff; }
.hp-kat input:focus-visible + span { box-shadow: 0 0 0 3px rgba(13,110,253,.25); }
.hp-preset-list { max-height: 55vh; overflow-y: auto; }
.hp-preset-list label { display: flex; gap: 10px; align-items: center; padding: 6px 4px; margin: 0; border-bottom: 1px solid var(--wf-border); cursor: pointer; }
.hp-preset-list label.is-exists { opacity: .5; cursor: default; }
.hp-preset-list .tgl { flex: 0 0 110px; color: var(--wf-muted); font-size: .85rem; }
</style>
@endpush

@section('content')
<div class="container-fluid cp-page">
    <div class="cp-top">
        <div>
            <h4>Hari Penting</h4>
            <p>Hari nasional, hari kesehatan, momen promo & event internal — bahan perencanaan konten.</p>
        </div>
        @if($canManage)
        <div class="cp-top-actions">
            <button class="btn btn-outline-primary cp-install" id="btnPreset"><i class="fas fa-tasks mr-1"></i> Tambah dari Preset</button>
            <button class="btn btn-primary cp-new" id="addEventBtn"><i class="fas fa-plus mr-1"></i> Tambah Hari Penting</button>
        </div>
        @endif
    </div>

    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="wf-card">
                <div class="hp-legend" id="hpKategoriFilter">
                    <button type="button" class="wf-filter-chip active" data-kategori="">Semua</button>
                    @foreach($kategori as $nama => $warna)
                        <button type="button" class="wf-filter-chip" data-kategori="{{ $nama }}"><span class="hp-dot mr-1" style="background:{{ $warna }}"></span>{{ $nama }}</button>
                    @endforeach
                </div>
                <div id="calendar"></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="wf-side">
                <div class="wf-side-title"><i class="fas fa-hourglass-half"></i> Akan Datang <span class="wf-muted font-weight-normal small">(60 hari)</span></div>
                <div id="hpUpcoming"><div class="wf-empty">Memuat…</div></div>
            </div>
        </div>
    </div>
</div>

{{-- Detail --}}
<div class="modal fade wf-modal" id="modalHpDetail" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="hpDetailTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="hpDetailBody"></div>
            <div class="modal-footer wf-actions" id="hpDetailActions"></div>
        </div>
    </div>
</div>

@if($canManage)
{{-- Tambah / Edit --}}
<div class="modal fade wf-modal" id="modalHariPenting" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <form id="formHariPenting" autocomplete="off">
            <div class="modal-header">
                <h5 class="modal-title" id="hpFormTitle">Tambah Hari Penting</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="form-row">
                    <div class="form-group col-12">
                        <label>Judul <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" required maxlength="255">
                    </div>
                    <div class="form-group col-12">
                        <label>Kategori <span class="text-danger">*</span> <small class="wf-muted">(warna mengikuti kategori)</small></label>
                        <div class="hp-kat-pick">
                            @foreach($kategori as $nama => $warna)
                                <label class="hp-kat" style="--k:{{ $warna }}">
                                    <input type="radio" name="kategori" value="{{ $nama }}" required>
                                    <span><i class="hp-dot"></i>{{ $nama }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Tanggal Mulai <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" class="form-control" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Tanggal Selesai <small class="wf-muted">(opsional)</small></label>
                        <input type="date" name="end_date" class="form-control">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Klinik</label>
                        <select name="brand" class="form-control">
                            <option value="">Semua klinik</option>
                            @foreach($brands as $b)
                                <option value="{{ $b['value'] }}">{{ $b['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Ingatkan</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">H-</span></div>
                            <input type="number" name="ingatkan_hari" class="form-control" min="0" max="90" value="7">
                        </div>
                        <small class="wf-muted">Muncul di pengingat sejak H-x (0 = hanya hari-H).</small>
                    </div>
                    <div class="form-group col-md-8 d-flex align-items-center">
                        <div class="custom-control custom-switch mt-3">
                            <input type="checkbox" class="custom-control-input" name="berulang_tahunan" id="hpBerulang" value="1">
                            <label class="custom-control-label" for="hpBerulang">Berulang tiap tahun</label>
                        </div>
                    </div>
                    <div class="form-group col-12 mb-0">
                        <label>Deskripsi / ide konten</label>
                        <textarea name="description" class="form-control" rows="4" maxlength="5000" placeholder="Catatan, ide konten, promo yang direncanakan…"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="hpSaveBtn">Simpan</button>
            </div>
            </form>
        </div>
    </div>
</div>

{{-- Preset --}}
<div class="modal fade wf-modal" id="modalHpPreset" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah dari Preset</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="wf-muted small mb-2">Hari dengan tanggal tetap, disimpan sebagai <b>berulang tiap tahun</b> dengan pengingat H-14.
                    Hari raya yang tanggalnya berubah (Idul Fitri, Idul Adha, Imlek, Nyepi, Waisak, Ramadan) tetap diinput manual per tahun.</p>
                <div class="custom-control custom-checkbox mb-2">
                    <input type="checkbox" class="custom-control-input" id="hpPresetAll">
                    <label class="custom-control-label" for="hpPresetAll">Pilih semua yang belum ada</label>
                </div>
                <div class="hp-preset-list" id="hpPresetList"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="hpPresetSave">Tambahkan</button>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
@include('marketing.partials.workflow_scripts')
<script src='{{ asset('fullcalendar/dist/index.global.min.js') }}'></script>
<script src='{{ asset('fullcalendar/packages/core/locales/id.global.min.js') }}'></script>
<script>
$(function () {
    var W = window.MkWf, esc = W.esc;
    var CAN_MANAGE = @json($canManage);
    var KATEGORI = @json($kategori);
    var ROUTES = {
        events: @json(route('marketing.hari-penting.events')),
        upcoming: @json(route('marketing.hari-penting.upcoming')),
        store: @json(route('marketing.hari-penting.store')),
        base: @json(url('/marketing/hari-penting')),
        preset: @json(route('marketing.hari-penting.preset')),
        contentPlan: @json(url('/marketing/content-plan'))
    };
    var kategoriFilter = '';
    var byId = {}; // latest data of each hari penting (from calendar + list)

    function whenLabel(p) {
        if (p.days_left === null || p.days_left === undefined) return '';
        if (p.days_left === 0) return '<span class="hp-when today">Hari ini</span>';
        var soon = p.ingatkan_hari > 0 && p.days_left <= p.ingatkan_hari;
        return '<span class="hp-when' + (soon ? ' soon' : '') + '">H-' + p.days_left + '</span>';
    }

    var calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
        locale: 'id',
        initialView: 'dayGridMonth',
        height: 'auto',
        firstDay: 1,
        buttonText: { today: 'Hari ini', month: 'Bulan', list: 'Daftar' },
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listMonth' },
        views: { listMonth: { buttonText: 'Daftar' } },
        events: function (info, success, failure) {
            $.getJSON(ROUTES.events, { start: info.startStr.substring(0, 10), end: info.endStr.substring(0, 10), kategori: kategoriFilter ? [kategoriFilter] : [] })
                .done(function (rows) { rows.forEach(function (r) { byId[r.extendedProps.id] = r.extendedProps; }); success(rows); })
                .fail(failure);
        },
        eventClick: function (info) {
            info.jsEvent.preventDefault();
            var p = $.extend({}, info.event.extendedProps);
            // the occurrence clicked (a yearly event shows this year's dates)
            p.start = info.event.startStr.substring(0, 10);
            openDetail(p);
        },
        dateClick: CAN_MANAGE ? function (info) { openForm(null, info.dateStr); } : undefined
    });
    calendar.render();

    $('#hpKategoriFilter').on('click', '.wf-filter-chip', function () {
        kategoriFilter = String($(this).data('kategori') || '');
        $('#hpKategoriFilter .wf-filter-chip').removeClass('active');
        $(this).addClass('active');
        calendar.refetchEvents();
    });

    function loadUpcoming() {
        $.getJSON(ROUTES.upcoming, { days: 60 }).done(function (resp) {
            var rows = resp.data || [];
            if (!rows.length) { $('#hpUpcoming').html('<div class="wf-empty">Tidak ada hari penting dalam 60 hari ke depan.</div>'); return; }
            $('#hpUpcoming').html(rows.map(function (p, i) {
                byId[p.id] = p;
                var d = moment(p.start);
                return '<div class="hp-up">'
                    + '<div class="hp-up-date"><b>' + d.date() + '</b><small>' + W.BULAN[d.month()] + '</small></div>'
                    + '<div class="hp-up-body">'
                    + '<div class="d-flex align-items-start" style="gap:6px"><span class="hp-dot mt-2" style="background:' + esc(p.color) + '"></span>'
                    + '<span class="hp-up-title" data-i="' + i + '">' + esc(p.title) + '</span><span class="ml-auto">' + whenLabel(p) + '</span></div>'
                    + '<div class="wf-meta">' + esc(p.range) + (p.kategori ? ' · ' + esc(p.kategori) : '') + (p.brand ? ' · ' + esc(p.brand) : '')
                    + (p.berulang_tahunan ? ' · <i class="fas fa-redo" title="Berulang tiap tahun"></i>' : '') + '</div>'
                    + (CAN_MANAGE ? '<div class="wf-actions mt-1">'
                        + '<a class="btn btn-sm btn-outline-primary" href="' + esc(contentUrl(p)) + '"><i class="fas fa-calendar-plus mr-1"></i>Buat Konten</a>'
                        + '<button type="button" class="btn btn-sm btn-outline-secondary hp-edit" data-i="' + i + '"><i class="fas fa-pen mr-1"></i>Edit</button>'
                        + '</div>' : '')
                    + '</div></div>';
            }).join(''));
            $('#hpUpcoming').data('rows', rows);
        }).fail(function () { $('#hpUpcoming').html('<div class="wf-empty">Gagal memuat.</div>'); });
    }
    loadUpcoming();
    $('#hpUpcoming').on('click', '.hp-up-title', function () { openDetail($('#hpUpcoming').data('rows')[$(this).data('i')]); });
    $('#hpUpcoming').on('click', '.hp-edit', function () { openForm($('#hpUpcoming').data('rows')[$(this).data('i')]); });

    function refreshAll() { calendar.refetchEvents(); loadUpcoming(); }

    function contentUrl(p) {
        return ROUTES.contentPlan + '?' + $.param({ new: 1, tanggal: p.start, judul: p.title });
    }

    function openDetail(p) {
        $('#hpDetailTitle').text(p.title);
        var rows = [
            ['Tanggal', esc(p.range) + ' ' + whenLabel(p)],
            ['Kategori', p.kategori ? '<span class="hp-dot mr-1" style="background:' + esc(p.color) + '"></span>' + esc(p.kategori) : '—'],
            ['Klinik', esc(p.brand || 'Semua klinik')],
            ['Berulang', p.berulang_tahunan ? 'Tiap tahun (mulai ' + esc(moment(p.start_date).format('YYYY')) + ')' : 'Tidak'],
            ['Pengingat', p.ingatkan_hari > 0 ? 'Sejak H-' + p.ingatkan_hari : 'Hanya hari-H'],
            ['Dibuat oleh', esc(p.created_by || '—')]
        ];
        $('#hpDetailBody').html('<table class="table table-sm table-borderless mb-2">' + rows.map(function (r) {
            return '<tr><td class="wf-muted" style="width:110px">' + r[0] + '</td><td>' + r[1] + '</td></tr>';
        }).join('') + '</table>'
            + '<div class="wf-muted small mb-1">Deskripsi</div><div class="hp-desc">' + (p.description ? esc(p.description) : '<span class="wf-muted">(Tidak ada deskripsi)</span>') + '</div>');
        $('#hpDetailActions').html(CAN_MANAGE
            ? '<button type="button" class="btn btn-outline-danger mr-auto" id="hpDelete"><i class="fas fa-trash mr-1"></i>Hapus</button>'
              + '<button type="button" class="btn btn-outline-secondary" id="hpEdit"><i class="fas fa-pen mr-1"></i>Edit</button>'
              + '<a class="btn btn-primary" href="' + esc(contentUrl(p)) + '"><i class="fas fa-calendar-plus mr-1"></i>Buat Konten</a>'
            : '<button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>');
        $('#hpDetailActions').data('p', p);
        $('#modalHpDetail').modal('show');
    }

    if (!CAN_MANAGE) return;

    // ---- tambah / edit
    var $form = $('#formHariPenting');
    function openForm(p, date) {
        $form[0].reset();
        $form.find('[name=id]').val(p ? p.id : '');
        $('#hpFormTitle').text(p ? 'Edit Hari Penting' : 'Tambah Hari Penting');
        if (p) {
            $form.find('[name=title]').val(p.title);
            $form.find('[name=kategori]').each(function () { this.checked = this.value === p.kategori; });
            $form.find('[name=brand]').val(p.brand || '');
            $form.find('[name=start_date]').val(p.start_date);
            $form.find('[name=end_date]').val(p.end_date || '');
            $form.find('[name=ingatkan_hari]').val(p.ingatkan_hari);
            $('#hpBerulang').prop('checked', !!p.berulang_tahunan);
            $form.find('[name=description]').val(p.description || '');
        } else if (date) {
            $form.find('[name=start_date]').val(date);
        }
        $('#modalHariPenting').modal('show');
    }
    $('#addEventBtn').on('click', function () { openForm(null); });

    $form.on('submit', function (e) {
        e.preventDefault();
        var id = $form.find('[name=id]').val();
        var data = $form.serializeArray().filter(function (f) { return f.name !== 'id'; });
        if (!$('#hpBerulang').is(':checked')) data.push({ name: 'berulang_tahunan', value: 0 });
        if (id) data.push({ name: '_method', value: 'PUT' });
        $('#hpSaveBtn').prop('disabled', true);
        $.post(id ? ROUTES.base + '/' + id : ROUTES.store, $.param(data))
            .done(function () {
                $('#modalHariPenting').modal('hide');
                W.toast(id ? 'Hari penting diperbarui' : 'Hari penting ditambahkan');
                refreshAll();
            })
            .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menyimpan'), 'error'); })
            .always(function () { $('#hpSaveBtn').prop('disabled', false); });
    });

    $('#hpDetailActions').on('click', '#hpEdit', function () {
        var p = $('#hpDetailActions').data('p');
        $('#modalHpDetail').modal('hide');
        openForm(byId[p.id] || p);
    });
    $('#hpDetailActions').on('click', '#hpDelete', function () {
        var p = $('#hpDetailActions').data('p');
        Swal.fire({
            title: 'Hapus hari penting?',
            html: '<b>' + esc(p.title) + '</b>' + (p.berulang_tahunan ? '<br><small>Event berulang: semua tahun ikut terhapus.</small>' : ''),
            icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal',
            confirmButtonColor: '#dc3545', reverseButtons: true
        }).then(function (r) {
            if (!(r.isConfirmed || r.value)) return; // SweetAlert2 v9 (marketing layout) has no isConfirmed
            $.ajax({ url: ROUTES.base + '/' + p.id, type: 'DELETE' })
                .done(function () { $('#modalHpDetail').modal('hide'); W.toast('Hari penting dihapus'); refreshAll(); })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menghapus'), 'error'); });
        });
    });

    // ---- preset
    $('#btnPreset').on('click', function () {
        $('#hpPresetList').html('<div class="wf-empty">Memuat…</div>');
        $('#hpPresetAll').prop('checked', false);
        $('#modalHpPreset').modal('show');
        $.getJSON(ROUTES.preset).done(function (resp) {
            $('#hpPresetList').html((resp.data || []).map(function (p) {
                return '<label class="' + (p.exists ? 'is-exists' : '') + '">'
                    + '<input type="checkbox" value="' + esc(p.key) + '"' + (p.exists ? ' disabled' : '') + '>'
                    + '<span class="tgl">' + esc(p.tanggal) + '</span>'
                    + '<span class="flex-grow-1"><span class="hp-dot mr-1" style="background:' + esc(KATEGORI[p.kategori] || '#6b7280') + '"></span>' + esc(p.title)
                    + (p.exists ? ' <small class="wf-muted">(sudah ada)</small>' : '') + '</span></label>';
            }).join(''));
        });
    });
    $('#hpPresetAll').on('change', function () {
        $('#hpPresetList input:not(:disabled)').prop('checked', this.checked);
    });
    $('#hpPresetSave').on('click', function () {
        var keys = $('#hpPresetList input:checked').map(function () { return this.value; }).get();
        if (!keys.length) { Swal.fire('Belum ada yang dipilih', '', 'info'); return; }
        var $btn = $(this).prop('disabled', true);
        $.post(ROUTES.preset, { keys: keys })
            .done(function (r) { $('#modalHpPreset').modal('hide'); W.toast(r.added + ' hari penting ditambahkan'); refreshAll(); })
            .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menyimpan'), 'error'); })
            .always(function () { $btn.prop('disabled', false); });
    });
});
</script>
@endpush
