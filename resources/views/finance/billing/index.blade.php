@extends('layouts.finance.app')
@section('title', 'Finance | Billing')
@section('no_charts', '1')
@section('navbar')
    @include('layouts.finance.navbar')
@endsection
@section('content')
<div class="container-fluid">
    <div class="row mb-2">
        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center billing-header">
            <div>
                <h3 class="mb-0 font-weight-bold">Daftar Billing</h3>
                <div class="text-muted small">Kelola billing kunjungan mingguan: filter data dan proses pembayaran.</div>
            </div>
            <div class="d-flex align-items-center billing-header-actions">
                <div class="btn-group btn-group-sm" role="group" aria-label="Header actions">
                    @include('erm.partials.daftar-kunjungan-dropdown')
                    @hasanyrole('Kasir|Admin|Finance')
                    <button id="btn-riwayat-transaksi" type="button" class="btn btn-outline-secondary" title="Riwayat Transaksi">
                        <i class="fas fa-receipt mr-1"></i><span class="btn-text"> Riwayat Transaksi</span>
                    </button>
                    @endhasanyrole
                    <button id="btn-retur-pembelian" type="button" class="btn btn-outline-secondary" title="Retur Penjualan (pasien)">
                        <i class="fas fa-undo-alt mr-1"></i><span class="btn-text"> Retur</span>
                        <span id="retur-pending-badge" class="badge badge-danger ml-1" style="display:none;" title="Menunggu approval">0</span>
                    </button>
                    <button id="btn-merchandise-stock-out" type="button" class="btn btn-outline-secondary" title="Keluar Merchandise">
                        <i class="fas fa-gift mr-1"></i><span class="btn-text"> Merchandise</span>
                    </button>
                    <button id="btn-send-farmasi-notif" type="button" class="btn btn-outline-secondary" title="Kirim Notif ke Farmasi"><i class="fas fa-bell mr-1"></i><span class="btn-text"> Kirim Notif ke Farmasi</span></button>
                    <button id="btn-old-notifs-finance" type="button" class="btn btn-outline-secondary" title="Lihat Notifikasi Lama" aria-label="Lihat Notifikasi Lama">
                        <i class="fas fa-history"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <style>
        /* Confirmation dialogs: the cancel button is neutral grey, only the action itself carries colour */
        .swal2-popup .swal2-actions .swal2-cancel.swal2-styled { background-color: #6c757d !important; }
        /* Modals on this page: sentence-case labels, real-looking placeholders, one style for Batal / Tutup */
        .modal .modal-body label, .modal .modal-body .form-label { text-transform: none; letter-spacing: normal; }
        .modal .form-control::placeholder, .swal2-popup .swal2-textarea::placeholder, .swal2-popup .swal2-input::placeholder { opacity: .5; }
        .modal .modal-footer .btn[data-dismiss="modal"] { background: transparent; border: 1px solid rgba(128,128,128,.45); color: inherit; }
        .modal .modal-footer .btn[data-dismiss="modal"]:hover { background: rgba(128,128,128,.12); }
        /* Alur Pelayanan strip (left) + one compact invoice status box (right) */
        .billing-top { display: flex; gap: 12px; align-items: stretch; margin-bottom: 1rem; }
        .billing-top-alur { flex: 1 1 auto; min-width: 0; }
        .billing-top .alur-strip { margin-bottom: 0; height: 100%; }
        /* Plain report table: same border as the strip, no shadow, no colour dots */
        .billing-stats { flex: 0 0 330px; margin: 0; padding: 12px 16px; border: 1px solid rgba(128,128,128,.22); border-radius: 10px; box-shadow: none;
            display: flex; flex-direction: column; justify-content: center; }
        .billing-stats .bstat { display: grid; grid-template-columns: 1fr auto 72px; gap: 12px; align-items: baseline; padding: 3px 0; font-size: 13px; line-height: 18px; }
        .billing-stats .bstat + .bstat { border-top: 1px solid rgba(128,128,128,.12); }
        .billing-stats .bstat[data-status] { cursor: pointer; }
        .billing-stats .bstat[data-status]:hover .bstat-label { text-decoration: underline; }
        .billing-stats .bstat.active .bstat-label { font-weight: 600; color: var(--primary, #007bff); }
        .billing-stats .bstat-label { white-space: nowrap; }
        .billing-stats .bstat-value { font-weight: 600; text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .billing-stats .bstat-sub { font-size: 12px; opacity: .6; text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .billing-stats .bstat-total { font-weight: 600; }
        .billing-stats .bstat-total + .bstat { border-top-color: rgba(128,128,128,.3); }
        @media (max-width: 1199.98px) {
            .billing-top { flex-direction: column; }
            .billing-stats { flex-basis: auto; max-width: 460px; }
        }
        /* The theme's page-content is inline-block inside a flex item: it grew to the widest row (filters, alur strip)
           and pushed the whole page sideways on small laptops. Keep it to the window; the table scrolls inside. */
        .page-wrapper { min-width: 0; }
        .page-content { display: block; width: 100%; }
        /* Header: title and actions wrap; small screens show the action icons only (text in the tooltip) */
        .billing-header { gap: .5rem; }
        .billing-header-actions .btn-group { flex-wrap: wrap; }
        /* Filters: a fixed width each on wide screens, grid-like on tablets / phones */
        .billing-filter-search { flex: 1 1 180px; max-width: 250px; }
        .billing-filter-sel { flex: 0 0 170px; }
        .billing-filter-date { flex: 0 0 200px; }
        .billing-filter-status { flex: 0 0 145px; }
        .billing-filter-cara { flex: 0 0 160px; }
        @media (max-width: 991.98px) {
            .billing-filters { justify-content: flex-start !important; }
            .billing-filters > .billing-filter { flex: 1 1 calc(33.333% - .5rem); max-width: none; }
            .billing-filters > .billing-filter-search { flex-basis: 100%; }
        }
        @media (max-width: 767.98px) {
            .billing-header-actions .btn-text { display: none; }
            .billing-header-actions .btn-group > .btn i { margin-right: 0 !important; }
            .billing-filters > .billing-filter { flex: 1 1 calc(50% - .5rem); }
            .billing-filters > .billing-filter-search, .billing-filters > .billing-filter-date { flex-basis: 100%; }
            .billing-stats { max-width: none; }
            .billing-tabs-row #billingTabs { flex: 1 1 100% !important; }
        }
    </style>
    {{-- Alur Pelayanan on top (same as Rawat Jalan / E-Resep), invoice status summary beside it --}}
    <div class="billing-top">
        <div class="billing-top-alur"><div data-alur-strip="card"></div></div>
        <div class="card billing-stats">
            <div class="bstat bstat-total" title="Total tagihan invoice sesuai filter aktif">
                <span class="bstat-label">Total tagihan</span>
                <span class="bstat-value" id="billing-stat-total">-</span>
                <span class="bstat-sub"><span id="billing-stat-jumlah">-</span> invoice</span>
            </div>
            <div class="bstat" data-status="sudah" title="Tampilkan Lunas">
                <span class="bstat-label">Lunas</span>
                <span class="bstat-value" data-stat="total">-</span>
                <span class="bstat-sub"><span data-stat="jumlah">-</span> invoice</span>
            </div>
            <div class="bstat" data-status="belum_lunas" title="Tampilkan Belum Lunas">
                <span class="bstat-label">Belum Lunas</span>
                <span class="bstat-value" data-stat="total">-</span>
                <span class="bstat-sub"><span data-stat="jumlah">-</span> invoice</span>
            </div>
            <div class="bstat" data-status="piutang" title="Tampilkan Piutang">
                <span class="bstat-label">Piutang</span>
                <span class="bstat-value" data-stat="total">-</span>
                <span class="bstat-sub"><span data-stat="jumlah">-</span> invoice</span>
            </div>
            <div class="bstat" data-status="belum" title="Tampilkan Belum Transaksi">
                <span class="bstat-label">Belum Transaksi</span>
                <span class="bstat-value">-</span>
                <span class="bstat-sub"><span data-stat="kunjungan">-</span> kunjungan</span>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <link rel="stylesheet" href="{{ asset('dastone/vendor/datatable/FixedColumns-4.3.0/css/fixedColumns.bootstrap4.min.css') }}">
                    <style>
                        /* Solid backgrounds for pinned columns so scrolled cells don't show through (dark theme default) */
                        .billing-dt-wrap { --bfc-bg: #2c3144; --bfc-bg-even: #333950; --bfc-bg-hover: #2a2e40; --bfc-head: #333950; }
                        html.theme-light .billing-dt-wrap { --bfc-bg: #fff; --bfc-bg-even: #f1f5fa; --bfc-bg-hover: #f8f8fc; --bfc-head: #f1f5fa; }
                        /* Every cell (pinned or not) gets the same row colour, so a row never looks patchy */
                        .billing-dt-wrap table.dataTable tbody tr > td { background-color: var(--bfc-bg) !important; }
                        .billing-dt-wrap table.dataTable tbody tr:nth-of-type(even) > td { background-color: var(--bfc-bg-even) !important; }
                        .billing-dt-wrap table.dataTable tbody tr:hover > td { background-color: var(--bfc-bg-hover) !important; }
                        .billing-dt-wrap table.dataTable thead tr > .dtfc-fixed-left,
                        .billing-dt-wrap table.dataTable thead tr > .dtfc-fixed-right { background-color: var(--bfc-head) !important; }
                        /* Lift the pinned cell whose print menu is open above the pinned cells of the following rows */
                        .billing-dt-wrap table.dataTable tbody td.billing-menu-open { z-index: 10 !important; }
                        .billing-dt-wrap .billing-print-menu .dropdown-menu { z-index: 1050; }
                        /* Allow table cells with class .wrap-column to wrap into multiple lines */
                        .wrap-column {
                            white-space: normal !important;
                            word-wrap: break-word !important;
                            overflow-wrap: break-word !important;
                            /* allow column to grow/shrink based on content */
                            max-width: none !important;
                            min-width: 160px; /* prevent collapsing too small */
                        }
                        /* Every billing cell starts at the top of the row, so first lines line up across columns */
                        .billing-dt-wrap table.dataTable tbody td { vertical-align: top !important; }
                        /* allow long doctor names to wrap gracefully */
                        .dokter-cell { word-break: break-word; }
                        /* Keep action buttons aligned and prevent wrapping inside action cell */
                        .no-wrap-cell {
                            white-space: nowrap !important;
                        }

                        /* Keep status column fixed width and prevent badge text from splitting */
                        .status-cell {
                            white-space: nowrap !important;
                            width: 120px; /* adjust as needed */
                            text-align: center;
                        }
                        /* custom pink badge for klinik id 2 */
                        .badge-pink {
                            background: #e83e8c;
                            color: #fff;
                        }
                        .badge-black {
                            background: #2f2f2f;
                            color: #fff;
                        }
                        /* Ensure specialization (small) inside dokter-cell is not bold */
                        .dokter-cell small { font-weight: 400 !important; }
                        /* Make patient RM muted and normal weight */
                        .patient-name-cell small { font-weight: 400; color: #6c757d; }
                        /* Klinik logo next to the invoice number */
                        .invoice-cell .klinik-logo { height: 24px; max-width: 60px; object-fit: contain; flex: 0 0 auto; }
                        /* Tahap pelayanan badge + status pembayaran side by side under the invoice number */
                        /* One line: [tahap badge][lab/icons] ● status bayar, never wrapping inside the cell */
                        .invoice-cell.alur-cell { min-width: 300px; }
                        @media (max-width: 767.98px) { .invoice-cell.alur-cell { min-width: 0; } .billing-total-cell { min-width: 170px; } }
                        .billing-status-row { display: flex; align-items: center; flex-wrap: nowrap; gap: 10px; white-space: nowrap; }
                        .billing-status-row .alur-tahap { margin: 0; flex-wrap: nowrap; flex: 0 0 auto; }
                        .billing-status-row .alur-icons { flex-basis: auto; flex-wrap: nowrap; }
                        .billing-status-row .alur-cell-meta { flex: 0 0 auto; flex-wrap: nowrap; }
                        /* Status bayar as the same soft pill as the tahap badge (no dot) */
                        .billing-status-row { gap: 6px; }
                        .billing-status-row .alur-pay { padding: 2px 8px; border-radius: 6px; font-size: 12px; font-weight: 600; line-height: 18px;
                            background: rgba(128,128,128,.14); background: color-mix(in srgb, var(--pay) 14%, transparent);
                            color: color-mix(in srgb, var(--pay) 78%, #000); }
                        .billing-status-row .alur-pay::before { display: none; }
                        /* Compact: tahap + bayar badges a size smaller than elsewhere */
                        .billing-status-row { gap: 4px; }
                        .billing-status-row .alur-badge,
                        .billing-status-row .alur-pay { padding: 0 6px; border-radius: 5px; font-size: 11px; line-height: 17px; gap: 4px; }
                        .billing-status-row .alur-badge .alur-menit { padding-left: 4px; }
                        .billing-total-cell { min-width: 210px; }
                        /* DataTables controls in sentence case like the rest of the page */
                        .tab-content .dataTables_length label, .tab-content .dataTables_info { text-transform: none; font-weight: 400; }
                        .billing-total-line { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; font-variant-numeric: tabular-nums; }
                        .billing-total-line > span:last-child { text-align: right; white-space: nowrap; }
                        .billing-total-sub { font-size: 12px; font-weight: 600; line-height: 16px; }
                        :root.theme-dark .billing-status-row .alur-pay { background: color-mix(in srgb, var(--pay) 24%, transparent); color: color-mix(in srgb, var(--pay) 55%, #fff); }
                        /* Blinking NEW badge, same as Rawat Jalan index */
                        .blinking { animation: blinking-animation 1s linear infinite; }
                        @keyframes blinking-animation { 0%, 100% { opacity: 1; } 50% { opacity: 0.2; } }
                    </style>

                    <div class="d-flex flex-wrap align-items-center justify-content-between billing-tabs-row" style="gap: .5rem;">
                        <ul class="nav nav-tabs mb-0" id="billingTabs" role="tablist" style="flex:0 0 auto;">
                            <li class="nav-item" role="presentation">
                                <a class="nav-link active" id="billing-tab-umum" data-toggle="tab" href="#billing-umum" role="tab" aria-controls="billing-umum" aria-selected="true">
                                    Umum <span id="billing-tab-badge-umum" class="badge badge-danger ml-2" style="display:none;">0</span>
                                </a>
                            </li>
                            <li class="nav-item" role="presentation">
                                <a class="nav-link" id="billing-tab-asuransi" data-toggle="tab" href="#billing-asuransi" role="tab" aria-controls="billing-asuransi" aria-selected="false">
                                    Asuransi <span id="billing-tab-badge-asuransi" class="badge badge-danger ml-2" style="display:none;">0</span>
                                </a>
                            </li>
                        </ul>

                        <div class="d-flex flex-wrap align-items-center justify-content-end billing-filters" style="gap: .5rem; flex:1 1 auto;">
                            <div class="d-flex align-items-center billing-filter billing-filter-search">
                                <input type="search" id="billing-search" class="form-control form-control-sm w-100" placeholder="Cari pasien / no. RM / no. invoice…" aria-label="Cari pasien, no. RM atau no. invoice" autocomplete="off">
                            </div>
                            <div class="d-flex align-items-center billing-filter billing-filter-sel">
                                <select id="filter-dokter" class="form-control form-control-sm w-100">
                                    <option value="">Semua Dokter</option>
                                </select>
                            </div>
                            <div class="d-flex align-items-center billing-filter billing-filter-sel">
                                <select id="filter-klinik" class="form-control form-control-sm w-100">
                                    <option value="">Semua Klinik</option>
                                </select>
                            </div>
                            <div class="d-flex align-items-center billing-filter billing-filter-date">
                                <div class="input-group input-group-sm w-100">
                                    <input type="text" class="form-control form-control-sm" id="daterange" placeholder="Pilih Rentang Tanggal" readonly>
                                    <span class="input-group-text"><i class="ti-calendar"></i></span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center billing-filter billing-filter-status">
                                <select id="filter-status" class="form-control form-control-sm w-100">
                                    <option value="belum">Belum Transaksi</option>
                                    <option value="belum_lunas">Belum Lunas</option>
                                    <option value="sudah">Lunas</option>
                                    <option value="piutang">Piutang</option>
                                    <option value="terhapus">Terhapus</option>
                                    <option value="">Status: Semua</option>
                                </select>
                            </div>
                            <div class="d-flex align-items-center billing-filter billing-filter-cara">
                                <select id="filter-cara-bayar" class="form-control form-control-sm w-100" title="Cara bayar: dari metode invoice dan uang yang diterima (pelunasan piutang / item tambahan ikut)">
                                    <option value="">Cara bayar: Semua</option>
                                    <option value="tunai">Tunai</option>
                                    <option value="non_tunai">Non Tunai (semua)</option>
                                    <optgroup label="Non Tunai">
                                        @foreach (\App\Models\Finance\Invoice::PAYMENT_METHODS as $key => $label)
                                            @if (in_array($key, \App\Http\Controllers\Finance\BillingController::nonTunaiMethods(), true))
                                                <option value="{{ $key }}">{{ $label }}</option>
                                            @endif
                                        @endforeach
                                    </optgroup>
                                </select>
                            </div>
                            <button type="button" id="billing-reset-filter" class="btn btn-sm btn-link px-1" style="display:none;" title="Kembalikan semua filter ke awal">Reset</button>
                            @hasanyrole('Admin|Finance|Manager|Head Manager')
                            <button type="button" id="btn-download-invoice" class="btn btn-sm btn-primary" title="Rekap penjualan / invoice: pilih filter, lihat preview, lalu download">
                                <i class="fas fa-file-download mr-1"></i> Download
                            </button>
                            @endhasanyrole
                        </div>
                    </div>

                    <div class="tab-content pt-3">
                        <div class="tab-pane fade show active" id="billing-umum" role="tabpanel" aria-labelledby="billing-tab-umum">
                            <div class="billing-dt-wrap">
                                <table id="datatable-billing-umum" class="table table-bordered table-hover table-striped nowrap" style="width:100%;">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Nomor Invoice</th>
                                            <th>Nama Pasien</th>
                                            <th>Dokter</th>
                                            <th>Tanggal Visit</th>
                                            <th>Metode Bayar</th>
                                            <th>Total</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="billing-asuransi" role="tabpanel" aria-labelledby="billing-tab-asuransi">
                            <div class="billing-dt-wrap">
                                <table id="datatable-billing-asuransi" class="table table-bordered table-hover table-striped nowrap" style="width:100%;">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Nomor Invoice</th>
                                            <th>Nama Pasien</th>
                                            <th>Dokter</th>
                                            <th>Tanggal Visit</th>
                                            <th>Metode Bayar</th>
                                            <th>Total</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- Lazy-loaded modal container (loaded on demand) -->
                    <div id="billing-index-modal-container"></div>

                    <!-- Billing create page shown in a modal (iframe with ?embed=1) -->
                    <style>
                        #modalBillingCreate .modal-dialog { max-width: 98vw; width: 98vw; height: 96vh; margin: 2vh auto; }
                        #modalBillingCreate .modal-content { height: 100%; }
                        #modalBillingCreate .modal-header { padding: .5rem 1rem; }
                        #modalBillingCreate .modal-body { padding: 0; position: relative; flex: 1 1 auto; overflow: hidden; }
                        #modalBillingCreate iframe { width: 100%; height: 100%; border: 0; display: block; }
                        #modalBillingCreate .billing-create-loading { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; }
                        /* the chat launcher sits above modals; hide it while billing is open */
                        body.billing-create-open #belovaChatWidget { display: none !important; }
                    </style>
                    <div class="modal fade" id="modalBillingCreate" tabindex="-1" role="dialog" aria-labelledby="modalBillingCreateLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="modalBillingCreateLabel">Billing</h5>
                                    <div class="d-flex align-items-center">
                                        <a href="#" id="billingCreateOpenTab" class="btn btn-sm btn-light mr-2" target="_blank" title="Buka di tab baru"><i class="fas fa-external-link-alt"></i></a>
                                        <button type="button" class="close" id="billingCreateCloseBtn" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                                    </div>
                                </div>
                                <div class="modal-body">
                                    <div class="billing-create-loading">
                                        <div class="spinner-border text-primary" role="status"><span class="sr-only">Memuat...</span></div>
                                    </div>
                                    <iframe id="billingCreateFrame" title="Billing" src="about:blank"></iframe>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('erm.rawatjalans.partials.modal-daftar-kunjungan')
@include('finance.billing.partials.modal-retur-pembelian')
@hasanyrole('Kasir|Admin|Finance')
    @include('finance.billing.partials.modal-riwayat-transaksi')
@endhasanyrole
@hasanyrole('Admin|Finance|Manager|Head Manager')
    @include('finance.billing.partials.modal-download-invoice')
@endhasanyrole
@role('Admin')
    @include('finance.billing.partials.nominal-rp')
    @include('finance.billing.partials.modal-admin-edit-invoice')
    @include('finance.billing.partials.modal-tambah-item-lunas')
@endrole
@endsection

@section('scripts')
@include('partials.indikator-dokter')
<script>
    // Indonesian month / day names for every date picker and date label on this page ("15 Des 2026", not "15 Dec 2026").
    // The theme's moment.js ships without locales; relative times ("2 hours ago") keep the English parent.
    if (window.moment && moment.locales().indexOf('id-belova') === -1) {
        moment.defineLocale('id-belova', {
            parentLocale: 'en',
            months: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
            monthsShort: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            weekdays: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
            weekdaysShort: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
            weekdaysMin: ['Mg', 'Sn', 'Sl', 'Rb', 'Km', 'Jm', 'Sb'],
            week: { dow: 1, doy: 4 }
        });
        moment.locale('id-belova');
    }
</script>
<script src="{{ asset('dastone/vendor/datatable/FixedColumns-4.3.0/js/dataTables.fixedColumns.min.js') }}"></script>
@include('erm.partials.alur-pelayanan')
<script>
    $(document).ready(function() {
        // Set up date variables
        var today = moment().format('YYYY-MM-DD');
        var startDate = today;
        var endDate = today;
        var dokterId = '';
        var klinikId = '';
       var statusFilter = 'belum';
        var caraBayar = ''; // '', tunai, non_tunai or one non-cash method

        var billingTableUmum = null;
        var billingTableAsuransi = null;

        var billingTabCountsUrl = '{{ route('finance.billing.tab-counts') }}';

        function updateTabBadges(counts) {
            counts = counts || {};
            var umum = Number(counts.umum || 0) || 0;
            var asuransi = Number(counts.asuransi || 0) || 0;

            var $b1 = $('#billing-tab-badge-umum');
            var $b2 = $('#billing-tab-badge-asuransi');

            if ($b1.length) {
                $b1.text(umum);
                if (umum > 0) $b1.show(); else $b1.hide();
            }
            if ($b2.length) {
                $b2.text(asuransi);
                if (asuransi > 0) $b2.show(); else $b2.hide();
            }
        }

        var __tabCountXhr = null;
        function fetchTabCounts() {
            if (!billingTabCountsUrl) return;
            try {
                if (__tabCountXhr && __tabCountXhr.readyState !== 4) {
                    __tabCountXhr.abort();
                }
            } catch(e) {}

            __tabCountXhr = $.getJSON(billingTabCountsUrl, {
                start_date: startDate,
                end_date: endDate,
                dokter_id: dokterId,
                klinik_id: klinikId
            }).done(function(res) {
                updateTabBadges(res);
            });
        }

        // Allow lazy-loaded modal script to refresh tab badges after actions
        window.financeBillingFetchTabCounts = fetchTabCounts;

        function reloadBillingTables(resetPaging, keepPage) {
            var reset = true;
            if (typeof resetPaging !== 'undefined') reset = !!resetPaging;
            if (typeof keepPage !== 'undefined') reset = !keepPage;

            // Only the visible tab's table; the other one reloads when its tab is opened
            try {
                var activeTable = window.billingTable || billingTableUmum;
                if (activeTable) activeTable.ajax.reload(null, reset);
            } catch(e) {}
        }

        function setActiveBillingTableGlobal() {
            var activeTab = $('#billingTabs .nav-link.active').attr('id') || '';
            if (activeTab === 'billing-tab-asuransi') {
                window.billingTable = billingTableAsuransi;
            } else {
                window.billingTable = billingTableUmum;
            }
        }

        // Initialize date range picker
        // Short Indonesian label ("15 Des 2026", or "1 – 31 Des 2026"): the picker's own format would print English months
        var BULAN_PENDEK = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        function tglPendek(m, denganTahun) { return m.date() + ' ' + BULAN_PENDEK[m.month()] + (denganTahun === false ? '' : ' ' + m.year()); }
        function setDateLabel(start, end) {
            var label;
            if (start.isSame(end, 'day')) label = tglPendek(start);
            else if (start.isSame(end, 'month')) label = start.date() + ' – ' + tglPendek(end);
            else if (start.isSame(end, 'year')) label = tglPendek(start, false) + ' – ' + tglPendek(end);
            else label = tglPendek(start) + ' – ' + tglPendek(end);
            $('#daterange').val(label);
        }
        $('#daterange').daterangepicker({
            startDate: moment(),
            endDate: moment(),
            autoUpdateInput: false,
            locale: {
                format: 'DD MMMM YYYY',
                applyLabel: 'Pilih',
                cancelLabel: 'Batal',
                fromLabel: 'Dari',
                toLabel: 'Hingga',
                customRangeLabel: 'Custom Range',
                weekLabel: 'W',
                daysOfWeek: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
                monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
                firstDay: 1
            },
            ranges: {
               'Hari Ini': [moment(), moment()],
               'Kemarin': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
               'Minggu Ini': [moment().startOf('week'), moment().endOf('week')],
               'Bulan Ini': [moment().startOf('month'), moment().endOf('month')],
               'Bulan Lalu': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
            }
        }, function(start, end) {
            startDate = start.format('YYYY-MM-DD');
            endDate = end.format('YYYY-MM-DD');
            setDateLabel(start, end);
            updateResetLink();
            reloadBillingTables(true);
            fetchTabCounts();
        });
        setDateLabel(moment(), moment());

        // Search box in the filter row (replaces the DataTables one): both tabs, debounced
        var searchTimer = null;
        $('#billing-search').on('input search', function() {
            var q = $.trim($(this).val());
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() {
                [billingTableUmum, billingTableAsuransi].forEach(function(t) { if (t) t.search(q); });
                if (window.billingTable) window.billingTable.draw();
                updateResetLink();
            }, 350);
        });

        // "Reset" shows only while a filter differs from the page's defaults
        function filtersChanged() {
            return !!($('#billing-search').val() || $('#filter-dokter').val() || $('#filter-klinik').val() || $('#filter-cara-bayar').val()
                || $('#filter-status').val() !== 'belum'
                || startDate !== moment().format('YYYY-MM-DD') || endDate !== moment().format('YYYY-MM-DD'));
        }
        function updateResetLink() { $('#billing-reset-filter').toggle(filtersChanged()); }
        $(document).on('change', '#filter-dokter, #filter-klinik, #filter-status, #filter-cara-bayar', updateResetLink);
        $('#billing-reset-filter').on('click', function() {
            $('#billing-search').val('');
            [billingTableUmum, billingTableAsuransi].forEach(function(t) { if (t) t.search(''); });
            $('#filter-dokter, #filter-klinik, #filter-cara-bayar').val('');
            dokterId = ''; klinikId = ''; caraBayar = '';
            var picker = $('#daterange').data('daterangepicker');
            picker.setStartDate(moment()); picker.setEndDate(moment());
            startDate = endDate = moment().format('YYYY-MM-DD');
            setDateLabel(moment(), moment());
            $('#filter-status').val('belum').trigger('change'); // reloads the table + tab counts
            updateResetLink();
        });

        // Load dokter and klinik options (AJAX or server-side rendering)
        function loadFilters() {
            $.getJSON("{{ route('finance.billing.filters') }}", function(data) {
                // Dokter
                var dokterSelect = $('#filter-dokter');
                dokterSelect.empty().append('<option value="">Semua Dokter</option>');
                $.each(data.dokters, function(i, dokter) {
                    dokterSelect.append('<option value="'+dokter.id+'">'+dokter.name+'</option>');
                });
                // Klinik
                var klinikSelect = $('#filter-klinik');
                klinikSelect.empty().append('<option value="">Semua Klinik</option>');
                $.each(data.kliniks, function(i, klinik) {
                    klinikSelect.append('<option value="'+klinik.id+'">'+klinik.nama+'</option>');
                });
            });
        }
        loadFilters();

        $('#filter-dokter, #filter-klinik').on('change', function() {
            dokterId = $('#filter-dokter').val();
            klinikId = $('#filter-klinik').val();
            reloadBillingTables(true);
            fetchTabCounts();
        });

        // Clicking a status stat sets the status filter
        $(document).on('click', '.billing-stats .bstat[data-status]', function() {
            $('#filter-status').val($(this).data('status')).trigger('change');
        });

       $('#filter-status').on('change', function() {
           statusFilter = $(this).val();
           reloadBillingTables(true);
           fetchTabCounts();
       });

        // Cara bayar (Tunai / Non Tunai / one method): only the list and its stats, the tab badges stay to-do counts
        $('#filter-cara-bayar').on('change', function() {
            caraBayar = $(this).val() || '';
            reloadBillingTables(true);
        });
        
        function formatRupiah(n) {
            return 'Rp ' + Number(n).toLocaleString('id-ID', {minimumFractionDigits:0, maximumFractionDigits:0});
        }

        // Invoice total and remaining unpaid amount for a billing row (rem is null when it cannot be computed)
        function billingRowAmounts(row) {
            var totalVal = 0;
            if (row && row.invoice && (row.invoice.total_amount !== undefined && row.invoice.total_amount !== null)) totalVal = row.invoice.total_amount;
            else if (row && (row.total_amount !== undefined && row.total_amount !== null)) totalVal = row.total_amount;
            else if (row && (row.total || row.amount)) totalVal = row.total || row.amount || 0;

            var rem = null;
            try {
                // if this invoice has a piutang relation use it, otherwise shortage / total - paid
                var piutangRel = null;
                if (row.invoice && row.invoice.piutangs && Array.isArray(row.invoice.piutangs) && row.invoice.piutangs.length) piutangRel = row.invoice.piutangs[0];
                else if (row.piutang) piutangRel = row.piutang;

                if (piutangRel) {
                    var pAmt = Number(piutangRel.amount || piutangRel.total_amount || piutangRel.total || 0) || 0;
                    var pPaid = Number(piutangRel.paid_amount || piutangRel.paid || piutangRel.amount_paid || 0) || 0;
                    rem = pAmt - pPaid;
                } else {
                    var cand = Number(row.shortage_amount || row.shortage || row.kekurangan || 0) || 0;
                    if (cand > 0) {
                        rem = cand;
                    } else {
                        var totFallback = Number((row.invoice && (row.invoice.total_amount || row.invoice.total)) || row.total_amount || row.total || row.amount || 0) || 0;
                        var paidFallback = Number((row.invoice && (row.invoice.amount_paid || row.invoice.amountPaid)) || row.amount_paid || row.amountPaid || row.paid_amount || row.paid || 0) || 0;
                        rem = totFallback - paidFallback;
                    }
                }
                if (!isFinite(rem)) rem = null;
            } catch (e) {
                rem = null;
            }
            return { total: Number(totalVal) || 0, rem: rem };
        }

        // Initialize DataTables with date and filter
        function createBillingTable($selector, metodeGroup, deferInitialLoad) {
            // A page click only changes the offset: tell the server so it can reuse the row counts
            var pageOnly = false;
            // short Alur Pelayanan stage names for the stats cards (selesai left out)
            var BILLING_TAHAP_SHORT = { tindakan: 'tindakan', menunggu_farmasi: 'di farmasi', menunggu_kasir: 'di kasir', menunggu_hasil_lab: 'tunggu lab' };
            $selector.on('page.dt', function() { pageOnly = true; });

            // Stats cards follow the visible tab's latest response (filters + search)
            $selector.on('xhr.dt', function(e, settings, json) {
                if (!json || !json.stats) return;
                if (window.billingTable && window.billingTable.table().node() !== this) return;
                var fmtNum = function(n) { return Number(n || 0).toLocaleString('id-ID'); };
                $('#billing-stat-jumlah').text(fmtNum(json.stats.jumlah_invoice));
                $('#billing-stat-total').text(formatRupiah(json.stats.total_nominal || 0));
                $.each(json.stats.status || {}, function(status, s) {
                    var $box = $('.billing-stats .bstat[data-status="' + status + '"]');
                    $box.find('[data-stat="total"]').text(formatRupiah(s.total_nominal || 0));
                    $box.find('[data-stat="jumlah"]').text(fmtNum(s.jumlah_invoice));
                    $box.find('[data-stat="kunjungan"]').text(fmtNum(s.kunjungan));
                    // where these rows are in the Alur Pelayanan strip (open stages only)
                    var parts = [];
                    $.each(BILLING_TAHAP_SHORT, function(key, label) {
                        var n = (s.tahap || {})[key] || 0;
                        if (n) parts.push(fmtNum(n) + ' ' + label);
                    });
                    // stage breakdown (e.g. "3 di kasir · 1 di farmasi") as the row tooltip, keeps the box compact
                    if (!$box.attr('data-title')) $box.attr('data-title', $box.attr('title') || '');
                    $box.attr('title', $box.attr('data-title') + (parts.length ? ' — ' + parts.join(' · ') : ''));
                });
                $('.billing-stats .bstat[data-status]').removeClass('active')
                    .filter('[data-status="' + statusFilter + '"]').addClass('active');
            });

            return $selector.DataTable({
            processing: true,
            serverSide: true,
            // Horizontal scroll with Nomor Invoice pinned left, Total + Kekurangan + Aksi pinned right
            scrollX: true,
            scrollCollapse: true,
            // the Asuransi tab starts hidden: skip its first request, it loads when the tab is opened
            deferLoading: deferInitialLoad ? 0 : null,
            autoWidth: false,
            // Pinned columns take ~800px (Invoice + Total + Aksi): only pin what still leaves room to scroll the rest
            fixedColumns: (function() {
                var w = $('#billingTabs').closest('.card-body').width() || window.innerWidth;
                if (w >= 1300) return { left: 1, right: 2 };
                if (w >= 760) return { left: 0, right: 1 };
                return { left: 0, right: 0 };
            })(),
            // own search box lives in the filter row: no "f" here
            dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'>>" + "<'row'<'col-sm-12'tr>>" + "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            drawCallback: function() {
                // Position print menus as fixed so the scroll container doesn't clip them
                $(this.api().table().container()).find('.billing-print-menu [data-toggle="dropdown"]').each(function() {
                    if (!$(this).data('bs.dropdown')) {
                        $(this).dropdown({ popperConfig: { positionFixed: true } });
                    }
                });
            },
            ajax: {
                url: "{{ route('finance.billing.data') }}",
                data: function(d) {
                    d.start_date = startDate;
                    d.end_date = endDate;
                    d.dokter_id = dokterId;
                    d.klinik_id = klinikId;
                    d.status_filter = statusFilter;
                    d.metode_group = metodeGroup;
                    d.cara_bayar = caraBayar;
                    if (pageOnly) d.page_only = 1;
                    pageOnly = false;
                }
            },
            columnDefs: [
                // make the dokter column wrap and allow flexible width (index 2)
                { targets: 2, className: 'wrap-column', responsivePriority: 2 },
                // keep action column no-wrap (index 6, after the Total column)
                { targets: 6, className: 'no-wrap-cell', responsivePriority: 1 },
                // Metode Bayar (index 4) is only shown on the Asuransi tab; every Umum row is "Umum"
                { targets: 4, visible: metodeGroup !== 'umum' }
            ],

            columns: [
                { data: 'invoice_number', name: 'invoice_number', render: function(data, type, row, meta) {
                        if (type === 'display') {
                            var inv = data || row.invoice_number || '';
                            var statusHtml = row.status || '';
                            var badge = '';
                            // "N item diretur" is shown in the Retur column (under the retur amount)
                            if (row.payment_method && String(row.payment_method).toLowerCase() === 'piutang') {
                                // Prefer authoritative piutang relation if available to determine paid vs remaining
                                var piutangRel = null;
                                try {
                                    if (row.invoice && row.invoice.piutangs && Array.isArray(row.invoice.piutangs) && row.invoice.piutangs.length) {
                                        piutangRel = row.invoice.piutangs[0];
                                    } else if (row.piutang) {
                                        piutangRel = row.piutang;
                                    }
                                } catch(e) { piutangRel = null; }

                                if (piutangRel) {
                                    var ps = String(piutangRel.payment_status || '').toLowerCase();
                                    if (ps === 'paid') {
                                        badge = '<span class="badge badge-success">Lunas</span>';
                                    } else if (ps === 'partial') {
                                        badge = '<span class="badge badge-warning">Belum Lunas</span>';
                                    } else {
                                        badge = '<span class="badge badge-info">Piutang</span>';
                                    }
                                } else {
                                    // Fallback to server status text
                                    var plainFromServer = $('<div>').html(statusHtml).text() || '';
                                    var sLower = String(plainFromServer).toLowerCase();
                                    if (sLower.indexOf('lunas') !== -1) {
                                        badge = '<span class="badge badge-success">Lunas</span>';
                                    } else if (sLower.indexOf('belum lunas') !== -1) {
                                        badge = '<span class="badge badge-warning">Belum Lunas</span>';
                                    } else {
                                        badge = '<span class="badge badge-info">Piutang</span>';
                                    }
                                }
                            } else if (statusHtml) {
                                var plain = $('<div>').html(statusHtml).text();
                                var s = String(plain).toLowerCase();
                                var cls = 'badge-secondary';
                                if (s.indexOf('belum lunas') !== -1) {
                                    cls = 'badge-warning';
                                } else if (s.indexOf('lunas') !== -1) {
                                    cls = 'badge-success';
                                } else if (s.indexOf('piutang') !== -1) {
                                    cls = 'badge-info';
                                } else if (s.indexOf('belum transaksi') !== -1) {
                                    cls = 'badge-danger';
                                } else if (s.indexOf('terhapus') !== -1) {
                                    cls = 'badge-secondary';
                                }
                                badge = '<span class="badge ' + cls + '">' + escapeHtml(plain) + '</span>';
                            }

                            // Build invoice cell with invoice number + badge stacked, and a right-aligned three-dots dropdown
                            // Same layout as E-Resep: number / payment status / tahap (klinik_logo_url / nama_klinik are server-escaped)
                            var klinikLogo = row.klinik_logo_url
                                ? '<img src="' + row.klinik_logo_url + '" alt="' + (row.nama_klinik || '') + '" title="' + (row.nama_klinik || '') + '" class="klinik-logo">'
                                : '';
                            if ($.trim(inv) === '-') inv = '';
                            var payLabel = badge ? $('<div>').html(badge).text() : '';
                            var html = '<div class="invoice-cell alur-cell">';
                            html += '<div class="alur-cell-id">' + klinikLogo + (inv ? '<span>' + escapeHtml(inv) + '</span>' : '<span class="text-muted font-weight-normal">Belum ada invoice</span>')
                                + belovaPeringatanDokter(row.kurang_dokter) + '</div>';
                            // Tahap pelayanan (left) + status pembayaran (right) in one row; no separate Status column
                            html += '<div class="billing-status-row">' + AlurPelayanan.placeholder(row.id, { lab: false })
                                + (payLabel ? '<div class="alur-cell-meta">' + AlurPelayanan.payHtml(payLabel) + '</div>' : '') + '</div>';
                            html += '</div>';
                            return html;
                        }
                        return data;
                    }
                },
                { data: null, name: 'nama_pasien', render: function(data, type, row, meta) {
                        if (type === 'display') {
                            // nama_pasien / catatan_pasien arrive already HTML-escaped from the server
                            var name = row.nama_pasien || '';
                            var statusPasien = String(row.status_pasien || '').trim();
                            var statusAkses = String(row.status_akses || '').trim();

                            // Status icons, same style as Rawat Jalan index
                            function iconCircle(bg, icon, title) {
                                return '<span class="status-pasien-icon d-inline-flex align-items-center justify-content-center ml-1" style="width: 20px; height: 20px; background-color: ' + bg + '; border-radius: 50%;" title="' + title + '"><i class="fas ' + icon + ' text-white" style="font-size: 11px;"></i></span>';
                            }
                            var statusIcons = '';
                            var spLower = statusPasien.toLowerCase();
                            if (spLower.indexOf('vip') !== -1) statusIcons += iconCircle('#FFD700', 'fa-crown', 'VIP Member');
                            else if (spLower.indexOf('familia') !== -1) statusIcons += iconCircle('#32CD32', 'fa-users', 'Familia Member');
                            else if (spLower.indexOf('black') !== -1) statusIcons += iconCircle('#2F2F2F', 'fa-credit-card', 'Black Card Member');
                            else if (spLower.indexOf('red') !== -1) statusIcons += iconCircle('#FF0000', 'fa-exclamation-triangle', 'Red Flag');
                            var saLower = statusAkses.toLowerCase();
                            if (saLower.indexOf('akses cepat') !== -1 || saLower.indexOf('akses_cepat') !== -1 || saLower.indexOf('akses-cep') !== -1) {
                                statusIcons += iconCircle('#007BFF', 'fa-wheelchair', 'Akses Cepat');
                            }
                            if (row.employee_id) statusIcons += iconCircle('#10b981', 'fa-id-badge', 'Employee');

                            var newVisitBadge = parseInt(row.is_first_visit || 0, 10) === 1
                                ? ' <span class="badge badge-primary blinking ml-1" style="font-size:10px; line-height:1; padding:3px 6px; border-radius:999px; vertical-align:middle;" title="Visit pertama pasien">NEW</span>'
                                : '';

                            var html = '<div class="patient-name-cell d-flex flex-column">';
                            html += '<div class="d-inline-flex align-items-center font-weight-bold">' + name + newVisitBadge + statusIcons + '</div>';
                            // sub line: "No RM - notes" (both already HTML-escaped by the server)
                            var noRm = $.trim(String(row.no_rm || ''));
                            if (noRm === '-') noRm = '';
                            var catatan = $.trim(row.catatan_pasien || '');
                            var subLine = [noRm, catatan].filter(function(v) { return v !== ''; }).join(' - ');
                            if (subLine) html += '<small class="pasien-notes-preview">' + subLine + '</small>';

                            html += '</div>';
                            return html;
                        }
                        return row.nama_pasien;
                    }
                },
                { data: 'dokter', name: 'dokter', render: function(data, type, row, meta) {
                        if (type === 'display') {
                            // Same format as the Rawat Jalan table: bold name, spesialisasi as colored small text.
                            var decodeHtml = function(str) { return $('<textarea/>').html(str || '').text(); };
                            var nama = decodeHtml(row.dokter_nama || '') || '-';
                            var spes = decodeHtml(row.dokter_spesialisasi || '');
                            var badgeClass = (spes && window.spesialisasiColorMap && window.spesialisasiColorMap[spes]) || 'badge-light text-dark';
                            // Reuse the per-specialization badge color as a text color (light badge -> muted text)
                            var textClass = badgeClass.indexOf('badge-light') !== -1
                                ? 'text-secondary'
                                : badgeClass.replace(/badge-/g, 'text-');
                            // neutral spesialisasi: red/blue here read as an error / a link
                            var spesHtml = spes ? '<small class="text-muted d-block">' + escapeHtml(spes) + '</small>' : '';
                            // name without the gelar after the first comma; full name in the tooltip
                            var namaPendek = nama.split(',')[0];
                            return '<div class="dokter-cell" title="' + escapeHtml(nama) + '">' + escapeHtml(namaPendek) + spesHtml + '</div>';
                        }
                        return data;
                    }
                },
                { data: 'tanggal_visit', name: 'tanggal_visit', render: function(data, type, row, meta) {
                        if (type === 'display') {
                            var dateText = data || row.tanggal_visit || '';
                            return '<div class="tanggal-cell">' + escapeHtml(dateText) + '</div>';
                        }
                        return data || row.tanggal_visit;
                    }
                },
                { data: 'metode_bayar_nama', name: 'metode_bayar_nama', orderable: false, searchable: false, render: function(data, type, row) {
                        var metode = data || '';
                        if (type !== 'display') return metode;
                        if (!metode || metode === '-') return '-';
                        var iconClass = row.metode_bayar_is_asuransi ? 'fas fa-credit-card' : 'fas fa-money-bill-wave';
                        return '<span class="d-inline-flex align-items-center"><i class="' + iconClass + ' mr-2"></i><span>' + metode + '</span></span>'; // metode is already escaped server-side
                    }
                },
                // Total tagihan + kekurangan + retur in one cell
                { data: null, name: 'total_amount', orderable: false, searchable: false, className: 'no-wrap-cell', render: function(data, type, row, meta) {
                        var amounts = billingRowAmounts(row);
                        var totalVal = amounts.total;
                        if (type !== 'display') return totalVal;
                        var retur = Number((row.invoice && row.invoice.retur_amount) || 0) || 0;
                        var returnedItems = Number((row.invoice && row.invoice.returned_items_count) || 0) || 0;
                        var rem = (totalVal > 0 && amounts.rem !== null && amounts.rem > 0) ? amounts.rem : 0;
                        if (totalVal <= 0 && !row.invoice) return '<div class="billing-total-cell"><div class="billing-total-line"><span></span><span class="text-muted">-</span></div></div>';
                        var isLunas = totalVal <= 0
                            // zero total (e.g. free voucher): green once the invoice is settled (status "Lunas")
                            ? $.trim($('<div>').html(row.status || '').text()).toLowerCase() === 'lunas'
                            : (amounts.rem !== null && amounts.rem <= 0);
                        var html = '<div class="billing-total-cell">';
                        // each line: label left, nominal right
                        html += '<div class="billing-total-line font-weight-bold' + (isLunas ? ' text-success' : '') + '"><span></span><span>' + (totalVal > 0 ? formatRupiah(totalVal) : 'Rp 0') + '</span></div>';
                        if (rem > 0) html += '<div class="billing-total-line billing-total-sub text-danger"><span>Kekurangan</span><span>' + formatRupiah(rem) + '</span></div>';
                        if (retur > 0 || returnedItems > 0) {
                            html += '<div class="billing-total-line billing-total-sub text-danger"><span>Retur'
                                + (returnedItems > 0 ? ' <span class="text-muted font-weight-normal">(' + escapeHtml(String(returnedItems)) + ' item)</span>' : '')
                                + '</span><span>- ' + formatRupiah(retur) + '</span></div>';
                        }
                        return html + '</div>';
                    }
                },
                { data: 'action', name: 'action', orderable: false, searchable: false, responsivePriority: 1,
                    render: function(data, type, row, meta) {
                        if (type === 'display' && data) {
                            // create a temporary container to manipulate the HTML safely
                            var $container = $('<div>').html(data);
                            // Map text to icons and set accessible titles
                            $container.find('a, button').each(function() {
                                var $el = $(this);
                                // ensure anchor billing links open in new tab
                                try { if ($el.is('a')) $el.attr('target', '_blank'); } catch(e) {}
                                if ($el.data('no-icon')) return;
                                // remove spacing utilities and inline margins so btn-group packs buttons tightly
                                $el.css({ 'margin-left': '', 'margin-right': '' });
                                $el.removeClass('mr-1 ml-1 ml-2 mr-2');
                                // ensure consistent small button styling inside group
                                $el.addClass('btn btn-sm');
                                var text = $el.text().trim();
                                if (/lihat\s*billing/i.test(text)) { $el.html('<i class="fas fa-file-invoice-dollar mr-1" aria-hidden="true"></i>Billing'); $el.attr('title', 'Lihat Billing'); }
                                else if (/cetak\s*nota\s*v?2/i.test(text)) { $el.html('<i class="ti-printer" aria-hidden="true"></i>'); $el.attr('title', 'Cetak Nota v2'); }
                                else if (/cetak\s*nota/i.test(text)) { $el.html('<i class="ti-printer" aria-hidden="true"></i>'); $el.attr('title', 'Cetak Nota'); }
                                else if (/edit/i.test(text)) { $el.html('<i class="ti-pencil" aria-hidden="true"></i>'); $el.attr('title', 'Edit'); }
                                else if (/hapus|delete|remove/i.test(text) && $el.find('i').length === 0) { $el.html('<i class="ti-trash" aria-hidden="true"></i>'); $el.attr('title', 'Hapus'); }
                                $el.attr('aria-label', $el.attr('title') || text);
                            });


                            // Collect print links into a "Cetak" dropdown (Cetak Nota / Cetak Invoice)
                            var $printItems = $();
                            $container.find('a, button').each(function() {
                                var $el = $(this);
                                var s = ($el.attr('title') || '') + ' ' + ($el.text() || '');
                                var label = /cetak\s*nota\s*v?2/i.test(s) ? 'Cetak Invoice' : (/cetak\s*nota/i.test(s) ? 'Cetak Nota' : '');
                                if (!label) return;
                                var $item = $('<a class="dropdown-item billing-print-item"></a>').attr('href', $el.attr('href') || '#').text(label);
                                if ($el.attr('onclick')) $item.attr('onclick', $el.attr('onclick'));
                                $printItems = $printItems.add($item);
                            });

                            // Group the remaining action buttons into a btn-group for compact layout
                            var $buttons = $container.find('a, button').filter(function() {
                                var t = ($(this).text() || '').trim();
                                var title = ($(this).attr('title') || '').trim();
                                return !(/cetak\s*nota/i.test(t) || /cetak\s*nota/i.test(title));
                            });
                            if ($buttons.length || $printItems.length) {
                                var $group = $('<div class="btn-group" role="group"></div>');
                                $buttons.each(function() { $group.append($(this)); });

                                // Append "Terima" button ONLY when there is an actual Piutang record
                                // with payment_status unpaid/partial and there is remaining amount > 0.
                                try {
                                    var invoice = '';
                                    var piutang = null;
                                    if (row && row.invoice) {
                                        invoice = row.invoice.invoice_number || row.invoice_number || '';
                                        if (row.invoice.piutangs && Array.isArray(row.invoice.piutangs) && row.invoice.piutangs.length) {
                                            piutang = row.invoice.piutangs[0];
                                        } else if (row.invoice.piutang) {
                                            piutang = row.invoice.piutang;
                                        }
                                    }

                                    if (piutang) {
                                        var piutangId = piutang.id || '';
                                        var amount = (piutang.amount !== undefined && piutang.amount !== null) ? piutang.amount : 0;
                                        var paid = (piutang.paid_amount !== undefined && piutang.paid_amount !== null) ? piutang.paid_amount : 0;
                                        var status = (piutang.payment_status || piutang.status || '').toString().toLowerCase();

                                        var remainingPiutang = Number(amount) - Number(paid);
                                        if (!isFinite(remainingPiutang) || remainingPiutang < 0) remainingPiutang = 0;

                                        var statusEligible = (status === 'unpaid' || status === 'partial' || status === '');
                                        if (piutangId && remainingPiutang > 0 && statusEligible) {
                                            var $terima = $('<button type="button" class="btn btn-sm btn-success btn-terima-pembayaran"></button>');
                                            $terima.attr('data-id', piutangId);
                                            $terima.attr('data-amount', amount);
                                            $terima.attr('data-paid', paid);
                                            $terima.attr('data-invoice', invoice);
                                            $terima.html('Lunasi');

                                            var $billingBtn = $group.find('a,button').filter(function() {
                                                var t = ($(this).attr('title') || '').toLowerCase();
                                                var txt = ($(this).text() || '').toLowerCase();
                                                if (t.indexOf('lihat billing') !== -1) return true;
                                                if (txt.indexOf('billing') !== -1) return true;
                                                return false;
                                            }).first();
                                            if ($billingBtn && $billingBtn.length) {
                                                $billingBtn.after($terima);
                                            } else {
                                                $group.append($terima);
                                            }
                                        }
                                    }
                                } catch (e) { /* ignore */ }

                                if ($printItems.length) {
                                    var $printMenu = $('<div class="btn-group billing-print-menu" role="group">'
                                        + '<button type="button" class="btn btn-sm btn-light dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Print" aria-label="Print"><i class="ti-printer mr-1" aria-hidden="true"></i>Print</button>'
                                        + '<div class="dropdown-menu dropdown-menu-right"></div>'
                                        + '</div>');
                                    $printMenu.find('.dropdown-menu').append($printItems);
                                    $group.append($printMenu);
                                }

                                // Admin / correction actions (Edit, Tambah Item, Batal Retur, Batal Bayar, Hapus, Restore, Permanent Delete)
                                // go into one "Lainnya" dropdown. The items keep their classes + data-* so the delegated click handlers still work.
                                var lainnyaDefs = [
                                    ['.btn-admin-edit-invoice', 'fas fa-pen', 'Edit Invoice', ''],
                                    ['.btn-tambah-item-lunas', 'fas fa-plus', 'Tambah Item', ''],
                                    ['.btn-batal-retur-from-row', 'fas fa-ban', 'Batal Retur', ''],
                                    ['.btn-batal-bayar', 'fas fa-times-circle', 'Batal Bayar', 'text-danger'],
                                    ['.btn-restore-visitation', 'fas fa-trash-restore', 'Restore', ''],
                                    ['.btn-trash-visitation', 'ti-trash', 'Hapus', 'text-danger'],
                                    ['.btn-force-visitation', 'fas fa-trash-alt', 'Permanent Delete', 'text-danger']
                                ];
                                var $lainnyaItems = $();
                                var lastWasKoreksi = false;
                                $.each(lainnyaDefs, function(i, def) {
                                    $group.find(def[0]).each(function() {
                                        var $src = $(this);
                                        var isDelete = /trash|restore|force/.test(def[0]);
                                        // divider between the correction actions and the delete actions
                                        if (isDelete && lastWasKoreksi) { $lainnyaItems = $lainnyaItems.add('<div class="dropdown-divider"></div>'); lastWasKoreksi = false; }
                                        if (!isDelete) lastWasKoreksi = true;
                                        var $item = $('<button type="button"></button>');
                                        $.each(this.attributes, function() {
                                            if (/^data-/.test(this.name) && this.name !== 'data-no-icon') $item.attr(this.name, this.value);
                                        });
                                        $item.attr('class', 'dropdown-item ' + def[0].slice(1) + (def[3] ? ' ' + def[3] : ''))
                                            .attr('title', $src.attr('title') || def[2])
                                            .html('<i class="' + def[1] + ' fa-fw mr-2" aria-hidden="true"></i>' + def[2]);
                                        $lainnyaItems = $lainnyaItems.add($item);
                                        $src.remove();
                                    });
                                });
                                if ($lainnyaItems.length) {
                                    var $lainnya = $('<div class="btn-group billing-print-menu billing-lainnya-menu" role="group">'
                                        + '<button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Aksi lainnya">Lainnya</button>'
                                        + '<div class="dropdown-menu dropdown-menu-right"></div>'
                                        + '</div>');
                                    $lainnya.find('.dropdown-menu').append($lainnyaItems);
                                    $group.append($lainnya);
                                }

                                return $group.prop('outerHTML');
                            }

                            return $container.html();
                        }
                        return data;
                    }
                },
                
            ],
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data per halaman",
                zeroRecords: "Tidak ada data yang ditemukan",
                info: "_START_–_END_ dari _TOTAL_ kunjungan",
                infoEmpty: "Tidak ada data yang tersedia",
                infoFiltered: "",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Selanjutnya",
                    previous: "Sebelumnya"
                },
                processing: "Memproses..."
            },
            // Adjusted ordering index after merging No. RM into Nama Pasien
            order: [[0, 'desc']]
            });
        }

        billingTableUmum = createBillingTable($('#datatable-billing-umum'), 'umum');
        billingTableAsuransi = createBillingTable($('#datatable-billing-asuransi'), 'asuransi', true);

        // Tahap Pelayanan strip + row badges (same as Rawat Jalan / E-Resep)
        AlurPelayanan.init({
            filters: function () {
                // follow the visible tab so the strip counts the same visits as the table / cards
                var group = ($('#billingTabs .nav-link.active').attr('id') === 'billing-tab-asuransi') ? 'asuransi' : 'umum';
                return { start_date: startDate, end_date: endDate, dokter_id: dokterId || '', klinik_id: klinikId || '', metode_group: group };
            }
        });
        AlurPelayanan.attach(billingTableUmum);
        AlurPelayanan.attach(billingTableAsuransi);

        // Keep a global active pointer for lazy-loaded modal script compatibility
        window.billingTableUmum = billingTableUmum;
        window.billingTableAsuransi = billingTableAsuransi;
        setActiveBillingTableGlobal();

        // Raise the Aksi cell while its print menu is open so the next rows' pinned cells don't cover it
        $(document).on('show.bs.dropdown', '.billing-print-menu', function() {
            $(this).closest('td').addClass('billing-menu-open');
        }).on('hidden.bs.dropdown', '.billing-print-menu', function() {
            $(this).closest('td').removeClass('billing-menu-open');
        });

        // Header follows the body: the Alur badges fill in after the draw and the window can be resized / rotated,
        // both change column widths after DataTables measured them
        if (window.ResizeObserver) {
            [billingTableUmum, billingTableAsuransi].forEach(function(t) {
                if (!t) return;
                var timer = null;
                new ResizeObserver(function() {
                    clearTimeout(timer);
                    timer = setTimeout(function() { if ($(t.table().node()).is(':visible')) t.columns.adjust(); }, 120);
                }).observe(t.table().node());
            });
        }

        // Adjust columns when switching tabs (DataTables needs this for hidden tables)
        $('#billingTabs a[data-toggle="tab"]').on('shown.bs.tab', function() {
            setActiveBillingTableGlobal();
            AlurPelayanan.refresh();
            try {
                var t = window.billingTable;
                if (t) {
                    t.columns.adjust();
                    // the hidden tab isn't refreshed in the background (filters may have changed), so reload it from page 1
                    t.ajax.reload(null, true);
                }
            } catch(e) {}
        });

        // Auto-reload every 15 seconds: only the visible tab's table, and only while the browser tab is visible
        // Paused while the user is in the middle of something: a redraw would close an open Print / Lainnya menu
        function billingUserBusy() {
            return $('.modal.show').length > 0
                || $('.billing-dt-wrap .dropdown-menu.show, .dtfc-fixed-right .dropdown-menu.show').length > 0
                || (window.Swal && typeof Swal.isVisible === 'function' && Swal.isVisible());
        }
        setInterval(function() {
            if (document.hidden || billingUserBusy()) return;
            try {
                if (window.billingTable) window.billingTable.ajax.reload(null, false); // keep current page position
            } catch(e) {}
            fetchTabCounts();
        }, 15000); // 15000 milliseconds = 15 seconds

        // Catch up right away when the user comes back to this browser tab
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) return;
            try {
                if (window.billingTable) window.billingTable.ajax.reload(null, false);
            } catch(e) {}
            fetchTabCounts();
        });

        // Expose config used by lazy-loaded modal script
        // Spesialisasi colors shared with the Rawat Jalan table (Dokter column)
        window.spesialisasiColorMap = {!! json_encode(\App\Models\ERM\Dokter::spesialisasiColorMap()) !!};

        window.financeBillingIndexConfig = {
            oldFinNotifsUrl: '{{ route("finance.notifications.old") }}',
            markFinReadBase: '{{ url("finance/notifications") }}',
            piutangReceiveBase: '{{ url('/finance/piutang') }}',
            ermPasiensSelect2Url: '{{ route("erm.pasiens.select2") }}',
            ermPasienMerchandiseBaseUrl: '{{ url("erm/pasiens") }}',
            merchandiseCatalogUrl: '{{ route("erm.merchandises.catalog") }}',
            merchandiseBaseUrl: '{{ url("erm/merchandises") }}',
            ermRawatjalanMerchandiseStockOutUrl: '{{ route("erm.rawatjalans.merchandise.stock-out") }}',
            csrfToken: '{{ csrf_token() }}'
        };

        var billingIndexModalsUrl = '{{ route('finance.billing.index-modals') }}';
        var billingIndexModalsScriptUrl = '{{ asset('js/finance/billing/index-modals.js') }}?v={{ filemtime(public_path('js/finance/billing/index-modals.js')) }}';
        window.__billingIndexLazyAssetsReady = false;
        window.__billingIndexLazyAssetsPromise = null;

        function loadScriptOnce(src) {
            return new Promise(function(resolve, reject) {
                if (!src) return reject(new Error('Missing script src'));
                if (document.querySelector('script[data-src="' + src + '"]')) return resolve();
                var s = document.createElement('script');
                s.src = src;
                s.async = true;
                s.setAttribute('data-src', src);
                s.onload = function() { resolve(); };
                s.onerror = function() { reject(new Error('Failed to load script: ' + src)); };
                document.head.appendChild(s);
            });
        }

        function ensureBillingIndexLazyAssets() {
            if (window.__billingIndexLazyAssetsPromise) return window.__billingIndexLazyAssetsPromise;

            window.__billingIndexLazyAssetsPromise = new Promise(function(resolve, reject) {
                var $container = $('#billing-index-modal-container');
                if (!$container.length) {
                    $('body').append('<div id="billing-index-modal-container"></div>');
                    $container = $('#billing-index-modal-container');
                }

                var needHtml = ($('#modalOldNotificationsFinance').length === 0 || $('#modalPdfPreview').length === 0 || $('#modalTerimaPembayaran').length === 0);
                needHtml = needHtml || ($('#modalMerchandiseStockOut').length === 0);
                var htmlPromise = needHtml
                    ? $.get(billingIndexModalsUrl).then(function(html) { $container.html(html); })
                    : Promise.resolve();

                Promise.resolve(htmlPromise)
                    .then(function() { return loadScriptOnce(billingIndexModalsScriptUrl); })
                    .then(function() {
                        window.__billingIndexLazyAssetsReady = true;
                        if (window.financeBillingIndexModals && typeof window.financeBillingIndexModals.init === 'function') {
                            window.financeBillingIndexModals.init();
                        }
                        resolve();
                    })
                    .catch(reject);
            });

            return window.__billingIndexLazyAssetsPromise;
        }

        // ---- Billing create in a modal (iframe with ?embed=1) ----
        function billingEmbedUrl(href) {
            var u = new URL(href, window.location.href);
            u.searchParams.set('embed', '1');
            return u.toString();
        }

        function openBillingCreateModal(href, title) {
            var $modal = $('#modalBillingCreate');
            $('#modalBillingCreateLabel').text(title || 'Billing');
            $('#billingCreateOpenTab').attr('href', href);
            $modal.find('.billing-create-loading').show();
            $('#billingCreateFrame').attr('src', billingEmbedUrl(href));
            $('body').addClass('billing-create-open');
            $modal.modal('show');
        }

        $('#billingCreateFrame').on('load', function() {
            if (this.getAttribute('src') !== 'about:blank') {
                $('#modalBillingCreate .billing-create-loading').hide();
            }
        });

        // Plain click opens the modal; Ctrl/Cmd/Shift+click and middle-click still open a new tab
        $(document).on('click', '.btn[title="Lihat Billing"]', function(e) {
            if (e.ctrlKey || e.metaKey || e.shiftKey || e.which === 2) return;
            var href = $(this).attr('href') || $(this).data('href') || '';
            if (!href || href === '#') return;
            e.preventDefault();

            var title = 'Billing';
            try {
                var $tr = $(this).closest('tr');
                var dt = window.billingTable;
                var rowData = (dt && $tr.length) ? dt.row($tr).data() : null;
                if (rowData) {
                    var nama = $('<div>').html(rowData.nama_pasien || '').text();
                    var inv = rowData.invoice_number && rowData.invoice_number !== '-' ? ' - ' + rowData.invoice_number : '';
                    title = 'Billing: ' + nama + inv;
                }
            } catch (err) {}

            openBillingCreateModal(href, title);
        });

        $('#billingCreateCloseBtn').on('click', function() {
            $('#modalBillingCreate').modal('hide');
        });

        // The embedded page's own "Tutup" button asks us to close the modal
        window.addEventListener('message', function(e) {
            if (e.origin !== window.location.origin) return;
            if (e.data && e.data.type === 'billing-embed:close') {
                $('#modalBillingCreate').modal('hide');
            }
            // the embedded page shows its own loading overlay; avoid two spinners at once
            if (e.data && e.data.type === 'billing-embed:ready') {
                $('#modalBillingCreate .billing-create-loading').hide();
            }
        });

        $('#modalBillingCreate').on('hidden.bs.modal', function() {
            $('body').removeClass('billing-create-open');
            // unload the page so its timers/requests stop, then refresh the list and tab badges
            $('#billingCreateFrame').attr('src', 'about:blank');
            try {
                if (window.billingTable) window.billingTable.ajax.reload(null, false);
            } catch (err) {}
            fetchTabCounts();
        });

        // Delegate handlers for visitation-level actions (trash/restore/force)
        $(document).on('click', '.btn-trash-visitation', function() {
            var id = $(this).data('id');
            // name the visit, so it is clear which billing goes to trash
            var row = null;
            try { row = window.billingTable.row($(this).closest('tr')).data(); } catch (e) {}
            var detail = '';
            if (row) {
                var inv = $.trim(row.invoice_number || '');
                // nama_pasien / no_rm come HTML-escaped from the server
                detail = '<b>' + (row.nama_pasien || '-') + '</b>' + (row.no_rm ? ' (' + row.no_rm + ')' : '')
                    + '<br>' + (inv && inv !== '-' ? escapeHtml(inv) + ' · ' : 'Belum ada invoice · ') + escapeHtml(row.tanggal_visit || '')
                    + '<br><small class="text-muted">Billing bisa dikembalikan lagi dari status Terhapus.</small>';
            }
            Swal.fire({
                title: 'Pindahkan billing ke trash?',
                html: detail,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, pindahkan',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.value) {
                    trashVisitation(id, {});
                }
            });
        });

        function trashVisitation(id, extra) {
            $.post("{{ url('/finance/billing/visitation/') }}/" + id + "/trash", $.extend({_token: '{{ csrf_token() }}'}, extra))
            .done(function(res) {
                Swal.fire('Sukses', res.message, 'success');
                reloadBillingTables(true);
                fetchTabCounts();
            }).fail(function(xhr) {
                var res = xhr && xhr.responseJSON;
                if (xhr.status === 409 && res && res.needs_confirm) {
                    confirmTrashPaid(id, res);
                    return;
                }
                var msg = (res && res.errors && res.errors.reason && res.errors.reason[0]) || (res && res.message) || 'Terjadi kesalahan';
                Swal.fire('Gagal', msg, 'error');
            });
        }

        // Paid invoice: Admin sees what will be undone and must give a reason
        function confirmTrashPaid(id, info) {
            var rp = function (v) { return 'Rp ' + Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 }); };
            var esc = function (v) { return $('<div>').text(v == null ? '' : String(v)).html(); };
            var obat = (info.obat || []).map(function (o) { return '<li>' + esc(o.nama) + ' &times; ' + esc(o.qty) + '</li>'; }).join('');
            var html = '<div style="text-align:left;font-size:.9rem">'
                + '<p>Invoice <b>' + esc(info.invoice_number) + '</b> sudah diproses pembayaran '
                + '(total ' + rp(info.total) + ', dibayar ' + rp(info.amount_paid) + ').</p>'
                + '<p class="mb-1">Jika dihapus, sistem akan:</p><ul style="padding-left:1.2rem">'
                + '<li>Menghapus <b>' + info.kas_count + '</b> catatan kas (net ' + rp(info.kas_net) + ')</li>'
                + (info.omset ? '<li>Mengeluarkan invoice dari <b>omset</b></li>' : '')
                + (info.piutang_count > 0 ? '<li>Menghapus <b>' + info.piutang_count + '</b> data piutang</li>' : '')
                + (obat ? '<li>Mengembalikan stok:<ul>' + obat + '</ul></li>' : '')
                + '<li>Status invoice kembali <b>Belum Dibayar</b>, billing pindah ke trash</li>'
                + '</ul><p class="text-danger mb-1"><b>Uang yang sudah diterima tidak otomatis dikembalikan ke pasien.</b></p></div>';
            Swal.fire({
                title: 'Hapus invoice yang sudah lunas?',
                html: html,
                icon: 'warning',
                input: 'textarea',
                inputPlaceholder: 'Alasan penghapusan (wajib)',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus',
                confirmButtonColor: '#d33',
                cancelButtonText: 'Batal',
                inputValidator: function (value) {
                    if (!value || value.trim().length < 5) return 'Alasan minimal 5 karakter';
                }
            }).then(function (result) {
                if (result.value) {
                    trashVisitation(id, { confirm_paid: 1, reason: result.value.trim() });
                }
            });
        }

        // Retur approved by mistake: cancel the newest retur of this invoice (dialog lives in the retur modal partial)
        $(document).on('click', '.btn-batal-retur-from-row', function () {
            if (typeof window.openReturCancel === 'function') {
                window.openReturCancel($(this).data('retur-id'), $(this).data('retur-number'), function () { fetchTabCounts(); });
            }
        });

        // Admin: void the payment but keep the billing (it can be changed and paid again)
        $(document).on('click', '.btn-batal-bayar', function () {
            batalBayar($(this).data('visitation-id'), {});
        });

        function batalBayar(id, extra) {
            $.post("{{ url('/finance/billing/visitation/') }}/" + id + "/batal-bayar", $.extend({_token: '{{ csrf_token() }}'}, extra))
            .done(function (res) {
                Swal.fire('Pembayaran dibatalkan', res.message, 'success');
                reloadBillingTables(true);
                fetchTabCounts();
            }).fail(function (xhr) {
                var res = xhr && xhr.responseJSON;
                if (xhr.status === 409 && res && res.needs_confirm) {
                    confirmBatalBayar(id, res);
                    return;
                }
                var msg = (res && res.errors && res.errors.reason && res.errors.reason[0]) || (res && res.message) || 'Terjadi kesalahan';
                if (xhr.status === 423) {
                    // a business rule, not an error: say what to do and offer the way there
                    Swal.fire({
                        title: 'Belum bisa dibatalkan',
                        text: msg,
                        icon: 'info',
                        showCancelButton: true,
                        confirmButtonText: 'Buka daftar retur',
                        cancelButtonText: 'Tutup'
                    }).then(function (r) { if (r && r.value) $('#btn-retur-pembelian').trigger('click'); });
                    return;
                }
                Swal.fire('Gagal', msg, 'error');
            });
        }

        function confirmBatalBayar(id, info) {
            var rp = function (v) { return 'Rp ' + Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 }); };
            var esc = function (v) { return $('<div>').text(v == null ? '' : String(v)).html(); };
            var obat = (info.obat || []).map(function (o) { return '<li>' + esc(o.nama) + ' &times; ' + esc(o.qty) + '</li>'; }).join('');
            var html = '<div style="text-align:left;font-size:.9rem">'
                + '<p>Invoice <b>' + esc(info.invoice_number) + '</b> (total ' + rp(info.total) + ', dibayar ' + rp(info.amount_paid) + ').</p>'
                + '<p class="mb-1">Sistem akan:</p><ul style="padding-left:1.2rem">'
                + '<li>Menghapus <b>' + info.kas_count + '</b> catatan kas (net ' + rp(info.kas_net) + ')</li>'
                + (info.omset ? '<li>Mengeluarkan invoice dari <b>omset</b> (masuk lagi di tanggal pembayaran baru)</li>' : '')
                + (info.piutang_count > 0 ? '<li>Menghapus <b>' + info.piutang_count + '</b> data piutang</li>' : '')
                + (obat ? '<li>Mengembalikan stok:<ul>' + obat + '</ul></li>' : '')
                + '<li>Status invoice kembali <b>Belum Dibayar</b>, <b>billing tetap ada</b> dan bisa diubah</li>'
                + '</ul><p class="text-danger mb-1"><b>Uang yang sudah diterima tidak otomatis dikembalikan ke pasien.</b> Setelah ini proses pembayaran lagi dari halaman Billing.</p></div>';
            Swal.fire({
                title: 'Batalkan pembayaran?',
                html: html,
                icon: 'warning',
                input: 'textarea',
                inputPlaceholder: 'Alasan pembatalan (wajib)',
                showCancelButton: true,
                confirmButtonText: 'Ya, batalkan pembayaran',
                confirmButtonColor: '#d33',
                cancelButtonText: 'Tutup',
                inputValidator: function (value) {
                    if (!value || value.trim().length < 5) return 'Alasan minimal 5 karakter';
                }
            }).then(function (result) {
                if (result.value) {
                    batalBayar(id, { confirm: 1, reason: result.value.trim() });
                }
            });
        }

        // Lazy-load billing index modals and their handlers
        $(document).on('click', '#btn-old-notifs-finance', function (e) {
            if (window.__billingIndexLazyAssetsReady) return;
            e.preventDefault();
            e.stopImmediatePropagation();
            ensureBillingIndexLazyAssets().then(function () {
                if (window.financeBillingIndexModals) {
                    $('#modalOldNotificationsFinance').modal('show');
                    window.financeBillingIndexModals.loadOldFinNotifications();
                }
            });
        });

        function escapeHtml(unsafe) {
            return String(unsafe).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
        }

        // Lazy-load on first PDF preview click
        $(document).on('click', '.billing-print-item', function (e) {
            if (window.__billingIndexLazyAssetsReady) return;
            var $el = $(this);
            var txt = ($el.text() || '').trim();
            if (!/cetak/i.test(txt)) return;

            e.preventDefault();
            e.stopImmediatePropagation();

            var href = $el.attr('href') || $el.data('href') || '';
            ensureBillingIndexLazyAssets().then(function () {
                if (!href || href === '#') {
                    // Let the lazy-loaded handler deal with onclick fallbacks
                    $el.trigger('click');
                    return;
                }

                if (window.financeBillingIndexModals) {
                    window.financeBillingIndexModals.openPdfPreviewByHref(href);
                }
            });
        });

        // Lazy-load on first Terima Pembayaran click
        $(document).on('click', '.btn-terima-pembayaran', function (e) {
            if (window.__billingIndexLazyAssetsReady) return;
            e.preventDefault();
            e.stopImmediatePropagation();

            var $btn = $(this);
            ensureBillingIndexLazyAssets().then(function () {
                if (window.financeBillingIndexModals) {
                    window.financeBillingIndexModals.openTerimaPembayaranModal({
                        id: $btn.data('id'),
                        amount: $btn.data('amount'),
                        paid: $btn.data('paid') || 0,
                        invoice: $btn.data('invoice')
                    });
                }
            });
        });

        // Daftarkan Kunjungan uses the shared modal (erm.rawatjalans.partials.modal-daftar-kunjungan)
        $(document).on('rj:visitation-registered', function () {
            reloadBillingTables(true);
            fetchTabCounts();
        });

        $(document).on('click', '#btn-merchandise-stock-out', function (e) {
            if (!window.__billingIndexLazyAssetsReady) {
                e.preventDefault();
                e.stopImmediatePropagation();
                ensureBillingIndexLazyAssets().then(function () {
                    if (window.financeBillingIndexModals && typeof window.financeBillingIndexModals.openMerchandiseStockOutModal === 'function') {
                        window.financeBillingIndexModals.openMerchandiseStockOutModal();
                    }
                }).catch(function (err) {
                    // The modal markup/script itself failed to load: show why instead of doing nothing
                    window.__billingIndexLazyAssetsPromise = null;
                    var detail = (err && err.status !== undefined)
                        ? 'HTTP ' + err.status + (err.statusText ? ' ' + err.statusText : '')
                        : (err && err.message ? err.message : String(err));
                    console.error('[Merchandise] gagal memuat modal', err);
                    Swal.fire({ icon: 'error', title: 'Gagal', text: 'Tidak dapat membuka form merchandise. ' + detail });
                });
                return;
            }

            if (window.financeBillingIndexModals && typeof window.financeBillingIndexModals.openMerchandiseStockOutModal === 'function') {
                e.preventDefault();
                window.financeBillingIndexModals.openMerchandiseStockOutModal();
            }
        });

        $(document).on('click', '.btn-restore-visitation', function() {
            var id = $(this).data('id');
            Swal.fire({
                title: 'Kembalikan billing dari trash?',
                showCancelButton: true,
                confirmButtonText: 'Ya, kembalikan',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.value) {
                    $.post("{{ url('/finance/billing/visitation/') }}/" + id + "/restore", {_token: '{{ csrf_token() }}'})
                    .done(function(res) {
                        Swal.fire('Sukses', res.message, 'success');
                        reloadBillingTables(true);
                        fetchTabCounts();
                    }).fail(function(xhr) {
                        Swal.fire('Gagal', (xhr && xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan', 'error');
                    });
                }
            });
        });

        $(document).on('click', '.btn-force-visitation', function() {
            var id = $(this).data('id');
            Swal.fire({
                title: 'Hapus permanen billing untuk kunjungan ini?',
                text: 'Tindakan ini tidak dapat dibatalkan.',
                showCancelButton: true,
                confirmButtonText: 'Hapus Permanen',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.value) {
                    $.ajax({
                        url: "{{ url('/finance/billing/visitation/') }}/" + id + "/force",
                        method: 'DELETE',
                        data: {_token: '{{ csrf_token() }}'},
                    }).done(function(res) {
                        Swal.fire('Dihapus', res.message, 'success');
                        reloadBillingTables(true);
                        fetchTabCounts();
                    }).fail(function(xhr) {
                        Swal.fire('Gagal', (xhr && xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan', 'error');
                    });
                }
            });
        });

        // Finance: Send notification to Farmasi
        $('#btn-send-farmasi-notif').click(function() {
            // Ask for a short message to send
            Swal.fire({
                title: 'Kirim notifikasi ke Farmasi',
                input: 'text',
                inputPlaceholder: 'Masukkan pesan singkat...',
                showCancelButton: true,
                confirmButtonText: 'Kirim',
                cancelButtonText: 'Batal',
                preConfirm: (value) => {
                    if (!value) {
                        Swal.showValidationMessage('Pesan tidak boleh kosong');
                    }
                    return value;
                }
            }).then(function(result) {
                if (result.value && result.value) {
                    var message = result.value;
                    $.post("{{ url('/finance/send-notif-farmasi') }}", {
                        message: message,
                        _token: '{{ csrf_token() }}'
                    }, function(res) {
                        if (res && res.success) {
                            var info = 'Notifikasi berhasil dikirim ke Farmasi.';
                            if (res.total !== undefined) {
                                info += "\nTerkirim: " + (res.sent || 0) + " dari " + (res.total || 0);
                            }
                            if (res.failed && res.failed.length > 0) {
                                info += "\nGagal: " + res.failed.join(', ');
                            }
                            Swal.fire('Terkirim!', info, 'success');
                            // set sound type so Farmasi page can play a sound
                            localStorage.setItem('notifSoundType', 'notif');
                        } else {
                            Swal.fire('Gagal', 'Tidak dapat mengirim notifikasi.', 'error');
                        }
                    }).fail(function(xhr) {
                        Swal.fire('Gagal', 'Terjadi kesalahan saat mengirim notifikasi.', 'error');
                    });
                }
            });
        });

        // Allow lazy-loaded script to reuse active DataTable instance
        setActiveBillingTableGlobal();

        // Initial badge counts
        fetchTabCounts();
    });
</script>
@endsection
