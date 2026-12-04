@extends('layouts.marketing.app')
@section('title', 'Rencana Tahunan')
@section('navbar')
@include('layouts.marketing.navbar')
@endsection

@push('styles')
@include('marketing.partials.workflow_styles')
<style>
.rt-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 18px; }
.rt-seg { display: inline-flex; border: 1px solid var(--wf-border); border-radius: 10px; padding: 3px; background: var(--wf-surface); }
.rt-seg button { border: 0; background: transparent; color: var(--wf-text); font-weight: 600; font-size: .85rem; padding: 5px 12px; border-radius: 7px; }
.rt-seg button.active { background: var(--wf-accent); color: #fff; }
.rt-nav { display: inline-flex; align-items: center; gap: 4px; }
.rt-nav .rt-period { font-weight: 700; font-size: 1.05rem; min-width: 120px; text-align: center; white-space: nowrap; }
.rt-group { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.rt-group-label { font-size: .8rem; font-weight: 700; color: var(--wf-muted); margin-right: 2px; }
/* filter chips: the chip itself carries the colour (tint = shown, solid = selected klinik) */
.rt-brands { margin-left: auto; }
.rt-lanes { flex-basis: 100%; }
.rt-chip { border: 1px solid transparent; border-radius: 6px; padding: 4px 10px; font-size: .82rem; font-weight: 600; color: var(--wf-text); line-height: 1.3;
    display: inline-flex; align-items: center; gap: 6px; }
.rt-chip i { font-size: .8rem; color: var(--c); }
.rt-chip.active i { color: #fff; }
.rt-logo { height: 20px; width: 20px; object-fit: contain; border-radius: 4px; background: #fff; padding: 1px; flex: 0 0 auto; }
.rt-chip:hover { border-color: var(--c); }
.rt-chip.active { background: var(--c) !important; color: #fff; }
.rt-chip.is-off { background: transparent !important; border-color: var(--wf-border); color: var(--wf-muted); text-decoration: line-through; }

/* rincian musim (under the timeline) */
.rt-ms { margin-top: 16px; }
.rt-ms-head { display: flex; align-items: baseline; gap: 10px; margin-bottom: 8px; }
.rt-ms-head h6 { margin: 0; font-weight: 700; font-size: .95rem; color: var(--wf-text); }
.rt-ms-head small { color: var(--wf-muted); }
.rt-ms-toggle { margin-left: auto; font-size: .8rem; }
.rt-ms-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 10px; }
.rt-ms-card { border: 1px solid; border-left-width: 4px; border-radius: 8px; padding: 9px 12px 10px; font-size: .85rem; color: var(--wf-text); }
.rt-ms-top { display: flex; align-items: center; gap: 6px; }
.rt-ms-title { flex: 1 1 auto; min-width: 0; font-weight: 700; border: 0; background: none; padding: 0; text-align: left; color: var(--wf-text); }
.rt-ms-title:hover { color: var(--wf-accent); text-decoration: underline; }
.rt-ms-pill { flex: 0 0 auto; font-size: .7rem; font-weight: 700; padding: 1px 7px; border-radius: 10px; background: rgba(100,116,139,.16); color: var(--wf-muted); }
.rt-ms-pill.is-now { background: #15803d; color: #fff; }
.rt-ms-pill.is-soon { background: #b45309; color: #fff; }
.rt-ms-when { font-size: .76rem; font-weight: 600; color: var(--wf-muted); margin: 1px 0 5px; }
.rt-ms-why { color: var(--wf-muted); font-size: .8rem; margin-bottom: 5px; }
.rt-ms-for { margin: 0; padding-left: 17px; }
.rt-ms-for li { margin: 1px 0; }
.rt-ms-label { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; color: var(--wf-muted); }
.rt-ms-card.is-past { opacity: .6; }

/* perlu perhatian */
.rt-att { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 12px; margin-top: 14px; }
.rt-att-card { border: 1px solid; border-radius: 8px; padding: 10px 12px; }
.rt-att-title { font-size: .8rem; font-weight: 700; margin-bottom: 6px; display: flex; justify-content: space-between; }
.rt-att-row { display: flex; align-items: baseline; gap: 8px; padding: 4px 0; cursor: pointer; border: 0; background: none; width: 100%; text-align: left; color: var(--wf-text); font-size: .88rem; }
.rt-att-row:hover .rt-att-name { color: var(--wf-accent); text-decoration: underline; }
.rt-att-name { flex: 1 1 auto; min-width: 0; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.rt-att-when { flex: 0 0 auto; font-size: .75rem; font-weight: 700; color: var(--wf-muted); }
.rt-att-more { font-size: .78rem; color: var(--wf-muted); }
.rt-month-chip { border: 1px solid transparent; background: rgba(100,116,139,.16); color: var(--wf-text); border-radius: 6px; padding: 2px 10px; font-size: .8rem; font-weight: 600; margin: 0 4px 4px 0; }
.rt-month-chip:hover { border-color: #64748b; }

/* timeline */
.rt-scroll { overflow-x: auto; border: 1px solid var(--wf-border); border-radius: 12px; background: var(--wf-surface); }
.rt-grid { min-width: 1000px; }
.rt-row { display: flex; border-bottom: 1px solid var(--wf-border); }
.rt-row:last-child { border-bottom: 0; }
.rt-label { flex: 0 0 190px; padding: 10px 14px; border-right: 1px solid var(--wf-border); position: sticky; left: 0; z-index: 4; background: var(--wf-surface-solid); }
.rt-label-name { font-weight: 700; font-size: .9rem; }
.rt-label-sub { font-size: .75rem; color: var(--wf-muted); }
.rt-lanehead { background: var(--wf-surface-2); border-bottom: 1px solid var(--wf-border); border-top: 1px solid var(--wf-border); }
.rt-lanehead-in { position: sticky; left: 0; display: inline-flex; align-items: center; gap: 7px; padding: 5px 14px; font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--wf-text); }
.rt-lanehead-in i { font-size: .8rem; color: var(--wf-muted); }
.rt-lanehead-n { font-weight: 600; text-transform: none; letter-spacing: 0; color: var(--wf-muted); }
.rt-blogo { width: 16px; height: 16px; object-fit: contain; border-radius: 3px; background: #fff; padding: 1px; flex: 0 0 auto; vertical-align: -3px; }
.rt-bar:not(.rt-out):not(.rt-out-left) .rt-lbl > .rt-blogo { margin-right: 4px; }
.rt-track { position: relative; flex: 1 1 auto; min-width: 0; }
.rt-pick { cursor: pointer; }
/* hovered day column (all rows) + its date in the year view */
.rt-hover { position: absolute; top: 0; bottom: 0; min-width: 3px; background: rgba(13,110,253,.08); pointer-events: none; z-index: 1; display: none; }
.rt-hover.is-cell { background: rgba(13,110,253,.16); box-shadow: inset 0 0 0 1px rgba(13,110,253,.5); }
:root.theme-dark .rt-hover.is-cell { background: rgba(110,168,254,.22); box-shadow: inset 0 0 0 1px rgba(110,168,254,.6); }
.rt-hover.is-cell[data-hint]:not([data-hint=""])::after { content: attr(data-hint); position: absolute; top: 3px; left: 50%; transform: translateX(-50%); white-space: nowrap;
    font-size: .68rem; font-weight: 700; color: #fff; background: rgba(13,110,253,.9); padding: 1px 6px; border-radius: 4px; z-index: 6; }
.rt-head .rt-hover { background: rgba(13,110,253,.16); }
:root.theme-dark .rt-hover { background: rgba(110,168,254,.12); }
.rt-hover-label { position: absolute; bottom: 3px; transform: translateX(-50%); background: var(--wf-text); color: var(--wf-surface-solid); font-size: .68rem; font-weight: 700;
    padding: 1px 6px; border-radius: 4px; white-space: nowrap; z-index: 6; pointer-events: none; display: none; }
.rt-tick.is-red b, .rt-tick.is-red small { color: var(--wf-danger); }
/* day menu */
.rt-menu { position: absolute; z-index: 1060; width: 250px; background: var(--wf-surface-solid); border: 1px solid var(--wf-border); border-radius: 8px;
    box-shadow: 0 8px 24px rgba(0,0,0,.16); padding: 6px; }
.rt-menu-head { font-weight: 700; font-size: .88rem; padding: 6px 8px; color: var(--wf-text); }
.rt-menu-sub { font-size: .72rem; color: var(--wf-muted); padding: 4px 8px 2px; }
.rt-menu-sep { height: 1px; background: var(--wf-border); margin: 4px 2px; }
.rt-menu-btn { display: flex; align-items: center; gap: 8px; width: 100%; border: 0; background: none; text-align: left; padding: 6px 8px; border-radius: 6px;
    font-size: .85rem; font-weight: 500; color: var(--wf-text); min-width: 0; }
.rt-menu-btn:hover, .rt-menu-btn:focus { background: var(--wf-surface-2); color: var(--wf-text); text-decoration: none; outline: none; }
.rt-menu-btn i { width: 24px; height: 24px; flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center; border-radius: 5px; font-size: .75rem; }
.rt-menu-sw { width: 10px; height: 18px; border-radius: 3px; flex: 0 0 auto; margin: 0 7px; }
.rt-head .rt-label { font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--wf-muted); display: flex; align-items: center; }
.rt-head .rt-track { height: 46px; }
.rt-tick { position: absolute; top: 0; bottom: 0; border-left: 1px solid var(--wf-border); padding: 6px 6px; box-sizing: border-box; overflow: hidden; }
.rt-tick.q-start { border-left-color: var(--wf-muted); }
.rt-tick b { display: block; font-size: .85rem; }
.rt-tick small { display: block; font-size: .7rem; color: var(--wf-muted); }
button.rt-tick { background: transparent; border-top: 0; border-right: 0; border-bottom: 0; text-align: left; color: var(--wf-text); cursor: zoom-in; }
button.rt-tick.is-day { cursor: pointer; text-align: center; }
button.rt-tick.is-weekend { background: var(--wf-surface-2); }
.rt-tick.is-day { padding: 6px 0; text-align: center; }
.rt-tick.is-weekend, .rt-bg.is-weekend { background: var(--wf-surface-2); }
.rt-tick.is-today b { color: var(--wf-danger); }
.rt-bg { position: absolute; top: 0; bottom: 0; border-left: 1px solid var(--wf-border); opacity: .7; }
.rt-bg.q-start { opacity: 1; }
.rt-bg.q-alt { background: var(--wf-surface-2); }
.rt-today { position: absolute; top: 0; bottom: 0; width: 2px; margin-left: -1px; background: var(--wf-danger); opacity: .6; z-index: 2; pointer-events: none; }
.rt-season { position: absolute; top: 0; bottom: 0; z-index: 0; pointer-events: none; border-left: 1px solid; border-right: 1px solid; }
.rt-today-badge { position: absolute; bottom: -9px; transform: translateX(-50%); background: var(--wf-danger); color: #fff; font-size: .65rem; font-weight: 700; padding: 1px 7px; border-radius: 999px; white-space: nowrap; z-index: 5; pointer-events: none; }
.rt-empty-lane { position: absolute; left: 10px; top: 12px; font-size: .8rem; color: var(--wf-muted); pointer-events: none; }

.rt-item { position: absolute; height: 24px; display: flex; align-items: center; gap: 6px; padding: 0; margin: 0; border: 0; background: none;
    font-size: 12px; font-weight: 600; line-height: 1; color: var(--wf-text); white-space: nowrap; cursor: pointer; z-index: 3; box-sizing: border-box; }
.rt-item:focus { outline: none; }
.rt-item:focus-visible { box-shadow: 0 0 0 3px rgba(13,110,253,.35); }
.rt-item:hover { filter: brightness(.95); }
:root.theme-dark .rt-item:hover { filter: brightness(1.2); }
.rt-lbl { display: inline-flex; align-items: center; gap: 5px; }
/* every item is a coloured box: a bar for its real duration, a tag sized to its name for a single day */
.rt-bar { border-radius: 4px; border: 1px solid; padding: 0 7px; }
.rt-bar .rt-lbl { overflow: hidden; text-overflow: ellipsis; min-width: 0; display: block; }
.rt-bar.rt-out, .rt-bar.rt-out-left { padding: 0; }
.rt-bar.rt-out .rt-lbl { position: absolute; left: calc(100% + 6px); overflow: visible; display: inline-flex; }
.rt-bar.rt-out-left .rt-lbl { position: absolute; right: calc(100% + 6px); overflow: visible; display: inline-flex; }
.rt-bar.cut-l { border-top-left-radius: 0; border-bottom-left-radius: 0; border-left-style: dashed; }
.rt-bar.cut-r { border-top-right-radius: 0; border-bottom-right-radius: 0; border-right-style: dashed; }
.rt-sq { height: 16px; margin-top: 4px; border-radius: 2px; }
.rt-code { font-size: 10px; font-weight: 700; padding: 1px 4px; border-radius: 3px; background: rgba(0,0,0,.08); }
.rt-ico { font-size: 10px; width: 12px; text-align: center; opacity: .7; flex: 0 0 auto; }
.rt-status { margin-left: 5px; background: rgba(0,0,0,.1); }
.rt-tentative { border-style: dashed !important; opacity: .8; }
.rt-bar:not(.rt-out):not(.rt-out-left) .rt-lbl > .rt-ico, .rt-bar:not(.rt-out):not(.rt-out-left) .rt-lbl > .rt-code { margin-right: 4px; }
:root.theme-dark .rt-code { background: rgba(255,255,255,.14); }
.rt-kcell { position: absolute; top: 6px; bottom: 6px; border-radius: 4px; display: flex; flex-direction: column; align-items: center; justify-content: center; font-size: .72rem; color: var(--wf-text); line-height: 1.15; margin: 0 2px; }
.rt-kcell { border: 1px solid transparent; background: transparent; padding: 0; cursor: pointer; z-index: 3; }
.rt-kcell:hover, .rt-kcell:focus-visible { border-color: var(--wf-accent); outline: none; }
/* konten list modal */
.rt-ksum { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 8px; margin-bottom: 14px; }
.rt-ksum div { border: 1px solid var(--wf-border); border-radius: 8px; padding: 8px 10px; }
.rt-ksum b { display: block; font-size: 1.15rem; }
.rt-ksum small { color: var(--wf-muted); font-size: .74rem; }
.rt-ktable { width: 100%; font-size: .84rem; }
.rt-ktable th { font-size: .72rem; color: var(--wf-muted); font-weight: 700; padding: 6px; border-bottom: 1px solid var(--wf-border); white-space: nowrap; position: sticky; top: 0; background: var(--wf-surface-solid); cursor: pointer; }
.rt-ktable td { padding: 6px; border-bottom: 1px solid var(--wf-border); vertical-align: middle; }
.rt-ktable .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.rt-ktable .rt-kt-title { font-weight: 600; }
.rt-kwrap { max-height: 60vh; overflow: auto; }
.rt-plat { font-size: 1rem; margin-left: 5px; vertical-align: -2px; }
.rt-kcell b { font-size: .9rem; }
.rt-hint { font-size: .8rem; color: var(--wf-muted); margin-top: 10px; }

/* modal */
.rt-kat-pick { display: flex; flex-wrap: wrap; gap: 8px; }
.rt-kat { margin: 0; cursor: pointer; }
.rt-kat input { position: absolute; opacity: 0; pointer-events: none; }
.rt-kat span { display: inline-flex; align-items: center; padding: 6px 14px; border-radius: 6px; border: 1px solid transparent;
    background: var(--kt); color: var(--wf-text); font-weight: 600; font-size: .85rem; }
.rt-kat:hover span { border-color: var(--k); }
.rt-kat input:checked + span { background: var(--k); border-color: var(--k); color: #fff; }
.rt-kat input:focus-visible + span { box-shadow: 0 0 0 3px rgba(13,110,253,.25); }
.rt-desc { white-space: pre-wrap; word-break: break-word; }
</style>
@endpush

@section('content')
<div class="container-fluid cp-page">
    <div class="cp-top">
        <div>
            <h4>Rencana Tahunan</h4>
            <p>Hari penting, promo, event dan kegiatan klinik dalam satu timeline. Klik item untuk detail.</p>
        </div>
        <div class="cp-top-actions flex-wrap">
            @if($canMarketingPages)
                <a href="{{ url('/marketing/promo') }}" class="btn btn-light cp-install"><i class="fas fa-percent mr-1"></i> Kelola Promo</a>
            @endif
            <a href="{{ url('/events') }}" class="btn btn-light cp-install"><i class="fas fa-flag mr-1"></i> Kelola Event</a>
            @if($canProgramAdd)
                <a href="{{ url('/marketing/program') }}?new=1" class="btn btn-outline-primary cp-install"><i class="fas fa-bullseye mr-1"></i> Program</a>
            @endif
            @if($canManage)
                <button type="button" class="btn btn-outline-primary cp-install" id="rtAddHari"><i class="fas fa-star mr-1"></i> Hari Penting</button>
                <button type="button" class="btn btn-primary cp-new" id="rtAddKegiatan"><i class="fas fa-plus mr-1"></i> Kegiatan Klinik</button>
            @endif
        </div>
    </div>

    <div class="wf-card mb-3">
        <div class="rt-toolbar">
            <div class="rt-seg" role="group" aria-label="Tampilan">
                <button type="button" data-mode="year">Tahun</button>
                <button type="button" data-mode="month">Bulan</button>
                <button type="button" data-mode="week">Minggu</button>
            </div>
            <div class="rt-nav">
                <button type="button" class="btn btn-light btn-sm" id="rtPrev" aria-label="Sebelumnya"><i class="fas fa-chevron-left"></i></button>
                <span class="rt-period" id="rtPeriod"></span>
                <button type="button" class="btn btn-light btn-sm" id="rtNext" aria-label="Berikutnya"><i class="fas fa-chevron-right"></i></button>
                <button type="button" class="btn btn-light btn-sm ml-1" id="rtToday">Hari ini</button>
            </div>
            <div class="rt-group rt-brands" id="rtBrandFilter"></div>
            <div class="rt-group rt-lanes" id="rtLaneFilter"><span class="rt-group-label">Tampilkan</span></div>
        </div>
    </div>

    <div class="rt-scroll"><div class="rt-grid" id="rtTimeline"><div class="wf-empty">Memuat…</div></div></div>

    {{-- every musim of the period with what it is good for (from its description: "…\nBaik untuk: a; b") --}}
    <div class="rt-ms" id="rtMusim" style="display:none"></div>

    <p class="rt-hint" id="rtHint"></p>

    <div class="rt-att" id="rtAttention"></div>
</div>

{{-- Konten of a period with engagement (from the Konten row) --}}
<div class="modal fade wf-modal" id="rtKonten" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="rtKontenTitle">Konten</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="rtKontenBody"></div>
            <div class="modal-footer">
                <small class="wf-muted mr-auto">Engagement = snapshot insight Instagram terakhir tiap konten (klik "Update insight" di Content Plan untuk memperbarui). ER = (like + komentar + simpan + share) ÷ reach.</small>
                <a class="btn btn-light" id="rtKontenOpenCp" href="{{ url('/marketing/content-plan') }}">Buka Content Plan</a>
                <a class="btn btn-primary" id="rtKontenNew" href="#"><i class="fas fa-plus mr-1"></i>Buat konten</a>
            </div>
        </div>
    </div>
</div>

{{-- Detail --}}
<div class="modal fade wf-modal" id="rtDetail" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="rtDetailTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="rtDetailBody"></div>
            <div class="modal-footer wf-actions" id="rtDetailActions"></div>
        </div>
    </div>
</div>

@if($canManage)
{{-- Tambah / Edit kegiatan klinik & hari penting (saved as Hari Penting) --}}
<div class="modal fade wf-modal" id="rtForm" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <form id="rtFormEl" autocomplete="off">
            <div class="modal-header">
                <h5 class="modal-title" id="rtFormTitle">Tambah</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="form-row">
                    <div class="form-group col-12">
                        <label for="rtTitle">Judul <span class="text-danger">*</span></label>
                        <input type="text" id="rtTitle" name="title" class="form-control" required maxlength="255" placeholder="mis. Tutup Lebaran, Rapat Kerja, Servis Alat Laser, Akreditasi">
                    </div>
                    <div class="form-group col-12">
                        <label>Kategori <span class="text-danger">*</span></label>
                        <div class="rt-kat-pick">
                            @foreach($kategori as $nama => $warna)
                                @php [$kr, $kg, $kb] = sscanf($warna, '#%02x%02x%02x'); @endphp
                                <label class="rt-kat" style="--k:{{ $warna }};--kt:rgba({{ $kr }},{{ $kg }},{{ $kb }},.16)">
                                    <input type="radio" name="kategori" value="{{ $nama }}" required>
                                    <span>{{ $nama }}</span>
                                </label>
                            @endforeach
                        </div>
                        <small class="wf-muted">{{ implode(' & ', $kategoriKlinik) }} tampil di baris Kegiatan Klinik; lainnya di baris Hari Penting.</small>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="rtStart">Tanggal Mulai <span class="text-danger">*</span></label>
                        <input type="date" id="rtStart" name="start_date" class="form-control" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="rtEnd">Tanggal Selesai <small class="wf-muted">(opsional)</small></label>
                        <input type="date" id="rtEnd" name="end_date" class="form-control">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="rtBrand">Klinik</label>
                        <select id="rtBrand" name="brand" class="form-control">
                            <option value="">Semua klinik</option>
                            @foreach($brands as $b)
                                <option value="{{ $b['value'] }}">{{ $b['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="rtIngat">Ingatkan</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">H-</span></div>
                            <input type="number" id="rtIngat" name="ingatkan_hari" class="form-control" min="0" max="90" value="7">
                        </div>
                    </div>
                    <div class="form-group col-md-8 d-flex align-items-center">
                        <div class="custom-control custom-switch mt-3">
                            <input type="checkbox" class="custom-control-input" name="berulang_tahunan" id="rtBerulang" value="1">
                            <label class="custom-control-label" for="rtBerulang">Berulang tiap tahun</label>
                        </div>
                    </div>
                    <div class="form-group col-12 mb-0">
                        <label for="rtDesc">Keterangan</label>
                        <textarea id="rtDesc" name="description" class="form-control" rows="3" maxlength="5000" placeholder="Untuk Musim: tulis alasannya, lalu baris baru &quot;Baik untuk: vaksin influenza; stok obat flu&quot; agar tampil di Rincian musim."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="rtSave">Simpan</button>
            </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
@include('marketing.partials.workflow_scripts')
<script>
$(function () {
    var W = window.MkWf, esc = W.esc;
    var CAN_MANAGE = @json($canManage);
    var CAN_MKT = @json($canMarketingPages);
    var CAN_PROGRAM = @json($canProgram), CAN_PROGRAM_ADD = @json($canProgramAdd);
    var KAT_KLINIK = @json($kategoriKlinik);
    var KAT_UTAMA = @json($kategoriUtama);
    var BRANDS = @json($brands);
    var ROUTES = {
        data: @json(route('rencana-tahunan.data')),
        konten: @json(route('rencana-tahunan.konten')),
        hpStore: @json(route('marketing.hari-penting.store')),
        hpBase: @json(url('/marketing/hari-penting')),
        contentPlan: @json(url('/marketing/content-plan')),
        promo: @json(url('/marketing/promo')),
        events: @json(url('/events')),
        program: @json(url('/marketing/program'))
    };
    // colour only tells the business unit apart: an item of one klinik takes that klinik's colour,
    // an item for every klinik (and every row / kind) stays neutral
    var NEUTRAL = '#64748b';
    // icon telling what an item is: the row's icon, hari penting per kategori
    var KATEGORI_ICON = {
        'Libur Nasional': 'fas fa-calendar-times', 'Hari Nasional': 'fas fa-landmark', 'Hari Kesehatan': 'fas fa-heartbeat',
        'Momen Promo': 'fas fa-tags', 'Event Internal': 'fas fa-user-md', 'Lainnya': 'fas fa-star'
    };
    function iconOf(it) {
        if (it.lane === 'hari') return KATEGORI_ICON[it.sub] || 'fas fa-star';
        return (LANE_BY_KEY[it.lane] || {}).icon || 'fas fa-circle';
    }
    /** Small tag after a program's name: its status, or the achievement once it runs. */
    function programTag(it) {
        if (it.lane !== 'program') return '';
        if (it.status === 'berjalan') return it.capaian !== null && it.capaian !== undefined ? it.capaian + '%' : 'Berjalan';
        if (it.status === 'selesai') return 'Selesai' + (it.capaian !== null && it.capaian !== undefined ? ' ' + it.capaian + '%' : '');
        return it.status_label || it.status;
    }
    function colorOf(it) {
        if (it && it.lane === 'musim') return musimColor(it);
        return (it && it.brand && BRAND_COLOR[it.brand]) || NEUTRAL;
    }
    // every musim has its own colour so overlapping seasons stay readable (picked by name; others from a spare set)
    var MUSIM_COLORS = [
        [/pasca/, '#65a30d'], [/vaksin|meningitis/, '#7c3aed'], [/pancaroba/, '#854d0e'], [/hujan/, '#0369a1'],
        [/dbd|demam berdarah/, '#9f1239'], [/kemarau/, '#d97706'], [/mcu|medical/, '#475569'], [/wisuda/, '#c026d3'],
        [/persiapan|masuk sekolah/, '#0d9488'], [/bias|imunisasi/, '#16a34a'],
        [/ramadan|puasa/, '#0d9488'], [/thr/, '#b45309'], [/lebaran|mudik|idul fitri/, '#15803d'],
        [/nikah/, '#be185d'], [/haji|umroh/, '#6d28d9'], [/libur sekolah/, '#1d4ed8'],
        [/ajaran/, '#0e7490'], [/belanja|harbolnas/, '#c2410c'], [/natal|nataru|tahun baru/, '#b91c1c']
    ];
    var MUSIM_SPARE = ['#4d7c0f', '#a21caf', '#0369a1', '#9f1239', '#854d0e'];
    function musimColor(it) {
        var t = String(it.title || '').toLowerCase();
        for (var i = 0; i < MUSIM_COLORS.length; i++) if (MUSIM_COLORS[i][0].test(t)) return MUSIM_COLORS[i][1];
        var h = 0;
        for (var j = 0; j < t.length; j++) h = (h * 31 + t.charCodeAt(j)) >>> 0;
        return MUSIM_SPARE[h % MUSIM_SPARE.length];
    }
    function seasonStyle(it, strong) {
        var c = musimColor(it);
        return 'background:' + hexA(c, strong ? .16 : .07) + ';border-color:' + hexA(c, strong ? .6 : .35);
    }
    var LANES = [
        { key: 'musim', name: 'Musim', color: NEUTRAL, icon: 'fas fa-cloud-sun', sub: 'puasa, lebaran, libur sekolah, pancaroba' },
        { key: 'hari', name: 'Hari Penting', color: NEUTRAL, icon: 'fas fa-star', sub: 'libur, hari kesehatan, momen promo' },
        { key: 'promo', name: 'Promo', color: NEUTRAL, icon: 'fas fa-percent', sub: 'dari menu Promo' },
        { key: 'event', name: 'Event', color: NEUTRAL, icon: 'fas fa-flag', sub: 'dari menu Events' },
        { key: 'kegiatan', name: 'Kegiatan Klinik', color: NEUTRAL, icon: 'fas fa-hospital', sub: 'operasional & internal' }
    ];
    if (CAN_MKT) LANES.push({ key: 'konten', name: 'Konten', color: NEUTRAL, icon: 'fas fa-image', sub: 'jumlah konten yang sudah terbit' });
    // Program Marketing sits right under Musim: the plan of the year, then what happens in it
    if (CAN_PROGRAM) LANES.splice(1, 0, { key: 'program', name: 'Program', color: NEUTRAL, icon: 'fas fa-bullseye', sub: 'kampanye per unit bisnis' });
    var LANE_BY_KEY = {};
    LANES.forEach(function (l) { LANE_BY_KEY[l.key] = l; });
    // short klinik code shown inside an item box: Premiere Belova → PB, Belova Dental Care → BDC, BCL → BCL
    function brandCode(v) {
        var w = String(v || '').trim().split(/\s+/).filter(Boolean);
        return (w.length > 1 ? w.map(function (x) { return x[0]; }).join('') : (w[0] || '')).toUpperCase().slice(0, 3);
    }
    var BRAND_COLOR = {}, BRAND_CODE = {};
    var BRAND_LOGO = {};
    BRANDS.forEach(function (b) { BRAND_COLOR[b.value] = b.color; BRAND_CODE[b.value] = brandCode(b.value); BRAND_LOGO[b.value] = b; });
    /** Klinik mark inside an item box: its logo (code only when it has none). */
    function brandMark(v) {
        var b = BRAND_LOGO[v];
        if (b && b.logo) return '<img class="rt-blogo" src="' + esc(b.logo) + '" alt="' + esc(v) + '" title="' + esc(b.title || v) + '"' + (b.logo_bg ? ' style="background:' + esc(b.logo_bg) + '"' : '') + '>';
        return '<span class="rt-code" style="background:' + hexA(BRAND_COLOR[v] || '#6b7280', .3) + '" title="' + esc(v) + '">' + esc(BRAND_CODE[v] || brandCode(v)) + '</span>';
    }

    var now = moment().startOf('day');
    var state = { year: now.year(), mode: 'year', month: now.month(), brand: '', hidden: {}, hariAll: false, musimShade: false, msHide: false, week: null };
    try {
        var saved = JSON.parse(localStorage.getItem('rencanaTahunan') || '{}');
        if (['year', 'month', 'week'].indexOf(saved.mode) !== -1) state.mode = saved.mode;
        state.hariAll = saved.hariAll === true;
        state.musimShade = saved.musimShade === true;
        state.msHide = saved.msHide === true;
        if (typeof saved.brand === 'string' && (saved.brand === '' || BRAND_COLOR[saved.brand])) state.brand = saved.brand;
        if (saved.hidden && typeof saved.hidden === 'object') state.hidden = saved.hidden;
    } catch (e) {}
    function saveState() {
        try { localStorage.setItem('rencanaTahunan', JSON.stringify({ mode: state.mode, brand: state.brand, hidden: state.hidden, hariAll: state.hariAll, musimShade: state.musimShade, msHide: state.msHide })); } catch (e) {}
    }

    var data = null, loadedYear = null, today = now.clone(), byKey = {};
    if (state.mode === 'week') setWeek(now);
    state.week = now.clone().startOf('isoWeek').format('YYYY-MM-DD'); // week view opens on this week

    // ---------- helpers
    function hexA(hex, a) {
        var h = String(hex || '#6b7280').replace('#', '');
        if (h.length === 3) h = h.replace(/(.)/g, '$1$1');
        var n = parseInt(h, 16);
        return 'rgba(' + ((n >> 16) & 255) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',' + a + ')';
    }
    // measured with a hidden item box, so the font is exactly the one the timeline renders with
    var $measure = null, widthCache = {};
    function textWidth(t) {
        if (widthCache[t] !== undefined) return widthCache[t];
        if (!$measure) $measure = $('<span class="rt-item" aria-hidden="true" style="visibility:hidden;left:-9999px;top:0"></span>').appendTo('body');
        $measure.text(t);
        return (widthCache[t] = Math.ceil($measure[0].getBoundingClientRect().width) + 1);
    }
    function fmt(d) { d = moment(d); return d.date() + ' ' + W.BULAN[d.month()] + ' ' + d.year(); }
    function fmtRange(s, e) {
        if (s === e) return fmt(s);
        var a = moment(s), b = moment(e);
        if (a.year() === b.year()) return a.date() + ' ' + W.BULAN[a.month()] + ' – ' + fmt(e);
        return fmt(s) + ' – ' + fmt(e);
    }
    function range() {
        if (state.mode === 'year') return { from: moment([state.year, 0, 1]), to: moment([state.year, 11, 31]) };
        if (state.mode === 'week') { var w = moment(state.week); return { from: w, to: w.clone().add(6, 'days') }; }
        var f = moment([state.year, state.month, 1]);
        return { from: f, to: f.clone().endOf('month').startOf('day') };
    }
    /** Week view: Monday – Sunday; year / month follow it so switching view stays on the same period. */
    function setWeek(m) {
        var w = moment(m).startOf('isoWeek');
        state.week = w.format('YYYY-MM-DD');
        var mid = w.clone().add(3, 'days'); // the Thursday decides which month / year the week belongs to
        state.year = mid.year(); state.month = mid.month();
    }
    /** Week to open when switching to the week view: this week when it is in view, else the first one. */
    function weekFor(mode) {
        if (mode === 'year') return now.year() === state.year ? now : moment([state.year, 0, 1]);
        var first = moment([state.year, state.month, 1]);
        return now.isSame(first, 'month') ? now : first;
    }
    function brandOk(b) { return !state.brand || !b || b === state.brand; }
    function visibleItems() { return (data ? data.items : []).filter(function (it) { return brandOk(it.brand); }); }

    // ---------- toolbar
    /** "Premiere Belova · PB"; no code suffix when the label already starts with it ("BCL (Kos)") */
    function brandText(b) {
        var code = BRAND_CODE[b.value];
        return b.label.toUpperCase().indexOf(code) === 0 ? b.label : b.label + ' · ' + code;
    }
    /** pre = trusted html (icon / logo) put before the text */
    function chip(attr, val, color, text, title, pre) {
        return '<button type="button" class="rt-chip" ' + attr + '="' + esc(val) + '" style="--c:' + esc(color) + ';background:' + hexA(color, .16) + '"'
            + (title ? ' title="' + esc(title) + '"' : '') + '>' + (pre || '') + esc(text) + '</button>';
    }
    function brandLogo(b) {
        if (!b.logo) return '';
        return '<img class="rt-logo" src="' + esc(b.logo) + '" alt=""' + (b.logo_bg ? ' style="background:' + esc(b.logo_bg) + '"' : '') + '>';
    }
    $('#rtBrandFilter').append(chip('data-brand', '', '#495057', 'Semua', 'Semua klinik', '<i class="fas fa-th-large"></i>')
        + BRANDS.map(function (b) { return chip('data-brand', b.value, b.color, b.label, b.title + ' (kode ' + BRAND_CODE[b.value] + ')', brandLogo(b)); }).join(''));
    $('#rtLaneFilter').append(LANES.map(function (l) { return chip('data-lane', l.key, l.color, l.name, null, '<i class="' + l.icon + '"></i>'); }).join(''));
    $('#rtHint').text('Klik nama bulan untuk melihat per hari. Warna & logo di kotak = unit bisnis (lihat tombol klinik di atas); abu-abu tanpa logo = semua klinik. Promo ikut klinik event yang ditautkan. Baris Musim punya warna per musim; arahkan kursor ke musim untuk melihat rentangnya di semua baris. Tepi putus-putus = berlanjut ke tahun lain.'
        + ' Klik di sebuah baris untuk menambah item jenis itu di tanggal tersebut; klik angka tanggal di atas untuk semua opsi.');

    function syncToolbar() {
        $('.rt-seg button').each(function () { $(this).toggleClass('active', $(this).data('mode') === state.mode); });
        var R = range();
        $('#rtPeriod').text(state.mode === 'year' ? String(state.year)
            : state.mode === 'week' ? R.from.date() + ' ' + W.BULAN[R.from.month()] + ' – ' + R.to.date() + ' ' + W.BULAN[R.to.month()] + ' ' + R.to.year() + ' · Mg ' + R.from.isoWeek()
            : W.BULAN_PANJANG[state.month] + ' ' + state.year);
        $('#rtBrandFilter .rt-chip').each(function () { $(this).toggleClass('active', String($(this).data('brand') || '') === state.brand); });
        $('#rtLaneFilter .rt-chip').each(function () {
            var off = !!state.hidden[$(this).data('lane')];
            $(this).toggleClass('is-off', off).attr('aria-pressed', off ? 'false' : 'true');
        });
    }

    $('.rt-seg').on('click', 'button', function () {
        var mode = $(this).data('mode');
        if (mode === state.mode) return;
        if (mode === 'week') setWeek(weekFor(state.mode));
        state.mode = mode; saveState(); refresh();
    });
    $('#rtPrev, #rtNext').on('click', function () {
        var step = this.id === 'rtPrev' ? -1 : 1;
        if (state.mode === 'year') { state.year += step; }
        else if (state.mode === 'week') { setWeek(moment(state.week).add(step, 'week')); }
        else {
            var m = moment([state.year, state.month, 1]).add(step, 'month');
            state.year = m.year(); state.month = m.month();
        }
        refresh();
    });
    $('#rtToday').on('click', function () { state.year = now.year(); state.month = now.month(); setWeek(now); refresh(); });
    $('#rtBrandFilter').on('click', '.rt-chip', function () { state.brand = String($(this).data('brand') || ''); saveState(); refresh(); });
    $('#rtLaneFilter').on('click', '.rt-chip', function () {
        var k = $(this).data('lane');
        if (state.hidden[k]) delete state.hidden[k]; else state.hidden[k] = true;
        saveState(); refresh();
    });

    // ---------- data
    // data is loaded per year and kept; a week across the new year (28 Des – 3 Jan) uses both years
    var cache = {}, wanted = '';
    function refresh(force) {
        syncToolbar();
        var R = range(), years = [];
        for (var y = R.from.year(); y <= R.to.year(); y++) years.push(y);
        if (force) cache = {};  // something was saved: every loaded year may have changed
        var key = years.join(',');
        wanted = key;
        var missing = years.filter(function (y) { return !cache[y]; });
        var done = function () {
            if (wanted !== key) return; // the user moved on meanwhile
            var items = {}, konten = [];
            years.forEach(function (y) {
                cache[y].items.forEach(function (it) { items[it.key] = it; });  // an item crossing the new year comes twice
                konten = konten.concat(cache[y].konten || []);
            });
            data = { year: state.year, today: cache[years[0]].today, items: Object.keys(items).map(function (k) { return items[k]; }), konten: konten };
            loadedYear = state.year; today = moment(data.today); byKey = items;
            render();
        };
        if (!missing.length) { done(); return; }
        $('#rtTimeline').html('<div class="wf-empty">Memuat…</div>');
        $.when.apply($, missing.map(function (y) {
            return $.getJSON(ROUTES.data, { year: y }).done(function (r) { cache[y] = r; });
        })).done(done).fail(function (xhr) {
            $('#rtTimeline').html('<div class="wf-empty">' + esc(W.errorMessage(xhr, 'Gagal memuat data.')) + '</div>');
        });
    }

    function render() { renderAttention(); renderTimeline(); renderMusim(); }

    // ---------- rincian musim
    /** "Alasan…\nBaik untuk: a; b; c" → { why, uses[] }; a description without that line is shown as it is. */
    function musimNote(desc) {
        var t = String(desc || ''), m = t.match(/(^|\n)\s*baik untuk\s*:\s*([\s\S]*)$/i);
        if (!m) return { why: t.trim(), uses: [] };
        return { why: t.slice(0, m.index).trim(), uses: m[2].split(/;|\n/).map(function (x) { return x.trim(); }).filter(Boolean) };
    }
    function renderMusim() {
        var $m = $('#rtMusim');
        if (!data || state.hidden.musim) { $m.hide(); return; }
        var R = range();
        var list = visibleItems().filter(function (it) {
            return it.lane === 'musim' && moment(it.start).isSameOrBefore(R.to) && moment(it.end).isSameOrAfter(R.from);
        }).sort(function (a, b) { return a.start === b.start ? (a.end < b.end ? -1 : 1) : (a.start < b.start ? -1 : 1); });
        if (!list.length) { $m.hide(); return; }
        var period = state.mode === 'year' ? 'tahun ' + state.year : state.mode === 'month' ? W.BULAN[state.month] + ' ' + state.year : 'minggu ini';
        var html = '<div class="rt-ms-head"><h6><i class="fas fa-cloud-sun mr-1"></i> Rincian musim</h6><small>' + list.length + ' musim di ' + esc(period) + ' · baik untuk apa</small>'
            + '<button type="button" class="btn btn-link btn-sm p-0 rt-ms-toggle">' + (state.msHide ? 'Tampilkan' : 'Sembunyikan') + '</button></div>';
        if (!state.msHide) {
            html += '<div class="rt-ms-grid">' + list.map(function (it) {
                var c = musimColor(it), s = moment(it.start), e = moment(it.end), note = musimNote(it.description), pill = '', cls = '';
                if (s.isSameOrBefore(today) && e.isSameOrAfter(today)) pill = '<span class="rt-ms-pill is-now">Berlangsung</span>';
                else if (s.isAfter(today) && s.diff(today, 'days') <= 60) pill = '<span class="rt-ms-pill is-soon">H-' + s.diff(today, 'days') + '</span>';
                else if (e.isBefore(today)) { pill = '<span class="rt-ms-pill">Lewat</span>'; cls = ' is-past'; }
                return '<div class="rt-ms-card' + cls + '" data-key="' + esc(it.key) + '" style="background:' + hexA(c, .06) + ';border-color:' + hexA(c, .3) + ';border-left-color:' + c + '">'
                    + '<div class="rt-ms-top">' + (it.brand ? brandMark(it.brand) : '') + '<button type="button" class="rt-ms-title">' + esc(it.title) + '</button>' + pill + '</div>'
                    + '<div class="rt-ms-when">' + esc(fmtRange(it.start, it.end)) + ' · ' + (e.diff(s, 'days') + 1) + ' hari</div>'
                    + (note.why ? '<div class="rt-ms-why">' + esc(note.why) + '</div>' : '')
                    + (note.uses.length ? '<div class="rt-ms-label">Baik untuk</div><ul class="rt-ms-for">' + note.uses.map(function (u) { return '<li>' + esc(u) + '</li>'; }).join('') + '</ul>'
                        : (note.why ? '' : '<div class="rt-ms-why"><em>Belum ada keterangan.</em></div>'))
                    + '</div>';
            }).join('') + '</div>';
        }
        $m.html(html).show();
    }
    $('#rtMusim').on('click', '.rt-ms-toggle', function () { state.msHide = !state.msHide; saveState(); renderMusim(); });
    $('#rtMusim').on('click', '.rt-ms-title', function () { openDetail(byKey[$(this).closest('.rt-ms-card').data('key')]); });
    // pointing at a card shows that season's range on the timeline, like pointing at it in the Musim row
    $('#rtMusim').on('mouseenter', '.rt-ms-card', function () { showSeasonBand(byKey[$(this).data('key')], true); });
    $('#rtMusim').on('mouseleave', '.rt-ms-card', function () { $('#rtTimeline .rt-season.is-hover').remove(); });

    // ---------- perlu perhatian
    function attCard(color, title, count, rowsHtml) {
        return '<div class="rt-att-card" style="background:' + hexA(color, .08) + ';border-color:' + hexA(color, .3) + '"><div class="rt-att-title"><span>' + esc(title) + '</span><span>' + count + '</span></div>' + rowsHtml + '</div>';
    }
    function attRows(list, whenFn, max) {
        max = max || 4;
        return list.slice(0, max).map(function (it) {
            return '<button type="button" class="rt-att-row" data-key="' + esc(it.key) + '">'
                + '<span class="rt-att-name">' + esc(it.title) + '</span><span class="rt-att-when">' + esc(whenFn(it)) + '</span></button>';
        }).join('') + (list.length > max ? '<div class="rt-att-more">+' + (list.length - max) + ' lainnya</div>' : '');
    }
    function renderAttention() {
        var $a = $('#rtAttention');
        var items = visibleItems().filter(function (it) { return !state.hidden[it.lane]; });
        var t = today, yearNow = t.year();
        var cards = [];
        if (state.year >= yearNow) {
            var running = items.filter(function (it) {
                return it.lane !== 'hari' && moment(it.start).isSameOrBefore(t) && moment(it.end).isSameOrAfter(t);
            });
            if (running.length) {
                cards.push(attCard(NEUTRAL, 'Sedang berjalan', running.length, attRows(running, function (it) {
                    return it.open_end ? 'tanpa batas' : 's.d. ' + moment(it.end).date() + ' ' + W.BULAN[moment(it.end).month()];
                })));
            }
            var soon = items.filter(function (it) {
                var s = moment(it.start), lead = it.lane === 'hari' ? (it.ingatkan_hari || 0) : 14;
                var d = s.diff(t, 'days');
                return d > 0 && d <= Math.max(lead, it.lane === 'hari' ? 0 : 14);
            }).sort(function (a, b) { return a.start < b.start ? -1 : 1; });
            if (soon.length) {
                cards.push(attCard(NEUTRAL, 'Segera dimulai', soon.length, attRows(soon, function (it) { return 'H-' + moment(it.start).diff(t, 'days'); })));
            }
        }
        var noReport = items.filter(function (it) { return it.lane === 'event' && moment(it.end).isBefore(t) && !it.ada_laporan; });
        if (noReport.length) {
            cards.push(attCard(NEUTRAL, 'Event belum ada laporan', noReport.length, attRows(noReport, function (it) { return fmt(it.end); })));
        }
        if (state.year >= yearNow && !state.hidden.promo) {
            var startM = state.year === yearNow ? t.month() : 0, empty = [];
            for (var m = startM; m < 12; m++) {
                var ms = moment([state.year, m, 1]), me = ms.clone().endOf('month').startOf('day');
                var has = items.some(function (it) { return it.lane === 'promo' && moment(it.start).isSameOrBefore(me) && moment(it.end).isSameOrAfter(ms); });
                if (!has) empty.push(m);
            }
            if (empty.length) {
                cards.push(attCard(NEUTRAL, 'Bulan tanpa promo', empty.length,
                    '<div class="mt-1">' + empty.map(function (m) { return '<button type="button" class="rt-month-chip" data-month="' + m + '">' + W.BULAN[m] + '</button>'; }).join('') + '</div>'));
            }
        }
        $a.html(cards.join('')).toggle(cards.length > 0);
    }
    $('#rtAttention').on('click', '.rt-att-row', function () { openDetail(byKey[$(this).data('key')]); });
    $('#rtAttention').on('click', '.rt-month-chip', function () { state.mode = 'month'; state.month = +$(this).data('month'); saveState(); refresh(); });

    // ---------- timeline
    var HARI_SINGKAT = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    function renderTimeline() {
        hoverKey = ''; // the hover blocks are drawn again
        var R = range(), N = R.to.diff(R.from, 'days') + 1;
        function pct(d) { return moment(d).diff(R.from, 'days') / N * 100; }
        var ticks = [];
        if (state.mode === 'year') {
            for (var m = 0; m < 12; m++) {
                var ms = moment([state.year, m, 1]);
                ticks.push({ left: pct(ms), width: ms.daysInMonth() / N * 100, label: W.BULAN[m], sub: m % 3 === 0 ? 'Q' + (m / 3 + 1) : '',
                    qStart: m % 3 === 0, qAlt: Math.floor(m / 3) % 2 === 1, month: m, today: false, weekend: false });
            }
        } else {
            var libur = liburDates();
            for (var d = R.from.clone(); d.isSameOrBefore(R.to); d.add(1, 'day')) {
                var ds = d.format('YYYY-MM-DD');
                ticks.push({ left: pct(d), width: 100 / N, label: state.mode === 'week' ? d.date() + ' ' + W.BULAN[d.month()] : String(d.date()), sub: state.mode === 'week' ? W.HARI[d.day()] : HARI_SINGKAT[d.day()], qStart: d.day() === 1,
                    weekend: d.day() === 0 || d.day() === 6, today: d.isSame(today, 'day'), date: ds,
                    red: d.day() === 0 || !!libur[ds], liburName: libur[ds] || '' });
            }
        }
        var todayIn = today.isSameOrAfter(R.from) && today.isSameOrBefore(R.to);
        var todayLeft = todayIn ? (pct(today) + 50 / N) : null;

        var head = '<div class="rt-row rt-head"><div class="rt-label">' + (state.mode === 'year' ? 'Baris' : state.mode === 'week' ? 'Minggu ke-' + R.from.isoWeek() : esc(W.BULAN_PANJANG[state.month])) + '</div><div class="rt-track">'
            + ticks.map(function (tk) {
                var cls = 'rt-tick' + (tk.qStart ? ' q-start' : '') + (state.mode !== 'year' ? ' is-day' : '') + (tk.weekend ? ' is-weekend' : '')
                    + (tk.today ? ' is-today' : '') + (tk.red ? ' is-red' : '');
                var style = 'left:' + tk.left + '%;width:' + tk.width + '%';
                var inner = '<b>' + esc(tk.label) + '</b><small>' + (tk.sub ? esc(tk.sub) : '&nbsp;') + '</small>';
                return state.mode === 'year'
                    ? '<button type="button" class="' + cls + '" style="' + style + '" data-month="' + tk.month + '" title="Lihat ' + esc(W.BULAN_PANJANG[tk.month]) + ' per hari">' + inner + '</button>'
                    : '<button type="button" class="' + cls + '" style="' + style + '" data-date="' + tk.date + '" title="' + esc(fmt(tk.date) + (tk.liburName ? ' · ' + tk.liburName : '')) + '">' + inner + '</button>';
            }).join('')
            + (todayIn ? '<span class="rt-today-badge" style="left:' + todayLeft + '%">Hari ini</span>' : '')
            + '<div class="rt-hover"></div><span class="rt-hover-label"></span>'
            + '</div></div>';

        var bg = ticks.map(function (tk) {
            return '<div class="rt-bg' + (tk.qStart ? ' q-start' : '') + (tk.qAlt ? ' q-alt' : '') + (tk.weekend ? ' is-weekend' : '') + '" style="left:' + tk.left + '%;width:' + tk.width + '%"></div>';
        }).join('') + (todayIn ? '<div class="rt-today" style="left:' + todayLeft + '%"></div>' : '') + '<div class="rt-hover"></div>';

        // musim hatched behind every other row, so it shows which promo / event falls in which season
        var shade = '';
        if (state.musimShade && !state.hidden.musim) {
            shade = visibleItems().filter(function (it) {
                return it.lane === 'musim' && moment(it.end).isSameOrAfter(R.from) && moment(it.start).isSameOrBefore(R.to);
            }).map(function (it) {
                var s = moment.max(moment(it.start), R.from), e = moment.min(moment(it.end), R.to);
                return '<div class="rt-season" style="left:' + pct(s) + '%;width:' + ((e.diff(s, 'days') + 1) / N * 100) + '%;' + seasonStyle(it, false) + '"></div>';
            }).join('');
        }

        var lanes = LANES.filter(function (l) { return !state.hidden[l.key]; });
        var body = lanes.map(function (l) {
            // tint laid over the opaque surface, because the label column is sticky
            var tint = hexA(l.color, .14);
            // header band across the whole row: which kind of items follow
            return '<div class="rt-lanehead"><span class="rt-lanehead-in"><i class="' + l.icon + '" aria-hidden="true"></i>' + esc(l.name)
                + ' <span class="rt-lanehead-n" data-count="' + l.key + '"></span></span></div>'
                + '<div class="rt-row"><div class="rt-label" style="background-image:linear-gradient(' + tint + ',' + tint + ')">'
                + '<div class="rt-label-sub" data-sub="' + l.key + '">' + esc(l.sub) + '</div>'
                + (l.key === 'hari' && state.mode === 'year'
                    ? '<button type="button" class="btn btn-link btn-sm p-0 rt-hari-toggle" style="font-size:.75rem">' + (state.hariAll ? 'Ringkas' : 'Tampilkan semua nama') + '</button>' : '')
                + (l.key === 'musim'
                    ? '<button type="button" class="btn btn-link btn-sm p-0 rt-shade-toggle" style="font-size:.75rem">' + (state.musimShade ? 'Matikan arsiran' : 'Arsir semua musim') + '</button>' : '')
                + '</div>'
                + '<div class="rt-track rt-pick" data-lane="' + l.key + '">' + bg + (l.key === 'musim' ? '' : shade) + '</div></div>';
        }).join('');
        $('#rtTimeline').html(head + (body || '<div class="wf-empty">Semua baris disembunyikan.</div>'));

        var TW = $('#rtTimeline .rt-track[data-lane]').first().width() || 0;
        if (!TW) return;
        var items = visibleItems();
        lanes.forEach(function (l) {
            var $track = $('#rtTimeline .rt-track[data-lane="' + l.key + '"]');
            if (l.key === 'konten') { placeKonten($track, ticks, R, TW); return; }
            var list = items.filter(function (it) {
                return it.lane === l.key && moment(it.end).isSameOrAfter(R.from) && moment(it.start).isSameOrBefore(R.to);
            });
            $('#rtTimeline [data-count="' + l.key + '"]').text(list.length ? '· ' + list.length + ' item' : '· belum ada');
            // compact year view: only libur nasional keep their name; the other hari penting are small coloured blocks
            // (name on hover) packed in their own rows on top, so the named ones below stay readable
            function isBare(it) { return l.key === 'hari' && state.mode === 'year' && !state.hariAll && KAT_UTAMA.indexOf(it.sub) === -1; }
            var BARE_H = 22, ROW_H = 30;
            var bareRows = [], rowsEnd = [], html = '';
            list.filter(isBare).concat(list.filter(function (it) { return !isBare(it); })).forEach(function (it) {
                var s = moment.max(moment(it.start), R.from), e = moment.min(moment(it.end), R.to);
                var left = pct(s) / 100 * TW, right = (pct(e) + 100 / N) / 100 * TW, w = right - left;
                var bare = isBare(it);
                var code = it.brand ? (BRAND_CODE[it.brand] || brandCode(it.brand)) : '';
                var tag = programTag(it);
                var lw = bare ? 0 : textWidth(it.title) + (code ? 21 : 0) + (tag ? textWidth(tag) + 14 : 0);
                var single = it.start === it.end;
                var kind, boxL = left, boxW = w, occS, occE;
                if (bare) {
                    kind = 'sq'; boxW = Math.max(w, 6); occS = left; occE = left + boxW;
                } else if (w >= lw + 16) {
                    kind = 'in'; occS = left; occE = right;
                } else if (single) {
                    // one day: a tag sized to its name, starting on that day (ending on it near the right edge)
                    kind = 'in'; boxW = lw + 16;
                    if (left + boxW > TW) boxL = right - boxW;
                    occS = boxL; occE = boxL + boxW;
                } else {
                    kind = 'out'; occS = left; occE = right + 6 + lw;
                    if (occE > TW) { kind = 'out-left'; occS = left - 6 - lw; occE = right; }
                }
                var rowsOf = bare ? bareRows : rowsEnd, row = 0;
                while (row < rowsOf.length && rowsOf[row] + (bare ? 1 : 6) > occS) row++;
                // small blocks: at most 2 rows, the rest may touch (the name is in the tooltip anyway)
                if (bare && row > 1) row = rowsOf[0] <= rowsOf[1] ? 0 : 1;
                rowsOf[row] = occE;
                var top = 8 + (bare ? row * BARE_H : bareRows.length * BARE_H + row * ROW_H);
                var lbl = bare ? '' : '<span class="rt-lbl">' + (code ? brandMark(it.brand) : '') + esc(it.title) + (tag ? '<span class="rt-code rt-status">' + esc(tag) + '</span>' : '') + '</span>';
                var tip = it.title + ' · ' + fmtRange(it.start, it.end) + (it.brand ? ' · ' + it.brand : '');
                var cls = 'rt-item rt-bar' + (it.lane === 'program' && ['draft', 'diajukan', 'ditolak'].indexOf(it.status) !== -1 ? ' rt-tentative' : '') + (kind === 'sq' ? ' rt-sq' : '') + (kind === 'out' ? ' rt-out' : '') + (kind === 'out-left' ? ' rt-out-left' : '')
                    + (moment(it.start).isBefore(R.from) ? ' cut-l' : '') + (moment(it.end).isAfter(R.to) || it.open_end ? ' cut-r' : '');
                var fill = kind === 'sq' ? 'background:' + esc(colorOf(it)) + ';border-color:' + esc(colorOf(it))
                    : 'background:' + hexA(colorOf(it), .2) + ';border-color:' + hexA(colorOf(it), .45);
                html += '<button type="button" class="' + cls + '" style="left:' + boxL + 'px;width:' + Math.max(boxW - 2, 4) + 'px;top:' + top + 'px;' + fill + '"'
                    + ' data-key="' + esc(it.key) + '" title="' + esc(tip) + '"' + (bare ? ' aria-label="' + esc(tip) + '"' : '') + '>' + lbl + '</button>';
            });
            var h = bareRows.length * BARE_H + rowsEnd.length * ROW_H;
            $track.css('height', (Math.max(h, ROW_H) + 12) + 'px').append(html || '<span class="rt-empty-lane">Belum ada</span>');
        });
    }

    function placeKonten($track, ticks, R, TW) {
        var counts = ticks.map(function () { return { n: 0, p: 0 }; });
        var N = R.to.diff(R.from, 'days') + 1;
        (data.konten || []).forEach(function (c) {
            if (state.brand && c.b.length && c.b.indexOf(state.brand) === -1) return;
            var d = moment(c.d);
            if (d.isBefore(R.from) || d.isAfter(R.to)) return;
            var i = state.mode === 'year' ? d.month() : d.diff(R.from, 'days');
            counts[i].n++; counts[i].p += c.p;
        });
        var max = Math.max.apply(null, counts.map(function (c) { return c.n; }).concat([1]));
        var total = counts.reduce(function (s, c) { return s + c.n; }, 0);
        $('#rtTimeline [data-count="konten"]').text('· ' + total + ' terbit' + (state.brand ? ' · ' + state.brand : ''));
        var html = ticks.map(function (tk, i) {
            var c = counts[i];
            // the period of the cell: a month in the year view, a day otherwise (opens the content list)
            var s = state.mode === 'year' ? moment([state.year, tk.month, 1]) : moment(tk.date);
            var e = state.mode === 'year' ? s.clone().endOf('month') : s.clone();
            var period = ' data-start="' + s.format('YYYY-MM-DD') + '" data-end="' + e.format('YYYY-MM-DD') + '"';
            if (!c.n) return state.mode === 'year'
                ? '<button type="button" class="rt-kcell"' + period + ' style="left:' + tk.left + '%;width:calc(' + tk.width + '% - 4px)"><small class="wf-muted">kosong</small></button>' : '';
            var bgc = 'rgba(100,116,139,' + (0.1 + 0.35 * c.n / max).toFixed(2) + ')';
            var inner = state.mode === 'year' ? '<b>' + c.n + '</b><small>terbit</small>' : '<b>' + c.n + '</b>';
            return '<button type="button" class="rt-kcell"' + period + ' style="left:' + tk.left + '%;width:calc(' + tk.width + '% - 4px);background:' + bgc + '" title="' + c.n + ' konten terbit — klik untuk melihat daftar & engagement">' + inner + '</button>';
        }).join('');
        $track.css('height', '52px').append(html);
    }

    // ---------- Konten row: click a cell → the content of that month / day with its engagement
    var kontenRows = [], kontenSort = { key: 'tanggal', dir: 1 };
    function nf(v) { return v === null || v === undefined ? '–' : Number(v).toLocaleString('id-ID'); }
    function openKonten(start, end) {
        var s = moment(start), e = moment(end);
        $('#rtKontenTitle').text('Konten terbit · ' + (start === end ? W.dayTitle(s) : W.BULAN_PANJANG[s.month()] + ' ' + s.year()) + (state.brand ? ' · ' + state.brand : ''));
        $('#rtKontenNew').attr('href', ROUTES.contentPlan + '?' + $.param({ new: 1, tanggal: start }));
        $('#rtKontenBody').html('<div class="wf-empty">Memuat…</div>');
        $('#rtKonten').modal('show');
        $.getJSON(ROUTES.konten, { start: start, end: end, brand: state.brand || '' }).done(function (r) {
            kontenRows = r.data || [];
            var t = r.total;
            var sum = '<div class="rt-ksum">'
                + '<div><b>' + nf(t.konten) + '</b><small>konten terbit</small></div>'
                + '<div><b>' + nf(t.dengan_insight) + '</b><small>punya data insight</small></div>'
                + '<div><b>' + nf(t.views) + '</b><small>views</small></div>'
                + '<div><b>' + nf(t.reach) + '</b><small>reach</small></div>'
                + '<div><b>' + nf(t.interaksi) + '</b><small>interaksi</small></div>'
                + '<div><b>' + (t.er === null ? '–' : t.er.toLocaleString('id-ID') + '%') + '</b><small>ER rata-rata</small></div>'
                + '</div>'
                + (t.belum_insight ? '<div class="wf-muted small mb-2">' + t.belum_insight + ' konten belum punya data insight (belum ada link IG atau insight belum diperbarui).</div>' : '');
            $('#rtKontenBody').html(kontenRows.length ? sum + '<div class="rt-kwrap" id="rtKontenTable"></div>'
                : '<div class="wf-empty">Belum ada konten di periode ini' + (state.brand ? ' untuk ' + esc(state.brand) : '') + '.</div>');
            renderKontenTable();
        }).fail(function (xhr) { $('#rtKontenBody').html('<div class="wf-empty">' + esc(W.errorMessage(xhr, 'Gagal memuat konten.')) + '</div>'); });
    }
    var PLATFORM_ICON = {
        Instagram: ['fab fa-instagram', '#E4405F'], TikTok: ['fab fa-tiktok', 'currentColor'], Facebook: ['fab fa-facebook', '#1877F2'],
        YouTube: ['fab fa-youtube', '#FF0000'], Website: ['fas fa-globe', '#64748b'], Other: ['fas fa-share-alt', '#64748b']
    };
    // the app's Font Awesome (5.13.0) has no TikTok glyph yet: drawn as a small SVG instead
    var TIKTOK_SVG = '<svg class="rt-plat" viewBox="0 0 448 512" width="14" height="16" fill="currentColor" role="img" aria-label="TikTok"><title>TikTok</title>'
        + '<path d="M448 209.9a210.1 210.1 0 0 1-122.8-39.3v178.8A162.6 162.6 0 1 1 185 188.3v89.9a74.6 74.6 0 1 0 52.2 71.2V0h88a121.2 121.2 0 0 0 1.9 22.2A122.2 122.2 0 0 0 381 102.4a121.4 121.4 0 0 0 67 20.1z"/></svg>';
    function platformIcons(list) {
        return (list || []).map(function (p) {
            if (p === 'TikTok') return TIKTOK_SVG;
            var ic = PLATFORM_ICON[p] || PLATFORM_ICON.Other;
            return '<i class="' + ic[0] + ' rt-plat" style="color:' + ic[1] + '" title="' + esc(p) + '" aria-label="' + esc(p) + '"></i>';
        }).join('');
    }
    var KOL = [
        ['tanggal', 'Tanggal'], ['judul', 'Konten'], ['status', 'Status / platform'],
        ['views', 'Views', 1], ['reach', 'Reach', 1], ['likes', 'Like', 1], ['comments', 'Komentar', 1],
        ['saves', 'Simpan', 1], ['shares', 'Share', 1], ['er', 'ER', 1]
    ];
    function kontenVal(r, k) {
        if (k === 'tanggal' || k === 'judul' || k === 'status') return r[k] || '';
        return r.insight ? r.insight[k] : null;
    }
    function renderKontenTable() {
        if (!kontenRows.length) return;
        var k = kontenSort.key, dir = kontenSort.dir;
        var rows = kontenRows.slice().sort(function (a, b) {
            var x = kontenVal(a, k), y = kontenVal(b, k);
            if (x === null) return 1; if (y === null) return -1;   // no insight last, whatever the order
            return (x > y ? 1 : x < y ? -1 : 0) * dir;
        });
        var head = '<tr>' + KOL.map(function (c) {
            var arrow = k === c[0] ? (dir > 0 ? ' ▲' : ' ▼') : '';
            return '<th class="' + (c[2] ? 'num' : '') + '" data-sort="' + c[0] + '" scope="col" aria-sort="' + (k === c[0] ? (dir > 0 ? 'ascending' : 'descending') : 'none') + '">' + c[1] + arrow + '</th>';
        }).join('') + '<th></th></tr>';
        var body = rows.map(function (r) {
            var i = r.insight, d = moment(r.tanggal);
            var marks = (r.brand || []).map(function (b) { return brandMark(b); }).join(' ');
            var meta = (r.jenis || []).join(' · ') + (r.pilar ? ' · ' + r.pilar : '') + (r.pic ? ' · PIC ' + r.pic : '');
            return '<tr>'
                + '<td style="white-space:nowrap">' + d.date() + ' ' + W.BULAN[d.month()] + ' <span class="wf-muted">' + d.format('HH:mm') + '</span></td>'
                + '<td><div class="rt-kt-title">' + marks + ' <a href="' + esc(r.url) + '">' + esc(r.judul) + '</a></div><div class="wf-meta">' + esc(meta) + '</div></td>'
                + '<td style="white-space:nowrap"><span class="wf-pill st-green">' + esc(r.status_label) + '</span> ' + platformIcons(r.platform) + '</td>'
                + ['views', 'reach', 'likes', 'comments', 'saves', 'shares'].map(function (m) { return '<td class="num">' + (i ? nf(i[m]) : '<span class="wf-muted">–</span>') + '</td>'; }).join('')
                + '<td class="num">' + (i && i.er !== null ? '<b>' + i.er.toLocaleString('id-ID') + '%</b>' : '<span class="wf-muted">–</span>') + '</td>'
                + '<td>' + (r.link && /^https?:\/\//.test(r.link) ? '<a href="' + esc(r.link) + '" target="_blank" rel="noopener" title="Buka postingan" aria-label="Buka postingan"><i class="fas fa-external-link-alt"></i></a>' : '') + '</td>'
                + '</tr>';
        }).join('');
        $('#rtKontenTable').html('<table class="rt-ktable"><thead>' + head + '</thead><tbody>' + body + '</tbody></table>');
    }
    $('#rtKontenBody').on('click', 'th[data-sort]', function () {
        var key = $(this).data('sort');
        kontenSort = { key: key, dir: kontenSort.key === key ? -kontenSort.dir : (['tanggal', 'judul', 'status'].indexOf(key) === -1 ? -1 : 1) };
        renderKontenTable();
    });
    $('#rtTimeline').on('click', '.rt-kcell', function (e) {
        e.stopPropagation();
        openKonten(String($(this).data('start')), String($(this).data('end')));
    });

    $('#rtTimeline').on('click', '.rt-hari-toggle', function () { state.hariAll = !state.hariAll; saveState(); renderTimeline(); });
    $('#rtTimeline').on('click', '.rt-shade-toggle', function () { state.musimShade = !state.musimShade; saveState(); renderTimeline(); });
    // pointing at a musim hatches its range across every row (the seasons overlap too much to hatch them all by default)
    $('#rtTimeline').on('mouseenter', '.rt-track[data-lane="musim"] .rt-item', function () { showSeasonBand(byKey[$(this).data('key')], false); });
    function showSeasonBand(it, withMusimRow) {
        if (!it) return;
        $('#rtTimeline .rt-season.is-hover').remove();
        var R = range(), N = R.to.diff(R.from, 'days') + 1;
        var s = moment.max(moment(it.start), R.from), e = moment.min(moment(it.end), R.to);
        var css = 'left:' + (s.diff(R.from, 'days') / N * 100) + '%;width:' + ((e.diff(s, 'days') + 1) / N * 100) + '%';
        if (e.isBefore(s)) return; // not in view
        $('#rtTimeline .rt-track[data-lane]' + (withMusimRow ? '' : ':not([data-lane="musim"])')).append('<div class="rt-season is-hover" style="' + css + ';' + seasonStyle(it, true) + '"></div>');
    }
    $('#rtTimeline').on('mouseleave', '.rt-track[data-lane="musim"] .rt-item', function () { $('#rtTimeline .rt-season.is-hover').remove(); });
    $('#rtTimeline').on('click', 'button.rt-tick[data-month]', function () { state.mode = 'month'; state.month = +$(this).data('month'); saveState(); refresh(); });
    $('#rtTimeline').on('click', 'button.rt-tick[data-date]', function (e) { e.stopPropagation(); openDayMenu(String($(this).data('date')), e); });
    $('#rtTimeline').on('click', '.rt-item', function (e) { e.stopPropagation(); openDetail(byKey[$(this).data('key')]); });
    $('#rtTimeline').on('click', '.rt-pick', function (e) {
        if ($(e.target).closest('.rt-item, .rt-hari-toggle, .rt-shade-toggle').length) return;
        e.stopPropagation();
        openLaneMenu(String($(this).data('lane')), cellAt(this, e.pageX), e);
    });

    // ---------- hover: the column under the cursor is blocked as a whole — a month in the year view, a day otherwise
    function dateAt(track, pageX) {
        var R = range(), N = R.to.diff(R.from, 'days') + 1;
        var idx = Math.floor((pageX - $(track).offset().left) / $(track).width() * N);
        return R.from.clone().add(Math.min(Math.max(idx, 0), N - 1), 'days').format('YYYY-MM-DD');
    }
    /** The column at the cursor: {start, end, date (used to add: today when it is in that month), title}. */
    function cellAt(track, pageX) {
        var d = moment(dateAt(track, pageX));
        if (state.mode === 'year') {
            var s = d.clone().startOf('month');
            return { start: s, end: d.clone().endOf('month').startOf('day'), date: today.isSame(s, 'month') ? today.clone() : s, title: W.BULAN_PANJANG[s.month()] + ' ' + s.year() };
        }
        return { start: d, end: d.clone(), date: d.clone(), title: W.dayTitle(d) };
    }
    var hoverKey = '';
    $('#rtTimeline').on('mousemove', '.rt-track', function (e) {
        var c = cellAt(this, e.pageX), lane = $(this).data('lane') || '';
        var key = c.start.format('YYYY-MM-DD') + '|' + lane;
        if (key === hoverKey) return;  // still in the same block: nothing moves
        hoverKey = key;
        var R = range(), N = R.to.diff(R.from, 'days') + 1;
        var left = c.start.diff(R.from, 'days') / N * 100, width = (c.end.diff(c.start, 'days') + 1) / N * 100;
        $('#rtTimeline .rt-hover').css({ left: left + '%', width: width + '%' }).removeClass('is-cell').removeAttr('data-hint').show();
        // the row under the cursor: its cell stands out, with what a click there adds
        if (lane) {
            var a = laneAdd(String(lane), c.date.format('YYYY-MM-DD'));
            // what the block is (the month in the year view, else the date) + what a click there adds
            var when = state.mode === 'year' ? W.BULAN[c.start.month()] + ' ' + c.start.year() : c.start.date() + ' ' + W.BULAN[c.start.month()];
            $(this).children('.rt-hover').addClass('is-cell').attr('data-hint', (a ? '+ ' + a[2].replace(/^(Tambah|Buat) /, '') + ' · ' : '') + when);
        }
    });
    $('#rtTimeline').on('mouseleave', function () { hoverKey = ''; $('#rtTimeline .rt-hover, #rtTimeline .rt-hover-label').hide(); });

    // ---------- day menu: what is on that date + add buttons (each only for the roles that may do it)
    var $menu = $('<div class="rt-menu" role="dialog" aria-label="Tanggal" style="display:none"></div>').appendTo('body');
    function menuBtn(cls, icon, color, text, href) {
        var inner = '<i class="' + icon + '" style="background:' + hexA(color, .16) + ';color:' + color + '"></i>' + esc(text);
        return href ? '<a class="rt-menu-btn" href="' + esc(href) + '">' + inner + '</a>' : '<button type="button" class="rt-menu-btn ' + cls + '">' + inner + '</button>';
    }
    /** The add action of each row: [button class, icon, label, link] — null when this user may not add there. */
    function laneAdd(lane, date) {
        var q = $.param({ new: 1, tanggal: date });
        switch (lane) {
            case 'musim': return CAN_MANAGE ? ['rt-add-musim', 'fas fa-cloud-sun', 'Tambah Musim', null] : null;
            case 'program': return CAN_PROGRAM_ADD ? ['', 'fas fa-bullseye', 'Tambah Program', ROUTES.program + '?' + q] : null;
            case 'hari': return CAN_MANAGE ? ['rt-add-hari', 'fas fa-star', 'Tambah Hari Penting', null] : null;
            case 'promo': return CAN_MKT ? ['', 'fas fa-percent', 'Tambah Promo', ROUTES.promo + '?' + q] : null;
            case 'event': return ['', 'fas fa-flag', 'Tambah Event', ROUTES.events + '?' + q];
            case 'kegiatan': return CAN_MANAGE ? ['rt-add-kegiatan', 'fas fa-hospital', 'Tambah Kegiatan Klinik', null] : null;
            case 'konten': return CAN_MKT ? ['', 'fas fa-image', 'Buat Konten', ROUTES.contentPlan + '?' + $.param({ new: 1, tanggal: date, judul: '' })] : null;
        }
        return null;
    }
    /** Clicked inside one row: only that row's items of the day and its own add action. */
    function openLaneMenu(lane, cell, e) {
        var l = LANE_BY_KEY[lane] || { name: '' };
        var s = cell.start.format('YYYY-MM-DD'), en = cell.end.format('YYYY-MM-DD'), date = cell.date.format('YYYY-MM-DD');
        // what of this row falls in the block (the whole month in the year view, else the day)
        var items = visibleItems().filter(function (it) { return it.lane === lane && it.start <= en && it.end >= s; });
        var html = '<div class="rt-menu-head">' + esc(cell.title) + '<div class="rt-menu-sub px-0 pb-0">' + esc(l.name) + '</div></div>';
        if (items.length) {
            html += items.slice(0, 6).map(function (it) {
                return '<button type="button" class="rt-menu-btn rt-menu-item" data-key="' + esc(it.key) + '"><i class="' + iconOf(it) + '" style="background:' + hexA(colorOf(it), .18) + ';color:' + colorOf(it) + '"></i>'
                    + '<span class="text-truncate">' + esc(it.title) + '</span></button>';
            }).join('') + (items.length > 6 ? '<div class="rt-menu-sub">+' + (items.length - 6) + ' lainnya</div>' : '');
        }
        var a = laneAdd(lane, date);
        if (a) html += (items.length ? '<div class="rt-menu-sep"></div>' : '') + menuBtn(a[0], a[1], NEUTRAL, a[2], a[3]);
        if (!items.length && !a) html += '<div class="rt-menu-sub pb-2">Tidak ada data dan Anda tidak punya akses menambah di baris ini.</div>';
        html += '<div class="rt-menu-sep"></div>' + (state.mode === 'year'
            ? menuBtn('rt-zoom', 'fas fa-search-plus', '#495057', 'Lihat ' + cell.title + ' per hari')
            : menuBtn('rt-all-opts', 'fas fa-ellipsis-h', '#495057', 'Semua opsi tanggal ini'));
        showMenu(html, date, e);
    }

    function openDayMenu(date, e) {
        var m = moment(date), q = $.param({ new: 1, tanggal: date });
        var all = visibleItems().filter(function (it) { return !state.hidden[it.lane] && it.start <= date && it.end >= date; });
        var musim = all.filter(function (it) { return it.lane === 'musim'; });
        var onDay = all.filter(function (it) { return it.lane !== 'musim'; });
        var html = '<div class="rt-menu-head">' + esc(W.dayTitle(m)) + '</div>';
        if (musim.length) {
            html += '<div class="rt-menu-sub">Musim</div>' + musim.map(function (it) {
                return '<button type="button" class="rt-menu-btn rt-menu-item" data-key="' + esc(it.key) + '"><i class="fas fa-cloud-sun" style="background:' + hexA(musimColor(it), .18) + ';color:' + musimColor(it) + '"></i>'
                    + '<span class="text-truncate">' + esc(it.title) + '</span></button>';
            }).join('');
        }
        if (onDay.length) {
            html += '<div class="rt-menu-sub">Di tanggal ini</div>' + onDay.slice(0, 6).map(function (it) {
                return '<button type="button" class="rt-menu-btn rt-menu-item" data-key="' + esc(it.key) + '"><i class="' + iconOf(it) + '" style="background:' + hexA(colorOf(it), .18) + ';color:' + colorOf(it) + '"></i>'
                    + '<span class="text-truncate">' + esc(it.title) + '</span></button>';
            }).join('') + (onDay.length > 6 ? '<div class="rt-menu-sub">+' + (onDay.length - 6) + ' lainnya</div>' : '');
        }
        var add = '';
        if (CAN_MANAGE) {
            add += menuBtn('rt-add-hari', 'fas fa-star', LANE_BY_KEY.hari.color, 'Tambah Hari Penting');
            add += menuBtn('rt-add-kegiatan', 'fas fa-hospital', LANE_BY_KEY.kegiatan.color, 'Tambah Kegiatan Klinik');
            add += menuBtn('rt-add-musim', 'fas fa-cloud-sun', NEUTRAL, 'Tambah Musim');
        }
        if (CAN_PROGRAM_ADD) add += menuBtn('', 'fas fa-bullseye', NEUTRAL, 'Tambah Program', ROUTES.program + '?' + q);
        if (CAN_MKT) add += menuBtn('', 'fas fa-percent', LANE_BY_KEY.promo.color, 'Tambah Promo', ROUTES.promo + '?' + q);
        add += menuBtn('', 'fas fa-flag', LANE_BY_KEY.event.color, 'Tambah Event', ROUTES.events + '?' + q);
        if (CAN_MKT) add += menuBtn('', 'fas fa-image', NEUTRAL, 'Buat Konten', ROUTES.contentPlan + '?' + $.param({ new: 1, tanggal: date, judul: '' }));
        html += '<div class="rt-menu-sep"></div>' + add;
        if (state.mode === 'year') html += '<div class="rt-menu-sep"></div>' + menuBtn('rt-zoom', 'fas fa-search-plus', '#495057', 'Lihat ' + W.BULAN_PANJANG[m.month()] + ' per hari');
        if (state.mode === 'month') html += '<div class="rt-menu-sep"></div>' + menuBtn('rt-zoom-week', 'fas fa-search-plus', '#495057', 'Lihat minggu ini');
        showMenu(html, date, e);
    }
    function showMenu(html, date, e) {
        $menu.html(html).data('date', date).data('ev', { pageX: e.pageX, pageY: e.pageY }).show();
        // keep it inside the window
        var w = $menu.outerWidth(), h = $menu.outerHeight();
        var x = Math.min(e.pageX + 4, $(window).scrollLeft() + $(window).width() - w - 8);
        var y = e.pageY + 8;
        if (y + h > $(window).scrollTop() + $(window).height() - 8) y = Math.max(e.pageY - h - 8, $(window).scrollTop() + 8);
        $menu.css({ left: x, top: y });
    }
    function closeMenu() { $menu.hide(); }
    $(document).on('click', function (e) { if (!$(e.target).closest('.rt-menu').length) closeMenu(); });
    $(document).on('keydown', function (e) { if (e.key === 'Escape') closeMenu(); });
    $(window).on('resize', closeMenu);
    $('.rt-scroll').on('scroll', closeMenu);
    $menu.on('click', '.rt-menu-item', function () { closeMenu(); openDetail(byKey[$(this).data('key')]); });
    $menu.on('click', '.rt-add-hari', function () { closeMenu(); openForm(null, $menu.data('date'), null); });
    $menu.on('click', '.rt-add-kegiatan', function () { closeMenu(); openForm(null, $menu.data('date'), 'Kegiatan Klinik'); });
    $menu.on('click', '.rt-add-musim', function () { closeMenu(); openForm(null, $menu.data('date'), 'Musim'); });
    // from a row's menu to the full menu of that date, at the same spot
    $menu.on('click', '.rt-all-opts', function (e) {
        e.stopPropagation();
        openDayMenu($menu.data('date'), $menu.data('ev'));
    });
    $menu.on('click', '.rt-zoom', function () {
        var m = moment($menu.data('date'));
        closeMenu(); state.mode = 'month'; state.month = m.month(); state.year = m.year(); saveState(); refresh();
    });
    $menu.on('click', '.rt-zoom-week', function () {
        var m = moment($menu.data('date'));
        closeMenu(); setWeek(m); state.mode = 'week'; saveState(); refresh();
    });

    /** Dates covered by a "Libur Nasional" hari penting (red dates, like a printed calendar), with its name. */
    function liburDates() {
        var out = {};
        (data ? data.items : []).forEach(function (it) {
            if (it.lane !== 'hari' || KAT_UTAMA.indexOf(it.sub) === -1) return;
            for (var d = moment(it.start); d.isSameOrBefore(it.end); d.add(1, 'day')) {
                var k = d.format('YYYY-MM-DD');
                out[k] = out[k] ? out[k] + ', ' + it.title : it.title;
            }
        });
        return out;
    }
    var resizeTimer = null;
    $(window).on('resize', function () { clearTimeout(resizeTimer); resizeTimer = setTimeout(function () { if (data) renderTimeline(); }, 150); });

    // ---------- detail
    function openDetail(it) {
        if (!it) return;
        var lane = LANE_BY_KEY[it.lane] || { name: '' };
        $('#rtDetailTitle').text(it.title);
        var rows = [
            ['Jenis', '<span style="background:' + hexA(colorOf(it), .2) + ';padding:1px 8px;border-radius:4px">' + esc(lane.name) + (it.sub ? ' · ' + esc(it.sub) : '') + '</span>'],
            ['Tanggal', esc(fmtRange(it.start, it.end)) + (it.open_end ? ' <small class="wf-muted">(tanpa tanggal selesai)</small>' : '')],
            ['Klinik', esc(it.klinik || it.brand || 'Semua klinik')]
        ];
        if (it.lane === 'program') {
            rows.push(['Status', esc(it.status_label || it.status) + (it.capaian !== null && it.capaian !== undefined ? ' · capaian ' + it.capaian + '%' : '')]);
            if (it.pic) rows.push(['PIC', esc(it.pic)]);
            rows.push(['Anggaran', 'Rp ' + Number(it.anggaran || 0).toLocaleString('id-ID')]);
            (it.targets || []).forEach(function (t) {
                var real = t.realisasi === null || t.realisasi === undefined ? '–' : Number(t.realisasi).toLocaleString('id-ID');
                rows.push([esc(t.nama), real + ' / ' + Number(t.target).toLocaleString('id-ID') + ' ' + esc(t.satuan || '') + (t.persen !== null ? ' (' + t.persen + '%)' : '')]);
            });
        }
        if (it.lane === 'event') {
            if (it.lokasi) rows.push(['Lokasi', esc(it.lokasi)]);
            if (it.target_market) rows.push(['Target', esc(it.target_market)]);
            rows.push(['Proposal', it.ada_proposal ? 'Ada' : '<span class="wf-muted">Belum ada</span>']);
            rows.push(['Laporan', it.ada_laporan ? 'Ada' : '<span class="wf-muted">Belum ada</span>']);
        }
        if (it.hp) {
            rows.push(['Berulang', it.hp.berulang_tahunan ? 'Tiap tahun' : 'Tidak']);
            rows.push(['Pengingat', it.hp.ingatkan_hari > 0 ? 'Sejak H-' + it.hp.ingatkan_hari : 'Hanya hari-H']);
            if (it.hp.created_by) rows.push(['Dibuat oleh', esc(it.hp.created_by)]);
        }
        $('#rtDetailBody').html('<table class="table table-sm table-borderless mb-2">' + rows.map(function (r) {
            return '<tr><td class="wf-muted" style="width:110px">' + r[0] + '</td><td>' + r[1] + '</td></tr>';
        }).join('') + '</table>'
            + (it.description ? '<div class="wf-muted small mb-1">Keterangan</div><div class="rt-desc">' + esc(it.description) + '</div>' : ''));

        var act = '';
        if (it.hp && CAN_MANAGE) {
            act += '<button type="button" class="btn btn-outline-danger mr-auto" id="rtDelete"><i class="fas fa-trash mr-1"></i>Hapus</button>'
                + '<button type="button" class="btn btn-outline-secondary" id="rtEdit"><i class="fas fa-pen mr-1"></i>Edit</button>';
            if (it.lane === 'hari' && CAN_MKT) {
                act += '<a class="btn btn-outline-primary" href="' + esc(ROUTES.contentPlan + '?' + $.param({ new: 1, tanggal: it.start, judul: it.title })) + '"><i class="fas fa-calendar-plus mr-1"></i>Buat Konten</a>';
            }
        }
        if (it.url) act += '<a class="btn btn-primary" href="' + esc(it.url) + '">Buka ' + esc(lane.name) + ' <i class="fas fa-arrow-right ml-1"></i></a>';
        if (!act) act = '<button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>';
        $('#rtDetailActions').html(act).data('it', it);
        $('#rtDetail').modal('show');
    }

    refresh();

    // ---------- tambah / edit (Hari Penting endpoints)
    function openForm() {}
    if (!CAN_MANAGE) return;

    var $form = $('#rtFormEl');
    openForm = function (p, date, kategori) {
        $form[0].reset();
        $form.find('[name=id]').val(p ? p.id : '');
        var kat = p ? p.kategori : kategori;
        var isKlinik = KAT_KLINIK.indexOf(kat) !== -1;
        $('#rtFormTitle').text((p ? 'Edit ' : 'Tambah ') + (isKlinik ? 'Kegiatan Klinik' : kat === 'Musim' ? 'Musim' : 'Hari Penting'));
        $form.find('[name=kategori]').each(function () { this.checked = this.value === kat; });
        if (p) {
            $form.find('[name=title]').val(p.title);
            $form.find('[name=brand]').val(p.brand || '');
            $form.find('[name=start_date]').val(p.start_date);
            $form.find('[name=end_date]').val(p.end_date || '');
            $form.find('[name=ingatkan_hari]').val(p.ingatkan_hari);
            $('#rtBerulang').prop('checked', !!p.berulang_tahunan);
            $form.find('[name=description]').val(p.description || '');
        } else {
            if (date) $form.find('[name=start_date]').val(date);
            if (state.brand) $form.find('[name=brand]').val(state.brand);
            $form.find('[name=ingatkan_hari]').val(isKlinik ? 3 : kat === 'Musim' ? 30 : 7);
        }
        $('#rtForm').modal('show');
    };
    $('#rtAddKegiatan').on('click', function () { openForm(null, null, 'Kegiatan Klinik'); });
    $('#rtAddHari').on('click', function () { openForm(null, null, null); });

    $form.on('submit', function (e) {
        e.preventDefault();
        var id = $form.find('[name=id]').val();
        var payload = $form.serializeArray().filter(function (f) { return f.name !== 'id'; });
        if (!$('#rtBerulang').is(':checked')) payload.push({ name: 'berulang_tahunan', value: 0 });
        if (id) payload.push({ name: '_method', value: 'PUT' });
        $('#rtSave').prop('disabled', true);
        $.post(id ? ROUTES.hpBase + '/' + id : ROUTES.hpStore, $.param(payload))
            .done(function () {
                $('#rtForm').modal('hide');
                W.toast(id ? 'Perubahan disimpan' : 'Ditambahkan ke kalender');
                refresh(true);
            })
            .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menyimpan'), 'error'); })
            .always(function () { $('#rtSave').prop('disabled', false); });
    });

    $('#rtDetailActions').on('click', '#rtEdit', function () {
        var it = $('#rtDetailActions').data('it');
        $('#rtDetail').modal('hide');
        openForm(it.hp);
    });
    $('#rtDetailActions').on('click', '#rtDelete', function () {
        var it = $('#rtDetailActions').data('it');
        Swal.fire({
            title: 'Hapus dari kalender?',
            html: '<b>' + esc(it.title) + '</b>' + (it.hp.berulang_tahunan ? '<br><small>Berulang tiap tahun: semua tahun ikut terhapus.</small>' : ''),
            icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal',
            confirmButtonColor: '#dc3545', reverseButtons: true
        }).then(function (r) {
            if (!(r.isConfirmed || r.value)) return; // SweetAlert2 v9 (marketing layout) has no isConfirmed
            $.ajax({ url: ROUTES.hpBase + '/' + it.hp.id, type: 'DELETE' })
                .done(function () { $('#rtDetail').modal('hide'); W.toast('Dihapus'); refresh(true); })
                .fail(function (xhr) { Swal.fire('Gagal', W.errorMessage(xhr, 'Gagal menghapus'), 'error'); });
        });
    });
});
</script>
@endpush
