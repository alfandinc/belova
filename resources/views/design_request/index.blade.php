@extends('layouts.marketing.app')

@section('title', 'Request Desain')

@section('navbar')
    @include('layouts.shared.sidebar')
@endsection

@push('styles')
@include('marketing.partials.workflow_styles')
<style>
@include('marketing.program.partials.styles')
@include('marketing.partials.content_card_styles')
/* Same look as Content Plan and Live: tabs (.pk-tabs), filter card (.pl-filterbar), columns (.cp-day) and
   cards (.cp-item) are shared; below is only what this page adds. */
#drTabs { margin: 0 0 14px; padding: 0; }
#drTabs .wf-count { margin-left: 4px; opacity: 1; }
.cp-page .wf-pill { border-radius: 4px; }
.cp-page button:focus-visible, .cp-page summary:focus-visible { outline: 2px solid var(--wf-accent); outline-offset: 1px; }
:root.theme-dark :is(.cp-page, #drDetailModal) .btn-outline-primary:not(:hover) { color: var(--wf-accent); border-color: var(--wf-accent); }

/* ---------- filter card: jenis, search, designer workload ---------- */
#drCapBtn { margin-left: auto; white-space: nowrap; }
#drCapBtn b { font-weight: 700; }
#drCapBtn .late { color: var(--wf-danger); }
@media (max-width: 767.98px) {
    .dr-bar .pl-select { flex: 1 1 40%; min-width: 0; }
    .dr-bar .form-control-sm, .dr-bar .btn { min-height: 38px; }
    .dr-bar input.form-control-sm { font-size: 16px; } /* below 16px the iPhone zooms the page in */
    #drCapBtn { flex: 1 1 100%; white-space: normal; }
}

/* ---------- workload of the designers (opened from the filter card) ---------- */
.dr-cap { display: none; margin-bottom: 12px; }
.dr-cap .card-body { padding: 12px 16px; }
.dr-cap-row { display: grid; grid-template-columns: minmax(170px, 230px) 1fr; gap: 6px 20px; align-items: center; }
.dr-cap-row + .dr-cap-row { margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--wf-border); }
.dr-cap-name { font-weight: 700; font-size: .88rem; }
.dr-cap-meta, .dr-cap-note { font-size: .8rem; color: var(--wf-muted); }
.dr-cap-meta .late { color: var(--wf-danger); font-weight: 700; }
.dr-cap-note { margin-top: 10px; }
.dr-cap-days { display: grid; grid-template-columns: repeat(14, minmax(0, 1fr)); gap: 3px; text-align: center; }
.dr-cap-days > span { font-size: .72rem; line-height: 1.25; color: var(--wf-muted); }
.dr-cap-days b { display: flex; align-items: center; justify-content: center; height: 26px; margin-top: 3px; border-radius: 4px; background: var(--wf-surface-2); font-size: .8rem; }
.dr-cap-days .is-off { opacity: .6; }
.dr-cap-days b.d1 { background: var(--st-blue-bg); color: var(--st-blue-fg); }
.dr-cap-days b.d2 { background: var(--st-red-bg); color: var(--st-red-fg); }
@media (max-width: 767.98px) { .dr-cap-row { grid-template-columns: 1fr; } .dr-cap-days { grid-template-columns: repeat(7, minmax(0, 1fr)); row-gap: 8px; } }

#drContent.is-loading { opacity: .45; pointer-events: none; } /* another tab or filter is on its way */

/* ---------- Antrian: one column per status (2 on tablets, stacked on phones); the other tabs: a grid of cards ---------- */
.dr-board { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
@media (max-width: 1199.98px) { .dr-board { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.dr-board .cp-day-head { position: static; padding-right: 14px; }
.dr-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 10px; }
.dr-list .cp-item { margin: 0; display: flex; flex-direction: column; }
.dr-list .cp-item-body { flex: 1 1 auto; display: flex; flex-direction: column; }
.dr-list .cp-item-foot { margin-top: auto; padding-top: 10px; }
.dr-jenis-ico { width: 22px; flex: 0 0 auto; text-align: center; color: var(--wf-muted); font-size: .85rem; }
.cp-item-foot .extra { flex: 0 0 auto; }
@media (max-width: 575.98px) {
    .dr-board { grid-template-columns: 1fr; gap: 10px; }
    .dr-board .cp-day-list { min-height: 0; }
    .dr-board .cp-day-empty { padding: 2px 0 8px; }
    .dr-list { grid-template-columns: 1fr; }
}

/* ---------- detail ---------- */
#drDetailModal .cp-workflow, #drDetailModal .wf-side { border-radius: 4px; }
.dr-section { margin-top: 20px; }
.dr-section-title { font-size: 14px; font-weight: 700; margin-bottom: 4px; }
.dr-section-title small { color: var(--wf-muted); font-weight: 400; margin-left: 4px; }
.dr-facts { display: grid; grid-template-columns: repeat(auto-fill, minmax(145px, 1fr)); gap: 12px 24px; }
.dr-facts dt { font-size: 12px; font-weight: 400; color: var(--wf-muted); margin: 0; }
.dr-facts dd { margin: 1px 0 0; font-size: 14px; word-break: break-word; }
.dr-facts dd small { display: block; color: var(--wf-muted); }
.dr-facts dd small.wf-late { color: var(--wf-danger); font-weight: 700; }
.dr-facts .cp-logo { width: 18px; height: 18px; vertical-align: -4px; box-shadow: 0 0 0 1px var(--wf-border); }
.dr-brief { white-space: pre-wrap; word-break: break-word; font-size: 14px; line-height: 1.55; max-width: 75ch; }
.dr-wf-hint { color: var(--wf-muted); margin-top: 8px; }
.dr-wf-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
.dr-files { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 8px; }
.dr-file { position: relative; border: 1px solid var(--wf-border); border-radius: 4px; overflow: hidden; }
.dr-file a { display: block; color: inherit; text-decoration: none; }
.dr-file .thumb { aspect-ratio: 4 / 3; display: flex; align-items: center; justify-content: center; background: var(--wf-surface-2); }
.dr-file .thumb img { width: 100%; height: 100%; object-fit: cover; }
.dr-file .thumb i { font-size: 1.8rem; color: var(--wf-muted); }
.dr-file .name { font-size: 12px; padding: 4px 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dr-file .del { position: absolute; top: 4px; right: 4px; width: 24px; height: 24px; border: 0; border-radius: 4px; background: rgba(201,42,42,.92); color: #fff; line-height: 1; }
.dr-version { display: flex; gap: 10px; align-items: flex-start; padding: 10px 0; border-top: 1px solid var(--wf-border); }
.dr-version .thumb { width: 56px; height: 56px; flex: 0 0 auto; border-radius: 4px; overflow: hidden; background: var(--wf-surface-2); display: flex; align-items: center; justify-content: center; }
.dr-version .thumb img { width: 100%; height: 100%; object-fit: cover; }
.dr-version .thumb i { font-size: 1.4rem; color: var(--wf-muted); }
.dr-upload summary { font-weight: 600; cursor: pointer; color: var(--wf-accent); }

/* ---------- form ---------- */
.dr-form-hint { color: var(--wf-muted); margin-top: 8px; }
.dr-form-group-title { font-size: 14px; font-weight: 700; margin: 8px 0 10px; padding-top: 16px; border-top: 1px solid var(--wf-border); }
.dr-opt { color: var(--wf-muted); font-weight: 400; }
.dr-picked { display: flex; flex-wrap: wrap; gap: 4px 14px; margin-top: 8px; color: var(--wf-muted); }
.dr-picked:empty { display: none; }
#drFormModal .cp-drop { border-width: 1px; border-radius: 4px; }
</style>
@endpush

@section('content')
<div class="container-fluid cp-page pk-pane">
    <div class="cp-top">
        <div>
            <h4>Request Desain</h4>
            <p>Antrian kerja designer: konten sosmed, kemasan dan materi cetak.</p>
        </div>
        <div class="cp-top-actions">
            <button type="button" class="btn btn-outline-primary" id="btnNotif" style="display:none"><i class="far fa-bell mr-1"></i> Aktifkan notifikasi</button>
            <button type="button" class="btn btn-primary" id="btnNewRequest"><i class="fas fa-plus mr-1"></i> Request Baru</button>
        </div>
    </div>

    <div class="pk-tabs" id="drTabs" role="tablist">
        @if($isMarketing)
            <button type="button" class="pk-tab active" role="tab" aria-selected="true" data-scope="aktif"><i class="fas fa-columns mr-1" aria-hidden="true"></i>Antrian <span class="wf-count" data-count="aktif" style="display:none"></span></button>
            <button type="button" class="pk-tab" role="tab" aria-selected="false" data-scope="tugas"><i class="fas fa-pen-nib mr-1" aria-hidden="true"></i>Tugas Saya <span class="wf-count" data-count="tugas" style="display:none"></span></button>
        @endif
        <button type="button" class="pk-tab{{ $isMarketing ? '' : ' active' }}" role="tab" aria-selected="{{ $isMarketing ? 'false' : 'true' }}" data-scope="saya"><i class="far fa-paper-plane mr-1" aria-hidden="true"></i>Request Saya <span class="wf-count" data-count="saya" style="display:none"></span></button>
        <button type="button" class="pk-tab" role="tab" aria-selected="false" data-scope="selesai"><i class="fas fa-check mr-1" aria-hidden="true"></i>Selesai</button>
    </div>

    <div class="card pl-filter-card">
        <div class="card-body pl-filterbar dr-bar">
            <select class="form-control form-control-sm pl-select" id="drJenis" aria-label="Jenis desain">
                <option value="">Semua jenis</option>
                @foreach($jenisOptions as $j)<option>{{ $j }}</option>@endforeach
            </select>
            <input type="search" class="form-control form-control-sm pl-select" id="drSearch" placeholder="Cari desain" aria-label="Cari desain" title="Cari judul atau #nomor">
            @if($isMarketing)
                {{-- workload of the designers: who is full and whose deadlines pile up --}}
                <button type="button" class="btn btn-sm btn-outline-secondary" id="drCapBtn" aria-expanded="false" aria-controls="drCapacity" style="display:none"><span id="drCapSum"></span> <i class="fas fa-chevron-down ml-1" style="font-size:.6rem" aria-hidden="true"></i></button>
            @endif
        </div>
    </div>
    @if($isMarketing)
        <div class="card dr-cap" id="drCapacity"><div class="card-body" id="drCapBody"></div></div>
    @endif

    <div id="drContent"></div>
    <div class="text-center mt-3"><button type="button" class="btn btn-light" id="drMore" style="display:none">Muat lagi</button></div>
</div>

{{-- Detail: next step + info on the left, riwayat on the right (like a Content Plan item) --}}
<div class="modal fade wf-modal pk-modal" id="drDetailModal" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="drDetailTitle">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header align-items-center">
                <div class="d-flex align-items-center" style="gap:10px;min-width:0">
                    <h5 class="modal-title mb-0 text-truncate" id="drDetailTitle">Request</h5>
                    <span id="drDetailStatus"></span>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-lg-8" id="drDetailMain"></div>
                    <div class="col-lg-4">
                        <div class="wf-side">
                            <div class="wf-side-title">Riwayat
                                <button type="button" class="btn btn-sm btn-outline-secondary ml-auto js-action" data-action="comment" id="drCommentBtn" style="display:none">Komentar</button>
                            </div>
                            <div id="drTimeline"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light text-danger mr-auto js-action" data-action="cancel" id="drCancelBtn" style="display:none">Batalkan request</button>
                <button type="button" class="btn btn-light" id="drEditBtn" style="display:none">Edit</button>
                <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- Buat / edit --}}
<div class="modal fade wf-modal pk-modal" id="drFormModal" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="drFormTitle" data-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <form id="drForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="drFormTitle">Request Desain Baru</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="content_plan_id" id="drf_content_plan_id">
                    <input type="hidden" name="rnd_produk_id" id="drf_rnd_produk_id">
                    <input type="hidden" name="rnd_kemasan_sisi" id="drf_rnd_kemasan_sisi">
                    <input type="hidden" name="jenis" id="drf_jenis" value="{{ $jenisOptions[0] ?? '' }}">
                    <div id="drfSource" class="cp-workflow mb-3 small" style="display:none"></div>

                    <div class="form-group">
                        <label>Mau dibuatkan apa? <span class="text-danger">*</span></label>
                        <div class="cp-chips" id="drfJenisChips">
                            @foreach($jenisOptions as $j)
                                <button type="button" class="cp-chip-opt" data-value="{{ $j }}"><i class="fas js-jenis-icon" data-jenis-icon="{{ $j }}"></i> {{ $j }}</button>
                            @endforeach
                        </div>
                        <div class="dr-form-hint" id="drfSosmedHint" style="display:none">
                            Desain untuk <strong>konten sosmed</strong> dibuat dari <a href="{{ url('/marketing/content-plan') }}">Content Plan</a>: pilih <strong>Butuh designer</strong> di jadwal kontennya.
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="drf_judul">Judul <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="drf_judul" name="judul" maxlength="255" required placeholder="Contoh: Brosur promo Desember klinik Premiere">
                    </div>
                    <div class="form-row">
                        <div class="form-group col-sm-6">
                            <label for="drf_deadline">Deadline</label>
                            <input type="date" class="form-control" id="drf_deadline" name="deadline">
                        </div>
                        @if($isMarketing)
                            <div class="form-group col-sm-6" id="drfDesignerGroup">
                                <label for="drf_designer">Designer <span class="dr-opt">(opsional)</span></label>
                                <select class="form-control" id="drf_designer" name="designer_id">
                                    <option value="">Biarkan designer mengambil sendiri</option>
                                    @foreach($designers as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>
                    <div class="form-group">
                        <label for="drf_brief">Brief / kebutuhan</label>
                        <textarea class="form-control" id="drf_brief" name="brief" rows="4" placeholder="Tujuan, teks yang harus ada, warna/gaya, tempat dipakai…"></textarea>
                    </div>

                    <div id="drfSpec">
                        <div class="dr-form-group-title">Spesifikasi <span class="dr-opt">(opsional)</span></div>
                        <div class="form-row">
                            <div class="form-group col-sm-4">
                                <label for="drf_ukuran">Ukuran</label>
                                <input type="text" class="form-control" id="drf_ukuran" name="spesifikasi[ukuran]" placeholder="A5, 60x160 cm…">
                            </div>
                            <div class="form-group col-sm-4">
                                <label for="drf_bahan">Bahan</label>
                                <input type="text" class="form-control" id="drf_bahan" name="spesifikasi[bahan]" placeholder="Art paper 150gsm…">
                            </div>
                            <div class="form-group col-sm-4">
                                <label for="drf_jumlah">Jumlah</label>
                                <input type="text" class="form-control" id="drf_jumlah" name="spesifikasi[jumlah]" placeholder="500 lembar">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="drf_catatan">Catatan cetak / vendor</label>
                            <input type="text" class="form-control" id="drf_catatan" name="spesifikasi[catatan]" placeholder="Vendor, finishing, format file yang diminta vendor…">
                        </div>
                    </div>

                    <div class="dr-form-group-title">Referensi <span class="dr-opt">(opsional)</span></div>
                    <label class="cp-drop cp-drop-compact d-block mb-0" for="drf_referensi" tabindex="0">
                        <i class="fas fa-paperclip mr-1"></i> Pilih gambar / PDF contoh <span class="d-block small mt-1">Maks. 10 file, masing-masing 10 MB</span>
                    </label>
                    <input type="file" class="d-none" id="drf_referensi" name="referensi[]" accept="image/*,application/pdf" multiple>
                    <div class="dr-picked" id="drfPicked"></div>
                    <div id="drfExisting" class="dr-files mt-2"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="drfSubmit"><i class="fas fa-paper-plane mr-1"></i> Kirim Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/sweetalert2-11/sweetalert2.all.min.js') }}"></script>
@include('marketing.partials.workflow_scripts')
<script>
$(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    var W = window.MkWf, esc = W.esc;
    var IS_MARKETING = @json($isMarketing);
    var ME = @json(auth()->id());
    var DESIGNERS = @json($designers);
    var REVIEWERS = @json($reviewers);
    var SELF_APPROVER = @json($selfApprover);
    var PREFILL = @json($prefill);
    var OPEN_ID = @json($openId);
    var MAX_MB = @json($maxFileMb);
    var RESULT_EXT = @json($resultExtensions);
    var BASE = @json(url('/design-request'));
    var CP_URL = @json(url('/marketing/content-plan'));

    var scope = $('#drTabs .pk-tab.active').data('scope');
    var jenis = '', page = 1, searchTimer = null, current = null;
    var BRAND_META = {};
    (@json($brands) || []).forEach(function (b) { BRAND_META[b.value] = b; });

    var JENIS_ICON = { 'Konten Sosmed': 'fa-hashtag', 'Kemasan': 'fa-box-open', 'Cetak': 'fa-print', 'Lainnya': 'fa-shapes' };
    function jenisIcon(j) { return JENIS_ICON[j] || JENIS_ICON.Lainnya; }
    $('.js-jenis-icon').each(function () { $(this).addClass(jenisIcon($(this).data('jenis-icon'))); });

    var COLUMNS = [
        { status: 'Baru', hint: 'Belum mulai dikerjakan' },
        { status: 'Dikerjakan', hint: 'Sedang dikerjakan designer' },
        { status: 'Revisi', hint: 'Ada revisi masuk' },
        { status: 'Review', hint: 'Hasil sudah dikirim, menunggu keputusan di grup WA' }
    ];
    var ACTIVE = COLUMNS.map(function (c) { return c.status; });

    // =================================================================== CARD
    // "M. Alfandi Nurcahyono, Amd. Kom" → "M. Alfandi" (the full name is in the tooltip)
    function shortName(name) { return String(name || '').split(',')[0].trim().split(/\s+/).slice(0, 2).join(' '); }

    // Header of the card: when it is due, or when it was finished
    function dueText(it) {
        if (it.status === 'Selesai') return it.completed_at ? W.date(it.completed_at, { weekday: false, year: false, short: true }) : ''; // the pill says Selesai
        if (!it.deadline) return 'Tanpa deadline';
        var days = moment(it.deadline, 'YYYY-MM-DD').diff(moment().startOf('day'), 'days');
        var open = ACTIVE.indexOf(it.status) !== -1;
        return 'Deadline ' + (open && days === 0 ? 'hari ini' : (open && days === 1 ? 'besok' : W.date(it.deadline, { weekday: false, year: false, short: true })));
    }

    // Under the title: what is wrong (red), then what it waits for. The column already tells the status.
    function notesHtml(it) {
        if (ACTIVE.indexOf(it.status) === -1) return '';
        var waits = it.waiting_brief ? 'Menunggu brief konten' : (it.waiting_pic ? 'Menunggu PIC konten' : '');
        var dl = W.deadline(it.deadline), alert = [];
        if (dl.state === 'late') alert.push(dl.text);
        if (it.urgency && !waits) alert.push('belum diambil');
        alert = alert.join(', ');
        return (alert ? '<div class="cp-item-note is-alert">' + esc(alert.charAt(0).toUpperCase() + alert.slice(1)) + '</div>' : '')
            + (waits ? '<div class="cp-item-note">' + waits + '</div>' : '')
            + (it.revisi_count ? '<div class="cp-item-note">' + it.revisi_count + ' kali revisi</div>' : '');
    }

    // The same card as Content Plan: klinik + deadline (+ status) / title, jenis, notes / designer + number.
    // No buttons: a click opens the job with its next step.
    function card(it, withPill) {
        var brands = it.brand || [], color = brands.length ? (BRAND_META[brands[0]] || {}).color : null;
        var from = it.requester && scope !== 'saya' ? ' dari ' + shortName(it.requester) : '';
        var info = ['#' + it.id + ' ' + it.judul, it.source,
            it.requester ? 'Peminta: ' + it.requester : '', 'Designer: ' + (it.designer || 'belum ada'),
            it.deadline ? 'Deadline ' + W.date(it.deadline) : ''].filter(Boolean).join('\n');
        return '<div class="cp-item js-open' + (it.status === 'Dibatalkan' ? ' is-cancelled' : '') + '" tabindex="0" role="button" data-id="' + it.id + '" title="' + esc(info) + '"' + (color ? ' style="--brand:' + color + '"' : '') + '>'
            + '<div class="cp-item-top">'
            + (brands.length ? '<span class="cp-logos">' + brands.map(function (b) { return W.brandLogo(BRAND_META[b], b); }).join('') + '</span>' : '<i class="fas ' + jenisIcon(it.jenis) + ' dr-jenis-ico" aria-hidden="true"></i>')
            + '<span class="cp-item-time">' + esc(dueText(it)) + '</span>' + (withPill ? W.pill('design', it.status) : '') + '</div>'
            + '<div class="cp-item-body"><div class="cp-item-title">' + esc(it.judul.replace(/^Desain konten - /, '')) + '</div>'
            + '<div class="cp-item-meta">' + esc(it.jenis + from) + '</div>' + notesHtml(it)
            + '<div class="cp-item-foot"><span class="pic">' + (it.designer ? '<i class="fas fa-user" aria-hidden="true"></i>' + esc(shortName(it.designer)) : 'Belum ada designer') + '</span>'
            + '<span class="extra">' + (it.hasil_count ? it.hasil_count + ' file, ' : '') + '#' + it.id + '</span></div></div></div>';
    }

    var FIRST = @json($firstList); // the opening tab without filters, came along with the page
    var lastKey = null, asked = 0;
    function load(reset, silent) {
        if (reset) page = 1;
        var params = { scope: scope, jenis: jenis, q: $.trim($('#drSearch').val()), page: page };
        var mine = ++asked;
        var ready = FIRST && FIRST.scope === scope && !jenis && !params.q && page === 1 ? $.Deferred().resolve(FIRST.resp) : null;
        FIRST = null; // only for opening the page
        if (!silent && !ready) $('#drContent').addClass('is-loading');
        (ready || $.getJSON(BASE + '/list', $.extend({ with_extra: 1 }, params)))
            .done(function (r) {
                if (mine !== asked) return; // another tab or filter was chosen meanwhile
                renderSummary(r.summary);
                renderCapacity(r.capacity);
                // the refresh in between only redraws when something changed
                var key = JSON.stringify([params, r]);
                if (silent && key === lastKey) return;
                lastKey = key;
                var rows = r.data || [];
                if (scope === 'aktif') {
                    $('#drContent').html('<div class="dr-board">' + COLUMNS.map(function (c) {
                        var col = rows.filter(function (i) { return i.status === c.status; });
                        return '<div class="cp-day"><div class="cp-day-head" title="' + esc(c.hint) + '"><div class="cp-day-date"><strong>' + c.status + '</strong></div><span class="cp-day-stat">' + col.length + '</span></div>'
                            + '<div class="cp-day-list">' + (col.map(function (i) { return card(i, false); }).join('') || '<div class="cp-day-empty">Kosong</div>') + '</div></div>';
                    }).join('') + '</div>');
                } else {
                    var html = rows.map(function (i) { return card(i, true); }).join('');
                    if (page > 1) $('#drList').append(html);
                    else $('#drContent').html(html ? '<div class="dr-list" id="drList">' + html + '</div>' : '<div class="wf-empty">' + emptyText() + '</div>');
                }
                $('#drMore').toggle(!!r.has_more);
            })
            .fail(function (xhr) {
                if (mine !== asked || silent) return;
                if (page > 1) page--;
                Swal.fire('Gagal memuat', W.errorMessage(xhr, 'Periksa koneksi lalu coba lagi.'), 'error');
            })
            .always(function () { if (mine === asked) $('#drContent').removeClass('is-loading'); });
    }

    // ---- designer workload: one line in the filter card, per day in the card below it
    function renderCapacity(c) {
        if (!IS_MARKETING || !c) return;
        var people = (c.designers || []).filter(function (d) { return d.active > 0; });
        var idle = (c.designers || []).filter(function (d) { return !d.active; });
        $('#drCapBtn').toggle(people.length > 0);
        if (!people.length) toggleCapacity(false);
        $('#drCapSum').html(people.slice(0, 2).map(function (d) {
            return '<b>' + esc(shortName(d.name)) + '</b> ' + d.active + ' job' + (d.late ? ', <span class="late">' + d.late + ' terlambat</span>' : '');
        }).join('; ') + (people.length > 2 ? '; ' + (people.length - 2) + ' lainnya' : ''));

        $('#drCapBody').html(people.map(function (d) {
            var parts = [];
            ACTIVE.forEach(function (k) { if (d.by_status[k]) parts.push(d.by_status[k] + ' ' + k.toLowerCase()); });
            return '<div class="dr-cap-row"><div><div class="dr-cap-name">' + esc(d.name) + '</div>'
                + '<div class="dr-cap-meta">' + d.active + ' job: ' + parts.join(', ') + '</div>'
                + (d.late ? '<div class="dr-cap-meta"><span class="late">' + d.late + ' terlambat</span></div>' : '') + '</div>'
                + '<div class="dr-cap-days">' + d.per_day.map(function (day, i) {
                    var m = moment(day.date);
                    return '<span class="' + (i && (m.day() === 0 || m.day() === 6) ? 'is-off' : '') + '" title="' + esc(W.date(day.date) + ': ' + (day.count ? day.count + ' deadline (' + day.jobs.join(', ') + ')' : 'tidak ada deadline')) + '">'
                        + (i ? W.HARI[m.day()].slice(0, 3) + ' ' + m.date() : 'Hari ini') + '<b class="' + (day.count > 1 ? 'd2' : (day.count ? 'd1' : '')) + '">' + (day.count || '') + '</b></span>';
                }).join('') + '</div></div>';
        }).join('')
            + '<div class="dr-cap-note">Angka di kotak = jumlah deadline hari itu, merah kalau 2 atau lebih.'
            + (idle.length ? ' Tanpa job aktif: ' + idle.map(function (d) { return esc(shortName(d.name)); }).join(', ') + '.' : '') + '</div>');
    }
    function toggleCapacity(on) {
        $('#drCapacity').toggle(on);
        $('#drCapBtn').attr('aria-expanded', on ? 'true' : 'false').find('.fas').toggleClass('fa-chevron-down', !on).toggleClass('fa-chevron-up', on);
    }
    $('#drCapBtn').on('click', function () { toggleCapacity(!$('#drCapacity').is(':visible')); });

    function emptyText() {
        if ($.trim($('#drSearch').val()) || jenis) return 'Tidak ada request yang cocok.';
        if (scope === 'tugas') return 'Belum ada pekerjaan yang ditugaskan ke Anda.';
        if (scope === 'saya') return 'Belum ada request aktif dari Anda. Klik <strong>Request Baru</strong> untuk meminta desain.';
        return 'Belum ada request yang selesai.';
    }

    function renderSummary(s) {
        if (!s) return;
        $('#drTabs [data-count]').each(function () {
            var n = s[$(this).data('count')] || 0;
            $(this).text(n).toggle(n > 0);
        });
    }

    function pickTab($tab) {
        $('#drTabs .pk-tab').removeClass('active').attr('aria-selected', 'false');
        scope = $tab.addClass('active').attr('aria-selected', 'true').data('scope');
    }
    $('#drTabs').on('click', '.pk-tab', function () {
        pickTab($(this));
        // a refresh stays on the same tab
        window.history.replaceState(null, '', window.location.pathname + ($(this).is(':first-child') ? '' : '?tab=' + scope));
        load(true);
    });
    $('#drJenis').on('change', function () { jenis = this.value; load(true); });
    $('#drSearch').on('input', function () { clearTimeout(searchTimer); searchTimer = setTimeout(function () { load(true); }, 350); });
    $('#drMore').on('click', function () { page++; load(false); });
    $(document).on('click keydown', '.js-open', function (e) {
        if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
        e.preventDefault();
        openDetail($(this).data('id'));
    });

    // =================================================================== WORKFLOW ACTIONS (buttons in the detail)
    function runAction(job, action, onDone) {
        var a = (job.actions || []).filter(function (x) { return x.action === action; })[0];
        if (!a) return;
        var title = job.judul ? '“' + job.judul + '”' : undefined;
        var opts = { title: a.label + '?', note: a.note, confirmText: a.label, confirmColor: W.buttonStyleColor(a.style), text: title };

        if (action === 'take') {
            opts.text = 'Anda tercatat sebagai designer' + (job.is_content_job ? '; konten ikut masuk Produksi.' : '.');
        }
        if (action === 'submit_review') {
            opts.title = 'Selesai dikerjakan?';
            opts.text = 'Pastikan hasilnya sudah dikirim di grup WA tim' + (job.is_content_job ? '; konten otomatis masuk Review.' : '.');
            opts.placeholder = 'Catatan untuk tim (opsional)';
        }
        if (action === 'comment') opts = { title: 'Tambah komentar', note: 'required', placeholder: 'Tulis komentar…', confirmText: 'Kirim' };
        if (action === 'cancel') { opts.title = 'Batalkan request?'; opts.placeholder = 'Alasan dibatalkan'; }
        if (action === 'assign') {
            opts.text = undefined;
            opts.html = '<div class="text-left"><label class="d-block mb-1" style="text-transform:none">Tugaskan ke</label>'
                + '<select id="drAssignSelect" class="swal2-select w-100 m-0">' + DESIGNERS.map(function (u) {
                    return '<option value="' + u.id + '"' + (String(u.id) === String(job.designer_id) ? ' selected' : '') + '>' + esc(u.name) + '</option>';
                }).join('') + '</select><div class="small text-muted mt-2">Job tetap menunggu sampai designer menekan <b>Mulai kerjakan</b>.</div></div>';
            opts.note = null;
            opts.preConfirm = function () { return $('#drAssignSelect').val(); };
        }
        if (action === 'approve' || action === 'revise') {
            // decided in the team's WA group: record who said it + paste the message (same as Content Plan)
            var isRevise = action === 'revise';
            var preset = !isRevise && SELF_APPROVER ? SELF_APPROVER : '';
            var names = preset && REVIEWERS.indexOf(preset) === -1 ? [preset].concat(REVIEWERS) : REVIEWERS;
            opts.note = null;
            opts.text = undefined;
            opts.title = isRevise ? 'Catat revisi' : 'Catat approval';
            opts.html = '<div class="text-left">'
                + (job.judul ? '<div class="small text-muted mb-2">“' + esc(job.judul) + '”</div>' : '')
                + '<label class="d-block mb-1" for="drActor" style="text-transform:none">' + (isRevise ? 'Revisi dari siapa?' : 'Di-approve oleh siapa?') + '</label>'
                + '<select id="drActor" class="swal2-select m-0 w-100"><option value="">— pilih —</option>'
                + names.map(function (n) { return '<option' + (n === preset ? ' selected' : '') + '>' + esc(n) + '</option>'; }).join('')
                + '<option value="__other">Lainnya…</option></select>'
                + '<input id="drActorOther" class="swal2-input m-0 mt-2 w-100" placeholder="Tulis nama" style="display:none">'
                + '<label class="d-block mt-3 mb-1" for="drDecisionNote" style="text-transform:none">'
                + (isRevise ? 'Isi revisi <span class="text-danger">*</span> <span class="text-muted small">(tempel dari WA)</span>' : 'Catatan <span class="text-muted small">(opsional)</span>') + '</label>'
                + '<textarea id="drDecisionNote" class="swal2-textarea m-0 w-100" rows="4" placeholder="'
                + (isRevise ? 'Mis. logo diperkecil, warna ganti ke hijau' : 'Mis. ok cetak 500 lembar') + '"></textarea></div>';
            opts.didOpen = function () {
                $('#drActor').on('change', function () { $('#drActorOther').toggle(this.value === '__other').focus(); });
            };
            opts.preConfirm = function () {
                var actor = $('#drActor').val() === '__other' ? $.trim($('#drActorOther').val()) : $('#drActor').val();
                var note = $.trim($('#drDecisionNote').val());
                if (!actor) { Swal.showValidationMessage(isRevise ? 'Pilih dari siapa revisinya.' : 'Pilih siapa yang meng-approve.'); return false; }
                if (isRevise && !note) { Swal.showValidationMessage('Isi revisinya (tempel pesan dari WA).'); return false; }
                return { actor: actor, notes: note };
            };
        }

        W.askNote(opts).then(function (res) {
            if (!res) return;
            var payload = { action: action, notes: res.notes || '' };
            if (action === 'assign') payload.designer_id = res.value;
            if (action === 'approve' || action === 'revise') { payload.actor = res.value.actor; payload.notes = res.value.notes; }
            $.post(BASE + '/' + job.id + '/action', payload)
                .done(function () {
                    W.toast(action === 'comment' ? 'Komentar ditambahkan' : a.label + ' tercatat');
                    load(true);
                    if (onDone) onDone();
                })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); });
        });
    }

    // =================================================================== DETAIL
    var STATUS_HINT = {
        Baru: 'Menunggu designer mulai mengerjakan.',
        Dikerjakan: 'Kirim hasil desain di grup WA tim, lalu klik Selesai dikerjakan.',
        Review: 'Hasil sudah dikirim. Catat keputusan dari grup WA: Approved atau Revisi masuk.',
        Revisi: 'Ada revisi (lihat riwayat). Kirim versi baru di grup WA, lalu klik Selesai dikerjakan lagi.',
        Selesai: 'Desain sudah final.',
        Dibatalkan: 'Request dibatalkan.'
    };
    var CONTENT_HINT = {
        Baru: 'Job dari Content Plan. Mulai kerjakan setelah brief konten ada; status konten ikut jadi Produksi.',
        Dikerjakan: 'Kirim hasil desain di grup WA tim, lalu klik Selesai dikerjakan (konten otomatis masuk Review).',
        Review: 'Menunggu keputusan di grup WA. Approval / revisi dicatat content creator di Content Plan.',
        Revisi: 'Ada revisi (lihat riwayat). Kirim versi baru di grup WA, lalu klik Selesai dikerjakan lagi.',
        Selesai: 'Konten sudah di-approve.',
        Dibatalkan: 'Job dibatalkan.'
    };

    function steps(status) {
        var list = ['Baru', 'Dikerjakan', 'Review', 'Selesai'];
        if (status === 'Dibatalkan') return '<div class="wf-muted small"><i class="fas fa-ban mr-1"></i>Request dibatalkan</div>';
        var at = status === 'Revisi' ? 1 : list.indexOf(status);
        return '<div class="cp-steps">' + list.map(function (s, i) {
            var cls = i < at || status === 'Selesai' ? 'done' : (i === at ? 'current' + (status === 'Revisi' ? ' is-revisi' : '') : '');
            var label = i === 1 && status === 'Revisi' ? 'Revisi' : s;
            return (i ? '<span class="cp-step-line"></span>' : '') + '<span class="cp-step ' + cls + '"><span class="dot">'
                + (cls === 'done' ? '<i class="fas fa-check"></i>' : i + 1) + '</span>' + label + '</span>';
        }).join('') + '</div>';
    }

    function fileIcon(f) {
        if (f.is_link) return 'fa-link';
        var n = (f.name || '').toLowerCase();
        if (/\.pdf$/.test(n)) return 'fa-file-pdf';
        if (/\.(zip|rar)$/.test(n)) return 'fa-file-archive';
        if (/\.(mp4|mov)$/.test(n)) return 'fa-file-video';
        return 'fa-file';
    }

    function fileTile(f, canDelete) {
        return '<div class="dr-file"><a href="' + esc(f.url) + '" target="_blank" rel="noopener" title="' + esc(f.name) + '">'
            + '<div class="thumb">' + (f.is_image ? '<img src="' + esc(f.url) + '" alt="">' : '<i class="fas ' + fileIcon(f) + '"></i>') + '</div>'
            + '<div class="name">' + esc(f.name) + '</div></a>'
            + (canDelete ? '<button type="button" class="del js-del-file" data-id="' + f.id + '" title="Hapus">&times;</button>' : '')
            + '</div>';
    }

    function versionRow(f, i, canDelete) {
        return '<div class="dr-version">'
            + '<a class="thumb" href="' + esc(f.url) + '" target="_blank" rel="noopener">' + (f.is_image ? '<img src="' + esc(f.url) + '" alt="">' : '<i class="fas ' + fileIcon(f) + '"></i>') + '</a>'
            + '<div style="min-width:0;flex:1">'
            + '<div class="d-flex justify-content-between flex-wrap" style="gap:6px"><strong>Versi ' + f.version + (i === 0 ? ' (terbaru)' : '') + '</strong>'
            + '<span class="wf-meta">' + esc(f.user || '') + ', ' + W.date(f.at, { time: true }) + '</span></div>'
            + '<div class="small text-truncate"><a href="' + esc(f.url) + '" target="_blank" rel="noopener">' + (f.is_link ? '<i class="fas fa-external-link-alt mr-1"></i>' : '<i class="fas fa-download mr-1"></i>') + esc(f.name) + '</a></div>'
            + (f.notes ? '<div class="wf-meta" style="white-space:pre-wrap">' + esc(f.notes) + '</div>' : '')
            + '</div>'
            + (canDelete ? '<button type="button" class="btn btn-sm btn-light text-danger js-del-file" data-id="' + f.id + '" title="Hapus versi ini"><i class="fas fa-trash"></i></button>' : '')
            + '</div>';
    }

    // One brief: a job from a Content Plan shows the content's brief (always the latest version)
    function briefSection(d) {
        var cb = d.content_brief;
        if (!cb) {
            return '<div class="dr-section"><div class="dr-section-title">Brief</div><div class="dr-brief">'
                + (d.brief ? esc(d.brief) : '<span class="wf-muted">Tidak ada brief.</span>') + '</div></div>';
        }
        var hasText = cb.headline || cb.sub_headline || cb.isi;
        return '<div class="dr-section"><div class="dr-section-title">Brief konten <small>dari Content Plan, selalu versi terbaru</small></div>'
            + '<div class="dr-brief">'
            + (cb.headline ? '<div class="font-weight-bold">' + esc(cb.headline) + '</div>' : '')
            + (cb.sub_headline ? '<div class="mb-1">' + esc(cb.sub_headline) + '</div>' : '')
            + (cb.isi ? '<div class="' + (cb.headline || cb.sub_headline ? 'mt-2' : '') + '">' + esc(cb.isi) + '</div>' : '')
            + (!hasText ? '<span class="wf-muted">Brief konten belum diisi oleh content creator.</span>' : '')
            + '</div>'
            + ((cb.platform || []).length || (cb.jenis_konten || []).length || cb.tanggal_publish
                ? '<div class="wf-meta mt-1">' + esc((cb.platform || []).concat(cb.jenis_konten || []).join(', ')) + (cb.tanggal_publish ? ', tayang ' + W.date(cb.tanggal_publish, { time: true }) : '') + '</div>' : '')
            + ((cb.images || []).length ? '<div class="dr-files mt-2">' + cb.images.map(function (src) {
                return '<div class="dr-file"><a href="' + esc(src) + '" target="_blank" rel="noopener"><div class="thumb"><img src="' + esc(src) + '" alt=""></div></a></div>';
            }).join('') + '</div>' : '')
            + (cb.caption ? '<details class="mt-2"><summary class="small font-weight-bold">Caption</summary><div class="dr-brief mt-1">' + esc(cb.caption) + '</div></details>' : '')
            + '</div>'
            + (d.brief ? '<div class="dr-section"><div class="dr-section-title">Catatan</div><div class="dr-brief">' + esc(d.brief) + '</div></div>' : '');
    }

    function fact(label, value) { return '<div><dt>' + label + '</dt><dd>' + value + '</dd></div>'; }

    function renderDetail(d) {
        current = d;
        var contentJob = !!d.is_content_job;
        $('#drDetailTitle').text(d.judul).attr('title', '#' + d.id + ' ' + d.judul);
        $('#drDetailStatus').html(W.pill('design', d.status));
        $('#drEditBtn').toggle(!!d.can.edit);
        var acts = d.actions || [];
        var has = function (name) { return acts.some(function (a) { return a.action === name; }); };
        $('#drCommentBtn').toggle(has('comment'));
        $('#drCancelBtn').toggle(has('cancel'));

        // workflow bar: progress, what happens now, the buttons for the next step
        var buttons = acts.filter(function (a) { return ['comment', 'cancel'].indexOf(a.action) === -1; }).map(function (a) {
            return '<button type="button" class="btn btn-sm btn-' + a.style + ' js-action" data-action="' + a.action + '">' + esc(a.label) + '</button>';
        }).join('');
        // old "Konten Sosmed" request made here directly: turn it into a scheduled content
        if (d.jenis === 'Konten Sosmed' && !d.content_plan_id && d.can.is_marketing && d.status !== 'Dibatalkan') {
            buttons += '<a class="btn btn-sm btn-outline-primary" href="' + CP_URL + '?from_design=' + d.id + '" target="_blank" rel="noopener">'
                + 'Jadikan Content Plan</a>';
        }
        var hint = (contentJob ? CONTENT_HINT : STATUS_HINT)[d.status] || '';
        var html = '<div class="cp-workflow">' + steps(d.status)
            + '<div class="dr-wf-hint">' + esc(hint) + '</div>'
            + (buttons ? '<div class="dr-wf-actions">' + buttons + '</div>' : '')
            + '</div>';

        var dl = W.deadline(d.deadline);
        var open = d.status !== 'Selesai' && d.status !== 'Dibatalkan';
        var source = '';
        if (d.content_plan_id) source = '<a href="' + CP_URL + '?open=' + d.content_plan_id + '" target="_blank" rel="noopener">' + esc(d.source || 'Content Plan') + ' <i class="fas fa-external-link-alt small"></i></a>';
        else if (d.source) source = esc(d.source);
        html += '<div class="dr-section"><dl class="dr-facts mb-0">'
            + fact('Deadline', d.deadline ? W.date(d.deadline, { year: true }) + (open && dl.state ? '<small class="' + (dl.state === 'late' ? 'wf-late' : '') + '">' + esc(dl.text) + '</small>' : '') : 'Tanpa deadline')
            + fact('Designer', esc(d.designer || 'Belum ada'))
            + fact('Peminta', esc(d.requester || '-') + '<small>' + W.date(d.created_at) + '</small>')
            + fact('Jenis', esc(d.jenis))
            + ((d.brand || []).length ? fact('Klinik', d.brand.map(function (b) { return W.brandLogo(BRAND_META[b], b) + ' ' + esc((BRAND_META[b] || {}).label || b); }).join('<br>')) : '')
            + (source ? fact('Terkait', source) : '')
            + '</dl></div>';

        html += briefSection(d);

        var spec = d.spesifikasi || {};
        var specRows = [['Ukuran', spec.ukuran], ['Bahan', spec.bahan], ['Jumlah', spec.jumlah], ['Catatan', spec.catatan]].filter(function (r) { return r[1]; });
        if (specRows.length) {
            html += '<div class="dr-section"><div class="dr-section-title">Spesifikasi</div><dl class="dr-facts mb-0">'
                + specRows.map(function (r) { return fact(r[0], esc(r[1])); }).join('') + '</dl></div>';
        }
        if ((d.referensi || []).length) {
            html += '<div class="dr-section"><div class="dr-section-title">Referensi</div><div class="dr-files">'
                + d.referensi.map(function (f) { return fileTile(f, false); }).join('') + '</div></div>';
        }

        // results go to the WA group (said in the hint above); final files (print / packaging for the vendor) may be kept here
        var hasil = d.hasil || [];
        if (hasil.length || d.can.upload) html += '<div class="dr-section"><div class="dr-section-title">File final</div>'
            + (hasil.length ? '' : '<div class="wf-muted mb-1">Opsional, misalnya untuk vendor cetak. Hasil dan revisi tetap dikirim di grup WA.</div>')
            + (hasil.length ? '<div>' + hasil.map(function (f, i) { return versionRow(f, i, d.can.upload); }).join('') + '</div>' : '')
            + (d.can.upload ? '<details class="dr-upload"><summary>Simpan file</summary><form id="drUploadForm" class="mt-2">'
                + '<input type="file" class="form-control-file mb-2" name="file" accept=".' + RESULT_EXT.join(',.') + '">'
                + '<input type="url" class="form-control form-control-sm mb-2" name="url" placeholder="…atau tempel link Google Drive (untuk file > ' + MAX_MB + ' MB)">'
                + '<input type="text" class="form-control form-control-sm mb-2" name="notes" placeholder="Catatan versi (opsional)">'
                + '<button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-upload mr-1"></i> Simpan</button>'
                + '</form></details>' : '')
            + '</div>';

        $('#drDetailMain').html(html);
        $('#drTimeline').html(W.timeline(d.timeline));
    }

    function openDetail(id) {
        $.getJSON(BASE + '/' + id).done(function (d) {
            renderDetail(d);
            if (!$('#drDetailModal').hasClass('show')) $('#drDetailModal').modal('show');
        }).fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Request tidak ditemukan atau bukan milik Anda.'), 'error'); });
    }

    $(document).on('click', '#drDetailModal .js-action', function () {
        if (!current) return;
        var id = current.id;
        runAction(current, $(this).data('action'), function () { openDetail(id); });
    });

    $(document).on('submit', '#drUploadForm', function (e) {
        e.preventDefault();
        var fd = new FormData(this);
        var file = this.file.files[0];
        if (!file && !$.trim(this.url.value)) { Swal.fire('Pilih file atau isi link', 'Unggah file atau tempel link Google Drive.', 'warning'); return; }
        if (file && file.size > MAX_MB * 1024 * 1024) { Swal.fire('File terlalu besar', 'Maksimal ' + MAX_MB + ' MB. Untuk file besar, tempel link Google Drive.', 'warning'); return; }
        if (!file) fd.delete('file');
        var $btn = $(this).find('button[type=submit]').prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Menyimpan…');
        $.ajax({ url: BASE + '/' + current.id + '/upload', method: 'POST', data: fd, processData: false, contentType: false })
            .done(function () { W.toast('File disimpan'); openDetail(current.id); load(true); })
            .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); $btn.prop('disabled', false).html('<i class="fas fa-upload mr-1"></i> Simpan'); });
    });

    $(document).on('click', '#drDetailMain .js-del-file', function (e) {
        e.preventDefault();
        var id = $(this).data('id');
        W.askNote({ title: 'Hapus file ini?', confirmText: 'Hapus', confirmColor: '#c92a2a' }).then(function (res) {
            if (!res) return;
            $.ajax({ url: BASE + '/files/' + id, method: 'DELETE' })
                .done(function () { W.toast('File dihapus'); openDetail(current.id); load(true); })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr), 'error'); });
        });
    });

    // =================================================================== FORM
    var removeFiles = [];

    function setJenis(value) {
        $('#drf_jenis').val(value);
        $('#drfJenisChips .cp-chip-opt').each(function () {
            var on = $(this).data('value') === value;
            $(this).toggleClass('is-on', on).find('.cp-chip-check').remove();
            if (on) $(this).append('<span class="cp-chip-check"><i class="fas fa-check"></i></span>');
        });
        // print & packaging need sizes/materials; social content usually not
        $('#drfSpec').toggle(value !== 'Konten Sosmed');
    }
    $('#drfJenisChips').on('click', '.cp-chip-opt', function () { setJenis($(this).data('value')); });

    $('#drf_referensi').on('change', function () {
        $('#drfPicked').html(Array.prototype.map.call(this.files || [], function (f) {
            return '<span><i class="fas fa-paperclip mr-1"></i>' + esc(f.name) + '</span>';
        }).join(''));
    });
    $('label[for=drf_referensi]').on('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $('#drf_referensi').trigger('click'); } });

    function openForm(data) {
        data = data || {};
        var editing = !!data.id;
        var $f = $('#drForm');
        $f[0].reset();
        $f.attr('data-id', editing ? data.id : '');
        removeFiles = [];
        $('#drfPicked').empty();
        $('#drFormTitle').text(editing ? 'Edit Request #' + data.id : 'Request Desain Baru');
        $('#drfSubmit').html(editing ? '<i class="fas fa-save mr-1"></i> Simpan' : '<i class="fas fa-paper-plane mr-1"></i> Kirim Request');
        $('#drf_judul').val(data.judul || '');
        $('#drf_brief').val(data.brief || '');
        $('#drf_deadline').val(data.deadline || '');
        // the designer is handed over at creation; later changes go through "Tugaskan ke…"
        $('#drfDesignerGroup').toggle(!editing);
        $('#drf_designer').val('');
        var spec = data.spesifikasi || {};
        $('#drf_ukuran').val(spec.ukuran || ''); $('#drf_bahan').val(spec.bahan || '');
        $('#drf_jumlah').val(spec.jumlah || ''); $('#drf_catatan').val(spec.catatan || '');
        $('#drf_content_plan_id').val(editing ? '' : (data.content_plan_id || ''));
        $('#drf_rnd_produk_id').val(editing ? '' : (data.rnd_produk_id || ''));
        $('#drf_rnd_kemasan_sisi').val(editing ? '' : (data.rnd_kemasan_sisi || ''));
        var src = data.source_label || (editing ? data.source : null);
        $('#drfSource').html(src ? '<i class="fas fa-link mr-1"></i> Terkait: <strong>' + esc(src) + '</strong>' : '').toggle(!!src);
        $('#drfExisting').html((editing ? (data.referensi || []) : []).map(function (f) {
            return '<div class="dr-file" data-id="' + f.id + '"><a href="' + esc(f.url) + '" target="_blank" rel="noopener"><div class="thumb">'
                + (f.is_image ? '<img src="' + esc(f.url) + '" alt="">' : '<i class="fas ' + fileIcon(f) + '"></i>') + '</div><div class="name">' + esc(f.name) + '</div></a>'
                + '<button type="button" class="del js-form-del" data-id="' + f.id + '" title="Hapus">&times;</button></div>';
        }).join(''));
        // social content comes from the Content Plan: the chip only shows for a job made there
        // (or an old request that already is "Konten Sosmed")
        var sosmedAllowed = !!data.content_plan_id || (editing && data.jenis === 'Konten Sosmed');
        $('#drfJenisChips .cp-chip-opt[data-value="Konten Sosmed"]').toggle(sosmedAllowed);
        $('#drfSosmedHint').toggle(!sosmedAllowed);
        setJenis(data.jenis || 'Cetak');
        $('#drFormModal').modal('show');
    }
    $('#drfExisting').on('click', '.js-form-del', function () {
        removeFiles.push($(this).data('id'));
        $(this).closest('.dr-file').remove();
    });

    $('#btnNewRequest').on('click', function () { openForm(null); });
    $('#drEditBtn').on('click', function () {
        var d = current;
        $('#drDetailModal').one('hidden.bs.modal', function () { openForm(d); }).modal('hide');
    });

    $('#drForm').on('submit', function (e) {
        e.preventDefault();
        if (!$.trim($('#drf_judul').val())) { Swal.fire('Lengkapi dulu', 'Judul wajib diisi.', 'warning'); return; }
        var id = $(this).attr('data-id');
        var fd = new FormData(this);
        removeFiles.forEach(function (fid) { fd.append('remove_files[]', fid); });
        ['content_plan_id', 'rnd_produk_id', 'rnd_kemasan_sisi', 'designer_id'].forEach(function (k) { if (!fd.get(k)) fd.delete(k); });
        if (id) fd.delete('designer_id');
        var $btn = $('#drfSubmit'), original = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Menyimpan…');
        $.ajax({ url: id ? BASE + '/' + id : BASE, method: 'POST', data: fd, processData: false, contentType: false })
            .done(function (r) {
                $('#drFormModal').modal('hide');
                W.toast(id ? 'Request diperbarui' : 'Request terkirim ke designer');
                load(true);
                var openAfter = id || (r && r.id);
                if (openAfter) setTimeout(function () { openDetail(openAfter); }, 300);
            })
            .fail(function (xhr) {
                var j = xhr.responseJSON || {};
                if (j.existing_id) {
                    Swal.fire({ title: 'Sudah ada request', html: esc(j.message), icon: 'info', confirmButtonText: 'Buka request itu' })
                        .then(function (res) { if (res.isConfirmed) { $('#drFormModal').modal('hide'); openDetail(j.existing_id); } });
                    return;
                }
                Swal.fire('Gagal', W.errorMessage(xhr), 'error');
            })
            .always(function () { $btn.prop('disabled', false).html(original); });
    });

    // =================================================================== START
    var $startTab = $('#drTabs [data-scope="' + (new URLSearchParams(window.location.search).get('tab') || '').replace(/\W/g, '') + '"]');
    if ($startTab.length) pickTab($startTab);
    load(true);
    if (PREFILL) openForm(PREFILL);
    else if (OPEN_ID) openDetail(OPEN_ID);

    // Live board: refresh every 20 seconds (and right after a notification); skipped while a dialog is
    // open or more pages of "Selesai" are loaded
    function refreshLive() {
        if (document.hidden || $('.modal.show').length || Swal.isVisible() || page > 1) return;
        load(true, true);
    }
    setInterval(refreshLive, 20000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) refreshLive(); });

    // Notifications: ditugaskan ke Anda, desain perlu approval, revisi, request baru, …
    MkNotify.start({
        userId: ME,
        url: @json(route('workflow-notifications.feed')),
        button: '#btnNotif',
        onEvents: refreshLive,
        open: function (item) {
            var u = new URL(item.url, window.location.origin);
            if (u.pathname !== window.location.pathname || !u.searchParams.get('open')) return false;
            openDetail(u.searchParams.get('open'));
            return true;
        }
    });
});
</script>
@endpush
