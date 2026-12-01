@extends('layouts.erm.app')
@section('title', 'ERM | Master Pembelian')
@section('navbar')
    @include('layouts.erm.navbar-farmasi')
@endsection
@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">
<div class="container-fluid mf-page">

    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 mt-2">
        <div>
            <h3 class="mb-0">Master Pembelian</h3>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0 bg-transparent mt-1">
                    <li class="breadcrumb-item">ERM</li>
                    <li class="breadcrumb-item">Farmasi</li>
                    <li class="breadcrumb-item active">Master Pembelian</li>
                </ol>
            </nav>
        </div>
        <div class="btn-toolbar mt-2 mt-md-0">
            <button type="button" class="btn btn-primary mr-2" id="btnInputPenawaran"><i class="fas fa-file-invoice-dollar mr-1"></i> Input Penawaran</button>
            <button type="button" class="btn btn-warning mr-2" id="btnUpdateHarga" title="Kenaikan harga dari distributor: naik massal (% / Rp) atau upload Excel"><i class="fas fa-level-up-alt mr-1"></i> Update Harga</button>
            <button type="button" class="btn btn-outline-secondary mr-2" id="btnRiwayatUpdate" title="Semua perubahan harga: kapan, oleh siapa, dari mana"><i class="fas fa-history mr-1"></i> Riwayat Update</button>
            <button type="button" class="btn btn-outline-primary mr-2" id="btnBandingkan"><i class="fas fa-balance-scale mr-1"></i> Bandingkan Obat</button>
            <button type="button" class="btn btn-outline-info mr-2" id="btnKelolaPemasok"><i class="fas fa-truck mr-1"></i> Kelola Pemasok</button>
            <button type="button" class="btn btn-outline-success" id="btnDownloadPrincipal"><i class="fas fa-file-excel mr-1"></i> Download by Principal</button>
        </div>
    </div>

    <div class="alert alert-light border small py-2 mb-3">
        <i class="fas fa-info-circle mr-1 text-info"></i>
        Harga pemasok per obat, dipakai otomatis saat membuat permintaan &amp; faktur pembelian.
        <strong>Harga disimpan per satuan stok, belum termasuk PPN.</strong>
        Di <em>Input Penawaran</em> harga boleh diisi per box dan/atau sudah termasuk PPN, sistem yang mengonversi.
        Principal diambil dari <strong>Master Obat</strong>.
    </div>

    <div class="card">
        <div class="card-body pb-2">
            {{-- Filters --}}
            <div class="form-row align-items-end">
                <div class="col-lg-3 col-md-6 mb-2">
                    <label for="filterSearch" class="small text-muted mb-1 font-weight-bold">Cari</label>
                    <div class="input-group">
                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search"></i></span></div>
                        <input type="search" id="filterSearch" class="form-control" placeholder="Obat, kode, pemasok, principal, catatan" autocomplete="off">
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-2">
                    <label for="filterPemasok" class="small text-muted mb-1 font-weight-bold">Pemasok</label>
                    <select id="filterPemasok" class="form-control"></select>
                </div>
                <div class="col-lg-3 col-md-6 mb-2">
                    <label for="filterPrincipal" class="small text-muted mb-1 font-weight-bold">Principal</label>
                    <select id="filterPrincipal" class="form-control"></select>
                </div>
                <div class="col-lg col-md-6 mb-2">
                    <label for="filterObat" class="small text-muted mb-1 font-weight-bold">Obat</label>
                    <select id="filterObat" class="form-control"></select>
                </div>
                <div class="col-lg-auto mb-2 text-right">
                    <button type="button" class="btn btn-light border" id="btnResetFilter"><i class="fas fa-undo mr-1"></i> Reset</button>
                </div>
            </div>

            {{-- scrollX + FixedColumns (same as Rawat Jalan): Kode + Nama Obat pinned left, Aksi pinned right --}}
            <table class="table table-hover table-sm table-bordered w-100 nowrap" id="master-faktur-table">
                <thead class="thead-light">
                    <tr>
                        <th>Kode Obat</th>
                        <th>Nama Obat</th>
                        <th class="text-center">Generik/Paten</th>
                        <th>Pemasok</th>
                        <th title="Diambil dari Master Obat, ubah di sana">Principal</th>
                        <th class="text-right" title="Berapa satuan dalam 1 box">Isi per Box</th>
                        <th class="text-right" title="Harga per satuan × isi per box, belum termasuk PPN, sebelum diskon">Harga per Box</th>
                        <th class="text-right" title="Belum termasuk PPN, sebelum diskon. Ini yang menjadi HNA (+ ongkir) saat faktur di-approve">Harga per Satuan</th>
                        <th class="text-right">Diskon</th>
                        <th class="text-right" title="Harga per satuan dikurangi diskon persen. Hanya info: HNA/HPP tidak dihitung dari harga ini">Setelah Diskon</th>
                        <th class="text-right" title="Harga per satuan + PPN {{ \App\Models\ERM\Obat::PPN_PERCENT }}% (perkiraan HPP, belum termasuk ongkir)">HPP (+PPN)</th>
                        <th class="text-right" title="HNA obat saat ini di Master Obat (dari faktur terakhir yang di-approve, tanpa PPN), untuk pembanding">HNA Saat Ini</th>
                        <th>Catatan</th>
                        <th>Terakhir Diperbarui</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
            <small class="text-muted d-block mt-1">
                Harga per box dan per satuan <strong>belum termasuk PPN</strong> dan sebelum diskon. Saat faktur di-approve: HNA = harga per satuan + ongkir, HPP = HNA + PPN.
                <strong>HNA Saat Ini</strong> adalah HNA obat sekarang di Master Obat (tanpa PPN), sebagai pembanding harga per satuan.
                Klik baris untuk mengubah.
            </small>
        </div>
    </div>
</div>

{{-- Modal: Input Penawaran / Edit Harga --}}
<div class="modal fade" id="penawaranModal" tabindex="-1" role="dialog" aria-labelledby="penawaranModalLabel" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="penawaranModalLabel"><i class="fas fa-file-invoice-dollar mr-1"></i> Input Penawaran</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                {{-- Step 1: pemasok & settings --}}
                <div class="form-row">
                    <div class="col-md-4 mb-2">
                        <label for="pnPemasok" class="small font-weight-bold mb-1">Pemasok / distributor <span class="text-danger">*</span></label>
                        <div class="input-group flex-nowrap">
                            <select id="pnPemasok" class="form-control"></select>
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button" id="btnPemasokBaru" title="Pemasok baru"><i class="fas fa-plus"></i></button>
                            </div>
                        </div>
                        <div class="input-group input-group-sm mt-1 d-none" id="pemasokBaruBox">
                            <input type="text" id="pemasokBaruNama" class="form-control" placeholder="Nama pemasok baru" maxlength="255">
                            <div class="input-group-append">
                                <button class="btn btn-success" type="button" id="btnPemasokBaruSimpan">Simpan</button>
                                <button class="btn btn-light border" type="button" id="btnPemasokBaruBatal">Batal</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label for="pnTanggal" class="small font-weight-bold mb-1" title="Tanggal harga ini mulai berlaku / naik dari distributor. Waktu input ke sistem dicatat terpisah.">Tanggal harga berlaku <span class="text-danger">*</span></label>
                        <input type="date" id="pnTanggal" class="form-control" max="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-md-5 mb-2">
                        <label for="pnNotes" class="small font-weight-bold mb-1">Catatan <small class="text-muted">(opsional)</small></label>
                        <input type="text" id="pnNotes" class="form-control" placeholder="mis. Surat penawaran no. 123, berlaku s/d 31 Des" maxlength="1000">
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center bg-light border rounded px-2 py-2 mb-2">
                    <span class="small font-weight-bold mr-2">Harga yang diisi:</span>
                    <div class="btn-group btn-group-toggle btn-group-sm mr-3" data-toggle="buttons" id="pnModeGroup">
                        <label class="btn btn-outline-primary active"><input type="radio" name="pnMode" value="box" checked> Per box</label>
                        <label class="btn btn-outline-primary"><input type="radio" name="pnMode" value="satuan"> Per satuan</label>
                    </div>
                    <div class="custom-control custom-checkbox mr-3">
                        <input type="checkbox" class="custom-control-input" id="pnPpn">
                        <label class="custom-control-label small" for="pnPpn">Harga sudah termasuk PPN {{ \App\Models\ERM\Obat::PPN_PERCENT }}%</label>
                    </div>
                    <span class="small text-muted ml-auto" id="pnModeHint"></span>
                </div>

                {{-- Paste dari Excel --}}
                <div id="pastePanel" class="border rounded p-2 mb-2 d-none">
                    <label for="pasteText" class="small font-weight-bold mb-1">Tempel daftar dari Excel / PDF penawaran</label>
                    <textarea id="pasteText" class="form-control form-control-sm text-monospace" rows="6" placeholder="PARACETAMOL 500 MG TAB&#9;10&#9;Rp 35.000&#9;5%&#10;AMOXICILLIN 500 MG&#9;100&#9;48.500&#10;..."></textarea>
                    <small class="form-text text-muted">
                        Satu obat per baris. Kolom dipisah tab (salin langsung dari Excel), titik koma, atau <code>|</code>.
                        Kolom teks pertama = nama obat (atau kode obat); angka terbesar = harga; angka kecil lainnya = isi per box; angka dengan <code>%</code> = diskon.
                        Harga dibaca sesuai pilihan <em>Per box / Per satuan</em> dan <em>PPN</em> di atas. Baris judul tanpa angka dilewati.
                    </small>
                    <div class="text-right mt-2">
                        <button type="button" class="btn btn-sm btn-light border" id="btnPasteBatal">Batal</button>
                        <button type="button" class="btn btn-sm btn-primary" id="btnPasteProses"><i class="fas fa-magic mr-1"></i> Cocokkan dengan master obat</button>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center mb-2">
                    <button type="button" class="btn btn-sm btn-outline-primary mr-2" id="btnTambahBaris"><i class="fas fa-plus mr-1"></i> Tambah obat</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary mr-2" id="btnPaste"><i class="fas fa-paste mr-1"></i> Paste dari Excel</button>
                    <span class="small ml-auto" id="pnSummary"></span>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-1" id="pnTable">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:32px">#</th>
                                <th style="min-width:300px">Obat</th>
                                <th style="width:90px" class="text-right">Isi per box</th>
                                <th style="width:150px" class="text-right" id="pnHargaHead">Harga per box</th>
                                <th style="width:150px" class="text-right">Diskon</th>
                                <th style="width:200px" class="text-right" title="Yang disimpan: per satuan, belum termasuk PPN">Harga per satuan</th>
                                <th style="width:36px"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <small class="text-muted">
                    Tekan <kbd>Enter</kbd> untuk pindah kolom / menambah baris. Obat yang sudah punya harga dari pemasok ini akan diperbarui.
                </small>
            </div>
            <div class="modal-footer">
                <span class="small text-muted mr-auto" id="pnFooterInfo"></span>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnSimpanPenawaran"><i class="fas fa-save mr-1"></i> Simpan</button>
            </div>
        </div>
    </div>
</div>

{{-- Kelola Pemasok (principal is managed on Master Obat) --}}
@include('erm.partials.supplier-manager', [
    'key' => 'pemasok', 'label' => 'Pemasok', 'subtitle' => 'distributor', 'placeholder' => 'PT ANUGRAH ARGON MEDICA',
    'canDelete' => $canDelete, 'obatHint' => 'Klik jumlah obat untuk melihat harganya di tabel.',
])

{{-- Bandingkan Obat: two obat side by side (left / right) --}}
<div class="modal fade" id="bandingkanModal" tabindex="-1" role="dialog" aria-labelledby="bandingkanModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bandingkanModalLabel"><i class="fas fa-balance-scale mr-1"></i> Bandingkan Obat</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-row align-items-end mb-3">
                    <div class="col">
                        <label for="bdObatA" class="small text-muted mb-1 font-weight-bold">Obat kiri</label>
                        <select id="bdObatA" class="form-control"></select>
                    </div>
                    <div class="col-auto">
                        <button type="button" class="btn btn-light border" id="btnBdTukar" title="Tukar kiri dan kanan"><i class="fas fa-exchange-alt"></i></button>
                    </div>
                    <div class="col">
                        <label for="bdObatB" class="small text-muted mb-1 font-weight-bold">Obat kanan</label>
                        <select id="bdObatB" class="form-control"></select>
                    </div>
                </div>
                <div id="bdContent">
                    <div class="text-center text-muted py-5">Pilih dua obat untuk dibandingkan.</div>
                </div>
            </div>
            <div class="modal-footer">
                <small class="text-muted mr-auto">Harga beli per satuan stok, belum termasuk PPN. Hijau = lebih murah.</small>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- Update Harga: naik massal or upload Excel, both previewed before saving --}}
<div class="modal fade" id="updateModal" tabindex="-1" role="dialog" aria-labelledby="updateModalLabel" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="updateModalLabel"><i class="fas fa-level-up-alt mr-1"></i> Update Harga dari Distributor</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="col-md-4 mb-2">
                        <label for="upPemasok" class="small font-weight-bold mb-1">Pemasok / distributor <span class="text-danger">*</span></label>
                        <select id="upPemasok" class="form-control"></select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label for="upTanggal" class="small font-weight-bold mb-1" title="Tanggal harga naik dari distributor. Waktu input ke sistem dicatat terpisah.">Tanggal harga naik / berlaku <span class="text-danger">*</span></label>
                        <input type="date" id="upTanggal" class="form-control" max="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-md-5 mb-2">
                        <label for="upKeterangan" class="small font-weight-bold mb-1">Keterangan <small class="text-muted">(opsional)</small></label>
                        <input type="text" id="upKeterangan" class="form-control" maxlength="1000" placeholder="mis. Surat kenaikan harga no. 45/XI/2026">
                    </div>
                </div>

                <ul class="nav nav-tabs mb-2" role="tablist">
                    <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#upPaneMassal" role="tab" data-mode="massal"><i class="fas fa-percent mr-1"></i> Naik massal</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#upPaneUpload" role="tab" data-mode="upload"><i class="fas fa-file-excel mr-1"></i> Upload Excel</a></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="upPaneMassal" role="tabpanel">
                        <div class="form-row align-items-end bg-light border rounded px-2 pt-2 mb-2">
                            <div class="col-md-3 mb-2">
                                <label for="upPrincipal" class="small font-weight-bold mb-1">Principal <small class="text-muted">(opsional)</small></label>
                                <select id="upPrincipal" class="form-control"></select>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label for="upJenis" class="small font-weight-bold mb-1">Harga naik</label>
                                <select id="upJenis" class="form-control">
                                    <option value="persen">Persen (%)</option>
                                    <option value="nominal">Rp per satuan</option>
                                </select>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label for="upNilai" class="small font-weight-bold mb-1">Nilai</label>
                                <input type="text" id="upNilai" class="form-control text-right" inputmode="decimal" placeholder="mis. 5" title="Angka minus untuk harga turun">
                            </div>
                            <div class="col-md-2 mb-2">
                                <label for="upBulat" class="small font-weight-bold mb-1">Pembulatan ke atas</label>
                                <select id="upBulat" class="form-control">
                                    <option value="0">Tidak</option>
                                    <option value="1">Rp 1</option>
                                    <option value="10">Rp 10</option>
                                    <option value="100">Rp 100</option>
                                    <option value="1000">Rp 1.000</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label for="upDiskonMode" class="small font-weight-bold mb-1">Diskon</label>
                                <div class="input-group">
                                    <select id="upDiskonMode" class="form-control">
                                        <option value="tetap">Tetap</option>
                                        <option value="ubah">Ubah jadi</option>
                                    </select>
                                    <input type="text" id="upDiskonNilai" class="form-control text-right d-none" inputmode="decimal" placeholder="0">
                                    <select id="upDiskonType" class="form-control d-none" style="max-width:70px">
                                        <option value="percent">%</option>
                                        <option value="nominal">Rp</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <small class="text-muted d-block mb-2">Pilih pemasok, isi kenaikan, lalu cek daftar di bawah. Harga per satuan baru masih bisa diubah satu per satu; obat yang tidak naik tinggal di-uncheck.</small>
                    </div>
                    <div class="tab-pane fade" id="upPaneUpload" role="tabpanel">
                        <div class="bg-light border rounded p-2 mb-2">
                            <ol class="small mb-2 pl-3">
                                <li>Pilih pemasok, lalu <button type="button" class="btn btn-sm btn-outline-success py-0" id="btnUpTemplate"><i class="fas fa-download mr-1"></i> Download Template</button> (berisi semua obat pemasok ini + harga sekarang).</li>
                                <li>Isi kolom kuning: <em>Harga per Satuan Baru</em> atau <em>Harga per Box Baru</em>, dan diskon bila berubah. Baris yang dikosongkan tidak diubah.</li>
                                <li>Upload file, cek hasilnya di bawah, lalu Simpan.</li>
                            </ol>
                            <div class="form-row align-items-center">
                                <div class="col-md-5 mb-1">
                                    <div class="custom-file">
                                        <input type="file" class="custom-file-input" id="upFile" accept=".xlsx,.xls,.csv">
                                        <label class="custom-file-label" for="upFile">Pilih file Excel...</label>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-1">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="upPpn">
                                        <label class="custom-control-label small" for="upPpn">Harga di file sudah termasuk PPN {{ \App\Models\ERM\Obat::PPN_PERCENT }}%</label>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-1 text-right">
                                    <button type="button" class="btn btn-primary btn-sm" id="btnUpBaca"><i class="fas fa-file-import mr-1"></i> Baca File</button>
                                </div>
                            </div>
                        </div>
                        <div id="upErrors" class="alert alert-warning small py-2 d-none"></div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center mb-1">
                    <span class="small" id="upSummary"></span>
                    <input type="search" id="upCari" class="form-control form-control-sm ml-auto" style="max-width:220px" placeholder="Cari obat di daftar">
                </div>
                <div class="table-responsive" style="max-height:52vh; overflow-y:auto">
                    <table class="table table-sm table-bordered mb-0" id="upTable">
                        <thead class="thead-light" style="position:sticky; top:0; z-index:1">
                            <tr>
                                <th style="width:32px" class="text-center"><input type="checkbox" id="upCekSemua" title="Pilih semua" checked></th>
                                <th>Obat</th>
                                <th class="text-right">Isi per box</th>
                                <th class="text-right">Harga per satuan sekarang</th>
                                <th class="text-right" style="width:170px">Harga per satuan baru</th>
                                <th class="text-right">Perubahan</th>
                                <th class="text-right">Diskon</th>
                            </tr>
                        </thead>
                        <tbody><tr><td colspan="7" class="text-center text-muted py-4">Pilih pemasok terlebih dahulu.</td></tr></tbody>
                    </table>
                </div>
                <small class="text-muted">Harga per satuan stok, belum termasuk PPN, sebelum diskon. Yang disimpan hanya baris yang dicentang dan berubah.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnUpSimpan" disabled><i class="fas fa-save mr-1"></i> Simpan</button>
            </div>
        </div>
    </div>
</div>

{{-- After saving higher prices: obat whose margin drops below target, propose a new harga jual --}}
<div class="modal fade" id="marginModal" tabindex="-1" role="dialog" aria-labelledby="marginModalLabel" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-warning" id="marginModalLabel"><i class="fas fa-exclamation-triangle mr-1"></i> Margin menipis</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="mb-2" id="mgIntro"></p>
                <div class="table-responsive" style="max-height:50vh; overflow-y:auto">
                    <table class="table table-sm table-bordered mb-2" id="mgTable">
                        <thead class="thead-light" style="position:sticky; top:0; z-index:1">
                            <tr>
                                <th style="width:32px" class="text-center"><input type="checkbox" id="mgCekSemua" checked title="Pilih semua"></th>
                                <th>Obat</th>
                                <th class="text-right">Harga jual sekarang</th>
                                <th class="text-right" title="HPP = HNA + PPN">Modal sekarang → baru</th>
                                <th class="text-right">Margin sekarang → baru</th>
                                <th class="text-right" style="width:160px">Harga jual baru</th>
                                <th class="text-right">Margin jadi</th>
                                <th class="text-center"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <label for="mgAlasan" class="small font-weight-bold mb-1">Alasan pengajuan <span class="text-danger">*</span></label>
                <input type="text" id="mgAlasan" class="form-control" maxlength="500">
                <small class="text-muted">Harga jual baru diajukan dulu dan berlaku setelah di-approve Admin / Finance (sama seperti di halaman Harga Jual). Modal baru = harga per satuan baru + PPN, belum termasuk ongkir.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Nanti saja</button>
                <button type="button" class="btn btn-primary" id="btnMgAjukan"><i class="fas fa-paper-plane mr-1"></i> Ajukan harga jual</button>
            </div>
        </div>
    </div>
</div>

{{-- Riwayat harga of one obat from one pemasok --}}
<div class="modal fade" id="riwayatModal" tabindex="-1" role="dialog" aria-labelledby="riwayatModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="riwayatModalLabel"><i class="fas fa-history mr-1"></i> Riwayat Harga</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="riwayatContent"></div>
            <div class="modal-footer">
                <small class="text-muted mr-auto">Tanggal berlaku = tanggal harga naik (diisi user). Dicatat = waktu disimpan di sistem.</small>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- Riwayat Update: every save of prices (batch), detail and cancel --}}
<div class="modal fade" id="batchModal" tabindex="-1" role="dialog" aria-labelledby="batchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="batchModalLabel"><i class="fas fa-history mr-1"></i> Riwayat Update Harga</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="batchList">
                    <div class="form-row align-items-end mb-2">
                        <div class="col-md-4 mb-1">
                            <label for="btPemasok" class="small font-weight-bold mb-1">Pemasok</label>
                            <select id="btPemasok" class="form-control"></select>
                        </div>
                        <div class="col-md-3 mb-1">
                            <label for="btSumber" class="small font-weight-bold mb-1">Sumber</label>
                            <select id="btSumber" class="form-control">
                                <option value="">Semua</option>
                                @foreach (\App\Models\ERM\MasterFakturBatch::SUMBER as $k => $v)
                                    <option value="{{ $k }}">{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 mb-1">
                            <label for="btDari" class="small font-weight-bold mb-1">Berlaku dari</label>
                            <input type="date" id="btDari" class="form-control">
                        </div>
                        <div class="col-md-2 mb-1">
                            <label for="btSampai" class="small font-weight-bold mb-1">s/d</label>
                            <input type="date" id="btSampai" class="form-control">
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover mb-1" id="btTable">
                            <thead class="thead-light">
                                <tr>
                                    <th>Tanggal berlaku</th>
                                    <th>Dicatat</th>
                                    <th>Pemasok</th>
                                    <th>Sumber</th>
                                    <th>Keterangan</th>
                                    <th class="text-right">Item</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="d-flex align-items-center">
                        <small class="text-muted" id="btInfo"></small>
                        <div class="btn-group btn-group-sm ml-auto">
                            <button type="button" class="btn btn-light border" id="btPrev">&lsaquo; Sebelumnya</button>
                            <button type="button" class="btn btn-light border" id="btNext">Berikutnya &rsaquo;</button>
                        </div>
                    </div>
                </div>
                <div id="batchDetail" class="d-none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('dastone/vendor/datatable/FixedColumns-4.3.0/css/fixedColumns.bootstrap4.min.css') }}">
@endsection

@section('scripts')
<script src="{{ asset('dastone/vendor/datatable/FixedColumns-4.3.0/js/dataTables.fixedColumns.min.js') }}"></script>
<style>
    #master-faktur-table td, #master-faktur-table th { vertical-align: middle; white-space: nowrap; }
    #master-faktur-table tbody tr { cursor: pointer; }
    #master-faktur-table td.col-nama { white-space: normal; min-width: 220px; max-width: 320px; }
    #master-faktur-table td.col-notes { white-space: normal; min-width: 160px; max-width: 260px; font-size: .85rem; }
    #master-faktur-table tr.row-inactive td { background-color: #fdeeee; color: #6c757d; }
    #master-faktur-table th[title] { cursor: help; }
    /* Scroll + FixedColumns, same setup as Rawat Jalan (assets/css/erm/rawatjalans.css).
       The layout wrappers are flex items: without min-width 0 they grow to the table's width and the page scrolls instead of the table. */
    .page-wrapper, .page-content, .container-fluid, .card, .card-body { min-width: 0; overflow-x: visible; }
    #master-faktur-table { width: 100% !important; }
    #master-faktur-table_wrapper { width: 100%; overflow-x: visible; }
    #master-faktur-table_wrapper .dataTables_scrollBody { overflow-x: auto !important; }
    #master-faktur-table_wrapper .dataTables_scroll,
    #master-faktur-table_wrapper .dataTables_scrollHead,
    #master-faktur-table_wrapper .dataTables_scrollBody { width: 100% !important; }
    /* Pinned body cells are opaque, so give them the row's hover tint too */
    #master-faktur-table tbody tr:hover > .dtfc-fixed-left,
    #master-faktur-table tbody tr:hover > .dtfc-fixed-right { background-image: linear-gradient(rgba(0, 0, 0, .075), rgba(0, 0, 0, .075)); }
    .badge-missing { background: #fff3cd; color: #856404; border: 1px solid #ffe08a; }
    .mf-obat { font-weight: 600; }
    .mf-harga { border-bottom: 1px dotted #adb5bd; cursor: help; }
    .mf-meta { font-size: .8rem; color: #6c757d; }
    /* Bandingkan Obat */
    #bdTable { table-layout: fixed; }
    #bdTable th.bd-label { width: 22%; background: #f8f9fa; font-weight: 600; color: #495057; }
    #bdTable td { width: 39%; vertical-align: top; }
    #bdTable tr.bd-section th { background: #e9ecef; text-transform: uppercase; font-size: .75rem; letter-spacing: .03em; }
    #bdTable td.bd-better { background: #e8f5ee; }
    #bdTable .bd-head { font-size: 1rem; font-weight: 700; white-space: normal; }
    .bd-pemasok-table { font-size: .82rem; margin-bottom: 0; }
    .bd-pemasok-table td, .bd-pemasok-table th { white-space: nowrap; padding: .3rem .4rem; }
    #pnTable td { vertical-align: top; }
    #pnTable .form-control-sm { font-size: .85rem; }
    #pnTable .row-info { font-size: .78rem; color: #6c757d; margin-top: 3px; }
    #pnTable .row-result { font-size: .82rem; line-height: 1.35; }
    #pnTable tr.row-error td { background: #fff5f5; }
    #pnTable .candidate { margin: 2px 4px 0 0; }
    #pnTable .select2-container { width: 100% !important; }
    .badge-naik { background: #f8d7da; color: #842029; }
    .badge-turun { background: #d1e7dd; color: #0f5132; }
    .badge-sama { background: #e9ecef; color: #495057; }
    .badge-baru { background: #cfe2ff; color: #084298; }
</style>
@include('erm.partials.supplier-manager-js')
<script>
(function () {
    'use strict';

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    const PPN_FACTOR = 1 + @json(\App\Models\ERM\Obat::PPN_PERCENT) / 100;
    const TODAY = @json(now()->toDateString());
    const URLS = {
        data: @json(route('erm.masterfaktur.data')),
        info: @json(route('erm.masterfaktur.penawaran.info')),
        bandingkan: @json(route('erm.masterfaktur.bandingkan')),
        match: @json(route('erm.masterfaktur.penawaran.match')),
        save: @json(route('erm.masterfaktur.penawaran.save')),
        masterfaktur: '/erm/masterfaktur',
        obat: '/erm/ajax/obat',
        pemasok: '/erm/ajax/pemasok',
        principal: '/erm/ajax/principal',
        pemasokCrud: '/erm/pemasok'
    };

    let table = null;
    let dirty = false;
    let editMode = false; // modal opened from a row (one existing record)
    let saving = false;
    const infoCache = {}; // obat_id => info for the selected pemasok

    // ---------- helpers ----------
    function escapeHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value).replace(/[&<>"'`=\/]/g, function (s) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;', '/': '&#x2F;', '`': '&#x60;', '=': '&#x3D;' }[s];
        });
    }
    function notify(icon, title, html) { return Swal.fire({ icon: icon, title: title, html: html || '' }); }
    function confirmDialog(title, text, confirmText) {
        return Swal.fire({ title: title, text: text || '', icon: 'warning', showCancelButton: true, confirmButtonText: confirmText || 'Ya', cancelButtonText: 'Batal' })
            .then(function (r) { return !!(r.value || r.isConfirmed); });
    }
    function ajaxErrorHtml(xhr, fallback) {
        const json = xhr && xhr.responseJSON;
        if (json && json.errors) {
            const msgs = [];
            Object.keys(json.errors).forEach(function (k) { json.errors[k].forEach(function (m) { if (msgs.indexOf(m) < 0) msgs.push(m); }); });
            return msgs.map(escapeHtml).join('<br>');
        }
        return escapeHtml((json && json.message) || fallback || 'Terjadi kesalahan.');
    }
    function rupiah(n, decimals) {
        if (n === null || n === undefined || isNaN(n)) return '-';
        return 'Rp ' + Number(n).toLocaleString('id-ID', { maximumFractionDigits: decimals === undefined ? 2 : decimals });
    }
    function num(n) { return Number(n).toLocaleString('id-ID', { maximumFractionDigits: 2 }); }

    /**
     * Number typed or pasted the Indonesian way: "110.000", "Rp 9.909,91", "12,5", "5%".
     */
    function parseNum(value) {
        let s = String(value === undefined || value === null ? '' : value).replace(/rp\.?/gi, '').replace(/[\s%]/g, '');
        if (s === '') return NaN;
        const dot = s.lastIndexOf('.'), comma = s.lastIndexOf(',');
        if (dot > -1 && comma > -1) {
            s = comma > dot ? s.replace(/\./g, '').replace(',', '.') : s.replace(/,/g, '');
        } else if (comma > -1) {
            s = /^\d{1,3}(,\d{3})+$/.test(s) ? s.replace(/,/g, '') : s.replace(',', '.');
        } else if (dot > -1 && /^\d{1,3}(\.\d{3})+$/.test(s)) {
            s = s.replace(/\./g, '');
        }
        const n = parseFloat(s.replace(/[^\d.\-]/g, ''));
        return isNaN(n) ? NaN : n;
    }

    function select2Ajax(url, placeholder, parent, extra) {
        return $.extend({
            width: '100%',
            placeholder: placeholder,
            allowClear: true,
            minimumInputLength: 1,
            dropdownParent: parent || $(document.body),
            ajax: {
                url: url, dataType: 'json', delay: 250,
                data: function (params) { return { q: params.term }; },
                processResults: function (data) { return { results: data }; }
            }
        }, extra || {});
    }

    function pctDiff(a, b) {
        if (!b) return null;
        return Math.round(((a - b) / b) * 1000) / 10;
    }

    // ---------- main table ----------
    // One value per column, same style as the Master Obat table
    const MISSING = function (label) { return '<span class="badge badge-missing">' + label + '</span>'; };
    const DASH = '<span class="text-muted">-</span>';

    function textCell(d, t) {
        if (t !== 'display') return d;
        return d ? escapeHtml(d) : DASH;
    }

    function renderNamaObat(d, t, r) {
        if (t !== 'display') return d;
        return '<span class="mf-obat">' + escapeHtml(d) + '</span>' + (r.obat_aktif ? '' : ' <span class="badge badge-danger">Tidak Aktif</span>');
    }

    // Same badges as the Master Obat table
    function renderGenerik(d, t) {
        if (t !== 'display') return d ? 'Generik' : 'Paten';
        return d ? '<span class="badge badge-success">Generik</span>' : '<span class="badge badge-info">Paten</span>';
    }

    function renderDiskon(d, t, r) {
        if (t !== 'display') return d;
        if (!d) return DASH;
        return r.diskon_type === 'percent' ? num(d) + '%' : '<span title="Dipotong per baris faktur">' + rupiah(d, 0) + '</span>';
    }

    // "100 Tablet"; the satuan is what the price is per
    function renderIsi(d, t, r) {
        if (t !== 'display') return d;
        return num(d) + ' ' + (r.satuan ? escapeHtml(r.satuan) : MISSING('satuan belum diisi'));
    }

    function renderRupiah(d, t) {
        if (t !== 'display') return d;
        return d === null || d === undefined ? DASH : rupiah(d);
    }

    // Only a percent diskon can be shown per satuan; a nominal one is taken off the whole faktur line
    function renderNetto(d, t, r) {
        if (t !== 'display') return d;
        if (!r.diskon) return DASH;
        if (r.diskon_type !== 'percent') return '<span class="text-muted" title="Diskon nominal dipotong per baris faktur, bukan per satuan">-</span>';
        return rupiah(d);
    }

    // HNA is the faktur price before diskon (+ ongkir share) (FakturBeliController::approveFaktur), so it is compared with harga, not netto.
    function renderHpp(d, t, r) {
        if (t !== 'display') return d;
        if (!d) return MISSING('Belum ada');
        const diff = pctDiff(r.harga, d);
        const same = Math.abs(diff) < 0.5;
        const label = same ? 'sama' : (diff > 0 ? 'harga per satuan lebih mahal ' : 'harga per satuan lebih murah ') + num(Math.abs(diff)) + '%';
        // Very large gaps usually mean the HNA or the satuan is wrong, not the price
        const warn = Math.abs(diff) >= 200 ? ' <i class="fas fa-exclamation-triangle text-warning" title="Jauh berbeda dari harga per satuan: cek HNA, isi per box atau satuan obat"></i>' : '';
        const badge = same ? '' : ' <span class="badge ' + (diff > 0 ? 'badge-naik' : 'badge-turun') + '">' + (diff > 0 ? '+' : '−') + num(Math.abs(diff)) + '%</span>';
        return '<span class="mf-harga" title="HNA saat ini di Master Obat (' + escapeHtml(label) + ')">' + rupiah(d) + '</span>' + badge + warn;
    }

    function renderUpdated(d, t) {
        if (t !== 'display') return d;
        if (!d) return DASH;
        const date = new Date(d + 'T00:00:00');
        const text = date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        const old = (Date.now() - date.getTime()) / 86400000 > 180;
        return escapeHtml(text) + (old ? ' <span class="badge badge-warning" title="Harga lebih dari 6 bulan, minta penawaran terbaru">Lama</span>' : '');
    }

    function renderAksi(d, t, r) {
        return '<div class="btn-group btn-group-sm">' +
            '<button type="button" class="btn btn-outline-secondary btn-bandingkan" data-obat-id="' + r.obat_id + '" data-obat-nama="' + escapeHtml(r.obat) + '" title="Bandingkan dengan obat lain"><i class="fas fa-balance-scale"></i></button>' +
            '<button type="button" class="btn btn-outline-info btn-riwayat" data-obat-id="' + r.obat_id + '" data-pemasok-id="' + r.pemasok_id + '" data-label="' + escapeHtml(r.obat + ' — ' + r.pemasok) + '" title="Riwayat harga & diskon"><i class="fas fa-history"></i></button>' +
            '<button type="button" class="btn btn-outline-primary btn-edit" data-id="' + r.id + '" title="Edit"><i class="fas fa-edit"></i></button>' +
            '<button type="button" class="btn btn-outline-danger btn-delete" data-id="' + r.id + '" title="Hapus"><i class="fas fa-trash"></i></button></div>';
    }

    function initTable() {
        table = $('#master-faktur-table').DataTable({
            processing: true,
            serverSide: true,
            order: [[13, 'desc']],
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            scrollX: true,
            scrollCollapse: true,
            fixedColumns: { left: 2, right: 1 }, // Kode + Nama Obat, Aksi
            autoWidth: false,
            dom: "rt<'row align-items-center mt-2'<'col-md-4'l><'col-md-4 text-center'i><'col-md-4'p>>",
            createdRow: function (row, data) {
                if (!data.obat_aktif) $(row).addClass('row-inactive');
            },
            ajax: {
                url: URLS.data,
                data: function (d) {
                    d.obat_id = $('#filterObat').val() || '';
                    d.pemasok_id = $('#filterPemasok').val() || '';
                    d.principal_id = $('#filterPrincipal').val() || '';
                },
                error: function (xhr) { notify('error', 'Gagal memuat data', ajaxErrorHtml(xhr)); }
            },
            // name = sort key on the server (MasterFakturController::data)
            columns: [
                { data: 'kode_obat', name: 'kode_obat', render: function (d, t) { return t === 'display' ? (d ? '<span class="font-weight-bold">' + escapeHtml(d) + '</span>' : DASH) : d; } },
                { data: 'obat', name: 'obat', className: 'col-nama', render: renderNamaObat },
                { data: 'is_generik', name: 'is_generik', className: 'text-center', render: renderGenerik },
                { data: 'pemasok', name: 'pemasok', render: textCell },
                { data: 'principal', name: 'principal', render: function (d, t) { return t === 'display' ? (d ? escapeHtml(d) : MISSING('Belum diisi di Master Obat')) : d; } },
                { data: 'qty_per_box', name: 'qty_per_box', className: 'text-right', render: renderIsi },
                { data: 'harga_box', name: 'harga_box', className: 'text-right', render: function (d, t) { return t === 'display' ? rupiah(d, 0) : d; } },
                { data: 'harga', name: 'harga', className: 'text-right font-weight-bold', render: renderRupiah },
                { data: 'diskon', orderable: false, className: 'text-right', render: renderDiskon },
                { data: 'netto', orderable: false, className: 'text-right', render: renderNetto },
                { data: 'hpp_ppn', name: 'harga', className: 'text-right', render: renderRupiah },
                { data: 'hna_obat', name: 'hpp', className: 'text-right', render: renderHpp },
                { data: 'notes', orderable: false, className: 'col-notes', render: textCell },
                { data: 'updated_at', name: 'updated_at', render: renderUpdated },
                { data: null, orderable: false, className: 'text-center', render: renderAksi }
            ],
            language: {
                processing: 'Memuat...',
                lengthMenu: 'Tampilkan _MENU_ baris',
                info: '_START_–_END_ dari _TOTAL_ harga',
                infoEmpty: 'Tidak ada data',
                infoFiltered: '(dari _MAX_)',
                zeroRecords: 'Tidak ada data yang cocok.',
                emptyTable: 'Belum ada harga pemasok. Klik "Input Penawaran" untuk mulai.',
                paginate: { previous: '&lsaquo;', next: '&rsaquo;' }
            }
        });
    }

    // ---------- Bandingkan Obat ----------
    let bdRequest = null;

    function bdMessage(text) {
        $('#bdContent').html('<div class="text-center text-muted py-5">' + text + '</div>');
    }

    // Opened from the header (empty) or from a row (that obat on the left)
    function openBandingkan(obatId, obatNama) {
        if (obatId) $('#bdObatA').empty().append(new Option(obatNama, obatId, true, true)).trigger('change.select2');
        const focus = $('#bdObatA').val() ? '#bdObatB' : '#bdObatA';
        $('#bandingkanModal').one('shown.bs.modal', function () { if (!$(focus).val()) $(focus).select2('open'); }).modal('show');
        loadBandingkan();
    }

    function loadBandingkan() {
        const a = $('#bdObatA').val(), b = $('#bdObatB').val();
        if (!a || !b) { bdMessage(a || b ? 'Pilih satu obat lagi untuk dibandingkan.' : 'Pilih dua obat untuk dibandingkan.'); return; }
        if (String(a) === String(b)) { bdMessage('Pilih dua obat yang berbeda.'); return; }

        if (bdRequest) bdRequest.abort();
        $('#bdContent').html('<div class="text-center text-muted py-5"><span class="spinner-border spinner-border-sm mr-2"></span>Memuat...</div>');
        const req = $.get(URLS.bandingkan, { obat_ids: [a, b] });
        bdRequest = req;
        req.done(function (res) {
            const byId = {};
            (res.data || []).forEach(function (o) { byId[o.id] = o; });
            if (!byId[a] || !byId[b]) { bdMessage('Obat tidak ditemukan.'); return; }
            renderBandingkan(byId[a], byId[b]);
        }).fail(function (xhr) {
            if (xhr.statusText === 'abort') return;
            $('#bdContent').html('<div class="alert alert-danger mb-0">' + ajaxErrorHtml(xhr, 'Gagal memuat perbandingan.') + '</div>');
        }).always(function () { if (bdRequest === req) bdRequest = null; });
    }

    /**
     * Price row: the cheaper side is green, the pricier side shows how much more it costs.
     * Prices are only comparable when both obat use the same satuan stok (checked in renderBandingkan).
     */
    function bdPriceCells(x, y, extraX, extraY) {
        const cls = ['', ''], badge = ['', ''];
        if (x && y && Math.abs(x - y) >= 0.005) {
            const cheapIdx = x < y ? 0 : 1;
            cls[cheapIdx] = 'bd-better';
            const pricey = cheapIdx === 0 ? y : x, cheap = cheapIdx === 0 ? x : y;
            badge[1 - cheapIdx] = ' <span class="badge badge-naik" title="Lebih mahal dari obat satunya">+' + num(pctDiff(pricey, cheap)) + '%</span>';
        }
        return '<td class="' + cls[0] + '">' + (x ? rupiah(x) : DASH) + badge[0] + (extraX || '') + '</td>' +
               '<td class="' + cls[1] + '">' + (y ? rupiah(y) : DASH) + badge[1] + (extraY || '') + '</td>';
    }

    function bdPemasokTable(o) {
        if (!o.pemasok.length) return '<span class="text-muted">Belum ada harga pemasok.</span>';
        let html = '<div class="table-responsive"><table class="table table-sm table-bordered bd-pemasok-table"><thead class="thead-light"><tr>' +
            '<th>Pemasok</th><th class="text-right">Harga/Satuan</th><th class="text-right">Diskon</th><th class="text-right">Setelah Diskon</th><th>Diperbarui</th></tr></thead><tbody>';
        o.pemasok.forEach(function (p, i) {
            const diskon = !p.diskon ? DASH : (p.diskon_type === 'percent' ? num(p.diskon) + '%' : rupiah(p.diskon, 0));
            const netto = p.diskon && p.diskon_type === 'percent' ? rupiah(p.netto) : DASH;
            html += '<tr' + (i === 0 && o.pemasok.length > 1 ? ' class="table-success"' : '') + '>' +
                '<td>' + escapeHtml(p.pemasok) + '</td>' +
                '<td class="text-right">' + rupiah(p.harga) + '<div class="mf-meta">' + num(p.qty_per_box) + '/box</div></td>' +
                '<td class="text-right">' + diskon + '</td>' +
                '<td class="text-right">' + netto + '</td>' +
                '<td>' + renderUpdated(p.updated_at, 'display') + '</td></tr>';
        });
        return html + '</tbody></table></div>';
    }

    function renderBandingkan(A, B) {
        const text = function (v) { return v === null || v === undefined || v === '' ? DASH : escapeHtml(v); };
        const row = function (label, a, b) { return '<tr><th class="bd-label">' + label + '</th><td>' + a + '</td><td>' + b + '</td></tr>'; };
        const section = function (label) { return '<tr class="bd-section"><th colspan="3">' + label + '</th></tr>'; };
        const dosis = function (o) { return o.dosis ? escapeHtml(o.dosis + ' ' + (o.satuan_dosis || '')) : DASH; };
        const stok = function (o) { return num(o.stok) + ' ' + escapeHtml(o.satuan_stok || ''); };
        const zat = function (o) { return o.zat_aktif.length ? o.zat_aktif.map(escapeHtml).join(', ') : DASH; };
        const termurah = function (o) { return o.pemasok.length ? o.pemasok[0].netto : null; };
        const termurahNote = function (o) { return o.pemasok.length ? '<div class="mf-meta">' + escapeHtml(o.pemasok[0].pemasok) + '</div>' : ''; };
        const margin = function (o) {
            if (!o.harga_jual || !o.hpp) return DASH;
            const m = o.harga_jual - o.hpp;
            return rupiah(m) + ' <span class="mf-meta">(' + num(pctDiff(o.harga_jual, o.hpp)) + '% dari HPP)</span>';
        };
        const head = function (o) {
            return '<div class="bd-head">' + escapeHtml(o.nama) + '</div>' +
                (o.aktif ? '' : '<span class="badge badge-danger">Tidak Aktif</span>');
        };

        let html = '';
        if ((A.satuan_stok || '') !== (B.satuan_stok || '')) {
            html += '<div class="alert alert-warning small py-2"><i class="fas fa-exclamation-triangle mr-1"></i>' +
                'Satuan stok berbeda (' + text(A.satuan_stok) + ' vs ' + text(B.satuan_stok) + '): harga per satuan tidak bisa dibandingkan langsung.</div>';
        }
        html += '<div class="table-responsive"><table class="table table-bordered table-sm mb-0" id="bdTable"><tbody>' +
            row('', head(A), head(B)) +
            section('Informasi Obat') +
            row('Kode Obat', text(A.kode_obat), text(B.kode_obat)) +
            row('Generik/Paten', renderGenerik(A.is_generik, 'display'), renderGenerik(B.is_generik, 'display')) +
            row('Principal', text(A.principal), text(B.principal)) +
            row('Kategori', text(A.kategori), text(B.kategori)) +
            row('Zat Aktif', zat(A), zat(B)) +
            row('Dosis', dosis(A), dosis(B)) +
            row('Satuan Stok', text(A.satuan_stok), text(B.satuan_stok)) +
            row('Metode Bayar', text(A.metode_bayar), text(B.metode_bayar)) +
            row('Stok Total', stok(A), stok(B)) +
            section('Harga per Satuan Stok') +
            '<tr><th class="bd-label">HNA Saat Ini (tanpa PPN)</th>' + bdPriceCells(A.hna, B.hna) + '</tr>' +
            '<tr><th class="bd-label">HPP Saat Ini (+PPN)</th>' + bdPriceCells(A.hpp, B.hpp) + '</tr>' +
            '<tr><th class="bd-label">Harga Beli Termurah<div class="mf-meta font-weight-normal">setelah diskon, belum PPN</div></th>' +
                bdPriceCells(termurah(A), termurah(B), termurahNote(A), termurahNote(B)) + '</tr>' +
            row('Harga Jual', A.harga_jual ? rupiah(A.harga_jual) : DASH, B.harga_jual ? rupiah(B.harga_jual) : DASH) +
            row('Margin Jual', margin(A), margin(B)) +
            section('Harga per Pemasok') +
            row('<span class="font-weight-normal mf-meta">Termurah di atas</span>', bdPemasokTable(A), bdPemasokTable(B)) +
            '</tbody></table></div>';
        $('#bdContent').html(html);
    }

    function deleteRow(id) {
        const row = table.rows().data().toArray().find(function (r) { return r.id === id; });
        confirmDialog('Hapus harga ini?', row ? row.obat + ' dari ' + row.pemasok : '', 'Ya, hapus').then(function (ok) {
            if (!ok) return;
            $.ajax({ url: URLS.masterfaktur + '/' + id, type: 'DELETE' })
                .done(function () { table.ajax.reload(null, false); notify('success', 'Dihapus'); })
                .fail(function (xhr) { notify('error', 'Gagal menghapus', ajaxErrorHtml(xhr)); });
        });
    }

    // ---------- penawaran form ----------
    function mode() { return $('input[name="pnMode"]:checked').val(); }
    function withPpn() { return $('#pnPpn').is(':checked'); }

    function updateModeHint() {
        const perBox = mode() === 'box';
        $('#pnHargaHead').text(perBox ? 'Harga per box' : 'Harga per satuan');
        $('#pnModeHint').text('Disimpan sebagai harga per satuan' + (withPpn() ? ', PPN dikeluarkan' : ', tanpa PPN') +
            (perBox ? ' (harga box ÷ isi)' : '') + '.');
    }

    // Stored price (per satuan, without PPN) => what the user types with the current settings
    function toInput(hargaSatuan, isi) {
        let v = hargaSatuan;
        if (mode() === 'box') v = v * (isi || 1);
        if (withPpn()) v = v * PPN_FACTOR;
        return Math.round(v * 100) / 100;
    }

    let rowSeq = 0;
    function addRow(prefill) {
        prefill = prefill || {};
        rowSeq++;
        const $tr = $(
            '<tr data-row="' + rowSeq + '">' +
                '<td class="row-no text-muted small pt-2"></td>' +
                '<td><select class="form-control form-control-sm r-obat"></select><div class="row-info"></div></td>' +
                '<td><input type="text" inputmode="numeric" class="form-control form-control-sm text-right r-isi pn-input" placeholder="1"></td>' +
                '<td><input type="text" inputmode="decimal" class="form-control form-control-sm text-right r-harga pn-input" placeholder="0"></td>' +
                '<td><div class="input-group input-group-sm flex-nowrap">' +
                    '<input type="text" inputmode="decimal" class="form-control text-right r-diskon pn-input" placeholder="0">' +
                    '<div class="input-group-append"><select class="custom-select custom-select-sm r-dtype" style="max-width:62px"><option value="percent">%</option><option value="nominal">Rp</option></select></div>' +
                '</div></td>' +
                '<td class="row-result text-right"><span class="text-muted">—</span></td>' +
                '<td><button type="button" class="btn btn-sm btn-link text-danger p-1 r-del" title="Hapus baris"><i class="fas fa-times"></i></button></td>' +
            '</tr>');
        $tr.data('id', prefill.id || null);
        $('#pnTable tbody').append($tr);

        $tr.find('.r-obat').select2(select2Ajax(URLS.obat, 'Cari obat...', $('#penawaranModal'), { minimumInputLength: 2 }));

        if (prefill.obat) $tr.find('.r-obat').append(new Option(prefill.obat.text, prefill.obat.id, true, true)).trigger('change.select2');
        if (prefill.isi) $tr.find('.r-isi').val(prefill.isi);
        if (prefill.harga !== undefined && prefill.harga !== null && !isNaN(prefill.harga)) $tr.find('.r-harga').val(num(prefill.harga));
        if (prefill.diskon) $tr.find('.r-diskon').val(num(prefill.diskon));
        if (prefill.diskon_type) $tr.find('.r-dtype').val(prefill.diskon_type);
        if (prefill.sourceName) $tr.data('sourceName', prefill.sourceName);
        if (prefill.candidates) $tr.data('candidates', prefill.candidates);

        renumber();
        computeRow($tr);
        return $tr;
    }

    function removeRow($tr) {
        $tr.find('select').each(function () { if ($(this).data('select2')) $(this).select2('destroy'); });
        $tr.remove();
    }

    function renumber() {
        $('#pnTable tbody tr').each(function (i) { $(this).find('.row-no').text(i + 1); });
    }

    function rowValues($tr) {
        const isi = parseInt(parseNum($tr.find('.r-isi').val()), 10);
        const hargaInput = parseNum($tr.find('.r-harga').val());
        const diskon = parseNum($tr.find('.r-diskon').val());
        const dtype = $tr.find('.r-dtype').val();
        let harga = NaN;
        if (!isNaN(hargaInput)) {
            harga = hargaInput;
            if (mode() === 'box') harga = isi > 0 ? harga / isi : NaN;
            if (withPpn() && !isNaN(harga)) harga = harga / PPN_FACTOR;
            if (!isNaN(harga)) harga = Math.round(harga * 100) / 100;
        }
        return {
            id: $tr.data('id') || null,
            obat_id: $tr.find('.r-obat').val() || null,
            isi: isi > 0 ? isi : NaN,
            harga: harga,
            diskon: isNaN(diskon) ? 0 : diskon,
            diskon_type: dtype,
            netto: isNaN(harga) ? NaN : (dtype === 'percent' ? Math.round(harga * (1 - (isNaN(diskon) ? 0 : diskon) / 100) * 100) / 100 : harga)
        };
    }

    function isEmptyRow($tr) {
        return !$tr.find('.r-obat').val() && !$tr.find('.r-harga').val() && !$tr.data('sourceName');
    }

    // Obat info line under the select (satuan, HPP, unmatched pasted name with candidates)
    function renderInfo($tr) {
        const obatId = $tr.find('.r-obat').val();
        const info = obatId ? infoCache[obatId] : null;
        const $info = $tr.find('.row-info').empty();
        if (!obatId) {
            const src = $tr.data('sourceName');
            if (src) {
                let html = '<span class="text-danger"><i class="fas fa-question-circle mr-1"></i>Dari penawaran: <strong>' + escapeHtml(src) + '</strong> — pilih obatnya</span>';
                const cands = $tr.data('candidates') || [];
                if (cands.length) {
                    html += '<div>' + cands.map(function (c) {
                        return '<button type="button" class="btn btn-xs btn-outline-secondary btn-sm py-0 px-1 candidate" data-id="' + c.id + '" data-text="' + escapeHtml(c.text) + '">' + escapeHtml(c.text) + '</button>';
                    }).join('') + '</div>';
                } else {
                    html += '<div>Tidak ada yang mirip. Cari manual, atau tambahkan dulu di Master Obat.</div>';
                }
                $info.html(html);
            }
            return;
        }
        if (!info) { $info.text('Memuat...'); return; }
        // Only what is needed to fill the row: the satuan the isi per box is counted in
        $info.html('Satuan: ' + (info.satuan ? escapeHtml(info.satuan)
            : '<span class="badge badge-missing" title="Isi satuan stok di Master Obat supaya isi per box jelas">belum diisi</span>') +
            (info.aktif ? '' : ' <span class="badge badge-secondary">nonaktif</span>'));
        // Pasted rows: the vendor's own name, to double-check the automatic match
        const src = $tr.data('sourceName');
        if (src) $info.append(' <i class="far fa-file-alt text-muted" title="Di penawaran: ' + escapeHtml(src) + '"></i>');
    }

    function computeRow($tr) {
        renderInfo($tr);
        const v = rowValues($tr);
        const info = v.obat_id ? infoCache[v.obat_id] : null;
        const $res = $tr.find('.row-result');
        $tr.removeData('status');

        if (!v.obat_id && !$tr.find('.r-harga').val()) { $res.html('<span class="text-muted">—</span>'); updateSummary(); return; }
        if (isNaN(v.harga)) {
            $res.html('<span class="text-muted">' + (mode() === 'box' && isNaN(v.isi) ? 'isi isi per box' : 'isi harga') + '</span>');
            updateSummary();
            return;
        }

        // One price and one status; details (old price, HNA, HPP, other pemasok) live in the tooltip
        const details = [];
        let status = 'baru';
        let badge;
        if (info && info.current && v.id && String(info.current.id) !== String(v.id)) {
            // Editing one record but switching to an obat + pemasok that already has another record
            status = 'konflik';
            badge = '<span class="badge badge-danger" title="Obat ini sudah punya harga lain dari pemasok ini. Edit data tersebut saja.">Sudah ada</span>';
        } else if (info && info.current) {
            const diff = pctDiff(v.netto, info.current.netto);
            status = diff === null || Math.abs(diff) < 0.05 ? 'sama' : (diff > 0 ? 'naik' : 'turun');
            badge = '<span class="badge badge-' + status + '">' + { sama: 'Sama', naik: 'Naik ' + num(Math.abs(diff)) + '%', turun: 'Turun ' + num(Math.abs(diff)) + '%' }[status] + '</span>';
            details.push('Harga lama: ' + rupiah(info.current.harga) + (info.current.updated_at ? ' (' + info.current.updated_at + ')' : ''));
        } else {
            badge = v.obat_id ? '<span class="badge badge-baru">Baru</span>' : '';
        }
        details.push('HPP (+PPN): ' + rupiah(Math.round(v.harga * PPN_FACTOR * 100) / 100));
        if (v.diskon_type === 'percent' && v.diskon > 0) details.push('Setelah diskon: ' + rupiah(v.netto));
        if (info && info.hpp) details.push('HPP sekarang: ' + rupiah(info.hpp));
        let warn = '';
        if (info && info.best_other && info.best_other.netto < v.netto) {
            warn = ' <i class="fas fa-exclamation-triangle text-warning" title="Lebih murah di ' + escapeHtml(info.best_other.pemasok) + ': ' + rupiah(info.best_other.netto) + '"></i>';
        }

        $res.html('<span class="mf-harga" title="' + escapeHtml(details.join('\n')) + '"><strong>' + rupiah(v.harga) + '</strong></span>' + warn +
            '<div class="mt-1">' + badge + '</div>');
        $tr.data('status', v.obat_id ? status : null);
        updateSummary();
    }

    function computeAll() { $('#pnTable tbody tr').each(function () { computeRow($(this)); }); }

    function updateSummary() {
        const counts = { baru: 0, naik: 0, turun: 0, sama: 0 };
        let total = 0, unmatched = 0;
        $('#pnTable tbody tr').each(function () {
            const $tr = $(this);
            if (isEmptyRow($tr)) return;
            total++;
            if (!$tr.find('.r-obat').val()) unmatched++;
            const s = $tr.data('status');
            if (counts[s] !== undefined) counts[s]++;
        });
        const parts = [];
        if (counts.baru) parts.push('<span class="badge badge-baru">' + counts.baru + ' baru</span>');
        if (counts.naik) parts.push('<span class="badge badge-naik">' + counts.naik + ' naik</span>');
        if (counts.turun) parts.push('<span class="badge badge-turun">' + counts.turun + ' turun</span>');
        if (counts.sama) parts.push('<span class="badge badge-sama">' + counts.sama + ' sama</span>');
        if (unmatched) parts.push('<span class="badge badge-danger">' + unmatched + ' obat belum dipilih</span>');
        $('#pnSummary').html(parts.join(' '));
        $('#pnFooterInfo').text(total ? total + ' obat' : '');
    }

    // Fetch details for obat in the grid (satuan, HPP, current price from this pemasok, cheapest elsewhere)
    function loadInfo(obatIds, force) {
        const pemasokId = $('#pnPemasok').val() || '';
        const ids = (obatIds || []).filter(function (id) { return id && (force || !infoCache[id]); });
        if (!ids.length) { computeAll(); return $.Deferred().resolve().promise(); }
        return $.get(URLS.info, { obat_ids: ids, pemasok_id: pemasokId })
            .done(function (res) {
                Object.keys(res.data || {}).forEach(function (id) { infoCache[id] = res.data[id]; });
                computeAll();
            })
            .fail(function (xhr) { notify('error', 'Gagal memuat info obat', ajaxErrorHtml(xhr)); });
    }

    function allObatIds() {
        return $('#pnTable .r-obat').map(function () { return $(this).val(); }).get().filter(Boolean);
    }

    // When an obat is picked in a new row, copy isi/diskon from this pemasok's current price
    function onObatPicked($tr) {
        const obatId = $tr.find('.r-obat').val();
        if (!obatId) { computeRow($tr); return; }
        const dup = $('#pnTable .r-obat').filter(function () { return this !== $tr.find('.r-obat')[0] && $(this).val() === obatId; });
        if (dup.length) {
            notify('warning', 'Obat sudah ada di daftar', 'Obat ini sudah dimasukkan di baris ' + (dup.closest('tr').index() + 1) + '.');
        }
        loadInfo([obatId]).then(function () {
            const info = infoCache[obatId];
            if (!info) return;
            const cur = info.current;
            if (cur) {
                if (!$tr.find('.r-isi').val()) $tr.find('.r-isi').val(cur.qty_per_box);
                if (!$tr.find('.r-diskon').val() && cur.diskon) { $tr.find('.r-diskon').val(num(cur.diskon)); $tr.find('.r-dtype').val(cur.diskon_type); }
                $tr.find('.r-harga').attr('placeholder', 'lama ' + num(toInput(cur.harga, cur.qty_per_box)));
            }
            computeRow($tr);
            const $next = $tr.find('.r-isi').val() ? $tr.find('.r-harga') : $tr.find('.r-isi');
            setTimeout(function () { $next.trigger('focus'); }, 50);
        });
    }

    function resetPenawaran() {
        $('#pnTable tbody').empty();
        $('#pnPemasok').empty().trigger('change.select2');
        $('#pnPemasok').prop('disabled', false);
        $('#pnNotes').val('');
        $('#pnTanggal').val(TODAY);
        $('#pasteText').val('');
        $('#pastePanel, #pemasokBaruBox').addClass('d-none');
        $('#pnSummary, #pnFooterInfo').empty();
        Object.keys(infoCache).forEach(function (k) { delete infoCache[k]; });
        editMode = false;
        dirty = false;
    }

    function openPenawaran() {
        resetPenawaran();
        $('#penawaranModalLabel').html('<i class="fas fa-file-invoice-dollar mr-1"></i> Input Penawaran');
        $('#btnSimpanPenawaran').html('<i class="fas fa-save mr-1"></i> Simpan');
        // Keep the pemasok picked in the filter, the usual case is entering that vendor's offer
        const fp = $('#filterPemasok').val();
        if (fp) $('#pnPemasok').append(new Option($('#filterPemasok').find('option:selected').text(), fp, true, true)).trigger('change.select2');
        addRow();
        $('#penawaranModal').modal('show');
    }

    function openEdit(id) {
        $.get(URLS.masterfaktur + '/' + id).done(function (d) {
            resetPenawaran();
            $('#penawaranModalLabel').html('<i class="fas fa-edit mr-1"></i> Edit Harga');
            $('#btnSimpanPenawaran').html('<i class="fas fa-save mr-1"></i> Simpan perubahan');
            // Edit shows the stored value as is: per satuan, without PPN
            $('input[name="pnMode"][value="satuan"]').prop('checked', true).closest('label').addClass('active').siblings().removeClass('active');
            $('#pnPpn').prop('checked', false);
            updateModeHint();
            $('#pnPemasok').append(new Option(d.pemasok_nama, d.pemasok_id, true, true)).trigger('change.select2');
            $('#pnNotes').val(d.notes || '');
            addRow({
                id: d.id,
                obat: { id: d.obat_id, text: d.obat_nama },
                isi: d.qty_per_box, harga: parseFloat(d.harga), diskon: parseFloat(d.diskon), diskon_type: d.diskon_type
            });
            editMode = true;
            loadInfo([d.obat_id], true);
            dirty = false;
            $('#penawaranModal').modal('show');
        }).fail(function (xhr) { notify('error', 'Gagal mengambil data', ajaxErrorHtml(xhr)); });
    }

    // ---------- paste dari Excel ----------
    function parsePastedLine(line) {
        let cells = line.split('\t');
        if (cells.length === 1) cells = line.split(/\s*[;|]\s*/);
        cells = cells.map(function (c) { return c.trim(); }).filter(function (c) { return c !== ''; });
        if (!cells.length) return null;

        let name = null;
        const numbers = [];
        let diskon = null;
        let isiExplicit = null, isiUnit = null;
        cells.forEach(function (c) {
            const looksNumeric = /^(rp\.?\s*)?[\d.,]+\s*%?$/i.test(c);
            if (!looksNumeric && name !== null) {
                // "isi 10" always means isi per box; "10 box" / "100 tab" too (but not "60 ml", "500 mg")
                const explicit = c.match(/^isi\s*:?\s*(\d+)/i);
                const unit = c.match(/^(\d+)\s*(box|bx|pcs|tab|tablet|kaps|kapsul|kaplet|strip|btl|botol|amp|ampul|vial|sachet|sach|pack|tube)\.?$/i);
                if (explicit) { isiExplicit = parseInt(explicit[1], 10); return; }
                if (unit) { isiUnit = parseInt(unit[1], 10); return; }
            }
            if (!looksNumeric) {
                if (name === null) name = c; // first text cell; later text (satuan, keterangan) is ignored
                return;
            }
            const n = parseNum(c);
            if (isNaN(n)) return;
            if (c.indexOf('%') > -1) diskon = n;
            else numbers.push(n);
        });
        // Single cell with a trailing price: "PARACETAMOL 500 MG 35.000"
        if (name === null || !numbers.length) {
            if (cells.length === 1 && name) {
                const m = name.match(/^(.*?)[\s]+(rp\.?\s*)?([\d.,]{3,})$/i);
                if (m) { name = m[1]; numbers.push(parseNum(m[3])); }
            }
        }
        if (!name || !numbers.length) return null; // header or empty line
        const harga = Math.max.apply(null, numbers);
        const rest = numbers.filter(function (n, i) { return i !== numbers.indexOf(harga); });
        const isi = isiExplicit || isiUnit || rest.find(function (n) { return Number.isInteger(n) && n > 0 && n < harga; });
        return { name: name, harga: harga, isi: isi || null, diskon: diskon };
    }

    function processPaste() {
        const lines = ($('#pasteText').val() || '').split(/\r?\n/);
        const items = lines.map(parsePastedLine).filter(Boolean);
        if (!items.length) { notify('warning', 'Tidak ada baris yang terbaca', 'Pastikan tiap baris berisi nama obat dan harga.'); return; }
        const $btn = $('#btnPasteProses').prop('disabled', true);
        $.post(URLS.match, { names: items.map(function (it) { return it.name; }) })
            .done(function (res) {
                // Drop the empty starter row
                $('#pnTable tbody tr').each(function () { if (isEmptyRow($(this))) removeRow($(this)); });
                (res.data || []).forEach(function (m, i) {
                    const it = items[i];
                    addRow({
                        obat: m.match, sourceName: it.name, candidates: m.candidates,
                        isi: it.isi, harga: it.harga, diskon: it.diskon, diskon_type: it.diskon !== null ? 'percent' : undefined
                    });
                });
                $('#pasteText').val('');
                $('#pastePanel').addClass('d-none');
                dirty = true;
                loadInfo(allObatIds());
                const unmatched = (res.data || []).filter(function (m) { return !m.match; }).length;
                notify(unmatched ? 'info' : 'success', items.length + ' baris dibaca',
                    unmatched ? unmatched + ' obat belum yakin cocok — pilih dari saran di bawah nama, atau cari manual.' : 'Semua obat cocok. Periksa isi per box dan harga sebelum simpan.');
                renumber();
            })
            .fail(function (xhr) { notify('error', 'Gagal mencocokkan obat', ajaxErrorHtml(xhr)); })
            .always(function () { $btn.prop('disabled', false); });
    }

    // ---------- simpan ----------
    function collectRows() {
        const rows = [];
        const errors = [];
        const seen = {};
        $('#pnTable tbody tr').removeClass('row-error').each(function (i) {
            const $tr = $(this);
            if (isEmptyRow($tr)) return;
            const v = rowValues($tr);
            const no = i + 1;
            let bad = false;
            if (!v.obat_id) { errors.push('Baris ' + no + ': obat belum dipilih.'); bad = true; }
            else if (seen[v.obat_id]) { errors.push('Baris ' + no + ': obat sama dengan baris ' + seen[v.obat_id] + '.'); bad = true; }
            if (isNaN(v.isi)) { errors.push('Baris ' + no + ': isi per box belum diisi.'); bad = true; }
            if (isNaN(v.harga) || v.harga <= 0) { errors.push('Baris ' + no + ': harga belum diisi.'); bad = true; }
            if (v.diskon_type === 'percent' && v.diskon > 100) { errors.push('Baris ' + no + ': diskon lebih dari 100%.'); bad = true; }
            if ($tr.data('status') === 'konflik') { errors.push('Baris ' + no + ': obat ini sudah punya harga lain dari pemasok ini.'); bad = true; }
            if (v.obat_id && infoCache[v.obat_id] && !infoCache[v.obat_id].satuan) {
                errors.push('Baris ' + no + ': satuan stok obat belum diisi. Isi dulu di Master Obat.'); bad = true;
            }
            if (v.obat_id) seen[v.obat_id] = no;
            if (bad) $tr.addClass('row-error');
            rows.push({ id: v.id, obat_id: v.obat_id, harga: v.harga, qty_per_box: v.isi, diskon: v.diskon, diskon_type: v.diskon_type });
        });
        return { rows: rows, errors: errors };
    }

    function savePenawaran() {
        if (!$('#pnPemasok').val()) { notify('warning', 'Pilih pemasok terlebih dahulu'); $('#pnPemasok').select2('open'); return; }
        const c = collectRows();
        if (!c.rows.length) { notify('warning', 'Belum ada obat yang diisi'); return; }
        if (!$('#pnTanggal').val()) { notify('warning', 'Isi tanggal harga berlaku'); $('#pnTanggal').trigger('focus'); return; }
        if (c.errors.length) { notify('warning', 'Lengkapi dulu', c.errors.slice(0, 8).map(escapeHtml).join('<br>') + (c.errors.length > 8 ? '<br>…' : '')); return; }

        const naik = $('#pnTable tbody tr').filter(function () { return $(this).data('status') === 'naik'; }).length;
        const go = naik ? confirmDialog('Simpan?', naik + ' obat harganya naik dibanding harga sebelumnya dari pemasok ini.', 'Ya, simpan') : Promise.resolve(true);
        go.then(function (ok) {
            if (!ok) return;
            const $btn = $('#btnSimpanPenawaran').prop('disabled', true);
            saving = true;
            $.ajax({
                url: URLS.save, type: 'POST', contentType: 'application/json',
                data: JSON.stringify({
                    pemasok_id: $('#pnPemasok').val(),
                    tanggal_berlaku: $('#pnTanggal').val(),
                    notes: $('#pnNotes').val(), rows: c.rows
                })
            })
                .done(function (res) {
                    dirty = false;
                    const pemasok = $('#pnPemasok').find('option:selected').text();
                    const tgl = $('#pnTanggal').val();
                    $('#penawaranModal').modal('hide');
                    table.ajax.reload(null, false);
                    notify('success', 'Tersimpan', escapeHtml(res.message || '')).then(function () { showMarginWarning(res, pemasok, tgl); });
                })
                .fail(function (xhr) { notify('error', 'Gagal menyimpan', ajaxErrorHtml(xhr)); })
                .always(function () { $btn.prop('disabled', false); saving = false; });
        });
    }

    // ---------- quick add pemasok ----------
    function quickAdd(kind) {
        const $box = $('#' + kind + 'BaruBox');
        const $input = $('#' + kind + 'BaruNama');
        const $select = $('#pnPemasok');
        const nama = ($input.val() || '').trim();
        if (!nama) { $input.trigger('focus'); return; }
        $.post(URLS.pemasokCrud, { nama: nama })
            .done(function (res) {
                $select.append(new Option(res.data.nama, res.data.id, true, true)).trigger('change');
                $input.val('');
                $box.addClass('d-none');
            })
            .fail(function (xhr) {
                const ex = xhr.responseJSON && xhr.responseJSON.existing;
                if (ex) {
                    // Already exists: just use it
                    $select.append(new Option(ex.nama, ex.id, true, true)).trigger('change');
                    $input.val('');
                    $box.addClass('d-none');
                    notify('info', 'Sudah ada', escapeHtml(ex.nama) + ' sudah terdaftar dan dipilih.');
                    return;
                }
                notify('error', 'Gagal menambahkan', ajaxErrorHtml(xhr));
            });
    }

    // ---------- wiring ----------
    $(function () {
        $('#filterPemasok').select2(select2Ajax(URLS.pemasok, 'Semua pemasok'));
        $('#filterPrincipal').select2(select2Ajax(URLS.principal, 'Semua principal'));
        $('#filterObat').select2(select2Ajax(URLS.obat, 'Semua obat', null, { minimumInputLength: 2 }));
        initTable();

        // Same layout sync as Rawat Jalan: re-measure columns and pinned columns after draws, resizes and sidebar toggles
        function syncTableLayout() {
            try {
                table.columns.adjust();
                if (typeof table.fixedColumns === 'function') {
                    const fc = table.fixedColumns();
                    if (fc && typeof fc.relayout === 'function') fc.relayout();
                }
            } catch (e) {
                console.warn('Failed to sync Master Pembelian table layout', e);
            }
        }
        function queueTableLayoutSync() {
            syncTableLayout();
            setTimeout(syncTableLayout, 150);
            setTimeout(syncTableLayout, 320);
        }
        table.on('draw.dt', syncTableLayout);
        $(window).on('resize.mfTableLayout', queueTableLayoutSync);
        $(document).on('click.mfTableLayout', '.button-menu-mobile', queueTableLayoutSync);
        queueTableLayoutSync();

        $('#filterPemasok, #filterPrincipal, #filterObat').on('change', function () { table.ajax.reload(); });
        let searchTimer = null;
        $('#filterSearch').on('input search', function () {
            clearTimeout(searchTimer);
            const value = $(this).val();
            searchTimer = setTimeout(function () { table.search(value.trim()).draw(); }, 400);
        });
        $('#btnResetFilter').on('click', function () {
            $('#filterSearch').val('');
            $('#filterPemasok, #filterPrincipal, #filterObat').val(null).trigger('change.select2');
            table.search('').ajax.reload();
        });
        $('#btnDownloadPrincipal').on('click', function () {
            const principalId = $('#filterPrincipal').val();
            if (!principalId) { notify('warning', 'Pilih principal', 'Pilih principal di filter terlebih dahulu.'); return; }
            window.location.href = URLS.data + '?export=excel&principal_id=' + encodeURIComponent(principalId);
        });

        const $tbl = $('#master-faktur-table');
        $tbl.on('click', '.btn-edit', function (e) { e.stopPropagation(); openEdit($(this).data('id')); });
        $tbl.on('click', '.btn-delete', function (e) { e.stopPropagation(); deleteRow($(this).data('id')); });
        $tbl.on('click', '.btn-bandingkan', function (e) { e.stopPropagation(); openBandingkan($(this).data('obat-id'), $(this).data('obat-nama')); });

        // Bandingkan Obat modal
        $('#bdObatA').select2(select2Ajax(URLS.obat, 'Pilih obat', $('#bandingkanModal')));
        $('#bdObatB').select2(select2Ajax(URLS.obat, 'Pilih obat', $('#bandingkanModal')));
        $('#bdObatA, #bdObatB').on('change', loadBandingkan);
        $('#btnBandingkan').on('click', function () { openBandingkan(); });

        // Kelola Pemasok: renames show in the table; "N obat" filters the table by that pemasok
        const pemasokManager = SupplierManager.create({
            key: 'pemasok', label: 'Pemasok', url: URLS.pemasokCrud, canDelete: @json($canDelete),
            onChanged: function () { table.ajax.reload(null, false); },
            showObatTitle: 'Lihat harganya di tabel',
            onShowObat: function (row) {
                $('#filterPemasok').empty().append(new Option(row.nama, row.id, true, true)).trigger('change');
            }
        });
        $('#btnKelolaPemasok').on('click', function () { pemasokManager.open(); });
        // Old menu links (/erm/pemasok) redirect here with ?kelola=pemasok
        const params = new URLSearchParams(window.location.search);
        if (params.get('kelola') === 'pemasok') {
            params.delete('kelola');
            const query = params.toString();
            try { window.history.replaceState(null, '', window.location.pathname + (query ? '?' + query : '') + window.location.hash); } catch (e) { /* ignore */ }
            pemasokManager.open();
        }
        $('#btnBdTukar').on('click', function () {
            const a = $('#bdObatA').select2('data')[0], b = $('#bdObatB').select2('data')[0];
            $('#bdObatA').empty();
            $('#bdObatB').empty();
            if (b && b.id) $('#bdObatA').append(new Option(b.text, b.id, true, true));
            if (a && a.id) $('#bdObatB').append(new Option(a.text, a.id, true, true));
            $('#bdObatA, #bdObatB').trigger('change.select2');
            loadBandingkan();
        });
        $tbl.on('click', 'tbody tr', function () { const r = table.row(this).data(); if (r) openEdit(r.id); });

        // Penawaran modal
        $('#pnPemasok').select2(select2Ajax(URLS.pemasok, 'Pilih pemasok', $('#penawaranModal')));
        $('#btnInputPenawaran').on('click', openPenawaran);
        $('#btnTambahBaris').on('click', function () { const $tr = addRow(); $tr.find('.r-obat').select2('open'); });
        $('#btnPaste').on('click', function () { $('#pastePanel').toggleClass('d-none'); $('#pasteText').trigger('focus'); });
        $('#btnPasteBatal').on('click', function () { $('#pastePanel').addClass('d-none'); });
        $('#btnPasteProses').on('click', processPaste);
        $('#btnSimpanPenawaran').on('click', savePenawaran);

        // Pemasok change: current prices are per pemasok, reload them
        $('#pnPemasok').on('change', function () {
            Object.keys(infoCache).forEach(function (k) { delete infoCache[k]; });
            loadInfo(allObatIds(), true);
        });
        $('input[name="pnMode"], #pnPpn').on('change', function () { updateModeHint(); computeAll(); });
        updateModeHint();

        ['pemasok'].forEach(function (kind) {
            const K = kind.charAt(0).toUpperCase() + kind.slice(1);
            $('#btn' + K + 'Baru').on('click', function () { $('#' + kind + 'BaruBox').toggleClass('d-none'); $('#' + kind + 'BaruNama').trigger('focus'); });
            $('#btn' + K + 'BaruBatal').on('click', function () { $('#' + kind + 'BaruBox').addClass('d-none'); });
            $('#btn' + K + 'BaruSimpan').on('click', function () { quickAdd(kind); });
            $('#' + kind + 'BaruNama').on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); quickAdd(kind); } });
        });

        const $grid = $('#pnTable');
        $grid.on('change', '.r-obat', function () { dirty = true; onObatPicked($(this).closest('tr')); });
        $grid.on('input change', '.pn-input, .r-dtype', function () { dirty = true; computeRow($(this).closest('tr')); });
        $grid.on('click', '.r-del', function () {
            removeRow($(this).closest('tr'));
            renumber();
            updateSummary();
            if (!$('#pnTable tbody tr').length) addRow();
        });
        $grid.on('click', '.candidate', function () {
            const $tr = $(this).closest('tr');
            $tr.find('.r-obat').append(new Option($(this).data('text'), $(this).data('id'), true, true)).trigger('change');
        });
        // Enter moves along the row; on the last row's diskon it adds a row
        $grid.on('keydown', '.pn-input', function (e) {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            const $tr = $(this).closest('tr');
            const $inputs = $tr.find('.pn-input');
            const idx = $inputs.index(this);
            if (idx < $inputs.length - 1) { $inputs.eq(idx + 1).trigger('focus').trigger('select'); return; }
            const $next = $tr.next('tr');
            if ($next.length) { $next.find('.r-obat').select2('open'); return; }
            addRow().find('.r-obat').select2('open');
        });

        // Ask before closing with unsaved input
        $('#penawaranModal').on('hide.bs.modal', function (e) {
            if (!dirty || saving) return;
            e.preventDefault();
            confirmDialog('Tutup tanpa menyimpan?', 'Data yang sudah diisi akan hilang.', 'Ya, tutup').then(function (ok) {
                if (!ok) return;
                dirty = false;
                $('#penawaranModal').modal('hide');
            });
        });
        $('#penawaranModal').on('hidden.bs.modal', function () {
            $('#pnTable tbody select').each(function () { if ($(this).data('select2')) $(this).select2('destroy'); });
            resetPenawaran();
            // Back to the defaults for a new penawaran
            $('input[name="pnMode"][value="box"]').prop('checked', true).closest('label').addClass('active').siblings().removeClass('active');
            updateModeHint();
        });
    });

    // =====================================================================
    // Update Harga (naik massal / upload Excel) + riwayat
    // =====================================================================
    const UP_URLS = {
        items: @json(route('erm.masterfaktur.update.items')),
        template: @json(route('erm.masterfaktur.update.template')),
        upload: @json(route('erm.masterfaktur.update.upload')),
        riwayat: @json(route('erm.masterfaktur.riwayat')),
        hargaJual: @json(route('erm.harga-jual.index')),
        ajukanHargaJual: @json(route('erm.harga-jual.store')),
        batches: @json(route('erm.masterfaktur.riwayat.batches')),
        batch: '/erm/masterfaktur-riwayat/batch/'
    };
    let upMode = 'massal';
    let upItems = [];      // [{id, obat_id, kode, nama, satuan, aktif, qty_per_box, harga, diskon, diskon_type, baru:{...}, cek, manual}]
    let upNamaFile = null;
    let upSaving = false;
    let upDirty = false;
    let upLoadToken = 0;

    function fmtTanggal(d, withTime) {
        if (!d) return '-';
        const date = new Date(d.length > 10 ? d.replace(' ', 'T') : d + 'T00:00:00');
        let s = date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        if (withTime) s += ' ' + date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        return s;
    }
    function diskonText(v, type) {
        if (v === null || v === undefined) return '-';
        if (!Number(v)) return '0';
        return type === 'percent' ? num(v) + '%' : rupiah(v, 0);
    }
    function changeBadge(lama, baru) {
        if (lama === null || lama === undefined) return '<span class="badge badge-baru">Baru</span>';
        if (baru === null || baru === undefined) return '';
        const p = pctDiff(baru, lama);
        if (p === null || Math.abs(baru - lama) < 0.005) return '<span class="badge badge-sama">tetap</span>';
        return '<span class="badge ' + (p > 0 ? 'badge-naik' : 'badge-turun') + '">' + (p > 0 ? '+' : '−') + num(Math.abs(p)) + '%</span>';
    }
    function isChanged(it) {
        if (it.harga === null) return true; // new for this pemasok
        const b = it.baru;
        return Math.abs(b.harga - it.harga) >= 0.005 || Math.abs(b.diskon - it.diskon) >= 0.005
            || b.diskon_type !== it.diskon_type || b.qty_per_box !== it.qty_per_box;
    }

    // ---- naik massal ----
    function massalBaru(it) {
        const jenis = $('#upJenis').val();
        const v = parseNum($('#upNilai').val());
        const bulat = Number($('#upBulat').val());
        let h = it.harga;
        if (!isNaN(v)) h = jenis === 'persen' ? it.harga * (1 + v / 100) : it.harga + v;
        if (bulat > 0 && !isNaN(v) && v !== 0) h = Math.ceil(Math.round(h * 100) / 100 / bulat) * bulat;
        h = Math.max(0, Math.round(h * 100) / 100);
        const ubahDiskon = $('#upDiskonMode').val() === 'ubah';
        const d = parseNum($('#upDiskonNilai').val());
        return {
            harga: it.manual ? it.baru.harga : h,
            diskon: ubahDiskon ? (isNaN(d) ? 0 : d) : it.diskon,
            diskon_type: ubahDiskon ? $('#upDiskonType').val() : it.diskon_type,
            qty_per_box: it.qty_per_box
        };
    }
    function recomputeMassal() {
        if (upMode !== 'massal') return;
        upItems.forEach(function (it) { it.baru = massalBaru(it); });
        renderUpTable();
    }
    function loadMassalItems() {
        const pemasokId = $('#upPemasok').val();
        upItems = [];
        if (!pemasokId) { renderUpTable(); return; }
        $('#upTable tbody').html('<tr><td colspan="7" class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat...</td></tr>');
        const token = ++upLoadToken; // a slower answer for a previous pemasok must not replace this one
        $.get(UP_URLS.items, { pemasok_id: pemasokId, principal_id: $('#upPrincipal').val() || '' })
            .done(function (res) {
                if (token !== upLoadToken || upMode !== 'massal') return;
                // Obat without satuan stok cannot be saved (penawaranSave refuses the whole list), so they stay out
                upItems = (res.data || []).map(function (r) { return $.extend(r, { cek: !!r.satuan, manual: false, baru: {} }); });
                recomputeMassal();
            })
            .fail(function (xhr) { if (token !== upLoadToken) return; notify('error', 'Gagal memuat harga', ajaxErrorHtml(xhr)); renderUpTable(); });
    }

    // ---- upload Excel ----
    function bacaFile() {
        const pemasokId = $('#upPemasok').val();
        const file = $('#upFile')[0].files[0];
        if (!pemasokId) { notify('warning', 'Pilih pemasok terlebih dahulu'); return; }
        if (!file) { notify('warning', 'Pilih file Excel terlebih dahulu'); return; }
        const fd = new FormData();
        fd.append('pemasok_id', pemasokId);
        fd.append('file', file);
        fd.append('harga_ppn', $('#upPpn').is(':checked') ? 1 : 0);
        const $btn = $('#btnUpBaca').prop('disabled', true);
        $('#upErrors').addClass('d-none').empty();
        $.ajax({ url: UP_URLS.upload, type: 'POST', data: fd, processData: false, contentType: false })
            .done(function (res) {
                upNamaFile = res.nama_file || null;
                upItems = (res.data || []).map(function (r) { return $.extend(r, { cek: true, manual: false }); });
                upDirty = upItems.length > 0;
                const errs = res.errors || [];
                if (errs.length) {
                    $('#upErrors').removeClass('d-none').html('<strong>' + errs.length + ' baris tidak bisa dibaca (tidak disimpan):</strong><ul class="mb-0 pl-3">' +
                        errs.slice(0, 30).map(function (e) { return '<li>Baris ' + e.baris + ' — ' + escapeHtml(e.nama) + ': ' + escapeHtml(e.pesan) + '</li>'; }).join('') +
                        (errs.length > 30 ? '<li>…</li>' : '') + '</ul>');
                }
                renderUpTable();
                if (!upItems.length && !errs.length) notify('info', 'Tidak ada perubahan', 'Kolom harga / diskon baru di file masih kosong.');
            })
            .fail(function (xhr) { notify('error', 'Gagal membaca file', ajaxErrorHtml(xhr)); })
            .always(function () { $btn.prop('disabled', false); });
    }

    // ---- preview table (both modes) ----
    function renderUpTable() {
        const $body = $('#upTable tbody').empty();
        const cari = ($('#upCari').val() || '').toLowerCase().trim();
        if (!upItems.length) {
            const msg = !$('#upPemasok').val() ? 'Pilih pemasok terlebih dahulu.'
                : (upMode === 'upload' ? 'Upload file template yang sudah diisi.' : 'Pemasok ini belum punya harga di Master Pembelian.');
            $body.html('<tr><td colspan="7" class="text-center text-muted py-4">' + msg + '</td></tr>');
            updateUpSummary();
            return;
        }
        const rows = [];
        upItems.forEach(function (it, i) {
            if (cari && (it.nama + ' ' + (it.kode || '')).toLowerCase().indexOf(cari) < 0) return;
            const b = it.baru;
            const changed = isChanged(it);
            const isi = it.qty_per_box !== null && it.qty_per_box !== b.qty_per_box
                ? num(it.qty_per_box || 0) + ' → <strong>' + num(b.qty_per_box) + '</strong>' : num(b.qty_per_box);
            const diskonSama = it.harga !== null && Math.abs(b.diskon - it.diskon) < 0.005 && b.diskon_type === it.diskon_type;
            const diskon = diskonSama ? diskonText(b.diskon, b.diskon_type)
                : (it.harga === null ? '' : diskonText(it.diskon, it.diskon_type) + ' → ') + '<strong>' + diskonText(b.diskon, b.diskon_type) + '</strong>';
            const tanpaSatuan = !it.satuan;
            rows.push('<tr data-i="' + i + '" class="' + (changed && !tanpaSatuan ? '' : 'text-muted') + '">' +
                '<td class="text-center"><input type="checkbox" class="up-cek"' + (it.cek ? ' checked' : '') + (tanpaSatuan ? ' disabled title="Isi satuan stok di Master Obat dulu"' : '') + '></td>' +
                '<td><span class="font-weight-bold">' + escapeHtml(it.nama) + '</span>' + (it.aktif ? '' : ' <span class="badge badge-danger">Tidak Aktif</span>') +
                    (tanpaSatuan ? ' <span class="badge badge-missing" title="Harga per satuan dihitung dalam satuan stok">satuan stok belum diisi di Master Obat</span>' : '') +
                    '<div class="mf-meta">' + escapeHtml(it.kode || '') + (it.satuan ? ' · per ' + escapeHtml(it.satuan) : '') +
                    (it.nama_file ? ' · di file: ' + escapeHtml(it.nama_file) : '') + (it.baris ? ' · baris ' + it.baris : '') + '</div></td>' +
                '<td class="text-right">' + isi + '</td>' +
                '<td class="text-right">' + (it.harga === null ? DASH : rupiah(it.harga)) + '</td>' +
                '<td class="text-right"><input type="text" class="form-control form-control-sm text-right up-harga' + (it.manual ? ' border-warning' : '') + '" value="' + num(b.harga) + '" inputmode="decimal"' + (it.manual ? ' title="Diubah manual"' : '') + '></td>' +
                '<td class="text-right">' + changeBadge(it.harga, b.harga) + '</td>' +
                '<td class="text-right">' + diskon + '</td></tr>');
        });
        $body.html(rows.join('') || '<tr><td colspan="7" class="text-center text-muted py-3">Tidak ada obat yang cocok dengan pencarian.</td></tr>');
        updateUpSummary();
    }
    function updateUpSummary() {
        let naik = 0, turun = 0, baru = 0, simpan = 0;
        upItems.forEach(function (it) {
            if (!it.cek || !isChanged(it)) return;
            simpan++;
            if (it.harga === null) baru++;
            else if (it.baru.harga > it.harga + 0.004) naik++;
            else if (it.baru.harga < it.harga - 0.004) turun++;
        });
        const parts = [upItems.length + ' obat', '<strong>' + simpan + ' akan disimpan</strong>'];
        if (naik) parts.push('<span class="badge badge-naik">' + naik + ' naik</span>');
        if (turun) parts.push('<span class="badge badge-turun">' + turun + ' turun</span>');
        if (baru) parts.push('<span class="badge badge-baru">' + baru + ' baru</span>');
        $('#upSummary').html(upItems.length ? parts.join(' · ') : '');
        $('#btnUpSimpan').prop('disabled', simpan === 0).html('<i class="fas fa-save mr-1"></i> Simpan' + (simpan ? ' (' + simpan + ')' : ''));
        const bisa = upItems.filter(function (it) { return !!it.satuan; });
        $('#upCekSemua').prop('checked', bisa.length > 0 && bisa.every(function (it) { return it.cek; }));
    }

    function saveUpdate() {
        const pemasokId = $('#upPemasok').val();
        if (!pemasokId) { notify('warning', 'Pilih pemasok terlebih dahulu'); return; }
        if (!$('#upTanggal').val()) { notify('warning', 'Isi tanggal harga naik / berlaku'); $('#upTanggal').trigger('focus'); return; }
        const rows = upItems.filter(function (it) { return it.cek && isChanged(it); }).map(function (it) {
            return { id: it.id || null, obat_id: it.obat_id, harga: it.baru.harga, qty_per_box: it.baru.qty_per_box, diskon: it.baru.diskon, diskon_type: it.baru.diskon_type };
        });
        if (!rows.length) { notify('info', 'Tidak ada perubahan untuk disimpan'); return; }
        const pemasok = $('#upPemasok').find('option:selected').text();
        confirmDialog('Simpan ' + rows.length + ' harga?', pemasok + ', berlaku ' + fmtTanggal($('#upTanggal').val()) + '. Perubahan tercatat di riwayat dan bisa dibatalkan.', 'Ya, simpan').then(function (ok) {
            if (!ok) return;
            const $btn = $('#btnUpSimpan').prop('disabled', true);
            upSaving = true;
            $.ajax({
                url: URLS.save, type: 'POST', contentType: 'application/json',
                data: JSON.stringify({
                    pemasok_id: pemasokId,
                    sumber: upMode,
                    tanggal_berlaku: $('#upTanggal').val(),
                    notes: $('#upKeterangan').val(),
                    nama_file: upMode === 'upload' ? upNamaFile : null,
                    rows: rows
                })
            })
                .done(function (res) {
                    upDirty = false;
                    $('#updateModal').modal('hide');
                    table.ajax.reload(null, false);
                    const tgl = $('#upTanggal').val();
                    notify('success', 'Tersimpan', escapeHtml(res.message || '')).then(function () { showMarginWarning(res, pemasok, tgl); });
                })
                .fail(function (xhr) { notify('error', 'Gagal menyimpan', ajaxErrorHtml(xhr)); updateUpSummary(); })
                .always(function () { upSaving = false; });
        });
    }

    function resetUpdate() {
        upItems = []; upNamaFile = null; upDirty = false;
        $('#upTanggal').val(TODAY);
        $('#upKeterangan, #upNilai, #upDiskonNilai, #upCari').val('');
        $('#upJenis').val('persen'); $('#upBulat').val('0'); $('#upDiskonMode').val('tetap').trigger('change');
        $('#upPrincipal').val(null).trigger('change.select2');
        $('#upFile').val('').next('.custom-file-label').text('Pilih file Excel...');
        $('#upErrors').addClass('d-none').empty();
        $('#updateModal .nav-link[data-mode="massal"]').tab('show');
        upMode = 'massal';
    }
    function openUpdate() {
        resetUpdate();
        $('#upPemasok').empty();
        const fp = $('#filterPemasok').val();
        if (fp) $('#upPemasok').append(new Option($('#filterPemasok').find('option:selected').text(), fp, true, true));
        $('#upPemasok').trigger('change.select2');
        loadMassalItems();
        $('#updateModal').modal('show');
    }

    // ---- cek margin after saving (both Input Penawaran and Update Harga) ----
    let mgRows = [];
    function pctText(v) { return v === null || v === undefined ? '-' : num(v) + '%'; }
    function marginJadi(harga, modal) { return harga > 0 && modal > 0 ? Math.round((harga - modal) / modal * 1000) / 10 : null; }
    function showMarginWarning(res, pemasok, tanggal) {
        mgRows = (res && res.margin) || [];
        if (!mgRows.length) return false;
        const target = res.target_margin;
        $('#mgIntro').html('<strong>' + mgRows.length + ' obat</strong> marginnya akan di bawah target <strong>' + num(target) + '%</strong> kalau dibeli dengan harga baru. ' +
            'Ajukan harga jual baru sekarang, atau klik <em>Nanti saja</em>.');
        $('#mgAlasan').val('Harga beli dari ' + pemasok + ' naik' + (tanggal ? ' (berlaku ' + fmtTanggal(tanggal) + ')' : '') + ', margin di bawah target ' + num(target) + '%');
        $('#mgTable tbody').html(mgRows.map(function (r, i) {
            return '<tr data-i="' + i + '" data-target="' + target + '">' +
                '<td class="text-center"><input type="checkbox" class="mg-cek" checked></td>' +
                '<td><span class="font-weight-bold">' + escapeHtml(r.nama) + '</span><div class="mf-meta">' + escapeHtml(r.kode || '') + '</div>' +
                    (r.pengajuan_menunggu ? '<div class="mf-meta text-primary">Ada pengajuan menunggu: ' + rupiah(r.pengajuan_menunggu, 0) + ' (akan diganti)</div>' : '') + '</td>' +
                '<td class="text-right">' + rupiah(r.harga_jual, 0) + '</td>' +
                '<td class="text-right text-nowrap">' + rupiah(r.modal_lama) + ' → <strong>' + rupiah(r.modal_baru) + '</strong></td>' +
                '<td class="text-right text-nowrap">' + pctText(r.margin_lama) + ' → <strong class="' + (r.margin_baru < 0 ? 'text-danger' : 'text-warning') + '">' + pctText(r.margin_baru) + '</strong></td>' +
                '<td><input type="text" class="form-control form-control-sm text-right mg-harga" inputmode="decimal" value="' + num(r.saran) + '" title="Saran: modal baru + target margin, dibulatkan"></td>' +
                '<td class="text-right mg-jadi">' + pctText(marginJadi(r.saran, r.modal_baru)) + '</td>' +
                '<td class="text-center"><a href="' + UP_URLS.hargaJual + '?ajukan=' + r.obat_id + '" target="_blank" class="btn btn-sm btn-outline-secondary" title="Buka di halaman Harga Jual"><i class="fas fa-external-link-alt"></i></a></td></tr>';
        }).join(''));
        $('#mgCekSemua').prop('checked', true);
        $('#marginModal').modal('show');
        return true;
    }
    function ajukanHargaJual() {
        const items = [];
        let salah = false;
        $('#mgTable tbody tr').each(function () {
            if (!$(this).find('.mg-cek').is(':checked')) return;
            const v = parseNum($(this).find('.mg-harga').val());
            if (isNaN(v) || v <= 0) { salah = true; return; }
            items.push({ obat_id: mgRows[$(this).data('i')].obat_id, harga_baru: v });
        });
        if (salah) { notify('warning', 'Harga jual baru belum benar', 'Isi harga jual baru untuk obat yang dicentang.'); return; }
        if (!items.length) { notify('warning', 'Pilih minimal satu obat'); return; }
        if (!$('#mgAlasan').val().trim()) { notify('warning', 'Isi alasan pengajuan'); $('#mgAlasan').trigger('focus'); return; }
        const $btn = $('#btnMgAjukan').prop('disabled', true);
        $.ajax({ url: UP_URLS.ajukanHargaJual, type: 'POST', contentType: 'application/json', headers: { Accept: 'application/json' },
            data: JSON.stringify({ items: items, alasan: $('#mgAlasan').val().trim() }) })
            .done(function (res) {
                $('#marginModal').modal('hide');
                const skip = (res.dilewati || []).length ? '<br><small>Dilewati: ' + res.dilewati.map(escapeHtml).join(', ') + '</small>' : '';
                notify('success', 'Pengajuan dibuat', escapeHtml(res.message || '') + skip);
            })
            .fail(function (xhr) { notify('error', 'Gagal mengajukan', ajaxErrorHtml(xhr)); })
            .always(function () { $btn.prop('disabled', false); });
    }

    // ---- riwayat per obat + pemasok ----
    function hargaCell(r) {
        if (r.aksi === 'hapus') return '<span class="text-muted">' + rupiah(r.harga_lama) + '</span> → <span class="badge badge-secondary">dihapus</span>';
        const lama = r.harga_lama !== null ? rupiah(r.harga_lama) + ' → ' : '';
        return lama + '<strong>' + rupiah(r.harga_baru) + '</strong> ' + (r.aksi === 'awal' ? '' : changeBadge(r.harga_lama, r.harga_baru));
    }
    function diskonCell(r) {
        if (r.aksi === 'hapus') return diskonText(r.diskon_lama, r.diskon_type_lama);
        const sama = r.diskon_lama !== null && Math.abs(r.diskon_lama - r.diskon_baru) < 0.005 && r.diskon_type_lama === r.diskon_type_baru;
        if (sama || r.diskon_lama === null) return diskonText(r.diskon_baru, r.diskon_type_baru);
        return diskonText(r.diskon_lama, r.diskon_type_lama) + ' → <strong>' + diskonText(r.diskon_baru, r.diskon_type_baru) + '</strong>';
    }
    function isiCell(r) {
        if (r.aksi === 'hapus') return num(r.qty_per_box_lama || 0);
        if (r.qty_per_box_lama !== null && r.qty_per_box_lama !== r.qty_per_box_baru) return num(r.qty_per_box_lama) + ' → <strong>' + num(r.qty_per_box_baru) + '</strong>';
        return num(r.qty_per_box_baru || 0);
    }
    function sumberCell(r) {
        let s = '<span class="badge badge-light border">' + escapeHtml(r.sumber_label) + '</span>';
        if (r.dibatalkan_at) s += ' <span class="badge badge-danger" title="Dibatalkan ' + escapeHtml(fmtTanggal(r.dibatalkan_at, true)) + ' oleh ' + escapeHtml(r.dibatalkan_oleh || '-') + '">dibatalkan</span>';
        if (r.keterangan) s += '<div class="mf-meta" style="white-space:normal">' + escapeHtml(r.keterangan) + '</div>';
        if (r.nama_file) s += '<div class="mf-meta"><i class="fas fa-file-excel"></i> ' + escapeHtml(r.nama_file) + '</div>';
        return s;
    }
    function olehCell(r) {
        return escapeHtml(r.oleh || '-') + '<div class="mf-meta">' + escapeHtml(fmtTanggal(r.dicatat_at, true)) + '</div>';
    }
    function openRiwayat(obatId, pemasokId, label) {
        $('#riwayatModalLabel').html('<i class="fas fa-history mr-1"></i> Riwayat Harga — ' + escapeHtml(label));
        $('#riwayatContent').html('<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat...</div>');
        $('#riwayatModal').modal('show');
        $.get(UP_URLS.riwayat, { obat_id: obatId, pemasok_id: pemasokId }).done(function (res) {
            const data = res.data || [];
            const hna = res.hna || [];
            const o = res.obat || {};
            let html = '<h6 class="mb-1">Harga dari pemasok ini (Master Pembelian)</h6>';
            html += !data.length ? '<div class="text-muted small mb-3">Belum ada riwayat.</div>'
                : '<div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead class="thead-light"><tr>' +
                '<th>Tanggal berlaku</th><th class="text-right">Harga per satuan</th><th class="text-right">Diskon</th><th class="text-right">Isi per box</th><th>Sumber</th><th>Diubah oleh / dicatat</th></tr></thead><tbody>' +
                data.map(function (r) {
                    return '<tr' + (r.dibatalkan_at ? ' class="text-muted" style="text-decoration:line-through"' : '') + '><td class="text-nowrap">' + escapeHtml(fmtTanggal(r.tanggal_berlaku)) + '</td>' +
                        '<td class="text-right text-nowrap">' + hargaCell(r) + '</td><td class="text-right text-nowrap">' + diskonCell(r) + '</td>' +
                        '<td class="text-right">' + isiCell(r) + '</td><td>' + sumberCell(r) + '</td><td class="text-nowrap">' + olehCell(r) + '</td></tr>';
                }).join('') + '</tbody></table></div>';

            // Modal in Master Obat: changes when a faktur is approved, from any pemasok
            html += '<h6 class="mb-1">Modal obat (HNA / HPP di Master Obat) <small class="text-muted">— sekarang HNA ' + rupiah(o.hna) + ' · HPP ' + rupiah(o.hpp) + ' · harga jual ' + rupiah(o.harga_jual) + '</small></h6>';
            html += !hna.length ? '<div class="text-muted small">Belum ada riwayat HNA / HPP.</div>'
                : '<div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead class="thead-light"><tr>' +
                '<th>Tanggal</th><th class="text-right">HNA</th><th class="text-right">HPP (+PPN)</th><th>Sumber</th><th>Oleh / dicatat</th></tr></thead><tbody>' +
                hna.map(function (r) {
                    const lama = function (v) { return v === null ? '' : rupiah(v) + ' → '; };
                    return '<tr><td class="text-nowrap">' + escapeHtml(fmtTanggal(r.tanggal)) + '</td>' +
                        '<td class="text-right text-nowrap">' + lama(r.hna_lama) + '<strong>' + rupiah(r.hna_baru) + '</strong> ' + (r.sumber === 'awal' ? '' : changeBadge(r.hna_lama, r.hna_baru)) + '</td>' +
                        '<td class="text-right text-nowrap">' + lama(r.hpp_lama) + '<strong>' + rupiah(r.hpp_baru) + '</strong></td>' +
                        '<td><span class="badge badge-light border">' + escapeHtml(r.sumber_label) + '</span>' +
                            (r.no_faktur ? ' ' + escapeHtml(r.no_faktur) : '') + (r.pemasok ? '<div class="mf-meta">' + escapeHtml(r.pemasok) + '</div>' : '') +
                            (r.keterangan && !r.no_faktur ? '<div class="mf-meta" style="white-space:normal">' + escapeHtml(r.keterangan) + '</div>' : '') + '</td>' +
                        '<td class="text-nowrap">' + escapeHtml(r.oleh) + '<div class="mf-meta">' + escapeHtml(fmtTanggal(r.dicatat_at, true)) + '</div></td></tr>';
                }).join('') + '</tbody></table></div>';
            $('#riwayatContent').html(html);
        }).fail(function (xhr) { $('#riwayatContent').html('<div class="alert alert-danger">' + ajaxErrorHtml(xhr) + '</div>'); });
    }

    // ---- riwayat update (batches) ----
    let btPage = 1, btLastPage = 1;
    function loadBatches(page) {
        btPage = page || 1;
        $('#btTable tbody').html('<tr><td colspan="7" class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat...</td></tr>');
        $.get(UP_URLS.batches, {
            pemasok_id: $('#btPemasok').val() || '', sumber: $('#btSumber').val() || '',
            dari: $('#btDari').val() || '', sampai: $('#btSampai').val() || '', page: btPage
        }).done(function (res) {
            btLastPage = res.last_page || 1;
            const data = res.data || [];
            $('#btTable tbody').html(data.length ? data.map(function (b) {
                const item = num(b.jumlah_item) + ' obat' +
                    (b.naik ? ' <span class="badge badge-naik">' + b.naik + ' naik</span>' : '') +
                    (b.turun ? ' <span class="badge badge-turun">' + b.turun + ' turun</span>' : '');
                return '<tr' + (b.dibatalkan_at ? ' class="text-muted"' : '') + '><td class="text-nowrap">' + escapeHtml(fmtTanggal(b.tanggal_berlaku)) + '</td>' +
                    '<td class="text-nowrap">' + olehCell(b) + '</td><td>' + escapeHtml(b.pemasok) + '</td><td>' + sumberCell($.extend({}, b, { keterangan: null, nama_file: null })) + '</td>' +
                    '<td style="white-space:normal; max-width:280px" class="small">' + escapeHtml(b.keterangan || '') + (b.nama_file ? '<div class="mf-meta"><i class="fas fa-file-excel"></i> ' + escapeHtml(b.nama_file) + '</div>' : '') + '</td>' +
                    '<td class="text-right text-nowrap">' + item + '</td>' +
                    '<td class="text-center text-nowrap"><div class="btn-group btn-group-sm">' +
                        '<button type="button" class="btn btn-outline-primary bt-detail" data-id="' + b.batch_id + '"><i class="fas fa-list mr-1"></i>Detail</button>' +
                        (b.bisa_dibatalkan ? '<button type="button" class="btn btn-outline-danger bt-batal" data-id="' + b.batch_id + '" title="Kembalikan harga ke sebelum update ini"><i class="fas fa-undo mr-1"></i>Batalkan</button>' : '') +
                    '</div></td></tr>';
            }).join('') : '<tr><td colspan="7" class="text-center text-muted py-3">Belum ada update harga.</td></tr>');
            $('#btInfo').text(res.total ? 'Halaman ' + res.page + ' dari ' + btLastPage + ' (' + res.total + ' update)' : '');
            $('#btPrev').prop('disabled', btPage <= 1);
            $('#btNext').prop('disabled', btPage >= btLastPage);
        }).fail(function (xhr) { $('#btTable tbody').html('<tr><td colspan="7" class="text-danger">' + ajaxErrorHtml(xhr) + '</td></tr>'); });
    }
    function showBatchDetail(id) {
        $('#batchList').addClass('d-none');
        $('#batchDetail').removeClass('d-none').html('<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat...</div>');
        $.get(UP_URLS.batch + id).done(function (res) {
            const b = res.batch, data = res.data || [];
            $('#batchDetail').html(
                '<div class="d-flex flex-wrap align-items-start mb-2">' +
                    '<button type="button" class="btn btn-sm btn-light border mr-3 bt-back"><i class="fas fa-arrow-left mr-1"></i> Kembali</button>' +
                    '<div class="small"><div><strong>' + escapeHtml(b.pemasok) + '</strong> · ' + sumberCell($.extend({}, b, { keterangan: null, nama_file: null })) + '</div>' +
                    '<div>Berlaku <strong>' + escapeHtml(fmtTanggal(b.tanggal_berlaku)) + '</strong> · diubah oleh <strong>' + escapeHtml(b.oleh || '-') + '</strong>, dicatat ' + escapeHtml(fmtTanggal(b.dicatat_at, true)) + '</div>' +
                    (b.keterangan ? '<div class="text-muted">' + escapeHtml(b.keterangan) + '</div>' : '') +
                    (b.nama_file ? '<div class="text-muted"><i class="fas fa-file-excel"></i> ' + escapeHtml(b.nama_file) + '</div>' : '') + '</div>' +
                    (b.bisa_dibatalkan ? '<button type="button" class="btn btn-sm btn-outline-danger ml-auto bt-batal" data-id="' + b.batch_id + '"><i class="fas fa-undo mr-1"></i> Batalkan update ini</button>' : '') +
                '</div>' +
                '<div class="table-responsive" style="max-height:55vh; overflow-y:auto"><table class="table table-sm table-bordered mb-0"><thead class="thead-light"><tr>' +
                '<th>Obat</th><th class="text-right">Harga per satuan</th><th class="text-right">Diskon</th><th class="text-right">Isi per box</th><th>Status</th></tr></thead><tbody>' +
                data.map(function (r) {
                    return '<tr><td><span class="font-weight-bold">' + escapeHtml(r.nama) + '</span><div class="mf-meta">' + escapeHtml(r.kode || '') + (r.satuan ? ' · per ' + escapeHtml(r.satuan) : '') + '</div></td>' +
                        '<td class="text-right text-nowrap">' + hargaCell(r) + '</td><td class="text-right text-nowrap">' + diskonCell(r) + '</td>' +
                        '<td class="text-right">' + isiCell(r) + '</td><td>' + escapeHtml(r.aksi_label) + '</td></tr>';
                }).join('') + '</tbody></table></div>');
        }).fail(function (xhr) { $('#batchDetail').html('<div class="alert alert-danger">' + ajaxErrorHtml(xhr) + '</div>'); });
    }
    function batalkanBatch(id) {
        Swal.fire({
            title: 'Batalkan update ini?',
            html: 'Harga obat di update ini dikembalikan ke harga sebelumnya. Obat yang harganya sudah diubah lagi setelah update ini tidak diubah.<br>Pembatalan juga tercatat di riwayat.',
            icon: 'warning', input: 'text', inputPlaceholder: 'Alasan (opsional)',
            showCancelButton: true, confirmButtonText: 'Ya, batalkan', cancelButtonText: 'Tidak'
        }).then(function (r) {
            if (!(r.value !== undefined || r.isConfirmed) || r.dismiss) return;
            $.post('/erm/masterfaktur-riwayat/batch/' + id + '/batalkan', { alasan: r.value || '' })
                .done(function (res) {
                    notify('success', 'Dibatalkan', escapeHtml(res.message || ''));
                    table.ajax.reload(null, false);
                    $('#batchDetail').addClass('d-none').empty();
                    $('#batchList').removeClass('d-none');
                    loadBatches(btPage);
                })
                .fail(function (xhr) { notify('error', 'Gagal membatalkan', ajaxErrorHtml(xhr)); });
        });
    }
    function openBatches() {
        $('#batchDetail').addClass('d-none').empty();
        $('#batchList').removeClass('d-none');
        $('#btPemasok').empty();
        const fp = $('#filterPemasok').val();
        if (fp) $('#btPemasok').append(new Option($('#filterPemasok').find('option:selected').text(), fp, true, true));
        $('#btPemasok').trigger('change.select2');
        $('#batchModal').modal('show');
        loadBatches(1);
    }

    $(function () {
        $('#btnUpdateHarga').on('click', openUpdate);
        $('#btnRiwayatUpdate').on('click', openBatches);
        $('#master-faktur-table').on('click', '.btn-riwayat', function (e) {
            e.stopPropagation();
            openRiwayat($(this).data('obat-id'), $(this).data('pemasok-id'), $(this).data('label'));
        });

        // Update Harga modal
        $('#upPemasok').select2(select2Ajax(URLS.pemasok, 'Pilih pemasok', $('#updateModal'), { allowClear: false }));
        $('#upPrincipal').select2(select2Ajax(URLS.principal, 'Semua principal', $('#updateModal')));
        $('#upPemasok').on('change', function () {
            $('#upErrors').addClass('d-none').empty();
            if (upMode === 'massal') loadMassalItems();
            else { upItems = []; renderUpTable(); }
        });
        $('#upPrincipal').on('change', function () { if (upMode === 'massal') loadMassalItems(); });
        $('#upJenis, #upBulat, #upDiskonType').on('change', function () { upDirty = true; recomputeMassal(); });
        $('#upNilai, #upDiskonNilai').on('input', function () { upDirty = true; recomputeMassal(); });
        $('#upDiskonMode').on('change', function () {
            const ubah = $(this).val() === 'ubah';
            $('#upDiskonNilai, #upDiskonType').toggleClass('d-none', !ubah);
            recomputeMassal();
        });
        $('#updateModal a[data-toggle="tab"]').on('shown.bs.tab', function () {
            const mode = $(this).data('mode');
            if (mode === upMode) return;
            upMode = mode;
            upItems = [];
            $('#upErrors').addClass('d-none').empty();
            if (upMode === 'massal') loadMassalItems(); else renderUpTable();
        });
        $('#btnUpTemplate').on('click', function () {
            const pemasokId = $('#upPemasok').val();
            if (!pemasokId) { notify('warning', 'Pilih pemasok terlebih dahulu'); $('#upPemasok').select2('open'); return; }
            window.location.href = UP_URLS.template + '?pemasok_id=' + encodeURIComponent(pemasokId);
        });
        $('#upFile').on('change', function () {
            const f = this.files[0];
            $(this).next('.custom-file-label').text(f ? f.name : 'Pilih file Excel...');
        });
        $('#btnUpBaca').on('click', bacaFile);
        $('#upCari').on('input', renderUpTable);
        $('#upCekSemua').on('change', function () {
            const on = $(this).is(':checked');
            upItems.forEach(function (it) { it.cek = on && !!it.satuan; });
            renderUpTable();
        });
        const $up = $('#upTable');
        $up.on('change', '.up-cek', function () {
            upItems[$(this).closest('tr').data('i')].cek = $(this).is(':checked');
            updateUpSummary();
        });
        // Typing a price fixes it for that obat (a later change of the % no longer overwrites it)
        $up.on('change', '.up-harga', function () {
            const it = upItems[$(this).closest('tr').data('i')];
            const v = parseNum($(this).val());
            if (isNaN(v) || v < 0) { $(this).val(num(it.baru.harga)); return; }
            it.baru.harga = Math.round(v * 100) / 100;
            it.manual = true;
            upDirty = true;
            // Update this row only: re-rendering the table would drop the focus on the next input (Tab)
            const $tr = $(this).closest('tr');
            $(this).val(num(it.baru.harga)).addClass('border-warning').attr('title', 'Diubah manual');
            $tr.toggleClass('text-muted', !isChanged(it));
            $tr.children('td').eq(5).html(changeBadge(it.harga, it.baru.harga));
            updateUpSummary();
        });
        $up.on('keydown', '.up-harga', function (e) {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            $(this).trigger('change');
            $(this).closest('tr').next('tr').find('.up-harga').trigger('focus').trigger('select');
        });
        $('#btnUpSimpan').on('click', saveUpdate);
        $('#updateModal').on('hide.bs.modal', function (e) {
            if (!upDirty || upSaving || !upItems.length) return;
            e.preventDefault();
            confirmDialog('Tutup tanpa menyimpan?', 'Perubahan harga yang belum disimpan akan hilang.', 'Ya, tutup').then(function (ok) {
                if (!ok) return;
                upDirty = false;
                $('#updateModal').modal('hide');
            });
        });

        // Margin warning modal
        $('#mgTable').on('input', '.mg-harga', function () {
            const $tr = $(this).closest('tr');
            $tr.find('.mg-jadi').text(pctText(marginJadi(parseNum($(this).val()), mgRows[$tr.data('i')].modal_baru)));
        });
        $('#mgCekSemua').on('change', function () { $('#mgTable .mg-cek').prop('checked', $(this).is(':checked')); });
        $('#btnMgAjukan').on('click', ajukanHargaJual);

        // Riwayat Update modal
        $('#btPemasok').select2(select2Ajax(URLS.pemasok, 'Semua pemasok', $('#batchModal')));
        $('#btPemasok, #btSumber, #btDari, #btSampai').on('change', function () { loadBatches(1); });
        $('#btPrev').on('click', function () { if (btPage > 1) loadBatches(btPage - 1); });
        $('#btNext').on('click', function () { if (btPage < btLastPage) loadBatches(btPage + 1); });
        $('#batchModal').on('click', '.bt-detail', function () { showBatchDetail($(this).data('id')); });
        $('#batchModal').on('click', '.bt-batal', function () { batalkanBatch($(this).data('id')); });
        $('#batchModal').on('click', '.bt-back', function () { $('#batchDetail').addClass('d-none').empty(); $('#batchList').removeClass('d-none'); });
    });
})();
</script>
@endsection
