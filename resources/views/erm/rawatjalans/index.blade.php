@extends('layouts.erm.app')
@section('title', 'ERM | Rawat Jalan')
{{-- no charts here: skip ApexCharts --}}
@section('no_charts', '1')
@section('navbar')
    @include('layouts.erm.navbar')
@endsection  

@section('styles')
    <link rel="stylesheet" href="{{ asset('dastone/vendor/datatable/FixedColumns-4.3.0/css/fixedColumns.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/erm/rawatjalans.css') }}?v={{ filemtime(public_path('assets/css/erm/rawatjalans.css')) }}">
@endsection

@section('content')

@include('erm.partials.modal-reschedule')
@include('erm.rawatjalans.partials.modal-daftar-kunjungan')

<div class="modal fade rj-m rj-m-jadwal" id="modalKalenderAntrian" tabindex="-1" role="dialog" aria-labelledby="modalKalenderAntrianLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="rj-m-head"><span class="rj-m-icon" id="modalKalenderAntrian-icon"><i class="fas fa-calendar-alt"></i></span><div class="rj-modal-headtext"><h5 class="modal-title" id="modalKalenderAntrianLabel">Kalender Antrian</h5><div class="rj-modal-sub" id="modalKalenderAntrian-sub">Klik tanggal untuk melihat kunjungannya</div></div></div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 queue-calendar-toolbar">
                    <div>
                        <div class="font-weight-bold" id="queue-calendar-month-label">Bulan Ini</div>
                        <small class="text-muted" id="queue-calendar-summary">Memuat data antrian...</small>
                    </div>
                    <div class="d-flex align-items-center queue-calendar-toolbar-actions">
                        <input type="month" id="queue-calendar-month-filter" class="form-control form-control-sm mr-2">
                        <select id="queue-calendar-dokter-filter" class="form-control form-control-sm mr-2">
                            <option value="">Semua Dokter</option>
                            @foreach($dokters as $dokter)
                                <option value="{{ $dokter->id }}" data-kliniks="{{ implode(',', $dokter->klinik_ids ?? []) }}" {{ isset($defaultDokterId) && $defaultDokterId == $dokter->id ? 'selected' : '' }}>{{ $dokter->user->name ?? '-' }} - {{ $dokter->spesialisasi->nama ?? '-' }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-refresh-queue-calendar">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                    </div>
                </div>
                <div id="queue-calendar-content">
                    <div class="text-center text-muted py-5">
                        <span class="spinner-border spinner-border-sm mr-2"></span>Memuat kalender antrian...
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


{{-- Screening Batuk modals are lazy-loaded on-demand to keep initial page HTML light --}}

<div class="container-fluid">
    {{-- Header like Daftar Billing: title left, small actions right (Daftarkan Kunjungan is the one solid button) --}}
    <div class="row mb-2">
        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center rj-header">
            <div>
                <h3 class="mb-0 font-weight-bold">Rawat Jalan</h3>
                <div class="text-muted small">Daftar kunjungan pasien: status pelayanan, dokumen, dan pendaftaran.</div>
            </div>
            <div class="d-flex align-items-center rj-header-actions">
                <div class="btn-group btn-group-sm" role="group" aria-label="Aksi rawat jalan">
                    @include('erm.partials.daftar-kunjungan-dropdown')
                    <button type="button" class="btn btn-outline-secondary" id="btn-queue-calendar" title="Kalender antrian">
                        <i class="fas fa-calendar-alt mr-1"></i><span class="btn-text"> Antrian</span>
                    </button>
                    @if (auth()->user() && auth()->user()->hasRole('Dokter'))
                        {{-- Buka Pintu / Panggil Perawat sit in the filter bar, right of Klinik --}}
                    @elseif (auth()->check())
                        <button type="button" id="btn-notification-history" class="btn btn-outline-secondary position-relative" title="Riwayat notifikasi">
                            <i class="fas fa-bell mr-1"></i><span class="btn-text"> Notifikasi</span>
                            <span id="notification-unread-badge" class="badge badge-danger ml-1" style="display:none;">0</span>
                        </button>
                        <button type="button" id="btn-merchandise-stock-out" class="btn btn-outline-secondary" title="Keluar merchandise">
                            <i class="fas fa-gift mr-1"></i><span class="btn-text"> Merchandise</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Lab/Rujuk/Visitation list modals are lazy-loaded on-demand --}}

    <style>
        .rj-header { gap: .5rem; }
        .rj-header-actions .btn-group { flex-wrap: wrap; }
        /* Alur Pelayanan strip (left) + jenis kunjungan box (right), same layout as Billing's status box */
        .rj-top { display: flex; gap: 12px; align-items: stretch; margin-bottom: 1rem; }
        .rj-top-alur { flex: 1 1 auto; min-width: 0; }
        .rj-top .alur-strip { margin-bottom: 0; height: 100%; }
        .rj-jenis-box { flex: 0 0 360px; margin: 0; padding: 12px 16px; border: 1px solid rgba(128,128,128,.22); border-radius: 10px; box-shadow: none;
            display: flex; flex-direction: column; justify-content: center; }
        .rj-jenis-box .rj-jenis-grid { display: grid; grid-template-columns: 1fr 1fr; column-gap: 20px; }
        /* one row per jenis: label left, count right; Semua as the total line on top */
        .rj-jenis-chip { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; width: 100%; padding: 3px 0;
            border: 0; border-top: 1px solid rgba(128,128,128,.12); background: transparent; color: inherit; font: inherit; font-size: 13px; line-height: 18px;
            text-align: left; cursor: pointer; }
        .rj-jenis-chip:hover .rj-jenis-label { text-decoration: underline; }
        .rj-jenis-chip:focus-visible { outline: 2px solid rgba(128,128,128,.6); outline-offset: 1px; }
        .rj-jenis-chip .rj-jenis-count { font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .rj-jenis-chip.rj-jenis-total { font-weight: 600; border-top: 0; border-bottom: 1px solid rgba(128,128,128,.3); margin-bottom: 1px; }
        .rj-jenis-grid .rj-jenis-chip:nth-child(-n+2) { border-top: 0; }
        .rj-jenis-chip.active .rj-jenis-label { font-weight: 600; color: var(--primary, #007bff); }
        .rj-jenis-chip.is-empty:not(.active) { display: none; }
        @media (max-width: 1199.98px) {
            .rj-top { flex-direction: column; }
            .rj-jenis-box { flex-basis: auto; max-width: 460px; }
        }
        @media (max-width: 767.98px) {
            .rj-header-actions .btn-text { display: none; }
            .rj-header-actions .btn-group > .btn i { margin-right: 0 !important; }
            .rj-jenis-box { max-width: none; }
        }
    </style>
    <div class="rj-top">
        {{-- Alur Pelayanan (shared with Billing / E-Resep); Lab / Rujuk / Batal stay as side counters (filled by updateStats) --}}
        <div class="rj-top-alur">
            <div data-alur-strip="card">
                <button type="button" class="alur-side stat-card-clickable" data-status="lab_permintaan">Lab <b id="stat-lab-permintaan">{{ $stats['lab_permintaan'] ?? 0 }}</b></button>
                <button type="button" class="alur-side stat-card-clickable" data-status="rujuk">Rujuk <b id="stat-rujuk">{{ $stats['rujuk'] ?? 0 }}</b></button>
                <button type="button" class="alur-side stat-card-clickable" data-status="dibatalkan">Batal <b id="stat-dibatalkan">{{ $stats['dibatalkan'] }}</b></button>
            </div>
        </div>
        {{-- Jenis kunjungan filter (counts from the table response); click a row to filter, the chosen one in bold blue --}}
        @php $rjJenisFilters = \App\Models\ERM\Visitation::rawatJalanFilters(); @endphp
        <div class="card rj-jenis-box" id="rj-jenis-chips" role="group" aria-label="Filter jenis kunjungan">
            <button type="button" class="rj-jenis-chip rj-jenis-total active" data-jenis-filter="" title="Tampilkan semua jenis kunjungan">
                <span class="rj-jenis-label">Semua kunjungan</span><span class="rj-jenis-count">-</span>
            </button>
            <div class="rj-jenis-grid">
                @foreach($rjJenisFilters as $key => $filter)
                    @continue($key === '')
                    <button type="button" class="rj-jenis-chip" data-jenis-filter="{{ $key }}" title="Tampilkan {{ $filter['label'] }}">
                        <span class="rj-jenis-label">{{ $filter['label'] }}</span><span class="rj-jenis-count"></span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <style>
                /* Compact filter bar like Daftar Billing: small controls, no visible labels */
                .rj-filterbar { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin-bottom: 12px; }
                .rj-filter { display: flex; align-items: center; min-width: 0; }
                .rj-filter-tanggal { flex: 0 0 auto; }
                .rj-filter-dokter { flex: 0 1 260px; }
                .rj-filter-klinik { flex: 0 1 170px; }
                .rj-filter-dokter > .select2-container, .rj-filter-klinik > .select2-container { width: 100% !important; }
                .rj-filter-dokter-actions { flex: 0 0 auto; gap: .5rem; margin-left: auto; }
                .rj-filter-dokter-actions .btn { white-space: nowrap; }
                .rj-daterange { display: flex; align-items: center; border: 1px solid rgba(128,128,128,.35); border-radius: 4px; overflow: hidden; height: 31px; }
                .rj-daterange input { border: 0 !important; box-shadow: none !important; background: transparent; width: 135px; height: 29px; padding: 0 8px; font-size: 13px; }
                .rj-daterange span { opacity: .5; padding: 0 2px; }
                .rj-filterbar .select2-container .select2-selection--single { height: 31px; font-size: 13px; }
                .rj-filterbar .select2-container .select2-selection--single .select2-selection__rendered { line-height: 29px; }
                .rj-filterbar .select2-container .select2-selection--single .select2-selection__arrow { height: 29px; }
                @media (max-width: 767.98px) {
                    .rj-filter-tanggal, .rj-filter-dokter, .rj-filter-klinik, .rj-filter-dokter-actions { flex: 1 1 100%; margin-left: 0; }
                    .rj-daterange { width: 100%; }
                    .rj-daterange input { width: auto; flex: 1 1 0; min-width: 0; }
                    .rj-filter-dokter-actions .btn { flex: 1 1 0; }
                }
            </style>
            <div class="rj-filterbar">
                <div class="rj-filter rj-filter-tanggal">
                    <label for="filter_start_date" class="sr-only">Tanggal</label>
                    {{-- Two plain date inputs on purpose: the start date is typed directly to look up older visits --}}
                    <div class="rj-daterange" title="Rentang tanggal kunjungan">
                        <input type="date" id="filter_start_date" class="form-control form-control-sm" aria-label="Dari tanggal" />
                        <span>–</span>
                        <input type="date" id="filter_end_date" class="form-control form-control-sm" aria-label="Sampai tanggal" />
                    </div>
                </div>
                {{-- Show dokter filter to everyone, but pre-select logged-in Dokter when available --}}
                <div class="rj-filter rj-filter-dokter">
                    <label for="filter_dokter" class="sr-only">Dokter</label>
                    <select id="filter_dokter" class="form-control form-control-sm select2">
                        <option value="">Semua Dokter</option>
                        {{-- Grouped per spesialisasi (the group label replaces the "- spesialisasi" suffix) --}}
                        @foreach($dokters->sortBy(fn ($d) => $d->user->name ?? '')->groupBy(fn ($d) => $d->spesialisasi->nama ?? 'Lainnya')->sortKeys() as $spesNama => $spesDokters)
                            <optgroup label="{{ $spesNama }}">
                                @foreach($spesDokters as $dokter)
                                    <option value="{{ $dokter->id }}" data-kliniks="{{ implode(',', $dokter->klinik_ids ?? []) }}" {{ isset($defaultDokterId) && $defaultDokterId == $dokter->id ? 'selected' : '' }}>{{ $dokter->user->name ?? '-' }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="rj-filter rj-filter-klinik">
                    <label for="filter_klinik" class="sr-only">Klinik</label>
                    <select id="filter_klinik" class="form-control form-control-sm select2">
                        <option value="">Semua Klinik</option>
                        @foreach($kliniks as $klinik)
                            <option value="{{ $klinik->id }}" data-logo="{{ \App\Models\ERM\Klinik::logoUrl($klinik->logo ?? null) }}">{{ $klinik->nama }}</option>
                        @endforeach
                    </select>
                </div>
                @if (auth()->user() && auth()->user()->hasRole('Dokter'))
                    <div class="rj-filter rj-filter-dokter-actions">
                        <button type="button" id="btn-buka-pintu" class="btn btn-sm btn-danger" title="Minta perawat membukakan pintu untuk pasien">
                            <i class="fas fa-door-open mr-1"></i> Buka Pintu
                        </button>
                        <button type="button" id="btn-panggil-perawat" class="btn btn-sm btn-warning" title="Panggil perawat ke ruang dokter">
                            <i class="fas fa-bell mr-1"></i> Panggil Perawat
                        </button>
                    </div>
                @endif
            </div>
            <table class="table table-bordered w-100" id="rawatjalan-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Status</th>
                        <th>Pasien</th>
                        <th>Kunjungan</th>
                        @if (!empty($isDokter))
                            <th>Diagnosa</th>
                        @else
                            <th>Dokter</th>
                        @endif
                        <th>Bayar / Referral</th>
                        <th>Dokumen</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@include('partials.indikator-dokter')
<script src="{{ asset('dastone/vendor/datatable/FixedColumns-4.3.0/js/dataTables.fixedColumns.min.js') }}"></script>
@include('erm.partials.alur-pelayanan')
<script src="{{ asset('js/moment-locale-id.js') }}?v={{ filemtime(public_path('js/moment-locale-id.js')) }}"></script>
{{-- v = hash of everything the script is rendered with (per user), so the browser can cache it --}}
<script src="{{ asset('js/erm-surat-kertas.js') }}?v={{ filemtime(public_path('js/erm-surat-kertas.js')) }}"></script>
<script src="{{ route('erm.rawatjalans.assets.js') }}?v={{ $assetsJsVersion }}"></script>
@endsection


