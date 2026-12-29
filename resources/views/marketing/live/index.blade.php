@extends('layouts.marketing.app')
@section('title', 'Live')
@section('navbar')
@include('layouts.marketing.navbar')
@endsection

@push('styles')
@include('marketing.partials.workflow_styles')
<style>
@include('marketing.program.partials.styles')
#lvKpi { grid-template-columns: repeat(6, minmax(0, 1fr)); margin: 0 0 12px; }
#lvKpi .up { color: var(--st-green-fg); } #lvKpi .down { color: var(--wf-danger); }
@media (max-width: 1399.98px) { #lvKpi { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 575.98px) { #lvKpi { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
#lvBulan { min-width: 130px; }
.lv-rekap h6 { font-size: 14px; font-weight: 700; margin-bottom: 4px; }
.lv-rekap .pk-dt td:first-child { white-space: nowrap; }
.lv-rekap .pk-dt th, .lv-rekap .pk-dt td { padding-left: 6px !important; padding-right: 6px !important; }
.lv-rekap .pk-dt tbody td { padding-top: 8px !important; padding-bottom: 8px !important; }

/* analytics */
#lvTabs { margin: 0 0 14px; }
.lv-muat { opacity: .5; }
.lv-an h6 { font-size: 14px; font-weight: 700; margin-bottom: 2px; }
.lv-an .lv-an-ket { font-size: 12px; color: var(--wf-muted); margin-bottom: 8px; }
.lv-an .card { height: calc(100% - 1rem); margin-bottom: 1rem; }
.lv-an .pk-dt th, .lv-an .pk-dt td { padding-left: 6px !important; padding-right: 6px !important; }
.lv-an .pk-dt tbody td { padding-top: 7px !important; padding-bottom: 7px !important; }
.lv-an .pk-dt td small { white-space: normal; }
.lv-an .lv-bln td small { white-space: nowrap; }
.lv-an .up { color: var(--st-green-fg); } .lv-an .down { color: var(--wf-danger); }
@media (min-width: 768px) { .pl-filterbar #lvRentang { flex: 0 0 140px; width: 140px; min-width: 0; } .pl-filterbar #lvRentang:not(.d-none) ~ .lv-filter { flex: 0 1 150px; width: 150px; min-width: 0; } }
.lv-rank small .lv-ic { width: 13px; height: 13px; vertical-align: -2px; color: var(--wf-text); } .lv-rank small .lv-ic.is-Shopee { color: #EE4D2D; } .lv-rank small .lv-ic.is-Instagram { color: #E4405F; }
.lv-rank .lv-no { width: 26px; color: var(--wf-muted); font-variant-numeric: tabular-nums; }
.lv-rank .lv-col-bar { width: 24%; min-width: 70px; }
.lv-bar { display: block; height: 8px; min-width: 2px; border-radius: 0 4px 4px 0; background: var(--wf-accent); }
.lv-pilih { background: none; border: 0; padding: 0; color: inherit; font: inherit; font-weight: 600; text-align: left; }
.lv-pilih:hover, .lv-pilih:focus-visible { color: var(--wf-accent); text-decoration: underline; }
.lv-heat { width: 100%; border-collapse: separate; border-spacing: 2px; table-layout: fixed; font-size: 13px; }
.lv-heat th { font-size: 12px; font-weight: 600; color: var(--wf-muted); padding: 4px 6px; text-align: center; } .lv-heat th small { display: block; font-weight: 400; }
.lv-heat tbody th { text-align: left; }
.lv-heat th:first-child { width: 62px; }
.lv-heat td { height: 40px; padding: 2px 4px; text-align: center; border-radius: 3px; background: var(--wf-surface-2); color: var(--wf-text); line-height: 1.25; font-variant-numeric: tabular-nums; }
.lv-heat td small { display: block; font-size: 11px; color: inherit; opacity: .8; }
@media (max-width: 575.98px) { .lv-rank .lv-col-bar { display: none; } .lv-heat { font-size: 12px; } }

/* form: compact; the figures keep the names and the order of TikTok's own report, so they are copied from left to right */
#lvForm label { text-transform: none; letter-spacing: 0; font-size: 12px; font-weight: 500; margin-bottom: 3px; }
#lvForm .form-group { margin-bottom: 10px; }
#lvForm .form-control { height: 32px; padding: 4px 10px; font-size: 13px; }
#lvForm textarea.form-control { min-height: 32px; }
#lvForm .input-group-text { font-size: 12px; padding: 0 8px; }
#lvForm .select2-selection--single { height: 32px; border-color: var(--wf-border); }
#lvForm .select2-selection--single .select2-selection__rendered { line-height: 30px; padding-left: 10px; font-size: 13px; }
#lvForm .select2-selection--single .select2-selection__arrow { height: 30px; }
#lvForm .is-invalid + .select2-container .select2-selection--single { border-color: var(--wf-danger); }
#lvForm .pk-unit-pick { gap: 6px; }
#lvForm .pk-unit-opt { height: 34px; padding: 0 10px 0 5px; gap: 6px; font-size: 13px; }
#lvForm .pk-unit-opt .pk-logo { width: 24px; height: 24px; }
.lv-err { color: var(--wf-danger); font-size: 12px; margin-top: 2px; }
.lv-plat { border: 1px solid var(--wf-border); border-radius: 4px; padding: 10px 12px; margin-bottom: 10px; }
.lv-kepala { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 6px 14px; margin-bottom: 8px; }
.lv-kepala h6 { font-size: 14px; line-height: 34px; font-weight: 700; margin: 0; white-space: nowrap; }
.lv-isi { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px 12px; }
.lv-f { min-width: 0; }
#lvForm .lv-f label { display: block; line-height: 1.3; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
#lvForm .form-control.lv-terisi { border-color: var(--wf-accent) !important; background-color: rgba(23,97,253,.08) !important; }
.lv-otomatis { display: flex; flex-wrap: wrap; gap: 2px 18px; margin-top: 8px; font-size: 12px; color: var(--wf-muted); }
.lv-otomatis output { display: inline; padding: 0; color: var(--wf-text); font-weight: 700; font-variant-numeric: tabular-nums; }
@media (max-width: 1199.98px) { .lv-isi { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 767.98px) { .lv-isi { grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: end; } #lvForm .lv-f label { white-space: normal; } }

/* platform logos */
.lv-ic { width: 18px; height: 18px; flex: none; fill: currentColor; vertical-align: -4px; }
.lv-ic.is-Shopee { color: #EE4D2D; } .lv-ic.is-Instagram { color: #E4405F; }
.lv-pf { white-space: nowrap; } .lv-pf .lv-ic { width: 15px; height: 15px; vertical-align: -3px; margin-right: 6px; }
.lv-kepala .lv-ic, .lv-det-head .lv-ic { margin-right: 6px; }
/* tayang di: one logo button per platform, more than one can be on */
#lvForm .lv-pf-opt { position: relative; margin: 0; padding: 0 10px 0 8px; font-weight: 400; }
.lv-pf-opt:focus-within { outline: 2px solid var(--wf-accent); outline-offset: 2px; }
.lv-pf-opt .fa-check { display: none; color: var(--wf-accent); font-size: 11px; }
.lv-pf-opt.is-on .fa-check { display: inline-block; }
/* screenshot laporan: one line beside the heading, a drop area or the chosen picture */
.lv-shot { position: relative; flex: 1 1 380px; min-width: 0; }
#lvForm .lv-drop { display: flex; align-items: center; gap: 8px; min-height: 34px; margin: 0; padding: 4px 10px; border: 1px dashed var(--wf-border); border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 400; }
.lv-drop:hover, .lv-drop.is-over, input:focus-visible + .lv-drop { border-color: var(--wf-accent) !important; }
.lv-drop.is-over { background: rgba(23,97,253,.08); }
.lv-drop > i { font-size: 15px; color: var(--wf-muted); }
.lv-drop b { color: var(--wf-accent); font-weight: 600; }
.lv-shot-on { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 10px; }
.lv-shot-on img { display: block; width: 34px; height: 34px; object-fit: cover; object-position: top; border: 1px solid var(--wf-border); border-radius: 4px; }
.lv-shot-ket { flex: 1 1 120px; min-width: 0; font-size: 12px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
#lvForm .lv-shot-on .btn { margin: 0; font-size: 12px; font-weight: 400; padding: 4px 9px; }
.lv-shot [hidden], #lvForm .lv-drop[hidden], .lv-shot-on[hidden] { display: none; }
.lv-baca-info { margin-top: 4px; font-size: 12px; } .lv-baca-info div + div { margin-top: 2px; }

/* windows open quickly; an edit form stays covered until its live has arrived */
#lvModal.fade, #lvDetail.fade { transition-duration: .1s; }
#lvModal.fade .modal-dialog, #lvDetail.fade .modal-dialog { transition-duration: .12s; }
.modal-backdrop.fade { transition-duration: .06s; }
#lvModal.is-muat .modal-body { position: relative; }
#lvModal.is-muat .modal-body > * { visibility: hidden; }
#lvModal.is-muat .modal-body::before { content: 'Memuat…'; position: absolute; top: 24px; left: 16px; color: var(--wf-muted); }

/* detail: laid out like TikTok's own report */
.lv-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px 14px; }
.lv-grid.is-top { grid-template-columns: repeat(3, minmax(0, 1fr)); padding-bottom: 12px; margin-bottom: 12px; border-bottom: 1px solid var(--wf-border); }
@media (max-width: 991.98px) { .lv-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 575.98px) { .lv-grid, .lv-grid.is-top { grid-template-columns: minmax(0, 1fr); } }
.lv-det { border: 1px solid var(--wf-border); border-radius: 4px; padding: 14px 16px; margin-bottom: 12px; }
.lv-det-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 10px; }
.lv-det-head b { font-size: 14px; }
.lv-m small { display: block; color: var(--wf-muted); font-size: 12px; line-height: 1.35; }
.lv-m b { font-size: 17px; font-variant-numeric: tabular-nums; }
.lv-m span { font-size: 12px; margin-left: 6px; white-space: nowrap; }
.lv-m .up { color: var(--st-green-fg); } .lv-m .down { color: var(--wf-danger); }
.lv-grid.is-top .lv-m b { font-size: 22px; }
</style>
@endpush

@section('content')
@include('marketing.live.logos')
<div class="container-fluid cp-page pk-pane">
    <div class="cp-top">
        <div>
            <h4>Live</h4>
            <p>Hasil live TikTok, Shopee dan Instagram, dari laporan masing-masing aplikasi.</p>
        </div>
        @if($ready)
        <div class="cp-top-actions">
            <a class="btn btn-outline-primary" id="lvExcel" href="{{ route('marketing.live.excel') }}"><i class="fas fa-file-excel mr-1"></i> Unduh Excel</a>
            @if($canManage)
                <button type="button" class="btn btn-primary" id="lvAdd"><i class="fas fa-plus mr-1"></i> Live</button>
            @endif
        </div>
        @endif
    </div>

    @if(!$ready)
        <div class="alert alert-warning">Tabel Live belum ada. Jalankan <code>php artisan migrate</code>.</div>
    @else
    <div class="pk-tabs" id="lvTabs" role="tablist">
        <button type="button" class="pk-tab" role="tab" data-tab="laporan"><i class="fas fa-list mr-1" aria-hidden="true"></i>Laporan</button>
        <button type="button" class="pk-tab" role="tab" data-tab="analitik"><i class="fas fa-chart-bar mr-1" aria-hidden="true"></i>Analitik</button>
    </div>

    <div class="card pl-filter-card">
        <div class="card-body pl-filterbar">
            <select class="form-control form-control-sm pl-select" id="lvRentang" aria-label="Rentang bulan">
                @foreach([3, 6, 12] as $n)<option value="{{ $n }}">{{ $n }} bulan sampai</option>@endforeach
            </select>
            <div class="btn-group btn-group-sm" role="group" aria-label="Bulan">
                <button type="button" class="btn btn-outline-secondary lv-step" data-step="-1" aria-label="Bulan sebelumnya"><i class="fas fa-chevron-left"></i></button>
                <span class="btn btn-outline-secondary disabled font-weight-bold" id="lvBulan" style="opacity:1"></span>
                <button type="button" class="btn btn-outline-secondary lv-step" data-step="1" aria-label="Bulan berikutnya"><i class="fas fa-chevron-right"></i></button>
            </div>
            <select class="form-control form-control-sm pl-select lv-filter" data-k="unit" aria-label="Unit">
                <option value="">Semua unit</option>
                @foreach($brands as $b)<option value="{{ $b['value'] }}">{{ $b['label'] }}</option>@endforeach
            </select>
            <select class="form-control form-control-sm pl-select lv-filter" data-k="platform" aria-label="Platform">
                <option value="">Semua platform</option>
                @foreach($platforms as $p => $x)<option value="{{ $p }}">{{ $p }}</option>@endforeach
            </select>
            <select class="form-control form-control-sm pl-select lv-filter" data-k="host" aria-label="Host">
                <option value="">Semua host</option>
                @foreach($hosts as $h)<option value="{{ $h }}">{{ $h }}</option>@endforeach
            </select>
            <div class="btn-group btn-group-sm" id="lvUkur" role="group" aria-label="Diurutkan menurut">
                @foreach(['gmv' => 'GMV', 'gmv_per_jam' => 'GMV/jam', 'penonton' => 'Penonton', 'produk_terjual' => 'Terjual'] as $k => $t)<button type="button" class="btn btn-outline-primary" data-k="{{ $k }}">{{ $t }}</button>@endforeach
            </div>
            <button type="button" class="btn btn-sm btn-link pl-reset d-none" id="lvReset">Reset filter</button>
        </div>
    </div>

    <div class="pk-kpis" id="lvKpi" aria-live="polite"></div>

    <div id="lvPaneLaporan" role="tabpanel">
    <div class="card">
        <div class="card-body">
            <table id="lvTable" class="table table-bordered w-100 pk-list-table"></table>
        </div>
    </div>

    <div class="row lv-rekap">
        @foreach([['lvHost', 'Per host', 'Host'], ['lvJam', 'Per jam tayang', 'Jam mulai'], ['lvPlat', 'Per platform', 'Platform']] as [$id, $judul, $kepala])
        <div class="col-xl-4">
            <div class="card"><div class="card-body">
                <h6>{{ $judul }}</h6>
                <div class="pk-dtwrap"><table class="pk-dt" id="{{ $id }}">
                    <thead><tr><th>{{ $kepala }}</th><th class="num">Live</th><th class="num" title="Rata-rata penonton tiap live">Penonton/live</th><th class="num">GMV</th><th class="num" title="Dari jam live yang ada penjualannya">GMV/jam</th></tr></thead>
                    <tbody></tbody>
                </table></div>
            </div></div>
        </div>
        @endforeach
    </div>
    </div>

    <div id="lvPaneAnalitik" role="tabpanel" hidden>
        <div class="row lv-an">
            <div class="col-xl-5"><div class="card"><div class="card-body">
                <h6><span class="lv-ukur"></span> per bulan</h6>
                <div class="lv-an-ket" id="anPeriode"></div>
                <div id="anChart"></div>
            </div></div></div>
            <div class="col-xl-7"><div class="card"><div class="card-body">
                <h6>Perbandingan per bulan</h6>
                <div class="lv-an-ket">Panah: dibanding bulan sebelumnya.<span id="anBerjalan"></span></div>
                <div class="pk-dtwrap table-responsive"><table class="pk-dt lv-bln" id="anBulan">
                    <thead><tr><th>Bulan</th><th class="num">Live</th><th class="num">Jam live</th><th class="num">Penonton</th><th class="num">Terjual</th><th class="num">GMV</th><th class="num">GMV/jam</th></tr></thead>
                    <tbody></tbody>
                </table></div>
            </div></div></div>
            <div class="col-xl-7"><div class="card"><div class="card-body">
                <h6>Top live</h6>
                <div class="lv-an-ket">10 live dengan <span class="lv-ukur"></span> tertinggi. Klik topik untuk melihat detailnya.</div>
                <table class="pk-dt lv-rank" id="anLive"><tbody></tbody></table>
            </div></div></div>
            <div class="col-xl-5"><div class="card"><div class="card-body">
                <h6>Top host</h6>
                <div class="lv-an-ket">Klik nama untuk melihat host itu saja. Panah: dibanding <span id="anLalu"></span>.</div>
                <table class="pk-dt lv-rank" id="anHost"><tbody></tbody></table>
                <h6 class="mt-4">Platform</h6>
                <table class="pk-dt lv-rank" id="anPlat"><tbody></tbody></table>
                <h6 class="mt-4">Top campaign</h6>
                <table class="pk-dt lv-rank" id="anCampaign"><tbody></tbody></table>
            </div></div></div>
            <div class="col-12"><div class="card"><div class="card-body">
                <h6>Hari dan jam terbaik</h6>
                <div class="lv-an-ket">Rata-rata <span class="lv-ukur"></span><span id="anPerLive"> tiap live</span>, menurut jam mulai. Makin pekat makin tinggi.</div>
                <table class="lv-heat" id="anWaktu"></table>
            </div></div></div>
        </div>
    </div>
    <p class="wf-muted small">GMV adalah angka dari aplikasi, termasuk pesanan yang batal atau refund. Angka ini tidak dihitung di Laporan Omset. Live di dua platform sekaligus dihitung satu live.</p>
    @endif
</div>

@if($ready)
<div class="modal fade wf-modal pk-modal" id="lvDetail" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="lvDetailTitle">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="lvDetailTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="lvDetailBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
                @if($canManage)<button type="button" class="btn btn-info" id="lvDetailEdit"><i class="fas fa-pen mr-1"></i>Edit</button>@endif
            </div>
        </div>
    </div>
</div>

@if($canManage)
<div class="modal fade wf-modal pk-modal" id="lvModal" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="lvTitle" data-backdrop="static">
    <div class="modal-dialog modal-xl" role="document">
        <form class="modal-content" id="lvForm" autocomplete="off" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="lvTitle">Tambah Live</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body pk-errform">
                <div class="pk-step-error" id="lvError" role="alert" hidden></div>
                <div class="form-row">
                    <div class="form-group col-xl-8">
                        <label id="lvBrandLabel">Unit <span class="text-danger">*</span></label>
                        <input type="hidden" id="lvBrand" name="brand">
                        <div class="pk-unit-pick" id="lvUnits" role="radiogroup" aria-labelledby="lvBrandLabel"></div>
                    </div>
                    <div class="form-group col-xl-4">
                        <label id="lvPickLabel">Tayang di <span class="text-danger">*</span> <span class="wf-muted">(bisa lebih dari satu)</span></label>
                        <div class="pk-unit-pick" role="group" aria-labelledby="lvPickLabel">
                            @foreach($platforms as $p => $x)
                            <label class="pk-unit-opt lv-pf-opt">
                                <input type="checkbox" class="sr-only lv-pick" name="platform[]" id="lvP{{ $p }}" value="{{ $p }}">
                                <svg class="lv-ic is-{{ $p }}" aria-hidden="true"><use href="#lvIc{{ $p }}"/></svg><span>{{ $p }}</span><i class="fas fa-check" aria-hidden="true"></i>
                            </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="lvHostIn">Host <span class="text-danger">*</span></label>
                        <input type="text" id="lvHostIn" name="host" class="form-control" maxlength="100" list="lvHosts" placeholder="Nama host">
                        <datalist id="lvHosts"></datalist>
                    </div>
                    <div class="form-group col-md-5">
                        <label for="lvTopik">Topik <span class="text-danger">*</span></label>
                        <input type="text" id="lvTopik" name="topik" class="form-control" maxlength="200" placeholder="mis. October Glow Fest: DNA Salmon & Acne Series">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="lvCampaign">Campaign</label>
                        <select id="lvCampaign" name="campaign_id" class="form-control"></select>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="lvTanggal">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" id="lvTanggal" name="tanggal" class="form-control">
                    </div>
                    <div class="form-group col-6 col-md-2">
                        <label for="lvMulai">Jam mulai <span class="text-danger">*</span></label>
                        <input type="time" id="lvMulai" name="jam_mulai" class="form-control">
                    </div>
                    <div class="form-group col-6 col-md-3">
                        <label for="lvSelesai">Jam selesai <span class="text-danger">*</span> <span class="wf-muted" id="lvDurasi"></span></label>
                        <input type="time" id="lvSelesai" name="jam_selesai" class="form-control">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="lvCatatan">Catatan</label>
                        <textarea id="lvCatatan" name="catatan" class="form-control" rows="1" maxlength="2000" placeholder="mis. kendala sinyal"></textarea>
                    </div>
                </div>
                @foreach($platforms as $p => $x)
                <section class="lv-plat" data-plat="{{ $p }}" hidden>
                    <div class="lv-kepala">
                        <h6><svg class="lv-ic is-{{ $p }}" aria-hidden="true"><use href="#lvIc{{ $p }}"/></svg>Hasil {{ $p }}</h6>
                        <div class="lv-shot">
                            <input type="hidden" name="hasil[{{ $p }}][hapus_screenshot]" class="lv-shot-hapus">
                            <input type="file" id="lv{{ $p }}_shot" name="hasil[{{ $p }}][screenshot]" accept="image/jpeg,image/png,image/webp" class="sr-only" aria-label="Screenshot laporan {{ $p }}, JPG, PNG atau WEBP, maks 5 MB">
                            <label class="lv-drop" for="lv{{ $p }}_shot" title="JPG, PNG atau WEBP, maks 5 MB">
                                <i class="far fa-image" aria-hidden="true"></i>
                                <span><b>Pilih screenshot laporan</b> atau tarik ke sini <span class="wf-muted">{{ $p === 'TikTok' ? '(opsional, angka terisi otomatis)' : '(opsional)' }}</span></span>
                            </label>
                            <div class="lv-shot-on" hidden>
                                <a href="#" target="_blank" rel="noopener" title="Buka gambar"><img alt="Screenshot laporan {{ $p }}"></a>
                                <span class="lv-shot-ket"></span>
                                @if($p === 'TikTok')<button type="button" class="btn btn-sm btn-outline-primary lv-baca">Isi angka dari gambar</button>@endif
                                <label class="btn btn-sm btn-outline-secondary" for="lv{{ $p }}_shot">Ganti</label>
                                <button type="button" class="btn btn-sm btn-outline-danger lv-shot-del">Hapus</button>
                            </div>
                            @if($p === 'TikTok')<div class="lv-baca-info" role="status" hidden></div>@endif
                        </div>
                    </div>
                    @php [$otomatis, $diisi] = collect($x['kolom'])->partition(fn ($k) => $kolom[$k][3]); @endphp
                    <div class="lv-isi">
                        @foreach($diisi as $k)
                        @php [$label, $type] = $kolom[$k]; $id = 'lv' . $p . '_' . $k; @endphp
                        <div class="lv-f">
                            <label for="{{ $id }}" title="{{ $label }}">{{ $label }}@if(in_array($k, $x['wajib'], true)) <span class="text-danger">*</span>@endif</label>
                            <div class="input-group input-group-sm">
                                @if($type === 'rp')<div class="input-group-prepend"><span class="input-group-text">Rp</span></div>@endif
                                <input type="text" inputmode="{{ $type === 'detik' ? 'text' : 'decimal' }}" class="form-control" id="{{ $id }}" name="hasil[{{ $p }}][{{ $k }}]" data-k="{{ $k }}">
                                @if($type === 'persen' || $type === 'detik')<div class="input-group-append"><span class="input-group-text">{{ $type === 'persen' ? '%' : 'detik' }}</span></div>@endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                    <div class="lv-otomatis">
                        <span>Kosongkan angka yang tidak tampil di {{ $p }}. Dihitung otomatis:</span>
                        @foreach($otomatis as $k)<span>{{ $kolom[$k][0] }} <output data-auto="{{ $k }}">–</output></span>@endforeach
                    </div>
                </section>
                @endforeach
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endif
@endif
@endsection

@if($ready)
@push('scripts')
<script src="{{ asset('vendor/sweetalert2-11/sweetalert2.all.min.js') }}"></script>
@include('marketing.partials.workflow_scripts')
<script>
@include('marketing.live.script')
</script>
@endpush
@endif
