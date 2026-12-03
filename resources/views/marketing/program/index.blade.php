@extends('layouts.marketing.app')
@section('title', 'Program Marketing')
@section('navbar')
@include('layouts.marketing.navbar')
@endsection

@push('styles')
@include('marketing.partials.workflow_styles')
<style>
.pg-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 16px; }
.pg-nav { display: inline-flex; align-items: center; gap: 4px; }
.pg-nav .pg-year { font-weight: 700; font-size: 1.05rem; min-width: 64px; text-align: center; }
.pg-group { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.pg-brands { margin-left: auto; }
.pg-chip { border: 1px solid transparent; border-radius: 6px; padding: 4px 10px; font-size: .82rem; font-weight: 600; color: var(--wf-text);
    background: var(--wf-surface-2); display: inline-flex; align-items: center; gap: 6px; line-height: 1.3; }
.pg-chip:hover { border-color: var(--wf-border); }
.pg-chip.active { background: var(--wf-text); color: var(--wf-surface-solid); }
.pg-chip .pg-n { font-size: .72rem; opacity: .75; }
.pg-logo { height: 20px; width: 20px; object-fit: contain; border-radius: 4px; background: #fff; padding: 1px; }

.pg-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 14px; }
.pg-card { border: 1px solid var(--wf-border); border-radius: 10px; background: var(--wf-surface); padding: 14px; cursor: pointer; display: flex; flex-direction: column; gap: 8px; text-align: left; width: 100%; color: var(--wf-text); }
.pg-card:hover, .pg-card:focus { border-color: var(--wf-accent); outline: none; }
.pg-card-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.pg-unit { font-size: .75rem; font-weight: 700; padding: 2px 8px; border-radius: 4px; }
.pg-name { font-size: 1rem; font-weight: 700; }
.pg-meta { font-size: .8rem; color: var(--wf-muted); }
.pg-bar { height: 8px; border-radius: 4px; background: var(--wf-surface-2); overflow: hidden; }
.pg-bar > span { display: block; height: 100%; border-radius: 4px; }
.pg-trow { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 2px 8px; font-size: .8rem; align-items: center; }
.pg-trow .pg-bar { grid-column: 1 / -1; height: 5px; }

/* detail */
.pg-info td { padding: 3px 6px 3px 0; vertical-align: top; }
.pg-info td:first-child { color: var(--wf-muted); width: 130px; }
.pg-section { font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--wf-muted); margin: 16px 0 8px; }
.pg-target { border: 1px solid var(--wf-border); border-radius: 8px; padding: 8px 10px; margin-bottom: 8px; }
.pg-target-head { display: flex; justify-content: space-between; gap: 8px; font-size: .88rem; }
.pg-target-head b { font-weight: 700; }
.pg-target input { max-width: 160px; }
.pg-tag { font-size: .7rem; font-weight: 700; padding: 1px 6px; border-radius: 4px; background: var(--wf-surface-2); color: var(--wf-muted); }
.pg-linklist { list-style: none; padding: 0; margin: 0; }
.pg-linklist li { padding: 4px 0; border-bottom: 1px solid var(--wf-border); font-size: .88rem; display: flex; justify-content: space-between; gap: 8px; }
.pg-linklist li:last-child { border-bottom: 0; }
.pg-desc { white-space: pre-wrap; word-break: break-word; font-size: .9rem; }

/* form targets */
.pg-trow-form { display: grid; grid-template-columns: minmax(160px, 1.3fr) minmax(120px, 1fr) 130px 100px 38px; gap: 6px; margin-bottom: 6px; align-items: start; }
@media (max-width: 767.98px) { .pg-trow-form { grid-template-columns: 1fr 1fr; } }
.pg-krow { display: grid; grid-template-columns: 150px minmax(140px, 1.6fr) 70px 70px 120px 110px minmax(100px, 1fr) 38px; gap: 6px; margin-bottom: 6px; align-items: center; }
.pg-krow .pg-k-sub { font-size: .85rem; font-weight: 600; text-align: right; white-space: nowrap; }
.pg-khead { font-size: .72rem; color: var(--wf-muted); font-weight: 700; margin-bottom: 2px; }
@media (max-width: 991.98px) { .pg-krow { grid-template-columns: 1fr 1fr 1fr; } .pg-khead { display: none; } }
.pg-ktable { width: 100%; font-size: .86rem; }
.pg-ktable th { font-size: .72rem; color: var(--wf-muted); font-weight: 700; padding: 4px 6px; border-bottom: 1px solid var(--wf-border); white-space: nowrap; }
.pg-ktable td { padding: 5px 6px; border-bottom: 1px solid var(--wf-border); vertical-align: middle; }
.pg-ktable .num { text-align: right; white-space: nowrap; }
.pg-ktable tfoot td { font-weight: 700; border-bottom: 0; }
.pg-ktable input { max-width: 130px; margin-left: auto; }
/* program form: widens to the right to show the kebutuhan / target editor next to the fields */
.pg-form-dialog { transition: max-width .2s ease; }
.pg-form-dialog.is-wide { max-width: min(1480px, 96vw); }
.pg-split { display: flex; gap: 20px; align-items: flex-start; }
.pg-main { flex: 1 1 auto; min-width: 0; }
.is-wide .pg-main { flex: 0 0 520px; max-width: 520px; }
.pg-side { display: none; flex: 1 1 auto; min-width: 0; border-left: 1px solid var(--wf-border); padding-left: 20px; }
.is-wide .pg-side { display: block; }
.pg-side-sec { display: none; }
.pg-side-sec.is-on { display: block; }
.pg-side-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
.pg-lhead { font-size: .8rem; font-weight: 700; margin: 4px 0 6px; }
.pg-llist { border: 1px solid var(--wf-border); border-radius: 8px; max-height: 46vh; overflow-y: auto; margin-bottom: 10px; }
.pg-litem { display: flex; gap: 10px; align-items: flex-start; padding: 8px 10px; border-bottom: 1px solid var(--wf-border); margin: 0; cursor: pointer;
    font-weight: 400; text-transform: none; letter-spacing: normal; font-size: .88rem; color: var(--wf-text); }
.pg-litem:last-child { border-bottom: 0; }
.pg-litem:hover { background: var(--wf-surface-2); }
.pg-litem input { margin-top: 3px; flex: 0 0 auto; }
.pg-litem.is-on { background: rgba(13,110,253,.06); }
.pg-litem-name { font-weight: 600; font-size: .88rem; }
.pg-litem-meta { font-size: .76rem; color: var(--wf-muted); }
.pg-in { font-size: .68rem; font-weight: 700; padding: 1px 6px; border-radius: 4px; background: rgba(22,163,74,.14); color: #15803d; margin-left: 4px; white-space: nowrap; }
:root.theme-dark .pg-in { color: #86efac; }
.pg-lempty { padding: 14px; text-align: center; font-size: .82rem; color: var(--wf-muted); }
.pg-sum.is-active { border-color: var(--wf-accent); box-shadow: 0 0 0 2px rgba(13,110,253,.15); }
@media (max-width: 1199.98px) {
    .is-wide .pg-split { flex-direction: column; }
    .is-wide .pg-main { flex-basis: auto; max-width: none; }
    .pg-side { border-left: 0; padding-left: 0; border-top: 1px solid var(--wf-border); padding-top: 14px; width: 100%; }
}
.pg-sum { display: flex; align-items: center; justify-content: space-between; gap: 10px; border: 1px solid var(--wf-border); border-radius: 8px; padding: 8px 10px; min-height: 52px; }
.pg-sum-text { font-size: .86rem; min-width: 0; flex: 1 1 140px; }
.pg-sum { flex-wrap: wrap; }
.pg-sum .btn { white-space: nowrap; flex: 0 0 auto; }
.pg-sum-text b { font-weight: 700; }
.pg-file { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border: 1px solid var(--wf-border); border-radius: 8px; flex-wrap: wrap; }
.pg-file i.fa-file-alt { font-size: 1.3rem; color: var(--wf-muted); }
</style>
@endpush

@section('content')
<div class="container-fluid cp-page">
    <div class="cp-top">
        <div>
            <h4>Program Marketing</h4>
            <p>Kampanye per unit bisnis dengan target, anggaran dan persetujuan Manager. Tampil juga di Rencana Tahunan.</p>
        </div>
        <div class="cp-top-actions flex-wrap">
            <a href="{{ url('/rencana-tahunan') }}" class="btn btn-light cp-install"><i class="fas fa-map mr-1"></i> Rencana Tahunan</a>
            @if($canManage)
                <button type="button" class="btn btn-primary cp-new" id="pgAdd"><i class="fas fa-plus mr-1"></i> Program</button>
            @endif
        </div>
    </div>

    <div class="wf-card mb-3">
        <div class="pg-toolbar">
            <div class="pg-nav">
                <button type="button" class="btn btn-light btn-sm" id="pgPrev" aria-label="Tahun sebelumnya"><i class="fas fa-chevron-left"></i></button>
                <span class="pg-year" id="pgYear"></span>
                <button type="button" class="btn btn-light btn-sm" id="pgNext" aria-label="Tahun berikutnya"><i class="fas fa-chevron-right"></i></button>
            </div>
            <div class="pg-group" id="pgStatus"></div>
            <div class="pg-group pg-brands" id="pgBrand"></div>
        </div>
    </div>

    <div class="pg-list" id="pgList"><div class="wf-empty">Memuat…</div></div>
</div>

{{-- Detail --}}
<div class="modal fade wf-modal" id="pgDetail" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="pgDetailTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="pgDetailBody"></div>
            <div class="modal-footer wf-actions" id="pgDetailActions"></div>
        </div>
    </div>
</div>

@if($canManage)
{{-- Tambah / Edit --}}
{{-- closes only through × / Batal: a click outside or Esc would lose what was typed --}}
<div class="modal fade wf-modal" id="pgForm" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered pg-form-dialog" role="document">
        <div class="modal-content">
            <form id="pgFormEl" autocomplete="off">
            <div class="modal-header">
                <h5 class="modal-title" id="pgFormTitle">Program baru</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
              <div class="pg-split">
              <div class="pg-main">
                <input type="hidden" name="id">
                <div class="alert alert-warning py-2 small d-none" id="pgReapproveNote">Program ini sudah disetujui. Mengubah nama, unit, periode, anggaran atau target akan <b>mengirim ulang ke Manager</b> untuk di-ACC.</div>
                <div class="form-row">
                    <div class="form-group col-md-8">
                        <label for="pgNama">Nama program <span class="text-danger">*</span></label>
                        <input type="text" id="pgNama" name="nama" class="form-control" maxlength="150" required placeholder="mis. Ramadan Glow 2027">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="pgBrandSel">Unit bisnis <span class="text-danger">*</span></label>
                        <select id="pgBrandSel" name="brand" class="form-control" required>
                            <option value="">— pilih —</option>
                            @foreach($brands as $b)
                                <option value="{{ $b['value'] }}">{{ $b['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="pgTujuan">Tujuan <span class="text-danger">*</span></label>
                        <select id="pgTujuan" name="tujuan" class="form-control" required>
                            @foreach($tujuan as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="pgMulai">Mulai <span class="text-danger">*</span></label>
                        <input type="date" id="pgMulai" name="tanggal_mulai" class="form-control" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="pgSelesai">Selesai <span class="text-danger">*</span></label>
                        <input type="date" id="pgSelesai" name="tanggal_selesai" class="form-control" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="pgPic">PIC</label>
                        <select id="pgPic" name="pic_id" class="form-control">
                            <option value="">— belum ditentukan —</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="pgProposal">Proposal <small class="wf-muted">(PDF / Word / Excel / PowerPoint, maks 20 MB)</small></label>
                        <input type="file" id="pgProposal" class="form-control-file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx">
                        <small class="wf-muted d-block" id="pgProposalNow"></small>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="mb-1">Kebutuhan & anggaran <small class="wf-muted">— min. 1 sebelum diajukan</small></label>
                        <div class="pg-sum">
                            <div class="pg-sum-text" id="pgKebSummary">Belum ada kebutuhan</div>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="pgOpenKeb"><i class="fas fa-list mr-1"></i>Atur kebutuhan</button>
                        </div>
                    </div>
                    <div class="form-group col-md-6">
                        <label class="mb-1">Target <span class="text-danger">*</span></label>
                        <div class="pg-sum">
                            <div class="pg-sum-text" id="pgTargetSummary">Belum ada target</div>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="pgOpenTarget"><i class="fas fa-bullseye mr-1"></i>Atur target</button>
                        </div>
                    </div>
                </div>

                <div class="form-group mb-0">
                    <label class="mb-1">Promo & event terkait</label>
                    <div class="pg-sum">
                        <div class="pg-sum-text" id="pgLinkSummary">Belum ada promo / event</div>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="pgOpenLink"><i class="fas fa-link mr-1"></i>Atur promo & event</button>
                    </div>
                </div>
              </div>

              {{-- right-hand panel: the modal widens and shows one list editor next to the form --}}
              <aside class="pg-side" id="pgSide" aria-label="Rincian program">
                <section class="pg-side-sec" data-sec="keb">
                    <div class="pg-side-head">
                        <h6 class="mb-0">Kebutuhan & anggaran</h6>
                        <button type="button" class="btn btn-sm btn-light pg-side-close" aria-label="Tutup panel"><i class="fas fa-times"></i></button>
                    </div>
                    <p class="wf-muted small mb-2">Apa saja yang dibutuhkan beserta biayanya — mis. uang ads, materi cetak, merchandise. Subtotal = jumlah × harga satuan.</p>
                    <div id="pgKebutuhan"></div>
                    <div class="d-flex justify-content-between align-items-center mt-1">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="pgAddKeb"><i class="fas fa-plus mr-1"></i>Tambah kebutuhan</button>
                        <span>Total anggaran <b id="pgKebTotal">Rp 0</b></span>
                    </div>
                </section>
                <section class="pg-side-sec" data-sec="target">
                    <div class="pg-side-head">
                        <h6 class="mb-0">Target program</h6>
                        <button type="button" class="btn btn-sm btn-light pg-side-close" aria-label="Tutup panel"><i class="fas fa-times"></i></button>
                    </div>
                    <p class="wf-muted small mb-2">Metrik di grup <b>Dihitung otomatis</b> diambil dari data kunjungan, pasien, invoice, Instagram dan Content Plan; yang <b>Diisi manual</b> diisi tim di detail program.</p>
                    <div class="pg-trow-form pg-khead"><span>Metrik</span><span>Nama / sumber</span><span>Target</span><span>Satuan</span><span></span></div>
                    <div id="pgTargets"></div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-1" id="pgAddTarget"><i class="fas fa-plus mr-1"></i>Tambah target</button>
                </section>
                <section class="pg-side-sec" data-sec="link">
                    <div class="pg-side-head">
                        <h6 class="mb-0">Promo & event terkait</h6>
                        <button type="button" class="btn btn-sm btn-light pg-side-close" aria-label="Tutup panel"><i class="fas fa-times"></i></button>
                    </div>
                    <p class="wf-muted small mb-2">Centang promo / event yang termasuk program ini. Yang <b>sesuai periode</b> program ditandai; cari nama untuk yang di luar periode.</p>
                    <div class="d-flex flex-wrap align-items-center mb-2" style="gap:8px">
                        <input type="search" class="form-control form-control-sm" id="pgLinkSearch" placeholder="Cari nama promo / event…" aria-label="Cari promo atau event" style="max-width:320px">
                        <a class="btn btn-sm btn-light" id="pgNewPromo" target="_blank" rel="noopener"><i class="fas fa-plus mr-1"></i>Promo baru</a>
                        <a class="btn btn-sm btn-light" id="pgNewEvent" target="_blank" rel="noopener"><i class="fas fa-plus mr-1"></i>Event baru</a>
                        <button type="button" class="btn btn-sm btn-light" id="pgLinkReload"><i class="fas fa-sync-alt mr-1"></i>Muat ulang</button>
                    </div>
                    <div class="row">
                        <div class="col-xl-6"><div class="pg-lhead"><i class="fas fa-percent mr-1"></i>Promo <span class="wf-muted" id="pgPromoCount"></span></div><div class="pg-llist" id="pgPromoList"></div></div>
                        <div class="col-xl-6"><div class="pg-lhead"><i class="fas fa-flag mr-1"></i>Event <span class="wf-muted" id="pgEventCount"></span></div><div class="pg-llist" id="pgEventList"></div></div>
                    </div>
                </section>
              </aside>
              </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="pgSave">Simpan</button>
            </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('marketing.partials.workflow_scripts')
<script>
$(function () {
    var W = window.MkWf, esc = W.esc;
    var CAN_MANAGE = @json($canManage), CAN_APPROVE = @json($canApprove);
    var BRANDS = @json($brands), STATUS = @json($status), METRIK = @json($metrik), ACTION_LABELS = @json($actionLabels);
    var BASE = @json(url('/marketing/program'));
    var STATUS_COLOR = { draft: 'gray', diajukan: 'amber', disetujui: 'blue', ditolak: 'red', berjalan: 'green', selesai: 'indigo', batal: 'muted' };
    var ACTION_BTN = {
        ajukan: ['Ajukan ke Manager', 'btn-primary', 'fas fa-paper-plane'],
        setujui: ['Setujui', 'btn-success', 'fas fa-check'],
        tolak: ['Tolak', 'btn-outline-danger', 'fas fa-times'],
        mulai: ['Mulai program', 'btn-primary', 'fas fa-play'],
        selesai: ['Selesaikan', 'btn-success', 'fas fa-flag-checkered'],
        batal: ['Batalkan', 'btn-outline-secondary', 'fas fa-ban']
    };
    var BRAND = {};
    BRANDS.forEach(function (b) { BRAND[b.value] = b; });

    function hexA(hex, a) {
        var h = String(hex || '#64748b').replace('#', '');
        var n = parseInt(h.length === 3 ? h.replace(/(.)/g, '$1$1') : h, 16);
        return 'rgba(' + ((n >> 16) & 255) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',' + a + ')';
    }
    function brandColor(v) { return (BRAND[v] || {}).color || '#64748b'; }
    function unitTag(v) { return '<span class="pg-unit" style="background:' + hexA(brandColor(v), .18) + '">' + esc((BRAND[v] || {}).label || v) + '</span>'; }
    function statusPill(s) { return '<span class="wf-pill st-' + (STATUS_COLOR[s] || 'gray') + '">' + esc(STATUS[s] || s) + '</span>'; }
    function num(v) { return v === null || v === undefined ? '–' : Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 }); }
    function rp(v) { return v === null || v === undefined || v === '' ? '–' : 'Rp ' + Number(v).toLocaleString('id-ID'); }
    function fmtD(d) { var m = moment(d); return m.date() + ' ' + W.BULAN[m.month()] + ' ' + m.year(); }
    function barHtml(p, color) {
        var w = p === null || p === undefined ? 0 : Math.min(p, 100);
        return '<div class="pg-bar"><span style="width:' + w + '%;background:' + (color || '#64748b') + '"></span></div>';
    }

    var q = new URLSearchParams(window.location.search);
    var state = { year: moment().year(), status: CAN_APPROVE ? 'diajukan' : '', brand: '' };
    var rows = [], pending = [], firstLoad = true;

    // ---------- toolbar
    function renderToolbar() {
        $('#pgYear').text(state.year);
        var counts = {};
        rows.forEach(function (r) { counts[r.status] = (counts[r.status] || 0) + 1; });
        var chips = [['', 'Semua', rows.length]].concat(Object.keys(STATUS).map(function (k) {
            return [k, k === 'diajukan' && CAN_APPROVE ? 'Perlu ACC' : STATUS[k], k === 'diajukan' ? pending.length : (counts[k] || 0)];
        }));
        $('#pgStatus').html(chips.map(function (c) {
            return '<button type="button" class="pg-chip' + (state.status === c[0] ? ' active' : '') + '" data-status="' + c[0] + '">' + esc(c[1]) + ' <span class="pg-n">' + c[2] + '</span></button>';
        }).join(''));
        $('#pgBrand').html('<button type="button" class="pg-chip' + (state.brand === '' ? ' active' : '') + '" data-brand=""><i class="fas fa-th-large"></i>Semua unit</button>'
            + BRANDS.map(function (b) {
                var logo = b.logo ? '<img class="pg-logo" src="' + esc(b.logo) + '" alt=""' + (b.logo_bg ? ' style="background:' + esc(b.logo_bg) + '"' : '') + '>' : '';
                var on = state.brand === b.value;
                return '<button type="button" class="pg-chip' + (on ? ' active' : '') + '" data-brand="' + esc(b.value) + '" style="' + (on ? 'background:' + esc(b.color) + ';color:#fff' : 'background:' + hexA(b.color, .16)) + '">' + logo + esc(b.label) + '</button>';
            }).join(''));
    }
    $('#pgStatus').on('click', '.pg-chip', function () { state.status = String($(this).data('status') || ''); renderToolbar(); renderList(); });
    $('#pgBrand').on('click', '.pg-chip', function () { state.brand = String($(this).data('brand') || ''); renderToolbar(); renderList(); });
    $('#pgPrev, #pgNext').on('click', function () { state.year += this.id === 'pgPrev' ? -1 : 1; load(); });

    // ---------- list
    function load() {
        $('#pgList').html('<div class="wf-empty">Memuat…</div>');
        $.getJSON(BASE + '/data', { year: state.year }).done(function (r) {
            rows = r.data || []; pending = r.pending || [];
            // nothing waiting for ACC: show everything instead of an empty list
            if (firstLoad && CAN_APPROVE) state.status = pending.length ? 'diajukan' : '';
            firstLoad = false;
            renderToolbar(); renderList();
        }).fail(function (xhr) { $('#pgList').html('<div class="wf-empty">' + esc(W.errorMessage(xhr, 'Gagal memuat.')) + '</div>'); });
    }
    function renderList() {
        var list = (state.status === 'diajukan' ? pending : rows).filter(function (r) { return (!state.status || r.status === state.status) && (!state.brand || r.brand === state.brand); });
        if (!list.length) {
            $('#pgList').html('<div class="wf-empty">Belum ada program' + (state.status ? ' dengan status ini' : '') + ' di ' + state.year + '.</div>');
            return;
        }
        $('#pgList').html(list.map(function (r) {
            var color = brandColor(r.brand);
            var tg = (r.targets || []).slice(0, 3).map(function (t) {
                return '<div class="pg-trow"><span>' + esc(t.nama) + '</span><span class="wf-muted">' + num(t.realisasi) + ' / ' + num(t.target) + (t.persen !== null ? ' · ' + t.persen + '%' : '') + '</span>' + barHtml(t.persen, color) + '</div>';
            }).join('');
            return '<button type="button" class="pg-card" data-id="' + r.id + '">'
                + '<div class="pg-card-top">' + unitTag(r.brand) + statusPill(r.status) + '</div>'
                + '<div class="pg-name">' + esc(r.nama) + '</div>'
                + '<div class="pg-meta">' + esc(fmtD(r.start)) + ' – ' + esc(fmtD(r.end)) + ' · ' + esc(r.tujuan_label) + (r.pic ? ' · PIC ' + esc(r.pic) : '') + '</div>'
                + (r.capaian !== null ? '<div class="d-flex justify-content-between small"><span class="wf-muted">Capaian rata-rata</span><b>' + r.capaian + '%</b></div>' + barHtml(r.capaian, color) : '')
                + tg
                + '<div class="pg-meta">Anggaran ' + rp(r.anggaran) + (r.realisasi_biaya ? ' · terpakai ' + rp(r.realisasi_biaya) : '') + ' · ' + r.promo_count + ' promo · ' + r.event_count + ' event' + (r.ada_proposal ? ' · <i class="fas fa-paperclip" aria-hidden="true"></i> proposal' : ' · belum ada proposal') + '</div>'
                + '</button>';
        }).join(''));
    }
    $('#pgList').on('click', '.pg-card', function () { openDetail($(this).data('id')); });

    // ---------- detail
    var current = null;
    function openDetail(id) {
        $.getJSON(BASE + '/' + id).done(function (p) {
            current = p;
            var color = brandColor(p.brand);
            $('#pgDetailTitle').html(esc(p.nama) + ' ' + statusPill(p.status));
            var info = [
                ['Unit bisnis', unitTag(p.brand)],
                ['Tujuan', esc(p.tujuan_label)],
                ['Periode', esc(fmtD(p.start)) + ' – ' + esc(fmtD(p.end))],
                ['PIC', esc(p.pic || '–')],
                ['Anggaran', rp(p.anggaran) + (p.realisasi_biaya !== null ? ' · terpakai ' + rp(p.realisasi_biaya) : '')],
                ['Dibuat oleh', esc(p.created_by || '–')],
                ['Disetujui', p.approved_by ? esc(p.approved_by) + ' · ' + esc(W.date(p.approved_at, { time: true, year: true })) : '–']
            ];
            var canHasil = CAN_MANAGE && p.status !== 'batal';
            var targets = (p.targets || []).map(function (t) {
                var input = !t.otomatis && canHasil
                    ? '<input type="number" class="form-control form-control-sm pg-real" data-id="' + t.id + '" min="0" step="any" value="' + (t.realisasi === null ? '' : t.realisasi) + '" placeholder="Realisasi">' : '';
                return '<div class="pg-target"><div class="pg-target-head"><span><b>' + esc(t.nama) + '</b> <span class="pg-tag">' + (t.otomatis ? 'otomatis' : 'manual') + '</span></span>'
                    + '<span>' + num(t.realisasi) + ' / ' + num(t.target) + ' ' + esc(t.satuan || '') + (t.persen !== null ? ' · <b>' + t.persen + '%</b>' : '') + '</span></div>'
                    + '<div class="my-1">' + barHtml(t.persen, color) + '</div>'
                    + (t.catatan ? '<div class="pg-meta">' + esc(t.catatan) + '</div>' : '')
                    + input + '</div>';
            }).join('') || '<div class="wf-empty">Belum ada target.</div>';
            var keb = p.kebutuhan.length ? '<div class="table-responsive"><table class="pg-ktable"><thead><tr><th>Kategori</th><th>Kebutuhan</th><th class="num">Jumlah</th><th class="num">Harga</th><th class="num">Anggaran</th><th class="num">Terpakai</th></tr></thead><tbody>'
                + p.kebutuhan.map(function (k) {
                    var used = canHasil
                        ? '<input type="number" class="form-control form-control-sm pg-terpakai" data-id="' + k.id + '" min="0" step="1000" value="' + (k.realisasi === null ? '' : k.realisasi) + '" placeholder="Rp" aria-label="Terpakai untuk ' + esc(k.nama) + '">'
                        : rp(k.realisasi);
                    return '<tr><td>' + esc(k.kategori_label) + '</td><td>' + esc(k.nama) + (k.catatan ? '<div class="pg-meta">' + esc(k.catatan) + '</div>' : '') + '</td>'
                        + '<td class="num">' + num(k.qty) + ' ' + esc(k.satuan || '') + '</td><td class="num">' + rp(k.harga) + '</td><td class="num">' + rp(k.subtotal) + '</td><td class="num">' + used + '</td></tr>';
                }).join('') + '</tbody><tfoot><tr><td colspan="4">Total</td><td class="num">' + rp(p.anggaran) + '</td><td class="num">' + rp(p.realisasi_biaya) + '</td></tr></tfoot></table></div>'
                : '<div class="wf-muted small">Belum ada kebutuhan / anggaran.' + (p.editable ? ' Tambahkan lewat Edit.' : '') + '</div>';
            var proposal = p.proposal
                ? '<div class="pg-file"><i class="fas fa-file-alt" aria-hidden="true"></i><a href="' + esc(p.proposal.url) + '" class="font-weight-bold">' + esc(p.proposal.nama) + '</a>'
                    + (p.editable ? '<span class="ml-auto"><label class="btn btn-sm btn-outline-secondary mb-0">Ganti<input type="file" class="d-none pg-prop-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"></label> '
                        + '<button type="button" class="btn btn-sm btn-outline-danger" id="pgPropDel">Hapus</button></span>' : '') + '</div>'
                : (p.editable ? '<label class="btn btn-sm btn-outline-primary mb-0"><i class="fas fa-upload mr-1"></i>Unggah proposal<input type="file" class="d-none pg-prop-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"></label>'
                    : '<div class="wf-muted small">Belum ada proposal.</div>');
            var links = function (list, empty, withUrl) {
                return list.length ? '<ul class="pg-linklist">' + list.map(function (x) {
                    return '<li><span>' + (withUrl && x.url ? '<a href="' + esc(x.url) + '">' + esc(x.nama) + '</a>' : esc(x.nama)) + '</span><span class="wf-muted">' + esc(x.periode) + '</span></li>';
                }).join('') + '</ul>' : '<div class="wf-muted small">' + empty + '</div>';
            };
            var konten = p.konten.length ? '<ul class="pg-linklist">' + p.konten.map(function (k) {
                return '<li><a href="' + esc(@json(url('/marketing/content-plan')) + '?open=' + k.id) + '">' + esc(k.judul) + '</a><span class="wf-muted">' + esc(k.status) + (k.tanggal ? ' · ' + esc(fmtD(k.tanggal)) : '') + '</span></li>';
            }).join('') + '</ul>' : '<div class="wf-muted small">Belum ada konten Content Plan yang ditautkan ke program ini.</div>';

            $('#pgDetailBody').html('<div class="row">'
                + '<div class="col-lg-7">'
                + '<table class="pg-info mb-2">' + info.map(function (r) { return '<tr><td>' + r[0] + '</td><td>' + r[1] + '</td></tr>'; }).join('') + '</table>'
                + '<div class="pg-section">Proposal</div>' + proposal
                + '<div class="pg-section">Target & realisasi</div>' + targets
                + '<div class="pg-section">Kebutuhan & anggaran</div>' + keb
                + (canHasil ? '<div class="form-row mt-3">'
                    + '<div class="form-group col-12"><label class="small mb-1" for="pgEvaluasi">Evaluasi</label><textarea id="pgEvaluasi" class="form-control form-control-sm" rows="3" maxlength="10000" placeholder="Apa yang berhasil, apa yang tidak, pelajaran untuk program berikutnya">' + esc(p.evaluasi || '') + '</textarea></div>'
                    + '<div class="col-12"><button type="button" class="btn btn-sm btn-outline-primary" id="pgSaveHasil"><i class="fas fa-save mr-1"></i>Simpan hasil & evaluasi</button></div></div>'
                    : (p.evaluasi ? '<div class="pg-section">Evaluasi</div><div class="pg-desc">' + esc(p.evaluasi) + '</div>' : ''))
                + '<div class="pg-section">Promo terkait</div>' + links(p.promos, 'Tidak ada promo yang ditautkan.', false)
                + '<div class="pg-section">Event terkait</div>' + links(p.events, 'Tidak ada event yang ditautkan.', true)
                + '<div class="pg-section">Konten</div>' + konten
                + (CAN_MANAGE && p.status !== 'batal' && p.status !== 'selesai'
                    ? '<a class="btn btn-sm btn-outline-primary mt-2" href="' + esc(@json(url('/marketing/content-plan')) + '?' + $.param({ new: 1, tanggal: moment().isAfter(p.start) ? moment().format('YYYY-MM-DD') : p.start, program: p.id })) + '"><i class="fas fa-calendar-plus mr-1"></i>Buat konten untuk program ini</a>' : '')
                + '</div>'
                + '<div class="col-lg-5"><div class="pg-section mt-lg-0">Riwayat</div>' + W.timeline(p.riwayat, ACTION_LABELS) + '</div>'
                + '</div>');

            var act = '';
            if (CAN_MANAGE && ['draft', 'ditolak', 'batal'].indexOf(p.status) !== -1) act += '<button type="button" class="btn btn-outline-danger mr-auto" id="pgDelete"><i class="fas fa-trash mr-1"></i>Hapus</button>';
            if (p.editable) act += '<button type="button" class="btn btn-outline-secondary" id="pgEdit"><i class="fas fa-pen mr-1"></i>Edit</button>';
            (p.actions || []).forEach(function (a) {
                var b = ACTION_BTN[a.action];
                act += '<button type="button" class="btn ' + b[1] + ' pg-act" data-action="' + a.action + '" data-note="' + (a.note || '') + '"><i class="' + b[2] + ' mr-1"></i>' + b[0] + '</button>';
            });
            $('#pgDetailActions').html(act || '<button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>');
            $('#pgDetail').modal('show');
        }).fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal memuat program'), 'error'); });
    }

    $('#pgDetailActions').on('click', '.pg-act', function () {
        var action = $(this).data('action'), note = $(this).data('note') || null;
        var titles = { ajukan: 'Ajukan program ke Manager?', setujui: 'Setujui program ini?', tolak: 'Tolak program ini?', mulai: 'Mulai program sekarang?', selesai: 'Selesaikan program?', batal: 'Batalkan program?' };
        W.askNote({
            title: titles[action], html: '<b>' + esc(current.nama) + '</b>', note: note,
            placeholder: action === 'tolak' ? 'Apa yang perlu diperbaiki…' : action === 'selesai' ? 'Evaluasi singkat (opsional)…' : undefined,
            confirmText: ACTION_BTN[action][0], confirmColor: action === 'tolak' ? '#c92a2a' : undefined
        }).then(function (res) {
            if (!res) return;
            $.post(BASE + '/' + current.id + '/' + action, { notes: res.notes })
                .done(function () { W.toast(ACTION_LABELS[action] || 'Tersimpan'); openDetail(current.id); load(); })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menyimpan'), 'error'); });
        });
    });

    $('#pgDetailBody').on('click', '#pgSaveHasil', function () {
        var payload = { evaluasi: $('#pgEvaluasi').val(), realisasi: {}, terpakai: {} };
        $('#pgDetailBody .pg-real').each(function () { payload.realisasi[$(this).data('id')] = $(this).val(); });
        $('#pgDetailBody .pg-terpakai').each(function () { payload.terpakai[$(this).data('id')] = $(this).val(); });
        var $b = $(this).prop('disabled', true);
        $.post(BASE + '/' + current.id + '/hasil', payload)
            .done(function () { W.toast('Hasil disimpan'); openDetail(current.id); load(); })
            .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menyimpan'), 'error'); })
            .always(function () { $b.prop('disabled', false); });
    });

    // ---------- proposal (upload / replace / delete); replacing it on an approved program asks for a new ACC
    function uploadProposal(id, file) {
        var fd = new FormData();
        fd.append('proposal', file);
        return $.ajax({ url: BASE + '/' + id + '/proposal', type: 'POST', data: fd, processData: false, contentType: false });
    }
    function proposalDone(r) {
        W.toast(r && r.reapprove ? 'Proposal disimpan — menunggu ACC ulang Manager' : 'Proposal disimpan');
        openDetail(current.id); load();
    }
    $('#pgDetailBody').on('change', '.pg-prop-input', function () {
        var file = this.files[0];
        if (!file) return;
        var go = function () {
            uploadProposal(current.id, file).done(proposalDone)
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal mengunggah proposal'), 'error'); });
        };
        if (['disetujui', 'berjalan'].indexOf(current.status) !== -1) {
            Swal.fire({ title: 'Ganti proposal?', text: 'Program ini sudah disetujui. Proposal baru akan dikirim ulang ke Manager untuk di-ACC.', icon: 'warning',
                showCancelButton: true, confirmButtonText: 'Ya, ganti', cancelButtonText: 'Batal', reverseButtons: true
            }).then(function (r) { if (r.isConfirmed) go(); });
        } else go();
        this.value = '';
    });
    $('#pgDetailBody').on('click', '#pgPropDel', function () {
        Swal.fire({ title: 'Hapus proposal?', html: '<b>' + esc(current.proposal.nama) + '</b>' + (['disetujui', 'berjalan'].indexOf(current.status) !== -1 ? '<br><small>Program akan dikirim ulang ke Manager.</small>' : ''),
            icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc3545', reverseButtons: true
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $.ajax({ url: BASE + '/' + current.id + '/proposal', type: 'DELETE' }).done(proposalDone)
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menghapus'), 'error'); });
        });
    });

    $('#pgDetailActions').on('click', '#pgDelete', function () {
        Swal.fire({ title: 'Hapus program?', html: '<b>' + esc(current.nama) + '</b>', icon: 'warning', showCancelButton: true,
            confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc3545', reverseButtons: true
        }).then(function (r) {
            if (!(r.isConfirmed || r.value)) return;
            $.ajax({ url: BASE + '/' + current.id, type: 'DELETE' })
                .done(function () { $('#pgDetail').modal('hide'); W.toast('Program dihapus'); load(); })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menghapus'), 'error'); });
        });
    });

    load();
    if (q.get('open')) openDetail(q.get('open'));

    // ---------- form
    if (!CAN_MANAGE) return;
    var $form = $('#pgFormEl');

    var SUMBER = @json($sumberPasien);
    function targetRow(t) {
        t = t || { metrik: 'pasien_baru', target: '', satuan: '', label: '' };
        var opt = function (k) { return '<option value="' + k + '"' + (k === t.metrik ? ' selected' : '') + '>' + esc(METRIK[k].label) + '</option>'; };
        var keys = Object.keys(METRIK);
        var opts = '<optgroup label="Dihitung otomatis">' + keys.filter(function (k) { return METRIK[k].otomatis; }).map(opt).join('') + '</optgroup>'
            + '<optgroup label="Diisi manual">' + keys.filter(function (k) { return !METRIK[k].otomatis; }).map(opt).join('') + '</optgroup>';
        var src = Object.keys(SUMBER).map(function (k) {
            return '<option value="' + k + '"' + (t.metrik === 'pasien_baru_sumber' && t.label === k ? ' selected' : '') + '>' + esc(SUMBER[k]) + '</option>';
        }).join('');
        return '<div class="pg-trow-form">'
            + '<select class="form-control form-control-sm pg-t-metrik" aria-label="Metrik">' + opts + '</select>'
            + '<span class="pg-t-labelcell">'
            + '<input type="text" class="form-control form-control-sm pg-t-label" maxlength="100" placeholder="Nama target" aria-label="Nama target" value="' + esc(t.metrik === 'lainnya' ? (t.label || '') : '') + '">'
            + '<select class="form-control form-control-sm pg-t-src" aria-label="Sumber pasien"><option value="">— pilih sumber —</option>' + src + '</select>'
            + '</span>'
            + '<input type="number" class="form-control form-control-sm pg-t-target" min="0" step="any" placeholder="Target" aria-label="Angka target" value="' + esc(t.target === '' ? '' : t.target) + '" required>'
            + '<input type="text" class="form-control form-control-sm pg-t-satuan" maxlength="20" placeholder="satuan" aria-label="Satuan" value="' + esc(t.satuan || '') + '">'
            + '<button type="button" class="btn btn-sm btn-light pg-t-del" aria-label="Hapus target"><i class="fas fa-times"></i></button>'
            + '</div>';
    }
    function syncTargetRow($r) {
        var m = $r.find('.pg-t-metrik').val();
        // 2nd column: a free name for "Lainnya", the patient source for "Pasien baru dari sumber", else empty
        $r.find('.pg-t-label').toggle(m === 'lainnya').prop('required', m === 'lainnya');
        $r.find('.pg-t-src').toggle(m === 'pasien_baru_sumber').prop('required', m === 'pasien_baru_sumber');
        var $s = $r.find('.pg-t-satuan');
        if (!$s.val() || $s.data('auto')) { $s.val(METRIK[m].satuan || '').data('auto', true); }
    }
    $('#pgAddTarget').on('click', function () { var $r = $(targetRow()).appendTo('#pgTargets'); syncTargetRow($r); });
    $('#pgTargets').on('change', '.pg-t-metrik', function () { var $r = $(this).closest('.pg-trow-form'); $r.find('.pg-t-satuan').data('auto', true); syncTargetRow($r); });
    $('#pgTargets').on('input', '.pg-t-satuan', function () { $(this).data('auto', false); });
    $('#pgTargets').on('click', '.pg-t-del', function () { $(this).closest('.pg-trow-form').remove(); });

    // ---------- kebutuhan (needs + budget): subtotal = jumlah × harga, total under the list
    var KATEGORI_KEB = @json($kategoriKebutuhan);
    var KEB_HEAD = '<div class="pg-krow pg-khead"><span>Kategori</span><span>Kebutuhan</span><span>Jumlah</span><span>Satuan</span><span>Harga satuan</span><span class="text-right">Subtotal</span><span>Catatan</span><span></span></div>';
    function kebRow(k) {
        k = k || { kategori: 'ads', nama: '', qty: 1, satuan: '', harga: '', catatan: '' };
        var opts = Object.keys(KATEGORI_KEB).map(function (c) {
            return '<option value="' + c + '"' + (c === k.kategori ? ' selected' : '') + '>' + esc(KATEGORI_KEB[c]) + '</option>';
        }).join('');
        return '<div class="pg-krow pg-kitem">'
            + '<select class="form-control form-control-sm pg-k-kat" aria-label="Kategori">' + opts + '</select>'
            + '<input type="text" class="form-control form-control-sm pg-k-nama" maxlength="150" placeholder="mis. Meta Ads Ramadan" aria-label="Nama kebutuhan" value="' + esc(k.nama || '') + '" required>'
            + '<input type="number" class="form-control form-control-sm pg-k-qty" min="0" step="any" aria-label="Jumlah" value="' + esc(k.qty) + '" required>'
            + '<input type="text" class="form-control form-control-sm pg-k-sat" maxlength="20" placeholder="pcs" aria-label="Satuan" value="' + esc(k.satuan || '') + '">'
            + '<input type="number" class="form-control form-control-sm pg-k-harga" min="0" step="any" placeholder="Rp" aria-label="Harga satuan" value="' + esc(k.harga === '' ? '' : k.harga) + '" required>'
            + '<span class="pg-k-sub">Rp 0</span>'
            + '<input type="text" class="form-control form-control-sm pg-k-cat" maxlength="255" placeholder="vendor, link…" aria-label="Catatan" value="' + esc(k.catatan || '') + '">'
            + '<button type="button" class="btn btn-sm btn-light pg-k-del" aria-label="Hapus kebutuhan"><i class="fas fa-times"></i></button>'
            + '</div>';
    }
    function kebTotal() {
        var total = 0;
        $('#pgKebutuhan .pg-kitem').each(function () {
            var sub = (parseFloat($(this).find('.pg-k-qty').val()) || 0) * (parseFloat($(this).find('.pg-k-harga').val()) || 0);
            total += sub;
            $(this).find('.pg-k-sub').text(rp(Math.round(sub)));
        });
        $('#pgKebTotal').text(rp(Math.round(total)));
    }
    function kebEnsureHead() {
        var has = $('#pgKebutuhan .pg-kitem').length > 0;
        if (has && !$('#pgKebutuhan .pg-khead').length) $('#pgKebutuhan').prepend(KEB_HEAD);
        if (!has) $('#pgKebutuhan .pg-khead').remove();
    }
    $('#pgAddKeb').on('click', function () { $('#pgKebutuhan').append(kebRow()); kebEnsureHead(); kebTotal(); });
    $('#pgKebutuhan').on('input change', '.pg-k-qty, .pg-k-harga', kebTotal);
    $('#pgKebutuhan').on('click', '.pg-k-del', function () { $(this).closest('.pg-kitem').remove(); kebEnsureHead(); kebTotal(); });

    // ---------- the two lists open in their own modal; the program form hides meanwhile and comes back
    function updateSummaries() {
        var items = $('#pgKebutuhan .pg-kitem'), total = 0;
        items.each(function () { total += (parseFloat($(this).find('.pg-k-qty').val()) || 0) * (parseFloat($(this).find('.pg-k-harga').val()) || 0); });
        var names = items.map(function () { return $.trim($(this).find('.pg-k-nama').val()); }).get().filter(Boolean);
        $('#pgKebSummary').html(items.length
            ? '<b>' + items.length + ' kebutuhan</b> · total <b>' + rp(Math.round(total)) + '</b><div class="wf-muted text-truncate">' + esc(names.slice(0, 3).join(', ') + (names.length > 3 ? ', …' : '')) + '</div>'
            : '<span class="wf-muted">Belum ada kebutuhan</span>');
        var tg = $('#pgTargets .pg-trow-form').map(function () {
            var $r = $(this), m = $r.find('.pg-t-metrik').val();
            var name = m === 'lainnya' ? ($.trim($r.find('.pg-t-label').val()) || 'Lainnya')
                : m === 'pasien_baru_sumber' ? 'Pasien baru dari ' + (SUMBER[$r.find('.pg-t-src').val()] || '(sumber belum dipilih)') : METRIK[m].label;
            var v = $r.find('.pg-t-target').val();
            return name + (v ? ' ' + Number(v).toLocaleString('id-ID') + ' ' + ($r.find('.pg-t-satuan').val() || '') : ' (angka belum diisi)');
        }).get();
        $('#pgTargetSummary').html(tg.length
            ? '<b>' + tg.length + ' target</b><div class="wf-muted text-truncate">' + esc(tg.join(' · ')) + '</div>'
            : '<span class="wf-muted">Belum ada target</span>');
    }
    // the side panel: the form widens to the right and shows one list editor next to the fields
    var sideOpen = null;
    function cleanEmptyRows() {
        $('#pgKebutuhan .pg-kitem').each(function () { if (!$.trim($(this).find('.pg-k-nama').val()) && !$(this).find('.pg-k-harga').val()) $(this).remove(); });
        $('#pgTargets .pg-trow-form').each(function () { if (!$(this).find('.pg-t-target').val() && $(this).find('.pg-t-metrik').val() !== 'lainnya') $(this).remove(); });
        kebEnsureHead(); kebTotal(); updateSummaries();
    }
    function openSide(sec) {
        sideOpen = sec;
        $('.pg-form-dialog').addClass('is-wide');
        $('#pgSide .pg-side-sec').removeClass('is-on').filter('[data-sec="' + sec + '"]').addClass('is-on');
        $('#pgOpenKeb').closest('.pg-sum').toggleClass('is-active', sec === 'keb');
        $('#pgOpenTarget').closest('.pg-sum').toggleClass('is-active', sec === 'target');
        $('#pgOpenLink').closest('.pg-sum').toggleClass('is-active', sec === 'link');
    }
    function closeSide() {
        if (sideOpen) cleanEmptyRows();
        sideOpen = null;
        $('.pg-form-dialog').removeClass('is-wide');
        $('#pgSide .pg-side-sec').removeClass('is-on');
        $('.pg-sum').removeClass('is-active');
    }
    $('#pgOpenKeb').on('click', function () {
        if (sideOpen === 'keb') { closeSide(); return; }
        if (sideOpen) cleanEmptyRows();
        if (!$('#pgKebutuhan .pg-kitem').length) { $('#pgKebutuhan').append(kebRow()); kebEnsureHead(); kebTotal(); }
        openSide('keb');
        $('#pgKebutuhan .pg-k-nama').first().trigger('focus');
    });
    $('#pgOpenTarget').on('click', function () {
        if (sideOpen === 'target') { closeSide(); return; }
        if (sideOpen) cleanEmptyRows();
        if (!$('#pgTargets .pg-trow-form').length) { var $r = $(targetRow()).appendTo('#pgTargets'); syncTargetRow($r); }
        openSide('target');
    });
    $('#pgSide').on('click', '.pg-side-close', closeSide);
    // summaries follow what is typed in the panel
    $('#pgSide').on('input change', 'input, select', updateSummaries);
    $('#pgSide').on('click', '.pg-k-del, .pg-t-del', function () { setTimeout(updateSummaries, 0); });

    // ---------- promo & event links: a checklist in the side panel (chosen first, the ones in the period marked)
    var LINK = { promo: {}, event: {} };          // type → id → {id, nama, periode, info}
    var OPTS = { promos: [], events: [] }, linkTimer = null;
    function linkRange() {
        return {
            start: $('#pgMulai').val() || moment().startOf('year').format('YYYY-MM-DD'),
            end: $('#pgSelesai').val() || $('#pgMulai').val() || moment().endOf('year').format('YYYY-MM-DD')
        };
    }
    function loadOptions(q) {
        q = $.trim(q || '');
        $('#pgPromoList, #pgEventList').html('<div class="pg-lempty">Memuat…</div>');
        $.getJSON(BASE + '/options', $.extend(linkRange(), q ? { q: q } : {})).done(function (r) {
            OPTS = r; OPTS.q = q; renderLinks();
        });
    }
    function linkSummary() {
        var p = Object.keys(LINK.promo).map(function (k) { return LINK.promo[k].nama; });
        var e = Object.keys(LINK.event).map(function (k) { return LINK.event[k].nama; });
        $('#pgLinkSummary').html(p.length || e.length
            ? '<b>' + p.length + ' promo · ' + e.length + ' event</b><div class="wf-muted text-truncate">' + esc(p.concat(e).join(', ')) + '</div>'
            : '<span class="wf-muted">Belum ada promo / event</span>');
        $('#pgPromoCount').text(p.length ? '(' + p.length + ' dipilih)' : '');
        $('#pgEventCount').text(e.length ? '(' + e.length + ' dipilih)' : '');
    }
    function renderLinkList(type, list, $box) {
        var sel = LINK[type], seen = {}, rows = [];
        list.forEach(function (o) { if (sel[o.id]) sel[o.id] = o; });   // fresher label / period
        Object.keys(sel).forEach(function (id) { rows.push($.extend({}, sel[id], { on: true })); seen[id] = 1; });
        list.slice().sort(function (a, b) { return (b.overlap ? 1 : 0) - (a.overlap ? 1 : 0); })
            .forEach(function (o) { if (!seen[o.id]) rows.push($.extend({}, o, { on: false })); });
        if (!rows.length) {
            $box.html('<div class="pg-lempty">' + (OPTS.q ? 'Tidak ada yang cocok dengan "' + esc(OPTS.q) + '".' : 'Tidak ada ' + type + ' di sekitar periode program.') + '</div>');
            return;
        }
        $box.html(rows.map(function (o) {
            return '<label class="pg-litem' + (o.on ? ' is-on' : '') + '"><input type="checkbox" data-type="' + type + '" data-id="' + o.id + '"' + (o.on ? ' checked' : '') + '>'
                + '<span><span class="pg-litem-name">' + esc(o.nama) + '</span>' + (o.overlap ? '<span class="pg-in">sesuai periode</span>' : '')
                + '<div class="pg-litem-meta">' + esc(o.periode || '') + (o.info ? ' · ' + esc(o.info) : '') + '</div></span></label>';
        }).join(''));
    }
    function renderLinks() {
        renderLinkList('promo', OPTS.promos || [], $('#pgPromoList'));
        renderLinkList('event', OPTS.events || [], $('#pgEventList'));
        linkSummary();
    }
    $('#pgSide').on('change', '.pg-litem input', function () {
        var type = $(this).data('type'), id = String($(this).data('id'));
        if (this.checked) {
            var o = (type === 'promo' ? OPTS.promos : OPTS.events).filter(function (x) { return String(x.id) === id; })[0];
            LINK[type][id] = o || LINK[type][id] || { id: +id, nama: '#' + id, periode: '' };
        } else {
            delete LINK[type][id];
        }
        $(this).closest('.pg-litem').toggleClass('is-on', this.checked);
        linkSummary();
    });
    $('#pgLinkSearch').on('input', function () {
        var v = this.value;
        clearTimeout(linkTimer);
        linkTimer = setTimeout(function () { loadOptions(v); }, 300);
    });
    $('#pgLinkReload').on('click', function () { loadOptions($('#pgLinkSearch').val()); });
    $('#pgOpenLink').on('click', function () {
        if (sideOpen === 'link') { closeSide(); return; }
        if (sideOpen) cleanEmptyRows();
        var q = $.param({ new: 1, tanggal: linkRange().start });
        $('#pgNewPromo').attr('href', @json(url('/marketing/promo')) + '?' + q);
        $('#pgNewEvent').attr('href', @json(url('/events')) + '?' + q);
        openSide('link');
        if (!OPTS.promos.length && !OPTS.events.length) loadOptions($('#pgLinkSearch').val()); else renderLinks();
    });

    function openForm(p, date) {
        closeSide();
        $form[0].reset();
        $('#pgTargets, #pgKebutuhan').empty();
        $('#pgProposalNow').text(p && p.proposal ? 'Sekarang: ' + p.proposal.nama + ' — pilih file baru untuk mengganti' : '');
        $form.find('[name=id]').val(p ? p.id : '');
        $('#pgFormTitle').text(p ? 'Edit program' : 'Program baru');
        $('#pgReapproveNote').toggleClass('d-none', !(p && (p.status === 'disetujui' || p.status === 'berjalan')));
        if (p) {
            $('#pgNama').val(p.nama); $('#pgBrandSel').val(p.brand); $('#pgTujuan').val(p.tujuan);
            $('#pgMulai').val(p.start); $('#pgSelesai').val(p.end); $('#pgPic').val(p.pic_id || '');
            p.target_rows.forEach(function (t) { $('#pgTargets').append(targetRow(t)); });
            p.kebutuhan.forEach(function (k) { $('#pgKebutuhan').append(kebRow(k)); });
        } else {
            if (date) { $('#pgMulai').val(date); $('#pgSelesai').val(moment(date).add(1, 'month').format('YYYY-MM-DD')); }
            $('#pgTargets').append(targetRow());
            $('#pgKebutuhan').append(kebRow());
        }
        kebEnsureHead(); kebTotal(); updateSummaries();
        $('#pgTargets .pg-trow-form').each(function () {
            var $r = $(this);
            $r.find('.pg-t-satuan').data('auto', !p);
            syncTargetRow($r);
        });
        // links chosen so far + the promo / events around the period
        LINK = { promo: {}, event: {} }; OPTS = { promos: [], events: [] };
        $('#pgLinkSearch').val('');
        if (p) {
            p.promos.forEach(function (x) { LINK.promo[x.id] = { id: x.id, nama: x.nama, periode: x.periode, info: '' }; });
            p.events.forEach(function (x) { LINK.event[x.id] = { id: x.id, nama: x.nama, periode: x.periode, info: '' }; });
        }
        linkSummary();
        loadOptions();
        $('#pgForm').modal('show');
    }
    $('#pgAdd').on('click', function () { openForm(null); });
    $('#pgDetailActions').on('click', '#pgEdit', function () { $('#pgDetail').modal('hide'); openForm(current); });
    $('#pgMulai, #pgSelesai').on('change', function () {
        if ($('#pgMulai').val() && $('#pgSelesai').val()) {
            loadOptions($('#pgLinkSearch').val());
        }
    });

    $form.on('submit', function (e) {
        e.preventDefault();
        var id = $form.find('[name=id]').val();
        var data = {
            nama: $('#pgNama').val(), brand: $('#pgBrandSel').val(), tujuan: $('#pgTujuan').val(),
            tanggal_mulai: $('#pgMulai').val(), tanggal_selesai: $('#pgSelesai').val(), pic_id: $('#pgPic').val(),
            kebutuhan: $('#pgKebutuhan .pg-kitem').map(function () {
                var $r = $(this);
                return { kategori: $r.find('.pg-k-kat').val(), nama: $r.find('.pg-k-nama').val(), qty: $r.find('.pg-k-qty').val(),
                    satuan: $r.find('.pg-k-sat').val(), harga: $r.find('.pg-k-harga').val(), catatan: $r.find('.pg-k-cat').val() };
            }).get(),
            targets: $('#pgTargets .pg-trow-form').map(function () {
                var $r = $(this);
                var m = $r.find('.pg-t-metrik').val();
                return { metrik: m, label: m === 'pasien_baru_sumber' ? $r.find('.pg-t-src').val() : $r.find('.pg-t-label').val(), target: $r.find('.pg-t-target').val(), satuan: $r.find('.pg-t-satuan').val() };
            }).get(),
            promo_ids: Object.keys(LINK.promo), event_ids: Object.keys(LINK.event)
        };
        if (!data.targets.length) { Swal.fire('Target kosong', 'Isi minimal satu target.', 'info'); return; }
        if (id) data._method = 'PUT';
        $('#pgSave').prop('disabled', true);
        $.post(id ? BASE + '/' + id : BASE, data)
            .done(function (r) {
                var pid = id || r.id, file = $('#pgProposal')[0].files[0];
                var finish = function (reapprove, warn) {
                    $('#pgForm').modal('hide');
                    $('#pgSave').prop('disabled', false);
                    W.toast(reapprove ? 'Disimpan — menunggu ACC ulang Manager' : (id ? 'Program diperbarui' : 'Program dibuat (Draft)'));
                    if (warn) Swal.fire('Program tersimpan, proposal gagal', warn, 'warning');
                    load();
                    openDetail(pid);
                };
                if (!file) { finish(r.reapprove); return; }
                // the program is saved first; the proposal goes up right after
                uploadProposal(pid, file)
                    .done(function (u) { finish(r.reapprove || u.reapprove); })
                    .fail(function (xhr) { finish(r.reapprove, W.errorMessage(xhr, 'Gagal mengunggah proposal')); });
            })
            .fail(function (xhr) { $('#pgSave').prop('disabled', false); Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menyimpan'), 'error'); });
    });

    if (q.get('new') === '1') openForm(null, /^\d{4}-\d{2}-\d{2}$/.test(q.get('tanggal') || '') ? q.get('tanggal') : null);
});
</script>
@endpush
