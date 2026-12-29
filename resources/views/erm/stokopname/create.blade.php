@extends('layouts.erm.app')

@section('title', 'Stok Opname')
@section('no_charts', '1')
@section('navbar')
    @include('layouts.erm.navbar')
@endsection

@section('content')
@php
    $berjalan = !in_array($stokOpname->status, ['selesai', 'batal'], true);
    $periodeText = (\App\Http\Controllers\ERM\StokOpnameController::NAMA_BULAN[$stokOpname->periode_bulan] ?? $stokOpname->periode_bulan) . ' ' . $stokOpname->periode_tahun;
    $statusBadge = ['selesai' => 'badge-success', 'proses' => 'badge-warning', 'batal' => 'badge-secondary'][$stokOpname->status] ?? 'badge-primary';
@endphp

{{-- Temuan of one obat --}}
<div class="modal fade" id="temuanHistoryModal" tabindex="-1" role="dialog" aria-labelledby="temuanHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="temuanHistoryModalLabel">Temuan</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="temuanInfo" class="mb-3"></div>
                <form id="temuanAddForm" class="form-row align-items-end mb-3">
                    <input type="hidden" id="temuan_item_id" value="">
                    <div class="form-group col-6 col-md-2">
                        <label for="temuan_qty">Qty</label>
                        <input type="number" step="0.01" min="0.01" class="form-control" id="temuan_qty">
                    </div>
                    <div class="form-group col-6 col-md-4">
                        <label for="temuan_jenis">Menjelaskan selisih</label>
                        {{-- plus = menjelaskan selisih plus (fisik lebih), minus = menjelaskan selisih minus (fisik kurang) --}}
                        <select id="temuan_jenis" class="form-control">
                            <option value="plus">Fisik lebih (selisih +)</option>
                            <option value="minus">Fisik kurang (selisih −)</option>
                        </select>
                    </div>
                    <div class="form-group col-12 col-md">
                        <label for="temuan_keterangan">Penyebab</label>
                        <input type="text" class="form-control" id="temuan_keterangan" maxlength="150" placeholder="mis. faktur belum diinput">
                    </div>
                    <div class="form-group col-12 col-md-auto">
                        <button type="submit" id="temuanAddBtn" class="btn btn-primary btn-block">Tambah</button>
                    </div>
                </form>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0" id="temuanRecordsTable">
                        <thead>
                            <tr><th>Tanggal</th><th class="text-right">Qty</th><th>Jenis</th><th>Penyebab</th><th>Oleh</th><th></th></tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div id="temuanKartuStok"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Upload Excel hasil hitung -->
<div class="modal fade" id="uploadExcelModal" tabindex="-1" role="dialog" aria-labelledby="uploadExcelModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="uploadExcelModalLabel">Upload Excel Hasil Hitung</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="ux_step1">
                    <div class="d-flex flex-wrap align-items-center justify-content-between border rounded p-2 mb-3">
                        <span class="mr-3">Belum punya filenya? Lembar hitung berisi semua obat opname ini, tinggal isi kolom Stok Fisik. Bisa juga dicetak.</span>
                        <a href="{{ route('erm.stokopname.downloadExcel', $stokOpname->id) }}" class="btn btn-outline-primary my-1">Unduh Lembar Hitung</a>
                    </div>
                    <p class="mb-2" style="font-size:13px;">
                        File cukup punya kolom <strong>Nama Barang</strong> dan <strong>Stok Riil</strong> (boleh juga Stok Fisik / Jumlah / Qty).
                        Kolom lain seperti No, Kategori, Satuan boleh ada. Nama dicocokkan ke master obat, lalu Anda cek dulu sebelum disimpan.
                    </p>
                    <ul class="mb-3 text-muted" style="font-size:12px;">
                        <li>Stok kosong = baris dilewati (tidak dianggap 0). Tulis 0 bila memang habis.</li>
                        <li>Obat gudang yang tidak ada di file tetap <em>belum dihitung</em>.</li>
                        <li>Beberapa baris untuk obat yang sama dijumlahkan.</li>
                    </ul>
                    <div class="input-group">
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" id="ux_file" accept=".xlsx,.xls,.csv">
                            <label class="custom-file-label" for="ux_file">Pilih file...</label>
                        </div>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-primary" id="ux_previewBtn"><i class="fa fa-search"></i> Cocokkan</button>
                        </div>
                    </div>
                </div>
                <div id="ux_step2" style="display:none;">
                    <div id="ux_ringkasan" class="mb-2" style="font-size:13px;"></div>
                    <div class="d-flex align-items-center mb-2" style="font-size:13px;">
                        <label class="mb-0 mr-2">Tampilkan:</label>
                        <select id="ux_filter" class="form-control form-control-sm" style="width:auto;">
                            <option value="perlu">Perlu dicek (mirip / pilih / tak ketemu / satuan beda)</option>
                            <option value="semua">Semua baris</option>
                        </select>
                    </div>
                    <div class="table-responsive" style="max-height:60vh;">
                        <table class="table table-sm table-bordered mb-0" id="ux_table" style="font-size:12.5px;">
                            <thead class="bg-light" style="position:sticky;top:0;z-index:1;">
                                <tr>
                                    <th style="width:50px;">Baris</th>
                                    <th>Nama di file</th>
                                    <th style="width:90px;">Stok riil</th>
                                    <th style="width:110px;">Status</th>
                                    <th style="min-width:320px;">Obat di sistem</th>
                                    <th style="width:150px;">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link mr-auto" id="ux_ulangBtn" style="display:none;"><i class="fa fa-arrow-left"></i> Pilih file lain</button>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-success" id="ux_simpanBtn" style="display:none;"><i class="fa fa-save"></i> Simpan</button>
            </div>
        </div>
    </div>
</div>
<!-- Edit Obat Modal -->
<div class="modal fade" id="editObatModal" tabindex="-1" role="dialog" aria-labelledby="editObatModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editObatModalLabel">Edit Obat</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="editObatForm">
                    <input type="hidden" id="edit_obat_id" name="id" value="">
                    <div class="form-group">
                        <label>Nama Obat</label>
                        <input type="text" class="form-control form-control-sm" id="edit_obat_nama" name="nama" required>
                    </div>
                    <div class="form-group">
                        <label>Satuan Stok</label>
                        <select id="edit_obat_satuan" name="satuan_stok" class="form-control form-control-sm">
                            <option value="">-- Pilih Satuan Stok --</option>
                            @foreach(\App\Models\ERM\Obat::satuanStokOptions() as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Kategori</label>
                        <select id="edit_obat_kategori" name="kategori" class="form-control form-control-sm">
                            <option value="">-- Pilih Kategori --</option>
                            @if(!empty($kategoriList))
                                @foreach($kategoriList as $kat)
                                    <option value="{{ e($kat) }}">{{ e($kat) }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Metode Bayar</label>
                        <select id="edit_obat_metode" name="metode_bayar_id" class="form-control form-control-sm">
                            <option value="">-- Pilih Metode --</option>
                            @if(!empty($metodeList))
                                @foreach($metodeList as $m)
                                    <option value="{{ $m->id }}">{{ $m->nama }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" id="saveEditObatBtn" class="btn btn-primary">Simpan</button>
            </div>
        </div>
    </div>
</div>
<!-- Batch List Modal -->
<div class="modal fade" id="batchListModal" tabindex="-1" role="dialog" aria-labelledby="batchListModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="batchListModalLabel">Batch</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="batchListLoading" class="text-center my-3"><i class="fa fa-spinner fa-spin"></i> Memuat...</div>
                <div id="batchListContent" style="display:none;">
                    <p><strong>Obat:</strong> <span id="batchObatName"></span></p>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered" id="batchListTable">
                            <thead class="bg-light"><tr><th>Batch</th><th>Stok</th><th>Tanggal ED</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid px-2 pt-2" id="opnamePage">
    <div class="card mb-2">
        <div class="card-body py-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between">
                <div class="mb-2 mr-3">
                    <h4 class="mb-0">{{ $stokOpname->gudang->nama ?? '-' }}
                        <span class="badge {{ $statusBadge }} align-middle" id="statusBadge" style="font-size:12px;">{{ ucfirst($stokOpname->status) }}</span>
                    </h4>
                    <div class="text-muted">Stok opname {{ $periodeText }}{{ $stokOpname->tanggal_opname ? ', tanggal ' . \Carbon\Carbon::parse($stokOpname->tanggal_opname)->format('d/m/Y') : '' }}</div>
                </div>
                <div class="aksi-opname mb-2">
                    @if($berjalan)
                        @if(count($dataHitung['items']) === 0)
                            <button type="button" class="btn btn-outline-primary" id="generateItemsBtn">Ambil daftar obat gudang</button>
                        @endif
                        <button type="button" class="btn btn-outline-primary" id="isiNolStokNolBtn" title="Isi 0 untuk semua obat yang stok sistemnya 0 dan belum dihitung">Isi 0 (stok kosong)</button>
                        <button type="button" class="btn btn-outline-primary" id="uploadExcelBtn">Upload Excel</button>
                        <button type="button" class="btn btn-success" id="updateStockBtn"><i class="fa fa-check"></i> Submit Stok</button>
                    @elseif($stokOpname->status === 'selesai')
                        <a href="{{ route('erm.stokopname.exportResults', $stokOpname->id) }}" class="btn btn-success">Export Hasil</a>
                    @endif
                    <a href="{{ route('erm.stokopname.index') }}" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
            <div class="d-flex align-items-center">
                <div class="progress flex-grow-1 mr-3" style="height:8px;"><div class="progress-bar bg-success" id="progresBar" style="width:0"></div></div>
                <strong id="progresText" class="text-nowrap"></strong>
            </div>
            <div class="ringkasan-opname text-muted mt-2">
                <span>Nilai sistem <strong id="nilaiSistem"></strong></span>
                <span>Nilai fisik <strong id="nilaiFisik"></strong></span>
                <span title="Nilai fisik − nilai sistem dari obat yang sudah dihitung">Selisih <strong id="nilaiSelisih"></strong></span>
                <span title="Selisih yang belum dijelaskan temuan">Belum terjelaskan <strong id="nilaiSisa"></strong></span>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="cari-bar">
                <label for="cariObat" class="sr-only">Cari obat</label>
                <input type="search" id="cariObat" class="form-control form-control-lg" autocomplete="off" spellcheck="false" placeholder="Cari nama obat{{ $berjalan ? ', lalu tekan Enter untuk isi stok fisik' : '' }}">
                <div id="terakhirDiisi" class="mt-1" role="status" aria-live="polite">
                    @if($berjalan)<span class="text-muted">Isi stok fisik segera setelah obatnya dihitung. Stok sistem diambil pada saat itu, jadi penjualan boleh tetap jalan.</span>@endif
                </div>
                <div id="gagalTersimpan" class="alert alert-danger py-2 mt-1 mb-0" role="alert" style="display:none;"><span></span> <button type="button" class="btn btn-sm btn-danger ml-2">Coba lagi</button></div>
                <div id="cariMirip" class="mt-1" style="display:none;"></div>
                <div id="belumAdaDiOpname" class="mt-1" style="display:none;"></div>
            </div>

            <div class="filter-opname my-3">
                <select id="filterTampil" class="form-control form-control-sm" aria-label="Tampilkan">
                    <option value="">Semua obat</option>
                    <option value="kosong">Belum dihitung</option>
                    <option value="belum_ada">Belum dihitung, stok sistem ada</option>
                    <option value="with">Selisih belum terjelaskan</option>
                    <option value="without">Sesuai / sudah terjelaskan</option>
                    <option value="zero">Stok fisik 0</option>
                    <option value="nonzero">Stok fisik lebih dari 0</option>
                </select>
                <select id="filterKategori" class="form-control form-control-sm" aria-label="Kategori">
                    <option value="">Semua kategori</option>
                    @foreach($kategoriList as $kat)<option value="{{ $kat }}">{{ $kat }}</option>@endforeach
                </select>
                <select id="filterMetode" class="form-control form-control-sm" aria-label="Metode bayar">
                    <option value="">Semua metode bayar</option>
                    @foreach($metodeList as $m)<option value="{{ $m->id }}">{{ $m->nama }}</option>@endforeach
                </select>
                <select id="filterExpYear" class="form-control form-control-sm" aria-label="Tahun ED">
                    <option value="">Semua tahun ED</option>
                    @foreach($expYears as $y)<option value="{{ $y }}">ED {{ $y }}</option>@endforeach
                </select>
                <div class="custom-control custom-checkbox" id="nonaktifWrap" title="Obat nonaktif masuk opname karena stoknya belum 0. Lewat pencarian tetap ketemu.">
                    <input type="checkbox" class="custom-control-input" id="tampilNonaktif">
                    <label class="custom-control-label" for="tampilNonaktif">Tampilkan obat nonaktif <span id="jumlahNonaktifText"></span></label>
                </div>
            </div>

            <table class="table table-bordered table-hover w-100" id="stokOpnameItemsTable">
                <thead>
                    <tr>
                        <th>Nama Obat</th>
                        <th class="text-right">Stok Sistem</th>
                        <th class="text-right">Stok Fisik</th>
                        <th class="text-right" title="Stok fisik − stok sistem">Selisih</th>
                        <th class="text-center" title="ED terdekat dari batch yang masih ada stok">ED</th>
                        <th class="text-right">Nilai Fisik</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
/* A wide table must scroll or wrap inside the page, not stretch the whole page */
.page-wrapper { min-width: 0; }
.page-wrapper .page-content { display: block; }

/* The theme's muted text is too faint for the satuan / kategori line under the nama obat */
.page-content .text-muted, .modal .text-muted { color: #56607f !important; }
html.theme-dark .page-content .text-muted, html.theme-dark .modal .text-muted { color: #b6bdd3 !important; }
#stokOpnameItemsTable td .small { font-size: 13px; line-height: 1.5; }
html.theme-dark #stokOpnameItemsTable td { color: #d5daea; }

.aksi-opname { display: flex; flex-wrap: wrap; gap: 6px; }
.ringkasan-opname { display: flex; flex-wrap: wrap; gap: 4px 24px; }
.filter-opname { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.filter-opname select { width: auto; max-width: 100%; }

#stokOpnameItemsTable td { vertical-align: middle; }
#stokOpnameItemsTable .stok-fisik-input { width: 110px; text-align: right; display: inline-block; }
#stokOpnameItemsTable .stok-fisik-input.belum { border-color: #ffc107; }
#stokOpnameItemsTable tr:focus-within > td { background: rgba(0, 123, 255, .1); }
#terakhirDiisi { min-height: 21px; }
/* As wide as the box above it, whatever the name */
#stokOpnameItemsTable .pengisi { width: 0; min-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tanya-tabrakan p { color: inherit; font-size: 15px; }
.tombol-tabrakan { max-width: 320px; margin: 0 auto; }
/* The confirm checkbox of a dialog has a white box with light text in dark mode */
.swal2-popup .swal2-checkbox { background: transparent; color: inherit; }
.swal2-popup .swal2-checkbox .swal2-label { text-transform: none; }
#belumAdaDiOpname .btn { margin: 0 4px 4px 0; white-space: normal; text-align: left; }

/* Phone: every obat is a small block with the stok fisik box in view, no sideways scrolling */
@media (max-width: 767.98px) {
    .aksi-opname .btn { flex: 1 1 auto; }
    .filter-opname select { flex: 1 1 45%; }
    #stokOpnameItemsTable, #stokOpnameItemsTable tbody { display: block; }
    #stokOpnameItemsTable thead { display: none; }
    #stokOpnameItemsTable tr { display: flex; flex-wrap: wrap; align-items: flex-end; padding: 8px 0; border-bottom: 1px solid rgba(128, 128, 128, .3); }
    #stokOpnameItemsTable td { display: block; border: 0; padding: 4px 6px; flex: 1 1 28%; text-align: left !important; }
    #stokOpnameItemsTable td.nama-obat, #stokOpnameItemsTable td.dataTables_empty { flex-basis: 100%; }
    #stokOpnameItemsTable td.nilai { display: none; }
    #stokOpnameItemsTable td[data-label]::before { content: attr(data-label); display: block; font-size: 11px; opacity: .7; }
    #stokOpnameItemsTable .stok-fisik-input { width: 100%; font-size: 16px; }
    #stokOpnameItemsTable td.aksi { flex: 2 1 60%; }
}
</style>
@endpush

@push('scripts')
<script>
$(function () {
    var CSRF = '{{ csrf_token() }}';
    var URL_ITEM = '/erm/stokopname-item/';
    // selesai / batal: everything is read-only
    var terkunci = {{ $berjalan ? 'false' : 'true' }};

    // Whole numbers without decimals, otherwise up to 2 decimals
    function formatQty(q) {
        var n = parseFloat(q);
        if (isNaN(n)) return q;
        return String(Math.round(n * 100) / 100);
    }
    // +30 / −30 / 0 (selisih direction: + = fisik lebih, − = fisik kurang)
    function formatSigned(q) {
        var n = parseFloat(q) || 0;
        if (Math.abs(n) < 1e-9) return '0';
        return (n > 0 ? '+' : '−') + formatQty(Math.abs(n));
    }
    function rp(v) { return 'Rp ' + Math.round(parseFloat(v) || 0).toLocaleString('id-ID'); }
    function rpSigned(v) {
        var n = Math.round(parseFloat(v) || 0);
        return (n > 0 ? '+' : (n < 0 ? '−' : '')) + 'Rp ' + Math.abs(n).toLocaleString('id-ID');
    }
    // Temuan explains part of the selisih: plus (legacy 'kurang') = selisih plus / fisik lebih,
    // minus (legacy 'lebih') = selisih minus / fisik kurang. Its net offsets the item's selisih.
    function temuanJenisLabel(jenis) {
        if (jenis === 'plus' || jenis === 'kurang') return 'Fisik lebih (selisih +)';
        if (jenis === 'minus' || jenis === 'lebih') return 'Fisik kurang (selisih −)';
        return '-';
    }
    // Escape text from the server before it goes into HTML (nama obat, catatan temuan, ...)
    function esc(v) {
        if (v === null || v === undefined) return '';
        return String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }
    function pesanGagal(xhr, judul) {
        Swal.fire({ icon: 'error', title: judul, html: window.belovaAjaxError(xhr) });
    }
    function kosong(v) { return v === null || v === undefined || v === ''; }

    // ========== HEADER ==========
    // Added up from the rows in the page, so a saved number shows here at once
    function tampilkanTotal() {
        var t = { totalItems: semua.length, belumDihitung: 0, totalStokSistem: 0, totalStokFisik: 0, selisihNilai: 0, sisaNilai: 0, itemsWithSelisih: 0, jumlahNonaktif: 0 };
        semua.forEach(function (x) {
            var hpp = x.hpp_obat || 0;
            t.totalStokSistem += hpp * x.stok_sistem;
            if (parseInt(x.obat_aktif, 10) === 0) t.jumlahNonaktif++;
            if (x.stok_fisik === null) { t.belumDihitung++; return; }
            t.totalStokFisik += hpp * x.stok_fisik;
            t.selisihNilai += hpp * (x.stok_fisik - x.stok_sistem);
            t.sisaNilai += hpp * x.selisih;
            if (Math.abs(x.selisih) > 1e-6) t.itemsWithSelisih++;
        });
        var sudah = t.totalItems - t.belumDihitung;
        $('#progresBar').css('width', (t.totalItems ? sudah / t.totalItems * 100 : 0) + '%');
        $('#progresText').text(sudah + ' dari ' + t.totalItems + ' obat sudah dihitung');
        $('#nilaiSistem').text(rp(t.totalStokSistem));
        $('#nilaiFisik').text(rp(t.totalStokFisik));
        $('#nilaiSelisih').text(rpSigned(t.selisihNilai));
        $('#nilaiSisa').text(rpSigned(t.sisaNilai) + ' (' + t.itemsWithSelisih + ' obat)');
        $('#jumlahNonaktifText').text('(' + t.jumlahNonaktif + ')');
        $('#nonaktifWrap').toggle(t.jumlahNonaktif > 0);
        $('#updateStockBtn').prop('disabled', t.totalItems === 0);
        $('#isiNolStokNolBtn').toggle(t.belumDihitung > 0);
    }

    // ========== DATA ==========
    // Every obat of the opname is already in the page: search, filter, sort and paging happen here, so typing
    // never waits for the server. muatUlang() fetches it again.
    var URL_DATA = "{{ route('erm.stokopname.itemsData', $stokOpname->id) }}";
    var semua = [], belumAda = [], dimuat = 0;
    var versi = 0, ambilKe = 0; // versi: rows changed by our own saves; ambilKe: the newest fetch
    var urutNama = new Intl.Collator('id', { numeric: true, sensitivity: 'base' });

    function rapi(teks) { return $.trim(String(teks || '')).replace(/\s+/g, ' ').toLowerCase(); }
    function pakai(res) {
        semua = res.items; belumAda = res.belum_ada; dimuat = Date.now(); waktuData = res.waktu;
        semua.forEach(function (x) { x.cari = rapi(x.nama_obat); });
        belumAda.forEach(function (o) { o.cari = rapi(o.nama); });
        temuanCari = { q: null };
        tampilkanTotal();
    }
    // New values of one row, in the data and in the table (d = the row object the table still holds, if any)
    function ubahBaris(id, nilai, d) {
        versi++;
        (d ? [d] : []).concat(semua.filter(function (x) { return String(x.id) === String(id); })).forEach(function (x) { $.extend(x, nilai); });
        tampilkanTotal();
        gambarBaris(id);
    }
    var SAYA = {{ (int) Auth::id() }}, waktuData = null; // waktuData: server time to ask the next changes from
    pakai(@json($dataHitung));

    function muatUlang() {
        var v = versi, ke = ++ambilKe;
        dimuat = Date.now();
        $.getJSON(URL_DATA).done(function (res) {
            if (ke !== ambilKe) return; // a newer fetch is on its way
            if (v !== versi) { muatUlang(); return; } // something was saved meanwhile: this answer may be older
            pakai(res);
            // Never redraw under somebody typing a number: the next search shows the new data
            if (!$(document.activeElement).is('.stok-fisik-input')) gambarUlang();
        });
    }
    // Numbers other people filled in, every 10 seconds; only the changed rows are sent
    var ambilPerubahan = null;
    function lihatPerubahan() {
        if (ambilPerubahan || document.hidden || (window.Swal && Swal.isVisible())) return;
        var v = versi, ke = ambilKe;
        ambilPerubahan = $.getJSON("{{ route('erm.stokopname.perubahan', $stokOpname->id) }}", { sejak: waktuData }).done(function (res) {
            if (['draft', 'proses'].indexOf(res.status) === -1) {
                // Submitted or cancelled by somebody else. Unsaved numbers first get their own error from the server
                if (Object.keys(antre).length || (window.Swal && Swal.isVisible())) return;
                Swal.fire({ icon: 'info', title: 'Opname ini sudah ' + (res.status === 'batal' ? 'dibatalkan' : 'di-Submit'), text: 'Halaman dimuat ulang.' })
                    .then(function () { location.reload(); });
                return;
            }
            if (v !== versi || ke !== ambilKe) return; // saved or fetched meanwhile: ask again next time
            waktuData = res.waktu;
            var perId = {}, adaBaru = false, berubah = [];
            semua.forEach(function (x) { perId[x.id] = x; });
            res.items.forEach(function (n) {
                var x = perId[n.id];
                if (x && x.stok_fisik === n.stok_fisik && x.stok_sistem === n.stok_sistem && x.selisih === n.selisih && x.dihitung_at === n.dihitung_at) return;
                berubah.push(n.id);
                if (x) { $.extend(x, n); return; }
                n.cari = rapi(n.nama_obat);
                semua.push(n);
                belumAda = belumAda.filter(function (o) { return o.id !== n.obat_id; });
                adaBaru = true;
            });
            if (!berubah.length) return;
            if (adaBaru) temuanCari = { q: null };
            tampilkanTotal();
            // The table may still hold the row objects of before a background fetch
            var perBaru = {};
            res.items.forEach(function (n) { perBaru[n.id] = n; });
            table.rows().every(function () { var n = perBaru[this.data().id]; if (n) $.extend(this.data(), n); });
            // Never move the table under somebody typing a number
            if ($(document.activeElement).is('.stok-fisik-input')) berubah.forEach(gambarBaris); else gambarUlang();
        }).always(function () { ambilPerubahan = null; });
    }

    function gambarUlang() {
        table.draw(false);
        if (table.page.info().page > 0 && !table.rows().count()) table.draw(); // that page no longer exists
        cekBelumAda();
    }
    function semuaKata(teks, q) { return q.split(' ').every(function (k) { return teks.indexOf(k) !== -1; }); }

    // ---------- Salah ketik: only used when no name contains the typed text ----------
    // The way a name sounds: amoksisilin = amoxicillin, parasetamol = paracetamol, sefiksim = cefixime
    function bunyi(teks) {
        return teks.replace(/[^a-z0-9]/g, '').replace(/ph/g, 'f').replace(/([tsr])h/g, '$1').replace(/ch|ck|q/g, 'k')
            .replace(/x/g, 'ks').replace(/c(?=[eiy])/g, 's').replace(/c/g, 'k').replace(/y/g, 'i').replace(/z/g, 's').replace(/v/g, 'f')
            .replace(/([a-z])\1+/g, '$1');
    }
    // Typing mistakes between a word and the start of a text: a missing, extra, wrong or swapped letter is 1
    function salahKetik(kata, teks) {
        var n = Math.min(teks.length, kata.length + 3), lalu2 = null, lalu = [], ini, i, j;
        for (j = 0; j <= n; j++) lalu[j] = j;
        for (i = 1; i <= kata.length; i++) {
            ini = [i];
            for (j = 1; j <= n; j++) {
                ini[j] = Math.min(lalu[j] + 1, ini[j - 1] + 1, lalu[j - 1] + (kata[i - 1] === teks[j - 1] ? 0 : 1));
                if (i > 1 && j > 1 && kata[i - 1] === teks[j - 2] && kata[i - 2] === teks[j - 1]) ini[j] = Math.min(ini[j], lalu2[j - 2] + 1);
            }
            lalu2 = lalu; lalu = ini;
        }
        return Math.min.apply(null, lalu);
    }
    // Mistakes in the whole search against one name, null = not alike. x.bunyi = the name read from each of its words
    // on, spaces left out, so "salmontoner" and "c01c" are found too.
    function nilaiMirip(x, kata) {
        if (!x.bunyi) {
            var k = x.cari.split(/[^a-z0-9]+/).filter(Boolean);
            x.bunyi = k.map(function (_, i) { return bunyi(k.slice(i).join('')); });
        }
        var total = 0;
        for (var i = 0; i < kata.length; i++) {
            var w = kata[i], p = w.length, terbaik = 99;
            // Short words and numbers (dosis, kode) must be right. Never more than 2: with 3, amoksisilin finds ampicillin
            var batas = /\d/.test(w) || p < 4 ? 0 : (p < 6 ? 1 : 2);
            for (var j = 0; j < x.bunyi.length && terbaik > 0; j++) {
                var s = x.bunyi[j].indexOf(w) === 0 ? 0 : (batas ? salahKetik(w, x.bunyi[j]) : 99);
                if (s > batas) continue;
                if (s > 0 && w[0] !== x.bunyi[j][0]) s += 0.5; // the first letter is rarely wrong
                if (s < terbaik) terbaik = s;
            }
            if (terbaik === 99) return null;
            total += terbaik;
        }
        return total;
    }
    // What the search finds: names with every typed word, otherwise the names most like it (mirip)
    var temuanCari = { q: null };
    function cocok(q) {
        if (temuanCari.q === q) return temuanCari;
        var ada = function (x) { return semuaKata(x.cari, q); };
        var r = { q: q, mirip: false, ada: ada, nilai: function () { return 0; } };
        if (q.length >= 3 && !semua.some(ada) && !belumAda.some(ada)) {
            var kata = q.split(' ').map(function (k) { return bunyi(k).replace(/(.{4})e$/, '$1'); }).filter(Boolean), nilai = new Map(), min = 99;
            semua.concat(belumAda).forEach(function (x) {
                var n = kata.length ? nilaiMirip(x, kata) : null;
                if (n !== null) { nilai.set(x, n); min = Math.min(min, n); }
            });
            r.mirip = true;
            r.ragu = min > 1.5; // could well be another obat: Enter does not go to it by itself
            r.nilai = function (x) { return nilai.get(x); };
            r.ada = function (x) { return nilai.get(x) <= min + 1; };
        }
        return temuanCari = r;
    }

    // Rows for the table: filters, search, sort
    function saring(q, urut) {
        var f = $('#filterTampil').val(), kategori = $('#filterKategori').val(), metode = $('#filterMetode').val();
        var tahun = parseInt($('#filterExpYear').val(), 10) || 0, nonaktif = $('#tampilNonaktif').is(':checked');
        var hasil = semua.filter(function (x) {
            var fisik = x.stok_fisik, belum = fisik === null, sesuai = Math.abs(x.selisih || 0) < 1e-6;
            if (f === 'kosong' && !belum) return false;
            if (f === 'belum_ada' && !(belum && Math.abs(x.stok_sistem) > 1e-6)) return false;
            if (f === 'with' && (belum || sesuai)) return false;
            if (f === 'without' && (belum || !sesuai)) return false;
            if (f === 'zero' && (belum || fisik !== 0)) return false;
            if (f === 'nonzero' && (belum || fisik === 0)) return false;
            if (kategori && x.kategori !== kategori) return false;
            if (metode && String(x.metode_bayar_id) !== metode) return false;
            if (tahun && x.exp_tahun.indexOf(tahun) === -1) return false;
            // Inactive obat (only here to empty leftover stok) stay hidden, but a search always finds them
            return q || nonaktif || parseInt(x.obat_aktif, 10) !== 0;
        });
        var total = hasil.length;
        var c = cocok(q);
        if (q) hasil = hasil.filter(c.ada);

        var kolom = [null, 'stok_sistem', 'stok_fisik', 'selisih', 'exp'][urut.column], arah = urut.dir === 'desc' ? -1 : 1;
        hasil.sort(function (a, b) {
            if (kolom) {
                var x = a[kolom], y = b[kolom];
                if (x === y) return urutNama.compare(a.cari, b.cari) || a.id - b.id;
                if (x === null || y === null) return x === null ? 1 : -1; // empty always last
                return (x < y ? -1 : 1) * arah;
            }
            if (c.mirip && c.nilai(a) !== c.nilai(b)) return c.nilai(a) - c.nilai(b);
            // Names that start with the typed text first
            var awal = q ? (b.cari.indexOf(q) === 0) - (a.cari.indexOf(q) === 0) : 0;
            return awal || urutNama.compare(a.cari, b.cari) * arah || a.id - b.id;
        });
        return { total: total, baris: hasil };
    }

    // ========== TABLE ==========
    // Typed values the server has not accepted yet: item id => {teks, d (row data), mengirim, pesan (why it failed)}.
    // Kept through searches and reloads so nothing gets lost.
    var antre = {};

    // "14:05 Rina" (the time first: a long name is cut). On a running opname only for what somebody else counted
    function namaPengisi(r) { return r.dihitung_nama ? r.dihitung_nama.split(',')[0] : 'pengguna lain'; }
    function jamPengisi(r) {
        if (!r.dihitung_at) return '';
        var p = r.dihitung_at.split(/[- :]/), n = new Date();
        var hariIni = +p[0] === n.getFullYear() && +p[1] === n.getMonth() + 1 && +p[2] === n.getDate();
        return (hariIni ? '' : p[2] + '/' + p[1] + ' ') + p[3] + ':' + p[4];
    }
    function pengisi(row) {
        if (kosong(row.stok_fisik) || !row.dihitung_oleh || (!terkunci && row.dihitung_oleh === SAYA)) return '';
        return '<div class="small text-muted pengisi" title="Diisi oleh ' + esc(row.dihitung_nama || '-') + '">' + jamPengisi(row) + ' ' + esc(namaPengisi(row)) + '</div>';
    }

    var table = $('#stokOpnameItemsTable').DataTable({
        serverSide: true, // "server" = saring() above
        autoWidth: false,
        pageLength: 25,
        dom: 'rtip',
        order: [[0, 'asc']],
        language: {
            zeroRecords: 'Tidak ada obat yang cocok.', emptyTable: 'Belum ada obat di opname ini.',
            info: '_START_–_END_ dari _TOTAL_ obat', infoEmpty: '0 obat', infoFiltered: '(dari _MAX_)',
            paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
        },
        ajax: function (d, callback) {
            var hasil = saring(rapi(d.search.value), d.order[0]);
            callback({ draw: d.draw, recordsTotal: hasil.total, recordsFiltered: hasil.baris.length, data: hasil.baris.slice(d.start, d.start + d.length) });
        },
        columns: [
            { data: 'nama_obat', name: 'nama_obat', className: 'nama-obat', render: function (data, type, row) {
                var meta = [row.satuan, row.kategori, row.metode_bayar, parseInt(row.obat_aktif, 10) === 0 ? 'nonaktif' : '']
                    .filter(Boolean).map(esc).join(' · ');
                return '<strong>' + esc(data || '-') + '</strong>' + (row.batch_name ? ' <small>batch ' + esc(row.batch_name) + '</small>' : '')
                    + '<div class="small text-muted">' + meta + '</div>';
            } },
            { data: 'stok_sistem', name: 'stok_sistem', searchable: false, className: 'text-right', render: formatQty },
            { data: 'stok_fisik', name: 'stok_fisik', searchable: false, className: 'text-right', render: function (data, type, row) {
                if (terkunci) return kosong(data) ? '-' : formatQty(data) + pengisi(row);
                var a = antre[row.id], gagal = a && a.pesan;
                var nilai = a ? a.teks : (kosong(data) ? '' : formatQty(data));
                // text + inputmode: accepts "2,5", and the arrow keys / mouse wheel never change the number
                return '<input type="text" inputmode="decimal" autocomplete="off" class="form-control stok-fisik-input'
                    + (kosong(data) ? ' belum' : '') + (gagal ? ' is-invalid' : '') + '" data-id="' + row.id + '" value="' + esc(nilai)
                    + '" placeholder="belum" aria-label="Stok fisik ' + esc(row.nama_obat) + '">' + (a ? '' : pengisi(row));
            } },
            // data = sisa belum terjelaskan (selisih + net temuan); the main number is the raw fisik − sistem
            { data: 'selisih', name: 'selisih', searchable: false, className: 'text-right', render: function (data, type, row) {
                var a = antre[row.id];
                if (a && a.mengirim && a.teks !== '') return '<span class="text-muted">' + formatSigned(bacaAngka(a.teks) - row.stok_sistem) + '</span>';
                if (kosong(row.stok_fisik)) return '<span class="text-muted">-</span>';
                var raw = (parseFloat(row.stok_fisik) || 0) - (parseFloat(row.stok_sistem) || 0);
                var sisa = parseFloat(data) || 0;
                var temuan = parseFloat(row.total_temuan) || 0;
                var warna = Math.abs(sisa) < 1e-9 ? 'text-success' : 'text-danger';
                return '<strong class="' + warna + '">' + formatSigned(raw) + '</strong>'
                    + (Math.abs(temuan) > 1e-9 ? '<div class="small text-muted">temuan ' + formatSigned(-temuan) + ', sisa ' + formatSigned(sisa) + '</div>' : '');
            } },
            { data: 'exp', name: 'exp', searchable: false, className: 'text-center', render: function (d) { return d ? esc(d.split('-').reverse().join('/')) : '-'; } },
            { data: null, name: 'nilai_stok', orderable: false, searchable: false, className: 'text-right nilai', render: function (data, type, row) {
                return kosong(row.stok_fisik) ? '-' : rp((parseFloat(row.hpp_obat) || 0) * (parseFloat(row.stok_fisik) || 0));
            } },
            { data: null, name: 'aksi', orderable: false, searchable: false, className: 'text-center text-nowrap aksi', render: function (data, type, row) {
                // tabindex -1: Tab goes from one stok fisik straight to the next
                return '<button type="button" tabindex="-1" class="btn btn-sm btn-outline-primary btn-temuan" data-id="' + row.id + '">Temuan</button> '
                    + '<button type="button" tabindex="-1" class="btn btn-sm btn-outline-primary btn-batch-list" data-id="' + row.id + '">Batch</button> '
                    + '<button type="button" tabindex="-1" class="btn btn-sm btn-outline-primary btn-edit-obat" data-obat-id="' + row.obat_id + '">Edit</button>';
            } }
        ],
        createdRow: function (tr) {
            ['', 'Stok sistem', 'Stok fisik', 'Selisih', 'ED'].forEach(function (label, i) {
                if (label) $('td', tr).eq(i).attr('data-label', label);
            });
        }
    });
    $('#filterTampil, #filterKategori, #filterMetode, #filterExpYear, #tampilNonaktif').on('change', function () { table.draw(); });

    // ========== CARI -> ENTER -> ISI -> ENTER -> CARI ==========
    var $cari = $('#cariObat');

    function fokusCari() {
        // Not while a dialog is open, and not on a phone keyboard the user did not ask for
        if ($('.modal.show').length || (window.Swal && Swal.isVisible())) return;
        $cari.trigger('focus');
        if ($cari.val()) $cari[0].select();
    }
    function cariSekarang() {
        table.search($.trim($cari.val())).draw();
        cekBelumAda();
        // Somebody else may be counting too, or the obat was just registered: fetch again in the background
        var umur = Date.now() - dimuat, kosongHasil = cocok(rapi($cari.val())).mirip || !table.rows().count();
        if (!terkunci && (umur > 60000 || (kosongHasil && umur > 10000))) muatUlang();
    }
    function fokusInput($in) { $in.trigger('focus'); $in[0].select(); }

    $cari.on('input', cariSekarang).on('keydown', function (e) {
        if (e.key === 'Escape') { $cari.val(''); cariSekarang(); return; }
        if (e.key !== 'Enter' && e.key !== 'ArrowDown') return;
        e.preventDefault();
        if (terkunci) return;
        // Stok fisik of the first result; nothing found = the first "tambahkan" button
        var $in = $('.stok-fisik-input').first(), $tawaran = $('#belumAdaDiOpname .btn').first();
        // Only alike: go to the one that is most alike, also when that one still has to be added
        var c = cocok(rapi($cari.val())), pertama = table.row(0).data();
        if (c.ragu && e.key === 'Enter') return;
        var tawaranDulu = c.mirip && $tawaran.length && pertama
            && c.nilai(belumAda.filter(function (o) { return o.id === $tawaran.data('id'); })[0]) < c.nilai(pertama);
        if ($in.length && !tawaranDulu) fokusInput($in); else $tawaran.trigger('focus');
    });

    // Obat that match the search but are not in this opname: offer to add them, also when the gudang never had them
    function cekBelumAda() {
        var q = rapi($cari.val());
        var c = cocok(q), list = q.length < 3 ? [] : belumAda.filter(c.ada);
        if (c.mirip) list.sort(function (a, b) { return c.nilai(a) - c.nilai(b); });
        list = list.slice(0, 5);
        $('#cariMirip').text('Tidak ada nama "' + $.trim($cari.val()) + '". ' + (c.ragu ? 'Yang paling dekat, klik kalau memang ini:' : 'Ini yang mirip:')).toggle(c.mirip && (list.length > 0 || table.rows().count() > 0));
        $('#belumAdaDiOpname').html(list.length ? '<span class="text-muted">Belum ada di opname ini, tambahkan:</span> ' + list.map(function (o) {
            return '<button type="button" class="btn btn-sm btn-outline-primary btn-tambah-obat" data-id="' + o.id + '">+ ' + esc(o.nama) + '</button>';
        }).join('') : '').toggle(list.length > 0);
    }
    $('#belumAdaDiOpname').on('click', '.btn-tambah-obat', function () {
        var $b = $('.btn-tambah-obat').prop('disabled', true), id = $(this).data('id');
        $.post("{{ route('erm.stokopname.addItem', $stokOpname->id) }}", { obat_id: id, _token: CSRF }).done(function (res) {
            versi++;
            temuanCari = { q: null };
            res.item.cari = rapi(res.item.nama_obat);
            semua.push(res.item);
            belumAda = belumAda.filter(function (o) { return o.id !== id; });
            tampilkanTotal();
            var input = function () { return $('.stok-fisik-input[data-id="' + res.item.id + '"]'); };
            cariSekarang();
            if (!input().length) {
                // Hidden by a filter, or on another page of the results
                $('#filterTampil, #filterKategori, #filterMetode, #filterExpYear').val('');
                $cari.val($.trim(res.item.nama_obat));
                cariSekarang();
            }
            if (input().length) fokusInput(input());
        }).fail(function (xhr) { $b.prop('disabled', false); pesanGagal(xhr, 'Gagal menambah obat'); });
    });

    // "12", "2,5" or "10+5" (the same obat on two shelves). Null when it is not a number.
    function bacaAngka(teks) {
        var bagian = String(teks).replace(/\s/g, '').split('+'), total = 0;
        for (var i = 0; i < bagian.length; i++) {
            if (!/^\d+([.,]\d{1,2})?$/.test(bagian[i])) return null;
            total += parseFloat(bagian[i].replace(',', '.'));
        }
        return Math.round(total * 100) / 100;
    }

    // Under the search box: the last filled obat, shown right at Enter ("menyimpan...") and ticked once the server has
    // it. Rows still on their way always stay in the list.
    var riwayat = [];
    function catatRiwayat(id, html, menunggu) {
        var r = riwayat.filter(function (x) { return x.id === id; })[0];
        if (menunggu || !r) {
            riwayat = riwayat.filter(function (x) { return x.id !== id; });
            r = { id: id };
            riwayat.unshift(r);
        }
        r.html = html; r.menunggu = menunggu;
        riwayat = riwayat.filter(function (x, i) { return i < 3 || x.menunggu; });
        status('');
    }
    function hapusRiwayat(id) { riwayat = riwayat.filter(function (x) { return x.id !== id; }); status(''); }
    function status(pesan) {
        $('#terakhirDiisi').html((pesan ? '<div>' + pesan + '</div>' : '') + riwayat.map(function (r) { return '<div>' + r.html + '</div>'; }).join(''));
    }
    // Draws the row again when it is on screen and nobody is typing in it
    function gambarBaris(id) {
        table.rows(function (i, x) { return String(x.id) === String(id); }).every(function () {
            if (!$(this.node()).find('.stok-fisik-input').is(':focus')) this.data(this.data());
        });
    }

    function tandai(id) {
        $('.stok-fisik-input[data-id="' + id + '"]').toggleClass('is-invalid', !!(antre[id] && antre[id].pesan));
        var gagal = Object.keys(antre).filter(function (k) { return antre[k].pesan; });
        $('#gagalTersimpan').toggle(gagal.length > 0).find('span').html(gagal.length
            ? '<strong>Belum tersimpan:</strong> ' + gagal.map(function (k) { return esc(antre[k].d.nama_obat) + ' = ' + esc(antre[k].teks || 'kosong'); }).join('; ')
                + '. ' + antre[gagal[gagal.length - 1]].pesan : '');
    }

    // Remembers what was typed. False (and a message) when it is not a number.
    function catat($in) {
        var d = table.row($in.closest('tr')).data();
        if (!d) return false; // the row was just redrawn
        var teks = $.trim($in.val());
        if (teks !== '' && bacaAngka(teks) === null) {
            $in.addClass('is-invalid');
            status('<span class="text-danger">"' + esc(teks) + '" bukan angka yang benar. Contoh: 12 atau 2,5 atau 10+5.</span>');
            return false;
        }
        antre[d.id] = $.extend(antre[d.id] || {}, { teks: teks, d: d });
        return true;
    }

    // Questions about saved numbers arrive while the user is typing the next obat: one at a time, and without a
    // focused button, so an Enter meant for the search box never answers one
    var giliran = Promise.resolve();
    function tanya(opsi) {
        giliran = giliran.then(function () {
            return Swal.fire($.extend({ focusConfirm: false }, opsi, { onOpen: function (p) { if (opsi.onOpen) opsi.onOpen(p); p.focus(); } }));
        });
        return giliran;
    }
    // Somebody else already counted this obat: 'tambah' | 'ganti' | null (leave it)
    function tanyaTabrakan(d, nilai, j) {
        var lama = formatQty(j.sudah_diisi), p = j.pengisi || {}, jawab = null, tombol = '';
        if (nilai !== '') {
            if (j.bisa_tambah) {
                tombol += '<button type="button" class="btn btn-primary btn-block mb-2" data-jawab="tambah">Tambahkan: ' + lama + ' + ' + formatQty(nilai) + ' = <strong>'
                    + formatQty(j.sudah_diisi + nilai) + '</strong></button>';
            }
            if (nilai !== j.sudah_diisi) tombol += '<button type="button" class="btn btn-outline-primary btn-block mb-2" data-jawab="ganti">Ganti jadi ' + formatQty(nilai) + '</button>';
        } else {
            tombol += '<button type="button" class="btn btn-outline-primary btn-block mb-2" data-jawab="ganti">Kosongkan</button>';
        }
        tombol += '<button type="button" class="btn btn-secondary btn-block" data-jawab="">Biarkan ' + lama + '</button>';
        return tanya({
            icon: 'warning', title: esc(d.nama_obat), showConfirmButton: false, onAfterClose: fokusCari,
            html: '<div class="tanya-tabrakan"><p>Sudah diisi <strong>' + lama + ' ' + esc(d.satuan || '') + '</strong> oleh <strong>' + esc(namaPengisi(p)) + '</strong>' + (p.dihitung_at ? ' jam ' + jamPengisi(p) : '') + '. '
                + (nilai === '' ? '' : 'Anda mengisi <strong>' + formatQty(nilai) + '</strong>.') + '</p>'
                + (j.bisa_tambah ? '<p>Tambahkan kalau obatnya ada di dua tempat dan masing-masing menghitung sebagian.</p>'
                    : (nilai === '' ? '' : '<p>Ada transaksi sejak hitungan pertama, jadi tidak bisa dijumlahkan. Kalau obatnya ada di dua tempat, hitung ulang semuanya lalu isi totalnya.</p>'))
                + '<div class="tombol-tabrakan">' + tombol + '</div></div>',
            onOpen: function (el) { $(el).on('click', '[data-jawab]', function () { jawab = $(this).data('jawab') || null; Swal.close(); }); }
        }).then(function () { return jawab; });
    }

    // Sends one remembered stok fisik in the background; the user is already typing the next obat.
    // ekstra = answers to the server's questions.
    function kirim(id, ekstra) {
        var a = antre[id];
        if (!a) return;
        var d = a.d, teks = a.teks, nilai = teks === '' ? '' : bacaAngka(teks);
        catatRiwayat(d.id, '<span class="text-muted"><i class="fa fa-spinner fa-spin"></i> ' + esc(d.nama_obat) + ': <strong>'
            + (nilai === '' ? 'dikosongkan' : formatQty(nilai) + ' ' + esc(d.satuan || '')) + '</strong>, menyimpan...</span>', true);
        if (a.mengirim) return; // sent when the running save is done
        a.mengirim = true;
        a.pesan = null;
        tandai(id);
        $.post(URL_ITEM + id + '/update-stok-fisik', $.extend({
            _token: CSRF, stok_fisik: nilai, sebelumnya: kosong(d.stok_fisik) ? '' : d.stok_fisik
        }, ekstra)).done(function (res) {
            a.mengirim = false;
            // d is not the row in `semua` any more when the data was fetched again meanwhile
            ubahBaris(d.id, { stok_fisik: res.stok_fisik, stok_sistem: res.stok_sistem, selisih: res.selisih,
                dihitung_oleh: res.dihitung_oleh, dihitung_nama: res.dihitung_nama, dihitung_at: res.dihitung_at }, d);
            if (a.teks !== teks) { kirim(id); return; } // typed again while this was on its way
            delete antre[id];
            gambarBaris(id);
            tandai(id);
            catatRiwayat(d.id, res.stok_fisik === null
                ? '<span class="text-muted">' + esc(d.nama_obat) + ' kembali ke belum dihitung.</span>'
                : '<span class="text-success"><i class="fa fa-check"></i> ' + esc(d.nama_obat) + ': <strong>' + formatQty(res.stok_fisik) + '</strong> '
                    + esc(d.satuan || '') + ', selisih ' + formatSigned(res.stok_fisik - res.stok_sistem) + '</span>', false);
        }).fail(function (xhr) {
            var j = xhr.responseJSON || {};
            var ulang = function (jawaban) { a.mengirim = false; kirim(id, $.extend({}, ekstra, jawaban)); fokusCari(); };
            var batal = function () { delete antre[id]; hapusRiwayat(d.id); tandai(id); gambarUlang(); muatUlang(); };

            // Typed again meanwhile: the question would be about the old number
            var basi = function () { if (a.teks === teks) return false; a.mengirim = false; kirim(id); return true; };
            if (xhr.status === 409 && basi()) return;

            // "mengirim" stays on while a question is open, so leaving the box does not send it a second time
            if (xhr.status === 409 && j.sudah_diisi !== undefined) {
                tanyaTabrakan(d, nilai, j).then(function (jawab) {
                    if (basi()) return;
                    // sebelumnya = the number shown in the question: changed again meanwhile = asked again
                    var j2 = { sebelumnya: j.sudah_diisi, tambah: 0, timpa: 0 };
                    if (jawab === 'tambah') ulang($.extend(j2, { tambah: 1 }));
                    else if (jawab === 'ganti') ulang($.extend(j2, { timpa: 1, cara: 'hitung_ulang' }));
                    else batal();
                });
                return;
            }
            if (xhr.status === 409 && j.perlu_pilihan) {
                tanya({ icon: 'question', title: esc(d.nama_obat), text: j.message + ' Angka ' + formatQty(nilai) + ' ini hasil apa?',
                    showCancelButton: true, confirmButtonText: 'Baru dihitung ulang', cancelButtonText: 'Perbaikan salah ketik', cancelButtonColor: '#6c757d', onAfterClose: fokusCari })
                    .then(function (r) {
                        if (basi()) return;
                        if (r.value) ulang({ cara: 'hitung_ulang' });
                        else if (r.dismiss === 'cancel') ulang({ cara: 'koreksi' });
                        else batal();
                    });
                return;
            }
            a.mengirim = false;
            a.pesan = window.belovaAjaxError(xhr);
            hapusRiwayat(d.id); // the red box says it now
            gambarBaris(id);
            tandai(id);
        });
    }
    $('#gagalTersimpan').on('click', 'button', function () { Object.keys(antre).forEach(function (id) { kirim(id); }); fokusCari(); });

    $('#stokOpnameItemsTable').on('input', '.stok-fisik-input', function () {
        $(this).removeClass('is-invalid').data('diketik', true);
    }).on('keydown', '.stok-fisik-input', function (e) {
        var $in = $(this), $semua = $('.stok-fisik-input'), i = $semua.index(this), d = table.row($in.closest('tr')).data();
        if (e.key === 'Enter') {
            e.preventDefault();
            // Empty and never counted: nothing to save
            // Somebody else's number looked at but not changed: nothing to save either
            var cumaLihat = !$in.data('diketik') && !antre[d.id] && !kosong(d.stok_fisik) && d.dihitung_oleh && d.dihitung_oleh !== SAYA;
            if (!cumaLihat && !($.trim($in.val()) === '' && kosong(d.stok_fisik) && !antre[d.id])) {
                if (!catat($in)) return;
                $in.data('diketik', false);
                kirim(d.id);
            }
            // Came from a search: back to it. Working down the list: next row
            var $berikut = $semua.eq(i + 1);
            if ($.trim($cari.val()) !== '' || !$berikut.length) fokusCari();
            else { $berikut.trigger('focus'); $berikut[0].select(); }
            gambarBaris(d.id); // the selisih of what was typed, before the server answers
        } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            var $ke = e.key === 'ArrowDown' ? $semua.eq(i + 1) : (i > 0 ? $semua.eq(i - 1) : $());
            if ($ke.length) { $ke.trigger('focus'); $ke[0].select(); } else if (e.key === 'ArrowUp') fokusCari();
        } else if (e.key === 'Escape') {
            if (!antre[d.id]) $in.val(kosong(d.stok_fisik) ? '' : formatQty(d.stok_fisik));
            $in.removeClass('is-invalid').data('diketik', false);
            fokusCari();
        }
    }).on('focusout', '.stok-fisik-input', function () {
        // Left the box with Tab or a tap elsewhere (Enter already sent it)
        var $in = $(this);
        if (!$in.data('diketik')) return;
        if (catat($in)) { $in.data('diketik', false); kirim($in.data('id')); }
    });

    window.addEventListener('beforeunload', function (e) {
        if (Object.keys(antre).length) { e.preventDefault(); e.returnValue = ''; }
    });
    // Ready to type on load and after closing a dialog (not on touch screens: the keyboard would pop up)
    var layarSentuh = window.matchMedia('(pointer: coarse)').matches;
    if (!terkunci) setInterval(lihatPerubahan, 10000);
    if (!terkunci && !layarSentuh) {
        fokusCari();
        $(document).on('hidden.bs.modal', function () { setTimeout(fokusCari, 0); });
    }


    // ========== ISI 0 ==========
    $('#isiNolStokNolBtn').on('click', function () {
        // Preview first: list the obat that would be filled, then confirm
        $.get("{{ route('erm.stokopname.isiNolStokSistemNolPreview', $stokOpname->id) }}")
        .fail(function (xhr) { pesanGagal(xhr, 'Gagal memuat daftar obat'); })
        .done(function (prev) {
            var jumlah = prev.jumlah || 0;
            if (jumlah === 0) {
                Swal.fire({ icon: 'info', title: 'Tidak ada yang perlu diisi', text: 'Semua obat dengan stok sistem 0 sudah dihitung.' });
                return;
            }
            var rows = (prev.data || []).map(function (n, i) {
                return '<tr><td class="text-right">' + (i + 1) + '</td><td>' + esc(n.nama) + (n.nonaktif ? ' (nonaktif)' : '') + '</td><td>' + esc(n.satuan || '') + '</td></tr>';
            }).join('');
            Swal.fire({
                icon: 'question',
                width: 600,
                title: 'Isi stok fisik 0 untuk ' + jumlah + ' obat?',
                html: '<div class="text-left" style="font-size:13px;">Stok sistem obat ini 0 dan belum dihitung. Kalau ada yang ternyata ada di rak, ubah angkanya setelah ini.'
                    + '<div style="max-height:300px; overflow:auto;" class="mt-2"><table class="table table-sm table-bordered mb-0"><tbody>' + rows + '</tbody></table></div></div>',
                showCancelButton: true,
                confirmButtonText: 'Isi 0',
                cancelButtonText: 'Batal'
            }).then(function (r) {
                if (!r.value) return;
                $.post("{{ route('erm.stokopname.isiNolStokSistemNol', $stokOpname->id) }}", { _token: CSRF, jumlah: jumlah })
                    .done(function (res) {
                        Swal.fire({ icon: 'success', title: 'Selesai', text: res.message, timer: 1800, showConfirmButton: false, onAfterClose: fokusCari });
                        muatUlang();
                    })
                    .fail(function (xhr) { pesanGagal(xhr, 'Gagal mengisi 0'); });
            });
        });
    });

    // ========== TEMUAN ==========
    var PROSES_NOTE = 'Proses hanya jika transaksi penyebabnya (faktur, penjualan, pemakaian) akan diinput belakangan, supaya tidak terhitung dua kali. '
        + 'Kalau temuan hanya penjelasan, misalnya salah hitung periode lalu, jangan diproses.';

    $('#stokOpnameItemsTable').on('click', '.btn-temuan', function () { muatTemuan($(this).data('id'), true); });

    // Loads the modal; also after adding / deleting / processing so qty + jenis follow the remaining selisih
    function muatTemuan(itemId, buka) {
        $.get(URL_ITEM + itemId + '/temuan-history').fail(function (xhr) { pesanGagal(xhr, 'Gagal memuat temuan'); }).done(function (res) {
            var it = res.item;
            ubahBaris(itemId, { stok_fisik: it.stok_fisik, stok_sistem: it.stok_sistem, selisih: it.sisa,
                total_temuan: it.stok_fisik === null ? 0 : it.sisa - (it.stok_fisik - it.stok_sistem) });
            $('#temuan_item_id').val(itemId);
            $('#temuanHistoryModalLabel').text('Temuan: ' + it.obat_nama);
            var dihitung = it.stok_fisik !== null;
            $('#temuanInfo').html((it.batch ? 'Batch ' + esc(it.batch) + '. ' : '') + (dihitung
                ? 'Sistem <strong>' + formatQty(it.stok_sistem) + '</strong>, fisik <strong>' + formatQty(it.stok_fisik) + '</strong> ' + esc(it.satuan || '')
                    + ', selisih <strong>' + formatSigned(it.stok_fisik - it.stok_sistem) + '</strong>. '
                    + (Math.abs(it.sisa) > 1e-9 ? 'Belum terjelaskan <strong class="text-danger">' + formatSigned(it.sisa) + '</strong>.'
                        : '<span class="text-success">Tidak ada selisih yang belum terjelaskan.</span>')
                : 'Stok fisik obat ini belum diisi. Isi dulu, baru catat temuan.'));
            $('#temuanAddForm').toggle(dihitung && it.bisa_ubah);
            $('#temuan_qty').val(Math.abs(it.sisa || 0) > 1e-9 ? formatQty(Math.abs(it.sisa)) : '');
            $('#temuan_jenis').val((it.sisa || 0) < 0 ? 'minus' : 'plus');
            $('#temuan_keterangan').val('');

            $('#temuanRecordsTable tbody').html((res.temuan_records || []).map(function (r) {
                var aksi = parseInt(r.process_status, 10) === 1 ? '<span class="text-success">Diproses</span>'
                    : (it.bisa_proses ? '<button type="button" class="btn btn-sm btn-success proses-temuan-btn" data-id="' + r.id + '" data-jenis="' + esc(r.jenis) + '" data-qty="' + esc(formatQty(r.qty)) + '">Proses</button> ' : '')
                        + (it.bisa_ubah ? '<button type="button" class="btn btn-sm btn-outline-danger hapus-temuan-btn" data-id="' + r.id + '">Hapus</button>' : '');
                return '<tr><td>' + esc(r.tanggal) + '</td><td class="text-right">' + formatQty(r.qty) + '</td><td>' + temuanJenisLabel(r.jenis) + '</td><td>'
                    + esc(r.keterangan || '-') + '</td><td>' + esc(r.created_by_name || '-') + '</td><td class="text-nowrap">' + aksi + '</td></tr>';
            }).join('') || '<tr><td colspan="6" class="text-center text-muted">Belum ada temuan.</td></tr>');

            // Stock changes made by processed temuan
            $('#temuanKartuStok').html((res.history || []).length ? '<h6 class="mt-3">Perubahan stok dari temuan</h6><ul class="mb-0 pl-3">' + res.history.map(function (h) {
                return '<li>' + esc(h.tanggal) + ': ' + (h.tipe === 'keluar' ? '−' : '+') + formatQty(h.qty) + ', stok menjadi ' + formatQty(h.stok_setelah) + '</li>';
            }).join('') + '</ul>' : '');

            if (buka) {
                $('#temuanHistoryModal').one('shown.bs.modal', function () { $('#temuan_keterangan').trigger('focus'); }).modal('show');
            }
        });
    }
    function temuanBerubah() {
        muatTemuan($('#temuan_item_id').val()); // also brings the row in the table up to date
    }

    $('#temuanAddForm').on('submit', function (e) { e.preventDefault(); kirimTemuan(0); });
    // konfirmasi=1 after the user accepted the "temuan melebihi selisih" warning (server answers 409 first)
    function kirimTemuan(konfirmasi) {
        var btn = $('#temuanAddBtn').prop('disabled', true);
        $.post(URL_ITEM + $('#temuan_item_id').val() + '/add-temuan-record', {
            _token: CSRF, qty: $('#temuan_qty').val(), jenis: $('#temuan_jenis').val(), keterangan: $('#temuan_keterangan').val(), konfirmasi: konfirmasi
        }).done(temuanBerubah).fail(function (xhr) {
            if (xhr.status === 409 && xhr.responseJSON && xhr.responseJSON.needs_confirm) {
                Swal.fire({
                    icon: 'warning', title: 'Temuan melebihi selisih', text: xhr.responseJSON.message,
                    showCancelButton: true, confirmButtonText: 'Tetap simpan', cancelButtonText: 'Periksa lagi', confirmButtonColor: '#d33'
                }).then(function (r) { if (r.value) kirimTemuan(1); });
                return;
            }
            pesanGagal(xhr, 'Gagal menyimpan temuan');
        }).always(function () { btn.prop('disabled', false); });
    }

    $('#temuanRecordsTable').on('click', '.hapus-temuan-btn', function () {
        var id = $(this).data('id');
        Swal.fire({ icon: 'warning', title: 'Hapus temuan?', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#d33' }).then(function (r) {
            if (!r.value) return;
            $.post('/erm/stokopname-temuan/' + id + '/delete', { _token: CSRF }).done(temuanBerubah)
                .fail(function (xhr) { pesanGagal(xhr, 'Gagal menghapus temuan'); });
        });
    }).on('click', '.proses-temuan-btn', function () {
        var id = $(this).data('id'), tambah = ['minus', 'lebih'].indexOf($(this).data('jenis')) !== -1;
        Swal.fire({
            icon: 'warning', title: (tambah ? 'Tambah' : 'Kurangi') + ' stok ' + $(this).data('qty') + '?', text: PROSES_NOTE,
            showCancelButton: true, confirmButtonText: 'Ya, proses', cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.value) return;
            $.post('/erm/stokopname-temuan/' + id + '/process', { _token: CSRF }).done(temuanBerubah)
                .fail(function (xhr) { pesanGagal(xhr, 'Gagal memproses temuan'); });
        });
    });

    // ========== BATCH ==========
    $('#stokOpnameItemsTable').on('click', '.btn-batch-list', function(e) {
        e.preventDefault();
        var itemId = $(this).data('id');
        if (!itemId) return;
        // reuse existing nama-obat-link handler logic
        $('#batchListContent').hide();
        $('#batchListLoading').show();
        $('#batchObatName').text('');
        $('#batchListTable tbody').empty();
        $('#batchListModal').data('item-id', itemId).modal('show');
        $.get('/erm/stokopname-item/' + itemId + '/batches')
            .done(function(res) {
                if (res.success) {
                    $('#batchObatName').text(res.obat || '-');
                    var rows = '';
                    if (res.batches && res.batches.length > 0) {
                        res.batches.forEach(function(b) {
                            var expDisplay = esc(b.expiration_date || '-');
                            var expRaw = esc(b.expiration_date_raw || '');
                            var editBtn = '<button class="btn btn-sm btn-outline-secondary edit-exp-btn" data-id="'+esc(b.id)+'" data-exp="'+expRaw+'" title="Ubah Tanggal"><i class="fa fa-edit"></i></button>';
                            rows += '<tr data-batch-id="'+esc(b.id)+'"><td>' + esc(b.batch || '-') + '</td><td class="text-right">' + formatQty(parseFloat(b.stok) || 0) + '</td><td class="exp-cell text-center">' + expDisplay + ' ' + editBtn + '</td></tr>';
                        });
                    } else {
                        rows = '<tr><td colspan="3" class="text-center">Tidak ada batch.</td></tr>';
                    }
                    $('#batchListTable tbody').html(rows);
                    $('#batchListLoading').hide();
                    $('#batchListContent').show();
                } else {
                    $('#batchListLoading').html('<div class="text-danger">'+esc(res.message||'Gagal memuat data')+'</div>');
                }
            }).fail(function() {
                $('#batchListLoading').html('<div class="text-danger">Gagal memuat data batch</div>');
            });
    });

    // Handle edit expiration button click inside batch modal
    $('#batchListModal').on('click', '.edit-exp-btn', function(e) {
        e.preventDefault();
        var btn = $(this);
        var tr = btn.closest('tr');
        var id = btn.data('id');
        var currentRaw = btn.data('exp') || '';

        // Replace cell with input + save/cancel
        var inputHtml = '<div class="d-flex justify-content-center align-items-center">' +
            '<input type="date" class="form-control form-control-sm exp-input" value="'+(currentRaw)+'" style="width:140px;">' +
            '<button class="btn btn-sm btn-primary ml-2 save-exp-btn" data-id="'+id+'">Simpan</button>' +
            '<button class="btn btn-sm btn-secondary ml-1 cancel-exp-btn">Batal</button>' +
            '</div>';
        tr.find('.exp-cell').data('orig', tr.find('.exp-cell').html()).html(inputHtml);
    });

    // Cancel edit
    $('#batchListModal').on('click', '.cancel-exp-btn', function(e) {
        var tr = $(this).closest('tr');
        var orig = tr.find('.exp-cell').data('orig') || '-';
        tr.find('.exp-cell').html(orig);
    });

    // Save edited expiration date
    $('#batchListModal').on('click', '.save-exp-btn', function(e) {
        e.preventDefault();
        var btn = $(this);
        var id = btn.data('id');
        var tr = btn.closest('tr');
        var input = tr.find('.exp-input');
        var val = input.val();
        btn.prop('disabled', true).text('Menyimpan...');

        $.post("{{ route('erm.stok-gudang.update-batch-exp') }}", {
            id: id,
            expiration_date: val,
            _token: '{{ csrf_token() }}'
        }).done(function(res) {
            if (res.success) {
                var newDisplay = esc(res.data.expiration_date || '-');
                var newRaw = esc(res.data.expiration_date_raw || '');
                var editBtn = '<button class="btn btn-sm btn-outline-secondary edit-exp-btn" data-id="'+esc(id)+'" data-exp="'+newRaw+'" title="Ubah Tanggal"><i class="fa fa-edit"></i></button>';
                tr.find('.exp-cell').html(newDisplay + ' ' + editBtn);
                // Nearest exp is computed by the server (batches with stok only, same date format): reload the page of rows
                muatUlang();
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: res.message || '' });
                tr.find('.exp-cell').html(tr.find('.exp-cell').data('orig') || '-');
            }
        }).fail(function(xhr) {
            var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Gagal menyimpan';
            Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: msg });
            tr.find('.exp-cell').html(tr.find('.exp-cell').data('orig') || '-');
        }).always(function() {
            btn.prop('disabled', false).text('Simpan');
        });
    });

    // ========== UPLOAD EXCEL HASIL HITUNG (cocokkan nama -> cek -> simpan) ==========
    var ux = { rows: [], obat: [], obatById: {}, item: {}, jumlahItem: 0, kolomSatuan: false };
    var UX_STATUS = {
        cocok:        ['success',   'Cocok'],
        mirip:        ['warning',   'Mirip, cek'],
        pilih:        ['warning',   'Pilih obat'],
        tidak_ketemu: ['danger',    'Tidak ketemu'],
        kosong:       ['secondary', 'Stok kosong'],
        salah:        ['danger',    'Stok salah']
    };

    function uxReset() {
        ux.rows = [];
        $('#ux_file').val('').next('.custom-file-label').text('Pilih file...');
        $('#ux_step1').show();
        $('#ux_step2, #ux_ulangBtn, #ux_simpanBtn').hide();
        $('#ux_table tbody').empty();
    }
    $('#uploadExcelBtn').on('click', function() {
        uxReset();
        $('#uploadExcelModal').modal('show');
    });
    $('#ux_ulangBtn').on('click', uxReset);
    $('#ux_file').on('change', function() {
        $(this).next('.custom-file-label').text($(this).val().split('\\').pop() || 'Pilih file...');
    });

    $('#ux_previewBtn').on('click', function() {
        var f = $('#ux_file')[0].files[0];
        if (!f) { Swal.fire({ icon: 'info', title: 'Pilih file Excel dulu' }); return; }
        var fd = new FormData();
        fd.append('file', f);
        fd.append('_token', '{{ csrf_token() }}');
        var btn = $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mencocokkan...');
        $.ajax({
            url: "{{ route('erm.stokopname.previewExcel', $stokOpname->id) }}",
            method: 'POST', data: fd, processData: false, contentType: false
        }).done(function(res) {
            ux.obat = res.obat || [];
            ux.obatById = {};
            ux.obat.forEach(function(o) { ux.obatById[o.id] = o; });
            ux.item = res.item || {};
            ux.jumlahItem = res.jumlah_item || 0;
            ux.kolomSatuan = !!res.kolom_satuan;
            ux.rows = (res.rows || []).map(function(r) {
                r.pilih = r.obat ? r.obat.id : null;
                (r.saran || []).forEach(function(s) { ux.obatById[s.id] = ux.obatById[s.id] || s; });
                return r;
            });
            $('#ux_filter').val('perlu');
            uxRender();
            $('#ux_step1').hide();
            $('#ux_step2, #ux_ulangBtn, #ux_simpanBtn').show();
        }).fail(function(xhr) {
            var msg = 'File gagal dibaca.';
            if (xhr.responseJSON) {
                if (xhr.responseJSON.errors && xhr.responseJSON.errors.file) msg = xhr.responseJSON.errors.file[0];
                else if (xhr.responseJSON.message) msg = xhr.responseJSON.message;
            }
            Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
        }).always(function() {
            btn.prop('disabled', false).html('<i class="fa fa-search"></i> Cocokkan');
        });
    });

    function uxBisaDisimpan(r) { return r.status !== 'kosong' && r.status !== 'salah'; }
    function uxNormSatuan(s) { return String(s || '').toLowerCase().replace(/[^a-z0-9]/g, ''); }

    // Notes for one row, given the obat currently chosen (and other rows choosing the same obat)
    function uxKeterangan(idx, dobel) {
        var r = ux.rows[idx], out = [];
        if (r.catatan && (!r.pilih || !uxBisaDisimpan(r))) out.push(esc(r.catatan));
        if (!r.pilih || !uxBisaDisimpan(r)) return out.join('<br>');
        var o = ux.obatById[r.pilih] || {};
        var it = ux.item[r.pilih];
        if (r.ribuan) out.push('<span class="text-danger">Tertulis "' + esc(r.qty_raw) + '", dibaca ' + formatQty(r.qty) + '</span>');
        if (r.satuan && o.satuan && uxNormSatuan(r.satuan) !== uxNormSatuan(o.satuan)) {
            out.push('<span class="text-danger">Satuan beda: file ' + esc(r.satuan) + ', sistem ' + esc(o.satuan) + '</span>');
        }
        if (!o.di_gudang) out.push('<span class="text-warning">Belum ada di gudang ini; ditambah sebagai item baru (stok sistem 0)</span>');
        if (o.aktif === false) out.push('<span class="text-muted">Obat nonaktif</span>');
        if (it && it.per_batch) out.push('<span class="text-danger">Item per batch, akan dilewati (isi di tabel)</span>');
        else if (it && it.stok_fisik !== null) out.push('Menimpa stok fisik ' + formatQty(it.stok_fisik));
        if (dobel[r.pilih] && dobel[r.pilih].length > 1) {
            out.push('Dijumlah dengan baris ' + dobel[r.pilih].filter(function(b) { return b !== r.baris; }).join(', '));
        }
        return out.join('<br>');
    }
    function uxDobel() {
        var map = {};
        ux.rows.forEach(function(r) {
            if (r.pilih && uxBisaDisimpan(r)) (map[r.pilih] = map[r.pilih] || []).push(r.baris);
        });
        return map;
    }
    function uxPerluDicek(r) {
        if (r.status !== 'cocok' || r.ribuan) return true;
        var o = ux.obatById[r.pilih] || {};
        return (r.satuan && o.satuan && uxNormSatuan(r.satuan) !== uxNormSatuan(o.satuan)) || !o.di_gudang;
    }
    function uxOptionText(o) {
        if (!o) return '';
        return o.nama + (o.satuan ? ' (' + o.satuan + ')' : '') + (o.di_gudang ? '' : ' - tidak di gudang') + (o.aktif === false ? ' - nonaktif' : '');
    }

    function uxRender() {
        var tb = $('#ux_table tbody');
        tb.find('select.ux-obat').each(function() { if ($(this).data('select2')) $(this).select2('destroy'); });
        tb.empty();
        var filter = $('#ux_filter').val();
        var tampil = 0;
        ux.rows.forEach(function(r, idx) {
            if (filter === 'perlu' && !uxPerluDicek(r)) return;
            tampil++;
            var st = UX_STATUS[r.status] || ['secondary', r.status];
            var cell = '-';
            if (uxBisaDisimpan(r)) {
                var opts = '<option value="">-- Lewati baris ini --</option>';
                var sudah = {};
                if (r.pilih) { opts += '<option value="' + r.pilih + '" selected>' + esc(uxOptionText(ux.obatById[r.pilih])) + '</option>'; sudah[r.pilih] = 1; }
                (r.saran || []).forEach(function(s) {
                    if (sudah[s.id]) return;
                    opts += '<option value="' + s.id + '">' + esc(uxOptionText(ux.obatById[s.id])) + '</option>';
                });
                cell = '<select class="form-control form-control-sm ux-obat" data-idx="' + idx + '" style="width:100%;">' + opts + '</select>';
            }
            tb.append('<tr data-idx="' + idx + '">'
                + '<td class="text-muted">' + r.baris + '</td>'
                + '<td>' + esc(r.nama) + (r.satuan ? ' <span class="text-muted">(' + esc(r.satuan) + ')</span>' : '') + '</td>'
                + '<td class="text-right">' + (r.qty === null ? '<span class="text-muted">' + esc(r.qty_raw || '-') + '</span>' : formatQty(r.qty)) + '</td>'
                + '<td><span class="badge badge-' + st[0] + '">' + st[1] + '</span></td>'
                + '<td>' + cell + '</td>'
                + '<td class="ux-ket"></td>'
                + '</tr>');
        });
        if (tampil === 0) {
            tb.append('<tr><td colspan="6" class="text-center text-success py-3"><i class="fa fa-check"></i> Semua baris cocok. Pilih "Semua baris" untuk melihat.</td></tr>');
        }
        tb.find('select.ux-obat').each(function() {
            $(this).select2({
                dropdownParent: $('#uploadExcelModal'),
                width: '100%',
                placeholder: 'Ketik nama obat...',
                minimumInputLength: 0,
                ajax: {
                    delay: 150,
                    // data() runs with the <select> as this; transport only gets the options object
                    data: function(params) { return { term: params.term || '', idx: $(this).data('idx') }; },
                    // Search the obat list from the preview locally; blank search shows the suggestions
                    transport: function(params, success) {
                        var term = String(params.data.term || '').toLowerCase().trim();
                        var idx = params.data.idx;
                        var list;
                        if (term.length < 2) {
                            var r = ux.rows[idx] || {};
                            list = (r.saran || []).map(function(s) { return ux.obatById[s.id]; });
                        } else {
                            var words = term.split(/\s+/);
                            list = ux.obat.filter(function(o) {
                                var n = o.nama.toLowerCase();
                                return words.every(function(w) { return n.indexOf(w) !== -1; });
                            }).slice(0, 40);
                        }
                        success({ results: [{ id: '', text: '-- Lewati baris ini --' }].concat(list.map(function(o) { return { id: o.id, text: uxOptionText(o) }; })) });
                        return { abort: function() {} };
                    },
                    processResults: function(data) { return data; }
                }
            });
        });
        uxRefresh();
    }

    // Recompute notes + summary after a choice changes (rows stay where they are)
    function uxRefresh() {
        var dobel = uxDobel();
        $('#ux_table tbody tr[data-idx]').each(function() {
            $(this).find('.ux-ket').html(uxKeterangan($(this).data('idx'), dobel));
        });
        var hitung = {};
        var simpan = 0, belumPilih = 0;
        ux.rows.forEach(function(r) {
            hitung[r.status] = (hitung[r.status] || 0) + 1;
            if (!uxBisaDisimpan(r)) return;
            if (r.pilih) simpan++; else belumPilih++;
        });
        var bagian = [];
        Object.keys(UX_STATUS).forEach(function(k) {
            if (hitung[k]) bagian.push('<span class="badge badge-' + UX_STATUS[k][0] + '">' + UX_STATUS[k][1] + ': ' + hitung[k] + '</span>');
        });
        var html = '<div class="mb-1">' + ux.rows.length + ' baris dibaca &nbsp; ' + bagian.join(' ') + '</div>'
            + '<div><strong>Akan disimpan: ' + simpan + ' baris → ' + Object.keys(dobel).length + ' obat.</strong>'
            + (belumPilih ? ' <span class="text-danger">' + belumPilih + ' baris belum dipilih obatnya (akan dilewati).</span>' : '') + '</div>';
        if (!ux.kolomSatuan) html += '<div class="text-muted">File tidak punya kolom Satuan, jadi satuan tidak bisa dicek. Pastikan angka sesuai satuan stok di sistem.</div>';
        if (ux.jumlahItem === 0) {
            html += '<div class="alert alert-info py-1 px-2 mt-1 mb-0">Opname ini belum punya item. Saat Simpan, semua obat gudang dimasukkan dulu; yang tidak ada di file tetap <em>belum dihitung</em>.</div>';
        }
        $('#ux_ringkasan').html(html);
    }

    $('#ux_table').on('change', 'select.ux-obat', function() {
        var idx = $(this).data('idx');
        var v = $(this).val();
        ux.rows[idx].pilih = v ? parseInt(v, 10) : null;
        uxRefresh();
    });
    $('#ux_filter').on('change', uxRender);

    $('#ux_simpanBtn').on('click', function() {
        var kirim = [], belumPilih = 0;
        ux.rows.forEach(function(r) {
            if (!uxBisaDisimpan(r)) return;
            if (r.pilih) kirim.push({ baris: r.baris, obat_id: r.pilih, qty: r.qty });
            else belumPilih++;
        });
        if (kirim.length === 0) { Swal.fire({ icon: 'info', title: 'Belum ada baris yang dipilih obatnya' }); return; }
        var jumlahObat = Object.keys(uxDobel()).length;
        Swal.fire({
            icon: 'question',
            title: 'Simpan stok fisik ' + jumlahObat + ' obat?',
            html: (belumPilih ? belumPilih + ' baris tanpa pilihan obat akan dilewati.<br>' : '')
                + 'Stok fisik obat yang sudah diisi sebelumnya akan ditimpa. Stok gudang baru berubah saat Submit Stok.',
            showCancelButton: true, confirmButtonText: 'Simpan', cancelButtonText: 'Batal'
        }).then(function(res) {
            if (res.value) uxSimpan(kirim);
        });
    });

    // waktu = answer to "when was the file counted?", only asked when the stok of some obat moved meanwhile
    function uxSimpan(kirim, waktu) {
            var btn = $('#ux_simpanBtn').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
            $.ajax({
                url: "{{ route('erm.stokopname.simpanExcel', $stokOpname->id) }}",
                method: 'POST',
                contentType: 'application/json',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                data: JSON.stringify({ rows: kirim, waktu_hitung: waktu || null })
            }).done(function(r) {
                $('#uploadExcelModal').modal('hide');
                Swal.fire({ icon: 'success', title: 'Tersimpan', text: r.message }).then(function() { location.reload(); });
            }).fail(function(xhr) {
                var j = xhr.responseJSON || {};
                if (xhr.status === 409 && j.perlu_waktu_hitung) {
                    Swal.fire({
                        icon: 'question', width: 600, title: 'Kapan barang di file ini dihitung?',
                        html: '<div class="text-left" style="font-size:14px;">Ada transaksi pada <strong>' + j.jumlah + ' obat</strong> sejak stok sistemnya diambil ('
                            + (j.contoh || []).map(esc).join(', ') + (j.jumlah > 5 ? ', ...' : '') + ').</div>',
                        showCancelButton: true, showCloseButton: true,
                        confirmButtonText: 'Sesudah transaksi itu', cancelButtonText: 'Sebelum transaksi itu', cancelButtonColor: '#6c757d'
                    }).then(function(r) {
                        if (r.value) uxSimpan(kirim, 'sesudah');
                        else if (r.dismiss === 'cancel') uxSimpan(kirim, 'sebelum');
                    });
                    return;
                }
                var msg = 'Gagal menyimpan.';
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.errors) msg = Object.values(xhr.responseJSON.errors)[0][0];
                    else if (xhr.responseJSON.message) msg = xhr.responseJSON.message;
                }
                Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
            }).always(function() {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
            });
    }

    // ========== DAFTAR OBAT & SUBMIT ==========
    function tunggu(judul) {
        Swal.fire({ title: judul, allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false, onOpen: function () { Swal.showLoading(); } });
    }

    $('#generateItemsBtn').on('click', function () {
        tunggu('Mengambil daftar obat...');
        $.post("{{ route('erm.stokopname.generateItems', $stokOpname->id) }}", { _token: CSRF })
            .done(function () { location.reload(); })
            .fail(function (xhr) { pesanGagal(xhr, 'Gagal mengambil daftar obat'); });
    });

    $('#updateStockBtn').on('click', function () {
        if (Object.keys(antre).length) {
            var adaGagal = Object.keys(antre).some(function (id) { return antre[id].pesan; });
            Swal.fire({ icon: 'warning', title: adaGagal ? 'Ada stok fisik yang belum tersimpan' : 'Masih menyimpan stok fisik',
                text: adaGagal ? 'Klik "Coba lagi" di bawah kotak pencarian, baru Submit.' : 'Tunggu sampai semua dicentang hijau, baru Submit.' });
            return;
        }
        var btn = $(this).prop('disabled', true);
        $.get("{{ route('erm.stokopname.submitCheck', $stokOpname->id) }}")
            .always(function () { btn.prop('disabled', false); })
            .fail(function (xhr) { pesanGagal(xhr, 'Pengecekan sebelum Submit gagal'); })
            .done(function (cek) {
                tanyaBelumDihitung(cek).then(function (nolkanJumlah) {
                    if (nolkanJumlah !== null) konfirmasiSubmit(cek, nolkanJumlah);
                });
            });
    });

    // Step 1: uncounted items. "Jadikan 0" (stok emptied at Submit) or fill them first.
    // Resolves with the number confirmed to be zeroed (0 = none), or null to stop.
    function tanyaBelumDihitung(cek) {
        if (!cek.belum_dihitung) return Promise.resolve(0);
        var contoh = cek.belum_dihitung_contoh || [];
        var rows = contoh.map(function (n) {
            return '<tr><td>' + esc(n.nama) + (n.nonaktif ? ' (nonaktif)' : '') + '</td><td class="text-right">' + formatQty(n.stok_sistem) + ' ' + esc(n.satuan || '') + '</td></tr>';
        }).join('');
        return Swal.fire({
            icon: 'warning',
            width: 650,
            title: cek.belum_dihitung + ' obat belum dihitung',
            html: '<div class="text-left" style="font-size:13px;">Kalau <strong>dijadikan 0</strong>, stok obat ini dikosongkan saat Submit (nilai sekitar '
                + rp(cek.nilai_belum_dihitung) + ').'
                + '<div style="max-height:260px; overflow:auto;" class="mt-2"><table class="table table-sm table-bordered mb-1"><thead><tr><th>Obat</th><th class="text-right">Stok sistem</th></tr></thead><tbody>' + rows + '</tbody></table></div>'
                + (cek.belum_dihitung > contoh.length ? 'dan ' + (cek.belum_dihitung - contoh.length) + ' obat lainnya' : '') + '</div>',
            input: 'checkbox',
            inputValue: 0,
            inputPlaceholder: 'Obat-obat ini memang tidak ada, jadikan 0',
            inputValidator: function (v) { return !v && 'Centang dulu, atau pilih Isi dulu.'; },
            showCancelButton: true,
            confirmButtonText: 'Jadikan 0 dan lanjut',
            cancelButtonText: 'Isi dulu',
            cancelButtonColor: '#6c757d',
            confirmButtonColor: '#d33'
        }).then(function (r) {
            if (r.value) return cek.belum_dihitung;
            if (r.dismiss === 'cancel') {
                // Show every uncounted item, inactive ones included, so the list matches this dialog
                $cari.val('');
                $('#filterTampil').val('kosong');
                $('#tampilNonaktif').prop('checked', true);
                cariSekarang();
                muatUlang();
            }
            return null;
        });
    }

    function kotakInfo(jenis, html) { return '<div class="alert alert-' + jenis + ' text-left mb-2" style="font-size:13px;">' + html + '</div>'; }

    function konfirmasiSubmit(cek, nolkanJumlah) {
        var html = '';
        if (nolkanJumlah > 0) html += kotakInfo('danger', '<strong>' + nolkanJumlah + ' obat belum dihitung</strong> dijadikan 0 dan stoknya dikosongkan.');
        // Opnames generated before "belum dihitung" existed were pre-filled with 0
        if (cek.nol_padahal_ada > 0) {
            html += kotakInfo('warning', '<strong>' + cek.nol_padahal_ada + ' obat</strong> diisi 0 padahal stok sistemnya ada, jadi stoknya dikosongkan. Cek dengan pilihan "Stok fisik 0".');
        }
        // Kartu stok is dated at Submit time; the periode is written in its keterangan
        if (cek.beda_periode) {
            html += kotakInfo('warning', 'Opname ini periode <strong>' + esc(cek.periode) + '</strong>. Penyesuaian stoknya tercatat di kartu stok tanggal hari ini (' + esc(cek.bulan_submit) + ').');
        }
        if ((cek.tidak_ikut || []).length) {
            html += kotakInfo('warning', '<strong>' + cek.tidak_ikut.length + ' obat</strong> masuk gudang setelah opname dibuat dan tidak ikut dihitung. Stoknya tidak berubah. '
                + 'Kalau perlu dihitung, cari namanya lalu tambahkan: ' + cek.tidak_ikut.slice(0, 5).map(function (o) { return esc(o.nama); }).join(', ')
                + (cek.tidak_ikut.length > 5 ? ', ...' : '') + '.');
        }
        var berubah = cek.berubah || [];
        if (berubah.length) {
            html += kotakInfo('info', '<strong>' + berubah.length + ' obat</strong> ada transaksi setelah dihitung. Transaksinya tetap terhitung:'
                + '<div style="max-height:220px; overflow:auto;" class="mt-2"><table class="table table-sm table-bordered mb-1"><thead><tr><th>Obat</th><th class="text-right">Selisih</th><th class="text-right">Stok sekarang</th><th class="text-right">Menjadi</th></tr></thead><tbody>'
                + berubah.map(function (b) {
                    return '<tr><td>' + esc(b.nama + (b.batch ? ' (' + b.batch + ')' : '')) + '</td><td class="text-right">' + formatSigned(b.stok_fisik - b.stok_sistem)
                        + '</td><td class="text-right">' + formatQty(b.stok_sekarang) + '</td><td class="text-right"><strong>' + formatQty(b.hasil) + '</strong></td></tr>';
                }).join('') + '</tbody></table></div>Kalau ada yang tidak sesuai rak, isi ulang stok fisiknya dulu.');
        }
        Swal.fire({
            icon: 'question',
            title: 'Submit stok opname?',
            width: html ? 700 : undefined,
            html: html + '<p class="mb-0">Stok gudang disesuaikan dengan hasil hitung dan opname menjadi selesai. Setelah itu tidak bisa diubah lagi.</p>',
            showCancelButton: true,
            confirmButtonText: 'Ya, Submit',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#28a745'
        }).then(function (r) {
            if (!r.value) return;
            tunggu('Menyesuaikan stok...');
            $.post("{{ route('erm.stokopname.updateStockFromOpname', $stokOpname->id) }}", {
                _token: CSRF,
                // server re-checks the count; a different number (list changed meanwhile) is refused
                nolkan_belum_dihitung: nolkanJumlah > 0 ? 1 : 0,
                nolkan_jumlah: nolkanJumlah
            }).done(function (res) {
                Swal.fire({ icon: 'success', title: 'Stok opname selesai', text: res.message }).then(function () { location.reload(); });
            }).fail(function (xhr) {
                var j = xhr.responseJSON || {};
                // 422 = already applied (e.g. the first request succeeded but its response was lost): show the real state
                if (xhr.status === 422) {
                    Swal.fire({ icon: 'info', title: 'Tidak diproses', text: j.message }).then(function () { location.reload(); });
                } else if (xhr.status === 0) {
                    Swal.fire({ icon: 'warning', title: 'Koneksi terputus', text: 'Hasilnya belum diketahui. Halaman dimuat ulang; kalau statusnya masih Proses, Submit lagi.' }).then(function () { location.reload(); });
                } else if (xhr.status === 409) {
                    // the uncounted list changed after the confirmation; nothing applied
                    Swal.fire({ icon: 'warning', title: 'Daftar berubah, stok belum berubah', text: j.message });
                    muatUlang();
                } else {
                    // The whole submit is one transaction, so nothing was changed
                    Swal.fire({ icon: 'error', title: 'Submit gagal, stok tidak berubah', html: window.belovaAjaxError(xhr) });
                }
            });
        });
    }

    // ========== EDIT OBAT (Modal) ==========
    // Open edit obat modal when clicking edit button in Aksi column
    $('#stokOpnameItemsTable').on('click', '.btn-edit-obat', function(e) {
        e.preventDefault();
        var obatId = $(this).data('obat-id');
        if (!obatId) return;
        // Try to prefill from DataTable row for instant UX
        var tr = $(this).closest('tr');
        var rowData = null;
        try {
            rowData = table.row(tr).data();
        } catch (err) {
            rowData = null;
        }
        // reset and prefill form with current displayed values
        var initialId = (rowData && (rowData.obat_id || rowData.obatId || rowData.id)) ? (rowData.obat_id || rowData.obatId || rowData.id) : obatId;
        $('#edit_obat_id').val(initialId);
        $('#edit_obat_nama').val(rowData && rowData.nama_obat ? rowData.nama_obat : '');

        // Satuan stok: filled from the server response below (only valid satuan stok values are selectable)
        $('#edit_obat_satuan').val('');
        // Clear values left from the previously edited obat, else they get saved onto this one
        $('#edit_obat_kategori').val('');
        $('#edit_obat_metode').val('');

        // Kategori: straightforward (text values)
        if (rowData && (rowData.kategori || rowData.obat_kategori)) $('#edit_obat_kategori').val(rowData.kategori || rowData.obat_kategori);

        // Metode bayar: prefer ID if present, otherwise try to find option by label
        var preMetodeId = rowData && (rowData.metode_bayar_id || rowData.obat_metode_bayar_id) ? (rowData.metode_bayar_id || rowData.obat_metode_bayar_id) : null;
        var preMetodeLabel = rowData && (rowData.metode_bayar || rowData.obat_metode_bayar) ? (rowData.metode_bayar || rowData.obat_metode_bayar) : null;
        var $met = $('#edit_obat_metode');
        if (preMetodeId) {
            $met.val(preMetodeId);
        } else if (preMetodeLabel) {
            var matched = false;
            $met.find('option').each(function(){ if ($(this).text().trim().toLowerCase() === String(preMetodeLabel).trim().toLowerCase()) { $met.val($(this).val()); matched = true; return false; } });
            if (!matched) {
                // leave as placeholder (server will fill authoritative value)
            }
        }

        $('#saveEditObatBtn').prop('disabled', true); // until the data below has arrived
        $('#editObatModal').modal('show');

        // fetch authoritative obat data via ajax route (erm/ajax/obat/{id}) and refresh fields
        $.get('/erm/ajax/obat/' + obatId)
            .done(function(res) {
                $('#saveEditObatBtn').prop('disabled', false);
                $('#edit_obat_id').val(res.id || obatId);
                $('#edit_obat_nama').val(res.nama || $('#edit_obat_nama').val() || '');
                // Satuan stok: leave empty when not set yet so the user has to pick one
                $('#edit_obat_satuan').val(res.satuan_stok || '');
                if (typeof res.kategori !== 'undefined' && res.kategori !== null) $('#edit_obat_kategori').val(res.kategori);
                if (typeof res.metode_bayar_id !== 'undefined' && res.metode_bayar_id !== null) {
                    var mv = res.metode_bayar_id;
                    var $met = $('#edit_obat_metode');
                    if ($met.find('option[value="'+mv+'"]').length) {
                        $met.val(mv);
                    } else if (res.metode_bayar && res.metode_bayar !== '') {
                        // append option with label
                        $met.append('<option value="'+esc(mv)+'">'+esc(res.metode_bayar)+'</option>');
                        $met.val(mv);
                    }
                }
            })
            .fail(function (xhr) {
                pesanGagal(xhr, 'Gagal memuat data obat');
                $('#editObatModal').modal('hide');
            });
    });

    // Save edited obat via AJAX PUT
    $('#saveEditObatBtn').on('click', function() {
        var id = $('#edit_obat_id').val();
        if (!id) { Swal.fire({ icon: 'error', title: 'Invalid obat id', timer: 1200, showConfirmButton: false }); return; }
        var payload = {
            nama: $('#edit_obat_nama').val(),
            satuan_stok: $('#edit_obat_satuan').val(),
            kategori: $('#edit_obat_kategori').val(),
            metode_bayar_id: $('#edit_obat_metode').val(),
            _token: '{{ csrf_token() }}'
        };
        var btn = $(this);
        btn.prop('disabled', true).text('Menyimpan...');
        $.ajax({
            url: '/erm/obat/' + id,
            method: 'PUT',
            data: payload
        }).done(function(res) {
            if (res.success) {
                Swal.fire({ icon: 'success', title: res.message || 'Berhasil disimpan', timer: 1200, showConfirmButton: false });
                $('#editObatModal').modal('hide');
                // reload table to reflect badge/metadata changes
                muatUlang();
            } else {
                Swal.fire({ icon: 'error', title: res.message || 'Gagal menyimpan', timer: 1500, showConfirmButton: false });
            }
        }).fail(function(xhr) {
            var msg = 'Gagal menyimpan obat';
            if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
            Swal.fire({ icon: 'error', title: msg, timer: 1800, showConfirmButton: false });
        }).always(function() {
            btn.prop('disabled', false).text('Simpan');
        });
    });
});
</script>
@endpush
