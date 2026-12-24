{{-- Promo tab of Timeline & Program (rencana_tahunan/index.blade.php) --}}
    <div class="cp-top">
        <div>
            <h4>Promo</h4>
            <p>Diskon tindakan, obat dan produk, termasuk kode promo / e-voucher.</p>
        </div>
        <div class="cp-top-actions">
            @if($canManage)
            <button type="button" id="btn-add-promo" class="btn btn-primary cp-new"><i class="fas fa-plus mr-1"></i> Promo</button>
            @endif
        </div>
    </div>

@include('marketing.rencana_tahunan.partials.tablist', ['id' => 'promo-table'])

        <div class="modal fade wf-modal pk-modal" id="promoModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="promo-judul">Tambah Promo</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <form id="promo-form">
          <div class="modal-body">
                <input type="hidden" name="id" id="promo-id">
                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group">
                            <label for="promo-name">Nama promo <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="promo-name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="promo-description">Keterangan</label>
                            <textarea name="description" id="promo-description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="promo-start">Mulai</label>
                                <input type="date" name="start_date" id="promo-start" class="form-control">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="promo-end">Selesai</label>
                                <input type="date" name="end_date" id="promo-end" class="form-control">
                            </div>
                        </div>
                        @if($kodeReady)
                        <div class="form-group mb-2">
                            <label class="d-block">Cara pakai</label>
                            <div class="custom-control custom-radio">
                                <input type="radio" class="custom-control-input" name="cara_pakai" id="cara-otomatis" value="otomatis" checked>
                                <label class="custom-control-label" for="cara-otomatis">Otomatis, diskon langsung masuk di billing</label>
                            </div>
                            <div class="custom-control custom-radio">
                                <input type="radio" class="custom-control-input" name="cara_pakai" id="cara-kode" value="kode">
                                <label class="custom-control-label" for="cara-kode">Pakai kode, item di daftar terpotong setelah kasir memasukkan kode</label>
                            </div>
                        </div>
                        <div id="blok-kode" class="border rounded p-3" style="display:none;">
                            <div class="blok-kode-baru">
@include('marketing.promo.partials.kode_fields', ['p' => 'promo'])
                            </div>
                            <div class="form-group mb-0">
                                <label for="promo-gambar">Gambar e-voucher</label>
                                @if($canManage)
                                <input type="file" name="voucher_image" id="promo-gambar" class="form-control-file" accept="image/jpeg,image/png">
                                <small class="text-muted d-block">Opsional. JPG atau PNG, ideal 1250 × 600 piksel, maks. 4 MB. Kode, QR, dan masa berlaku ditambahkan otomatis.</small>
                                @endif
                                <div id="promo-gambar-kini" class="mt-2" style="display:none;">
                                    <img src="" alt="Gambar e-voucher" style="max-width:100%;max-height:120px;">
                                    @if($canManage)
                                    <div class="custom-control custom-checkbox mt-1" id="promo-gambar-hapus-wrap">
                                        <input type="checkbox" class="custom-control-input" name="hapus_gambar" value="1" id="promo-gambar-hapus">
                                        <label class="custom-control-label" for="promo-gambar-hapus">Hapus gambar ini</label>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                    <div class="col-md-7 border-left pl-4">
                        <h6 class="mb-3 mt-0 font-weight-bold">Diskon per item</h6>
                        @if($canManage)
                        <div class="form-row align-items-end mb-2">
                            <div class="form-group col-md-2">
                                <label class="small">Jenis</label>
                                <select id="item-type" class="form-control form-control-sm">
                                    <option value="tindakan">Tindakan</option>
                                    <option value="obat">Obat</option>
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="small">Item</label>
                                <select id="item-select" class="form-control form-control-sm"></select>
                            </div>
                            <div class="form-group col-md-2">
                                <label class="small">Satuan</label>
                                <select id="item-discount-type" class="form-control form-control-sm">
                                    <option value="percent">%</option>
                                    <option value="nominal">Nominal</option>
                                </select>
                            </div>
                            <div class="form-group col-md-2">
                                <label class="small">Diskon</label>
                                <input type="number" id="item-discount" class="form-control form-control-sm" min="0" step="0.01">
                            </div>
                            <div class="form-group col-md-2">
                                <button type="button" id="add-item" class="btn btn-primary btn-sm">Tambah</button>
                            </div>
                        </div>
                        @endif
                        <input type="hidden" name="items" id="items-json">
                        <div class="table-responsive" style="max-height:360px; overflow:auto;">
                            <table class="table table-sm table-striped mb-0" id="items-table">
                                <thead>
                                            <tr>
                                                <th>Nama</th>
                                                <th style="width:130px">Harga</th>
                                                <th style="width:120px">Diskon</th>
                                                <th style="width:150px">Setelah diskon</th>
                                                <th style="width:60px"></th>
                                            </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
          </div>
          <div class="modal-footer">
            <div id="promo-error" class="text-danger mr-auto" role="alert"></div>
            <button type="button" class="btn btn-light" data-dismiss="modal">{{ $canManage ? 'Batal' : 'Tutup' }}</button>
            @if($canManage)<button type="submit" class="btn btn-primary">Simpan</button>@endif
          </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Kode promo -->
    <div class="modal fade wf-modal pk-modal" id="kodeModal" tabindex="-1" role="dialog" aria-labelledby="kode-judul">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="kode-judul"></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
                        <span id="kode-ringkas"></span>
                        @if($canManage)<a id="kode-cetak" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">Cetak semua</a>@endif
                    </div>
                    @if($canManage)
                    <form id="kode-form" class="mb-2">
@include('marketing.promo.partials.kode_fields', ['p' => 'kode', 'wide' => true, 'tombol' => true])
                        <small id="kode-error" class="text-danger" role="alert"></small>
                    </form>
                    @endif
                    <div id="kode-hasil" class="mb-4" hidden>
                        <h6 class="font-weight-bold mt-0 mb-2">Hasil per kode</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped mb-0">
                                <thead><tr><th>Kode</th><th>Terpakai</th><th>Di billing</th><th>Sisa</th><th>Pasien baru</th><th class="text-right">Total potongan</th><th class="text-right">Omset</th>@if($canManage)<th class="pl-4">Aksi</th>@endif</tr></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                        <small class="text-muted d-block mt-2">Potongan dan omset dihitung dari item yang terpotong kode di invoice yang sudah lunas; omset dikurangi retur. Pasien baru berarti kunjungan pertamanya di klinik itu.</small>
                    </div>
                    <h6 class="font-weight-bold mt-0 mb-2" id="kode-rincian" hidden>{{ $canManage ? 'Pemakaian dan kode sekali pakai' : 'Pemakaian' }}</h6>
                    <div class="table-responsive">
                        <table id="kode-table" class="table table-sm table-striped" style="width:100%">
                            <thead><tr><th>Kode</th><th>Status</th><th>Pasien</th><th>Tanggal</th><th>Kasir</th><th>Invoice</th>@if($canManage)<th>Aksi</th>@endif</tr></thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

